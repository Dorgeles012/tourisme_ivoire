<?php

declare(strict_types=1);

/**
 * Tourisme Ivoire - Back Office HTTP API Client
 *
 * Handles communication with the backend REST API using JWT Bearer authentication.
 */
class ApiService
{
    private string $baseUrl;
    private int $timeout;
    private int $connectTimeout;
    private bool $verifySsl;
    private ?string $token;

    /** @var callable|null */
    private $refreshCallback = null;

    /**
     * @param array<string, mixed> $apiConfig
     */
    public function __construct(array $apiConfig = [], ?string $token = null)
    {
        $defaults = function_exists('bo_config') ? (array) bo_config('api', []) : [];
        $cfg = array_merge($defaults, $apiConfig);

        $this->baseUrl = rtrim((string) ($cfg['base_url'] ?? 'http://localhost:8000/api/v1'), '/');
        $this->timeout = max(1, (int) ($cfg['timeout'] ?? 15));
        $this->connectTimeout = max(1, (int) ($cfg['connect_timeout'] ?? 5));
        $this->verifySsl = (bool) ($cfg['verify_ssl'] ?? false);
        $this->token = $token;
    }

    public function setToken(?string $token): self
    {
        $this->token = $token !== null && $token !== '' ? $token : null;
        return $this;
    }

