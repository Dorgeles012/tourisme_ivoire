<?php

declare(strict_types=1);

if (!function_exists('escape_html')) {
    function escape_html(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('sanitize_xss')) {
    /**
     * Sanitize a string or nested array against XSS payloads.
     */
    function sanitize_xss(mixed $input): mixed
    {
        if (is_array($input)) {
            $cleaned = [];
            foreach ($input as $key => $value) {
                $cleanKey = is_string($key) ? strip_tags($key) : $key;
                $cleaned[$cleanKey] = sanitize_xss($value);
            }
            return $cleaned;
        }

        if (!is_string($input)) {
            return $input;
        }

        // Remove null bytes and invisible control characters except newline/tab
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $input) ?? $input;
        // Strip script/style blocks completely before stripping tags
        $value = preg_replace('#<(script|style|iframe|object|embed)[^>]*>.*?</\1>#is', '', $value) ?? $value;
        $value = strip_tags($value);

        return trim($value);
    }
}

if (!function_exists('get_json_input')) {
    /**
     * Parse raw JSON request body safely.
     *
     * @return array<string, mixed>
     */
    function get_json_input(bool $sanitize = true): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return $_POST !== [] ? ($sanitize ? sanitize_xss($_POST) : $_POST) : [];
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            error_response('Invalid JSON payload.', 400, null, 'INVALID_JSON');
        }

        if (!is_array($decoded)) {
            error_response('JSON payload must be an object or array.', 400, null, 'INVALID_JSON');
        }

        return $sanitize ? sanitize_xss($decoded) : $decoded;
    }
}

if (!function_exists('hash_password')) {
    /**
     * Hash a password using PASSWORD_BCRYPT.
     */
    function hash_password(string $password): string
    {
        $authConfig = require dirname(__DIR__) . '/config/auth.php';
        $options = $authConfig['password']['options'] ?? ['cost' => 12];
        $hash = password_hash($password, PASSWORD_BCRYPT, $options);

        if ($hash === false) {
            throw new RuntimeException('Failed to hash password.');
        }

        return $hash;
    }
}

if (!function_exists('verify_password')) {
    function verify_password(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}

if (!function_exists('generate_csrf_token')) {
    /**
     * Generate a stateless HMAC-signed CSRF token (valid for 2 hours).
     */
    function generate_csrf_token(?string $context = null): string
    {
        $appConfig = require dirname(__DIR__) . '/config/app.php';
        $secret = $appConfig['secret'] ?: throw new RuntimeException('APP_SECRET is not configured.');
        $nonce = bin2hex(random_bytes(16));
        $timestamp = (string) time();
        $scope = $context ?? get_client_ip();
        $data = $nonce . '|' . $timestamp . '|' . hash('sha256', $scope);
        $signature = hash_hmac('sha256', $data, $secret);

        return base64url_encode($data . '|' . $signature);
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token(?string $token, ?string $context = null, int $ttl = 7200): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        $appConfig = require dirname(__DIR__) . '/config/app.php';
        $secret = $appConfig['secret'] ?? '';
        if ($secret === '') {
            return false;
        }

        $decoded = base64url_decode($token);
        if ($decoded === false) {
            return false;
        }

        $parts = explode('|', $decoded);
        if (count($parts) !== 4) {
            return false;
        }

        [$nonce, $timestamp, $scopeHash, $signature] = $parts;
        if (!ctype_digit($timestamp) || (time() - (int) $timestamp) > $ttl) {
            return false;
        }

        $expectedScopeHash = hash('sha256', $context ?? get_client_ip());
        if (!hash_equals($expectedScopeHash, $scopeHash)) {
            return false;
        }

        $expectedSignature = hash_hmac('sha256', $nonce . '|' . $timestamp . '|' . $scopeHash, $secret);

        return hash_equals($expectedSignature, $signature);
    }
}

if (!function_exists('base64url_encode')) {
    function base64url_encode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}

if (!function_exists('base64url_decode')) {
    function base64url_decode(string $data): string|false
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($data, '-_', '+/'), true);
    }
}

if (!function_exists('jwt_encode')) {
    /**
     * Sign and encode a JWT token using HS256.
     *
     * @param array<string, mixed> $payload
     */
    function jwt_encode(array $payload, ?int $ttl = null): string
    {
        $authConfig = require dirname(__DIR__) . '/config/auth.php';
        $jwtConfig = $authConfig['jwt'];
        $secret = (string) ($jwtConfig['secret'] ?? '');

        if ($secret === '') {
            throw new RuntimeException('JWT_SECRET is not configured.');
        }

        $now = time();
        $expiration = $ttl ?? (int) ($jwtConfig['expiration'] ?? 3600);

        $claims = array_merge([
            'iss' => $jwtConfig['issuer'],
            'aud' => $jwtConfig['audience'],
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $expiration,
            'jti' => bin2hex(random_bytes(16)),
        ], $payload);

        $header = ['typ' => 'JWT', 'alg' => 'HS256'];

        $headerEncoded = base64url_encode(json_encode($header, JSON_THROW_ON_ERROR));
        $payloadEncoded = base64url_encode(json_encode($claims, JSON_THROW_ON_ERROR));
        $signature = hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, $secret, true);

        return $headerEncoded . '.' . $payloadEncoded . '.' . base64url_encode($signature);
    }
}

