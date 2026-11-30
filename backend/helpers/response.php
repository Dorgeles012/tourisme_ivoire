<?php

declare(strict_types=1);

if (!function_exists('json_response')) {
    /**
     * Send a JSON response with proper headers and terminate execution.
     *
     * @param array<string, mixed> $payload
     * @param array<string, string> $headers
     */
    function json_response(array $payload, int $statusCode = 200, array $headers = []): never
    {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
            foreach ($headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }

        try {
            echo json_encode(
                $payload,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );
        } catch (JsonException $e) {
            if (!headers_sent()) {
                http_response_code(500);
            }
            echo '{"success":false,"message":"JSON encoding error."}';
        }

        exit;
    }
}

if (!function_exists('success_response')) {
    /**
     * Send a standardized success JSON response.
     *
     * @param mixed $data
     * @param array<string, mixed> $meta
     */
    function success_response(
        mixed $data = null,
        string $message = 'Operation successful.',
        int $statusCode = 200,
        array $meta = []
    ): never {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        json_response($payload, $statusCode);
    }
}

if (!function_exists('error_response')) {
    /**
     * Send a standardized error JSON response.
     *
     * @param array<string, mixed>|null $errors
     */
    function error_response(
        string $message = 'An error occurred.',
        int $statusCode = 400,
        ?array $errors = null,
        ?string $errorCode = null
    ): never {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errorCode !== null) {
            $payload['error_code'] = $errorCode;
        }

        if ($errors !== null && $errors !== []) {
            $payload['errors'] = $errors;
        }

        json_response($payload, $statusCode);
    }
}

if (!function_exists('paginated_response')) {
    /**
     * Send a standardized paginated JSON response.
     *
     * @param array<int, mixed> $items
     * @param array<string, mixed> $extraMeta
     */
    function paginated_response(
        array $items,
        int $total,
        int $page,
        int $perPage,
        string $message = 'Data retrieved successfully.',
        array $extraMeta = []
    ): never {
        $safePerPage = max(1, $perPage);
        $safePage = max(1, $page);
        $lastPage = max(1, (int) ceil($total / $safePerPage));

        $pagination = [
            'total' => $total,
            'per_page' => $safePerPage,
            'current_page' => $safePage,
            'last_page' => $lastPage,
            'from' => $total > 0 ? (($safePage - 1) * $safePerPage) + 1 : 0,
            'to' => $total > 0 ? min($total, $safePage * $safePerPage) : 0,
            'has_more' => $safePage < $lastPage,
        ];

        $meta = array_merge(['pagination' => $pagination], $extraMeta);

        success_response($items, $message, 200, $meta);
    }
}

if (!function_exists('validation_error_response')) {
    /**
     * Send a 422 validation error response.
     *
     * @param array<string, array<int, string>|string> $errors
     */
    function validation_error_response(array $errors, string $message = 'Validation failed.'): never
    {
        error_response($message, 422, $errors, 'VALIDATION_ERROR');
    }
}

if (!function_exists('unauthorized_response')) {
    function unauthorized_response(string $message = 'Authentication required.'): never
    {
        error_response($message, 401, null, 'UNAUTHORIZED');
    }
}

if (!function_exists('forbidden_response')) {
    function forbidden_response(string $message = 'You do not have permission to perform this action.'): never
    {
        error_response($message, 403, null, 'FORBIDDEN');
    }
}

if (!function_exists('not_found_response')) {
    function not_found_response(string $message = 'Resource not found.'): never
    {
        error_response($message, 404, null, 'NOT_FOUND');
    }
}
