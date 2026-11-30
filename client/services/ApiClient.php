<?php

declare(strict_types=1);

class ApiClient
{
    private string $baseUrl;
    private int $timeout;

    public function __construct(string $baseUrl, int $timeout = 12)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeout = $timeout;
    }

    public function get(string $endpoint, array $query = []): array
    {
        $url = $this->buildUrl($endpoint, $query);
        return $this->request('GET', $url);
    }

    public function post(string $endpoint, array $data = []): array
    {
        $url = $this->buildUrl($endpoint);
        return $this->request('POST', $url, $data);
    }

    public function put(string $endpoint, array $data = []): array
    {
        $url = $this->buildUrl($endpoint);
        return $this->request('PUT', $url, $data);
    }

    public function patch(string $endpoint, array $data = []): array
    {
        $url = $this->buildUrl($endpoint);
        return $this->request('PATCH', $url, $data);
    }

    public function delete(string $endpoint, array $data = []): array
    {
        $url = $this->buildUrl($endpoint);
        return $this->request('DELETE', $url, $data);
    }

    public function upload(string $endpoint, string $fieldName, array $file, array $extraData = []): array
    {
        $url = $this->buildUrl($endpoint);
        if (!function_exists('curl_init') || empty($file['tmp_name'])) {
            return $this->errorResponse(400, 'Upload impossible dans cet environnement.');
        }

        $payload = $extraData;
        $payload[$fieldName] = new CURLFile(
            $file['tmp_name'],
            $file['type'] ?? 'application/octet-stream',
            $file['name'] ?? 'upload'
        );

        return $this->executeCurl('POST', $url, $payload, true);
    }

    public function extractList(array $response): array
    {
        if (empty($response['success'])) {
            return [];
        }
        $data = $response['data'] ?? null;
        if (!is_array($data)) {
            return [];
        }
        if (array_is_list($data)) {
            return $data;
        }
        foreach (['items', 'results', 'rows', 'records', 'slides'] as $key) {
            if (isset($data[$key]) && is_array($data[$key])) {
                return $data[$key];
            }
        }
        return [];
    }

    public function extractItem(array $response): ?array
    {
        if (empty($response['success'])) {
            return null;
        }
        $data = $response['data'] ?? null;
        if (!is_array($data) || $data === []) {
            return null;
        }
        if (array_is_list($data)) {
            return is_array($data[0] ?? null) ? $data[0] : null;
        }
        foreach (['item', 'record', 'page', 'user', 'profile'] as $key) {
            if (isset($data[$key]) && is_array($data[$key])) {
                return $data[$key];
            }
        }
        return $data;
    }

    public function extractPagination(array $response, int $currentPage = 1, int $perPage = 12): array
    {
        $meta = $response['meta'] ?? [];
        $data = is_array($response['data'] ?? null) ? $response['data'] : [];
        $pg = $meta['pagination'] ?? $meta['meta'] ?? $data['pagination'] ?? $data['meta'] ?? $meta;

        $total = (int) ($pg['total'] ?? $pg['total_items'] ?? $pg['count'] ?? count($this->extractList($response)));
        $limit = max(1, (int) ($pg['per_page'] ?? $pg['limit'] ?? $perPage));
        $page = max(1, (int) ($pg['current_page'] ?? $pg['page'] ?? $currentPage));
        $lastPage = max(1, (int) ($pg['last_page'] ?? $pg['total_pages'] ?? ceil($total / $limit)));

        return [
            'total' => $total,
            'per_page' => $limit,
            'current_page' => min($page, $lastPage),
            'last_page' => $lastPage,
            'has_prev' => $page > 1,
            'has_next' => $page < $lastPage,
        ];
    }

    private function buildUrl(string $endpoint, array $query = []): string
    {
        $path = '/' . ltrim($endpoint, '/');
        $url = $this->baseUrl . $path;

        $filtered = array_filter($query, static fn ($v) => $v !== null && $v !== '');
        if ($filtered !== []) {
            $separator = str_contains($url, '?') ? '&' : '?';
            $url .= $separator . http_build_query($filtered);
        }

        return $url;
    }

    private function request(string $method, string $url, array $data = [], bool $allowRefresh = true): array
    {
        $response = function_exists('curl_init')
            ? $this->executeCurl($method, $url, $data, false)
            : $this->executeStream($method, $url, $data);

        if ($response['status'] === 401 && $allowRefresh && !empty($_SESSION['auth']['refresh_token'])) {
            if ($this->refreshToken()) {
                return $this->request($method, $url, $data, false);
            }
            unset($_SESSION['auth']);
        }

        return $response;
    }

    private function refreshToken(): bool
    {
        $refreshToken = $_SESSION['auth']['refresh_token'] ?? null;
        if (empty($refreshToken)) {
            return false;
        }

        $url = $this->buildUrl('/auth/refresh');
        $resp = $this->request('POST', $url, ['refresh_token' => $refreshToken], false);
        if (!empty($resp['success']) && is_array($resp['data'])) {
            $token = $resp['data']['access_token'] ?? $resp['data']['token'] ?? null;
            if ($token) {
                $_SESSION['auth']['access_token'] = $token;
                $_SESSION['auth']['token'] = $token;
                if (!empty($resp['data']['refresh_token'])) {
                    $_SESSION['auth']['refresh_token'] = $resp['data']['refresh_token'];
                }
                return true;
            }
        }
        return false;
    }

    private function buildHeaders(bool $isMultipart = false): array
    {
        $headers = [
            'Accept: application/json',
            'Accept-Language: fr',
        ];
        if (!$isMultipart) {
            $headers[] = 'Content-Type: application/json';
        }

        $token = $_SESSION['auth']['access_token'] ?? $_SESSION['auth']['token'] ?? null;
        if (!empty($token)) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        return $headers;
    }

    private function executeCurl(string $method, string $url, array $data, bool $isMultipart): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            return $this->errorResponse(500, 'Impossible d’initialiser la requête API.');
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $this->buildHeaders($isMultipart),
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_FOLLOWLOCATION => true,
        ];

        if ($method !== 'GET' && $data !== []) {
            $options[CURLOPT_POSTFIELDS] = $isMultipart ? $data : json_encode($data, JSON_UNESCAPED_UNICODE);
        }

        curl_setopt_array($ch, $options);
        $rawBody = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($rawBody === false) {
            return $this->errorResponse(503, $curlError !== '' ? $curlError : 'Service API temporairement indisponible.');
        }

        return $this->parseResponse($status, (string) $rawBody);
    }

    private function executeStream(string $method, string $url, array $data): array
    {
        $headers = implode("\r\n", $this->buildHeaders(false));
        $options = [
            'http' => [
                'method' => strtoupper($method),
                'header' => $headers,
                'timeout' => $this->timeout,
                'ignore_errors' => true,
            ],
        ];

        if ($method !== 'GET' && $data !== []) {
            $options['http']['content'] = json_encode($data, JSON_UNESCAPED_UNICODE);
        }

        $context = stream_context_create($options);
        $rawBody = @file_get_contents($url, false, $context);
        $status = 0;

        if (!empty($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $line) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) {
                    $status = (int) $m[1];
                }
            }
        }

        if ($rawBody === false) {
            return $this->errorResponse(503, 'Impossible de contacter le serveur API.');
        }

        return $this->parseResponse($status ?: 200, $rawBody);
    }

    private function parseResponse(int $status, string $rawBody): array
    {
        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            return [
                'success' => $status >= 200 && $status < 300,
                'status' => $status,
                'data' => null,
                'meta' => [],
                'message' => $status >= 400 ? 'Réponse API invalide.' : '',
                'errors' => [],
            ];
        }

        $hasExplicitSuccess = array_key_exists('success', $decoded);
        $success = $hasExplicitSuccess
            ? (bool) $decoded['success']
            : ($status >= 200 && $status < 300);

        return [
            'success' => $success,
            'status' => $status,
            'data' => $decoded['data'] ?? ($hasExplicitSuccess ? null : $decoded),
            'meta' => is_array($decoded['meta'] ?? null) ? $decoded['meta'] : [],
            'message' => (string) ($decoded['message'] ?? ''),
            'errors' => is_array($decoded['errors'] ?? null) ? $decoded['errors'] : [],
        ];
    }

    private function errorResponse(int $status, string $message): array
    {
        return [
            'success' => false,
            'status' => $status,
            'data' => null,
            'meta' => [],
            'message' => $message,
            'errors' => [],
        ];
    }
}