if (!function_exists('jwt_decode')) {
    /**
     * Verify and decode a HS256 JWT token.
     *
     * @return array<string, mixed>
     */
    function jwt_decode(string $token): array
    {
        $authConfig = require dirname(__DIR__) . '/config/auth.php';
        $jwtConfig = $authConfig['jwt'];
        $secret = (string) ($jwtConfig['secret'] ?? '');

        if ($secret === '') {
            throw new RuntimeException('JWT_SECRET is not configured.');
        }

        $segments = explode('.', $token);
        if (count($segments) !== 3) {
            throw new InvalidArgumentException('Malformed JWT token.');
        }

        [$headerB64, $payloadB64, $signatureB64] = $segments;
        $headerRaw = base64url_decode($headerB64);
        $payloadRaw = base64url_decode($payloadB64);
        $signatureRaw = base64url_decode($signatureB64);

        if ($headerRaw === false || $payloadRaw === false || $signatureRaw === false) {
            throw new InvalidArgumentException('Invalid base64 encoding in JWT.');
        }

        $header = json_decode($headerRaw, true);
        $payload = json_decode($payloadRaw, true);

        if (!is_array($header) || !is_array($payload)) {
            throw new InvalidArgumentException('Invalid JSON in JWT.');
        }

        if (($header['alg'] ?? '') !== 'HS256') {
            throw new InvalidArgumentException('Unsupported JWT algorithm.');
        }

        $expectedSignature = hash_hmac('sha256', $headerB64 . '.' . $payloadB64, $secret, true);
        if (!hash_equals($expectedSignature, $signatureRaw)) {
            throw new InvalidArgumentException('Invalid JWT signature.');
        }

        $now = time();
        $leeway = (int) ($jwtConfig['leeway'] ?? 30);

        if (isset($payload['nbf']) && ($now + $leeway) < (int) $payload['nbf']) {
            throw new InvalidArgumentException('Token not yet valid.');
        }

        if (!isset($payload['exp']) || ($now - $leeway) >= (int) $payload['exp']) {
            throw new InvalidArgumentException('Token has expired.');
        }

        return $payload;
    }
}

if (!function_exists('get_bearer_token')) {
    /**
     * Extract Bearer token from Authorization header across Apache/Nginx/FastCGI setups.
     */
    function get_bearer_token(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? null;

        if ($header === null && function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                foreach ($headers as $key => $value) {
                    if (strcasecmp((string) $key, 'Authorization') === 0) {
                        $header = (string) $value;
                        break;
                    }
                }
            }
        }

        if (!is_string($header) || $header === '') {
            return null;
        }

        if (preg_match('/^\s*Bearer\s+(.+)$/i', $header, $matches) === 1) {
            return trim($matches[1]);
        }

        return null;
    }
}

if (!function_exists('get_client_ip')) {
    function get_client_ip(): string
    {
        $candidates = [
            $_SERVER['HTTP_CF_CONNECTING_IP'] ?? null,
            $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null,
            $_SERVER['HTTP_X_REAL_IP'] ?? null,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (!is_string($candidate) || $candidate === '') {
                continue;
            }
            $ip = trim(explode(',', $candidate)[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP) !== false) {
                return $ip;
            }
        }

        return '0.0.0.0';
    }
}

if (!function_exists('check_rate_limit')) {
    /**
     * File-backed sliding/fixed window rate limiter safe for concurrent requests.
     *
     * @return array{allowed: bool, limit: int, remaining: int, reset_at: int, retry_after: int}
     */
    function check_rate_limit(string $key, int $maxRequests = 60, int $windowSeconds = 60): array
    {
        $appConfig = require dirname(__DIR__) . '/config/app.php';
        $cacheDir = ($appConfig['paths']['cache'] ?? (dirname(__DIR__) . '/storage/cache')) . '/ratelimit';

        if (!is_dir($cacheDir) && !mkdir($cacheDir, 0755, true) && !is_dir($cacheDir)) {
            throw new RuntimeException('Unable to create rate limit cache directory.');
        }

        $file = $cacheDir . '/' . hash('sha256', $key) . '.json';
        $now = time();

        $handle = fopen($file, 'c+b');
        if ($handle === false) {
            throw new RuntimeException('Unable to open rate limit store.');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Unable to lock rate limit store.');
            }

            $contents = stream_get_contents($handle);
            $record = is_string($contents) && $contents !== '' ? json_decode($contents, true) : null;

            if (!is_array($record) || ($record['reset_at'] ?? 0) <= $now) {
                $record = [
                    'count' => 0,
                    'reset_at' => $now + $windowSeconds,
                ];
            }

            $allowed = $record['count'] < $maxRequests;
            if ($allowed) {
                $record['count']++;
            }

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($record, JSON_THROW_ON_ERROR));
            fflush($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }

        $remaining = max(0, $maxRequests - (int) $record['count']);
        $resetAt = (int) $record['reset_at'];
        $retryAfter = max(0, $resetAt - $now);

        return [
            'allowed' => $allowed,
            'limit' => $maxRequests,
            'remaining' => $remaining,
            'reset_at' => $resetAt,
            'retry_after' => $retryAfter,
        ];
    }
}

if (!function_exists('log_message')) {
    /**
     * Append a structured log entry to backend/storage/logs/app.log.
     *
     * @param array<string, mixed> $context
     */
    function log_message(string $level, string $message, array $context = []): void
    {
        $appConfig = require dirname(__DIR__) . '/config/app.php';
        $logsDir = $appConfig['paths']['logs'] ?? (dirname(__DIR__) . '/storage/logs');

        if (!is_dir($logsDir)) {
            @mkdir($logsDir, 0755, true);
        }

        $entry = [
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
            'level' => strtoupper($level),
            'message' => $message,
            'ip' => get_client_ip(),
        ];

        if ($context !== []) {
            $entry['context'] = $context;
        }

        $line = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        @file_put_contents($logsDir . '/app.log', $line, FILE_APPEND | LOCK_EX);
    }
}