    public function getToken(): ?string
    {
        if ($this->token !== null) {
            return $this->token;
        }

        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['auth']['access_token'])) {
            return (string) $_SESSION['auth']['access_token'];
        }

        return null;
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * Register a callback invoked once when a 401 response is received.
     * Callback must return the new access token string or null on failure.
     */
    public function setRefreshCallback(callable $callback): self
    {
        $this->refreshCallback = $callback;
        return $this;
    }

    /**
     * Perform a GET request.
     *
     * @param array<string, mixed> $query
     * @param array<string, string> $headers
     * @return array<string, mixed>
     */
    public function get(string $endpoint, array $query = [], array $headers = []): array
    {
        return $this->request('GET', $endpoint, [
            'query' => $query,
            'headers' => $headers,
        ]);
    }

    /**
     * Perform a POST request with JSON body.
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     * @return array<string, mixed>
     */
    public function post(string $endpoint, array $data = [], array $headers = []): array
    {
        return $this->request('POST', $endpoint, [
            'json' => $data,
            'headers' => $headers,
        ]);
    }

    /**
     * Perform a PUT request with JSON body.
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     * @return array<string, mixed>
     */
    public function put(string $endpoint, array $data = [], array $headers = []): array
    {
        return $this->request('PUT', $endpoint, [
            'json' => $data,
            'headers' => $headers,
        ]);
    }

    /**
     * Perform a PATCH request with JSON body.
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     * @return array<string, mixed>
     */
    public function patch(string $endpoint, array $data = [], array $headers = []): array
    {
        return $this->request('PATCH', $endpoint, [
            'json' => $data,
            'headers' => $headers,
        ]);
    }

    /**
     * Perform a DELETE request.
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     * @return array<string, mixed>
     */
    public function delete(string $endpoint, array $data = [], array $headers = []): array
    {
        return $this->request('DELETE', $endpoint, [
            'json' => $data !== [] ? $data : null,
            'headers' => $headers,
        ]);
    }

    /**
     * Upload files via multipart/form-data.
     *
     * @param array<string, string|array{tmp_name: string, type?: string, name?: string}> $files
     * @param array<string, mixed> $fields
     * @param array<string, string> $headers
     * @return array<string, mixed>
     */
    public function upload(string $endpoint, array $files, array $fields = [], array $headers = []): array
    {
        $multipart = $fields;

        foreach ($files as $fieldName => $fileInfo) {
            if (is_string($fileInfo) && is_file($fileInfo)) {
                $multipart[$fieldName] = new CURLFile($fileInfo);
            } elseif (is_array($fileInfo) && !empty($fileInfo['tmp_name']) && is_file((string) $fileInfo['tmp_name'])) {
                $multipart[$fieldName] = new CURLFile(
                    (string) $fileInfo['tmp_name'],
                    (string) ($fileInfo['type'] ?? 'application/octet-stream'),
                    (string) ($fileInfo['name'] ?? basename((string) $fileInfo['tmp_name']))
                );
            }
        }

        return $this->request('POST', $endpoint, [
            'multipart' => $multipart,
            'headers' => $headers,
        ]);
    }

    /**
     * Execute an HTTP request against the backend API.
     *
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function request(string $method, string $endpoint, array $options = [], bool $isRetry = false): array
    {
        $method = strtoupper($method);
        $url = $this->buildUrl($endpoint, (array) ($options['query'] ?? []));
        $customHeaders = (array) ($options['headers'] ?? []);

        $headers = [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ];

        $token = $options['token'] ?? $this->getToken();
        if (is_string($token) && $token !== '') {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        $body = null;
        $isMultipart = isset($options['multipart']) && is_array($options['multipart']);

        if ($isMultipart) {
            $body = $options['multipart'];
        } elseif (array_key_exists('json', $options) && $options['json'] !== null) {
            $headers['Content-Type'] = 'application/json; charset=utf-8';
            $encoded = json_encode($options['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $body = $encoded !== false ? $encoded : '{}';
        }

        foreach ($customHeaders as $name => $value) {
            $headers[(string) $name] = (string) $value;
        }

        $rawResponse = function_exists('curl_init')
            ? $this->executeCurl($method, $url, $headers, $body)
            : $this->executeStream($method, $url, $headers, is_string($body) ? $body : null);

        if (!$rawResponse['ok']) {
            return [
                'success' => false,
                'status' => 0,
                'data' => null,
                'message' => $rawResponse['error'] ?: 'Impossible de joindre le serveur API.',
                'errors' => [],
                'meta' => [],
            ];
        }

        $status = (int) $rawResponse['status'];
        $decoded = $this->decodeJson((string) $rawResponse['body']);

        // Automatic JWT refresh once on 401 Unauthorized (except auth endpoints)
        if (
            $status === 401
            && !$isRetry
            && $this->refreshCallback !== null
            && !$this->isAuthRefreshOrLoginEndpoint($endpoint)
        ) {
            $newToken = ($this->refreshCallback)();
            if (is_string($newToken) && $newToken !== '') {
                $this->setToken($newToken);
                $options['token'] = $newToken;
                return $this->request($method, $endpoint, $options, true);
            }
        }

        return $this->normalizeResponse($status, $decoded, (string) $rawResponse['body']);
    }

    /**
     * @param array<string, mixed> $query
     */
    private function buildUrl(string $endpoint, array $query = []): string
    {
        if (preg_match('#^https?://#i', $endpoint)) {
            $url = $endpoint;
        } else {
            $url = $this->baseUrl . '/' . ltrim($endpoint, '/');
        }

        if ($query !== []) {
            $qs = http_build_query($query);
            if ($qs !== '') {
                $url .= (str_contains($url, '?') ? '&' : '?') . $qs;
            }
        }

        return $url;
    }

    /**
     * @param array<string, string> $headers
     * @param string|array<string, mixed>|null $body
     * @return array{ok: bool, status: int, body: string, error: string}
     */
    private function executeCurl(string $method, string $url, array $headers, string|array|null $body): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            return [
                'ok' => false,
                'status' => 0,
                'body' => '',
                'error' => 'Initialisation cURL impossible.',
            ];
        }

        $formattedHeaders = [];
        foreach ($headers as $k => $v) {
            $formattedHeaders[] = $k . ': ' . $v;
        }

        $curlOptions = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $formattedHeaders,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
        ];

        if ($body !== null) {
            $curlOptions[CURLOPT_POSTFIELDS] = $body;
        }

        curl_setopt_array($ch, $curlOptions);

        $responseBody = curl_exec($ch);
        $curlErrno = curl_errno($ch);
        $curlError = curl_error($ch);
        $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (PHP_VERSION_ID < 80500) {
            curl_close($ch);
        }

        if ($responseBody === false || $curlErrno !== 0) {
            return [
                'ok' => false,
                'status' => 0,
                'body' => '',
                'error' => $curlError !== '' ? 'Erreur réseau API : ' . $curlError : 'Erreur réseau lors de la communication avec l\'API.',
            ];
        }

        return [
            'ok' => true,
            'status' => $httpStatus,
            'body' => (string) $responseBody,
            'error' => '',
        ];
    }

    /**
     * Fallback HTTP transport using PHP streams when cURL extension is unavailable.
     *
     * @param array<string, string> $headers
     * @return array{ok: bool, status: int, body: string, error: string}
     */
    private function executeStream(string $method, string $url, array $headers, ?string $body): array
    {
        $headerLines = [];
        foreach ($headers as $k => $v) {
            $headerLines[] = $k . ': ' . $v;
        }

        $contextOptions = [
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headerLines),
                'timeout' => $this->timeout,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => $this->verifySsl,
                'verify_peer_name' => $this->verifySsl,
            ],
        ];

        if ($body !== null) {
            $contextOptions['http']['content'] = $body;
        }

        $context = stream_context_create($contextOptions);
        $result = @file_get_contents($url, false, $context);

        $status = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $headerLine) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $headerLine, $matches)) {
                    $status = (int) $matches[1];
                }
            }
        }

        if ($result === false && $status === 0) {
            return [
                'ok' => false,
                'status' => 0,
                'body' => '',
                'error' => 'Impossible de contacter le serveur API.',
            ];
        }

        return [
            'ok' => true,
            'status' => $status,
            'body' => $result !== false ? $result : '',
            'error' => '',
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJson(string $rawBody): ?array
    {
        $trimmed = trim($rawBody);
        if ($trimmed === '') {
            return null;
        }

        $decoded = json_decode($trimmed, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param array<string, mixed>|null $decoded
     * @return array<string, mixed>
     */
    private function normalizeResponse(int $status, ?array $decoded, string $rawBody): array
    {
        $isHttpSuccess = $status >= 200 && $status < 300;

        if ($decoded === null) {
            return [
                'success' => $isHttpSuccess,
                'status' => $status,
                'data' => $isHttpSuccess ? $rawBody : null,
                'message' => $isHttpSuccess ? 'OK' : ($status === 0 ? 'Aucune réponse du serveur.' : "Erreur HTTP {$status}"),
                'errors' => [],
                'meta' => [],
            ];
        }

        $explicitSuccess = array_key_exists('success', $decoded) ? (bool) $decoded['success'] : $isHttpSuccess;
        $success = $isHttpSuccess && $explicitSuccess;

        $data = $decoded['data'] ?? $decoded;
        $message = (string) ($decoded['message'] ?? ($success ? 'Opération réussie.' : "Erreur API (HTTP {$status})."));
        $errors = is_array($decoded['errors'] ?? null) ? $decoded['errors'] : [];
        $meta = is_array($decoded['meta'] ?? null) ? $decoded['meta'] : [];

        return [
            'success' => $success,
            'status' => $status,
            'data' => $data,
            'message' => $message,
            'errors' => $errors,
            'meta' => $meta,
            'raw' => $decoded,
        ];
    }

    private function isAuthRefreshOrLoginEndpoint(string $endpoint): bool
    {
        $normalized = '/' . trim($endpoint, '/');
        return str_ends_with($normalized, '/auth/login')
            || str_ends_with($normalized, '/auth/refresh')
            || str_ends_with($normalized, '/auth/logout');
    }
}
