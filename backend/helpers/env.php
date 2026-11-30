<?php

declare(strict_types=1);

if (!function_exists('load_env')) {
    /**
     * Load environment variables from a .env file into $_ENV, $_SERVER, and process env.
     */
    function load_env(string $filePath, bool $override = false): bool
    {
        static $loadedPaths = [];

        $realPath = realpath($filePath);
        if ($realPath === false) {
            return false;
        }

        if (!$override && isset($loadedPaths[$realPath])) {
            return true;
        }

        if (!is_readable($realPath)) {
            return false;
        }

        $lines = file($realPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return false;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            if (str_starts_with($trimmed, 'export ')) {
                $trimmed = trim(substr($trimmed, 7));
            }

            $equalsPos = strpos($trimmed, '=');
            if ($equalsPos === false) {
                continue;
            }

            $name = trim(substr($trimmed, 0, $equalsPos));
            if ($name === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
                continue;
            }

            $rawValue = trim(substr($trimmed, $equalsPos + 1));
            $value = parse_env_value($rawValue);

            if (!$override && (array_key_exists($name, $_ENV) || getenv($name) !== false)) {
                continue;
            }

            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
            putenv($name . '=' . $value);
        }

        $loadedPaths[$realPath] = true;

        return true;
    }
}

if (!function_exists('parse_env_value')) {
    /**
     * Parse raw .env value, handling quotes, inline comments, and escape sequences.
     */
    function parse_env_value(string $rawValue): string
    {
        if ($rawValue === '') {
            return '';
        }

        $firstChar = $rawValue[0];
        if ($firstChar === '"' || $firstChar === "'") {
            $quote = $firstChar;
            $length = strlen($rawValue);
            $result = '';
            $escaped = false;

            for ($i = 1; $i < $length; $i++) {
                $char = $rawValue[$i];
                if ($escaped) {
                    $result .= match ($char) {
                        'n' => "\n",
                        'r' => "\r",
                        't' => "\t",
                        '\\' => '\\',
                        '"' => '"',
                        "'" => "'",
                        default => '\\' . $char,
                    };
                    $escaped = false;
                    continue;
                }

                if ($quote === '"' && $char === '\\') {
                    $escaped = true;
                    continue;
                }

                if ($char === $quote) {
                    return $result;
                }

                $result .= $char;
            }

            return $result;
        }

        $commentPos = strpos($rawValue, ' #');
        if ($commentPos !== false) {
            $rawValue = substr($rawValue, 0, $commentPos);
        }

        return trim($rawValue);
    }
}

if (!function_exists('env')) {
    /**
     * Retrieve an environment variable with an optional default fallback.
     */
    function env(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $_ENV)) {
            $value = $_ENV[$key];
        } elseif (array_key_exists($key, $_SERVER)) {
            $value = $_SERVER[$key];
        } else {
            $value = getenv($key);
            if ($value === false) {
                return $default;
            }
        }

        if (!is_string($value)) {
            return $value;
        }

        return match (strtolower($value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => $value,
        };
    }
}

if (!function_exists('env_bool')) {
    function env_bool(string $key, bool $default = false): bool
    {
        $value = env($key, $default);
        if (is_bool($value)) {
            return $value;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        return $parsed ?? $default;
    }
}

if (!function_exists('env_int')) {
    function env_int(string $key, int $default = 0): int
    {
        $value = env($key, $default);
        if (is_int($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value;
        }

        return $default;
    }
}

if (!function_exists('env_array')) {
    /**
     * Retrieve a comma-separated environment variable as a trimmed list of strings.
     *
     * @param array<int, string> $default
     * @return array<int, string>
     */
    function env_array(string $key, array $default = []): array
    {
        $value = env($key);
        if ($value === null || $value === '') {
            return $default;
        }

        if (is_array($value)) {
            return array_values(array_filter(array_map('trim', $value), static fn(string $v): bool => $v !== ''));
        }

        $items = array_map('trim', explode(',', (string) $value));
        $items = array_values(array_filter($items, static fn(string $v): bool => $v !== ''));

        return $items !== [] ? $items : $default;
    }
}
