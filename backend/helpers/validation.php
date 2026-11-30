<?php

declare(strict_types=1);

if (!function_exists('validate_data')) {
    /**
     * Validate an associative array of input data against a rule map.
     *
     * Supported rules:
     * required, nullable, string, integer, numeric, boolean, email, url, date,
     * alpha_dash, array, min:N, max:N, between:A,B, in:A,B, regex:/pattern/, confirmed, role
     *
     * @param array<string, mixed> $data
     * @param array<string, string|array<int, string>> $rules
     * @return array{valid: bool, data: array<string, mixed>, errors: array<string, array<int, string>>}
     */
    function validate_data(array $data, array $rules): array
    {
        $errors = [];
        $validated = [];

        foreach ($rules as $field => $fieldRules) {
            $ruleList = is_array($fieldRules)
                ? $fieldRules
                : array_values(array_filter(array_map('trim', explode('|', $fieldRules))));

            $exists = array_key_exists($field, $data);
            $value = $exists ? $data[$field] : null;
            $isEmpty = is_empty_validation_value($value);
            $isNullable = in_array('nullable', $ruleList, true);
            $isRequired = in_array('required', $ruleList, true);

            if ($isRequired && $isEmpty) {
                $errors[$field][] = sprintf('The %s field is required.', $field);
                continue;
            }

            if ($isEmpty && ($isNullable || !$isRequired)) {
                if ($exists) {
                    $validated[$field] = $value === '' ? null : $value;
                }
                continue;
            }

            $fieldErrors = [];
            foreach ($ruleList as $rule) {
                if ($rule === 'required' || $rule === 'nullable') {
                    continue;
                }

                $error = apply_validation_rule($field, $value, $rule, $data);
                if ($error !== null) {
                    $fieldErrors[] = $error;
                }
            }

            if ($fieldErrors !== []) {
                $errors[$field] = $fieldErrors;
            } else {
                $validated[$field] = normalize_validated_value($value, $ruleList);
            }
        }

        return [
            'valid' => $errors === [],
            'data' => $validated,
            'errors' => $errors,
        ];
    }
}

if (!function_exists('is_empty_validation_value')) {
    function is_empty_validation_value(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }
        if (is_string($value) && trim($value) === '') {
            return true;
        }
        if (is_array($value) && $value === []) {
            return true;
        }

        return false;
    }
}

if (!function_exists('apply_validation_rule')) {
    /**
     * Apply a single validation rule to a field value.
     *
     * @param array<string, mixed> $allData
     */
    function apply_validation_rule(string $field, mixed $value, string $rule, array $allData): ?string
    {
        $colonPos = strpos($rule, ':');
        $ruleName = $colonPos !== false ? substr($rule, 0, $colonPos) : $rule;
        $ruleParam = $colonPos !== false ? substr($rule, $colonPos + 1) : '';

        return match ($ruleName) {
            'string' => is_string($value) ? null : sprintf('The %s field must be a string.', $field),
            'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false
                ? null
                : sprintf('The %s field must be an integer.', $field),
            'numeric' => is_numeric($value)
                ? null
                : sprintf('The %s field must be numeric.', $field),
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) !== null
                ? null
                : sprintf('The %s field must be a boolean.', $field),
            'array' => is_array($value)
                ? null
                : sprintf('The %s field must be an array.', $field),
            'email' => is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false
                ? null
                : sprintf('The %s field must be a valid email address.', $field),
            'url' => is_string($value) && filter_var($value, FILTER_VALIDATE_URL) !== false
                ? null
                : sprintf('The %s field must be a valid URL.', $field),
            'alpha_dash' => is_string($value) && preg_match('/^[A-Za-z0-9_-]+$/', $value) === 1
                ? null
                : sprintf('The %s field may only contain letters, numbers, dashes, and underscores.', $field),
            'date' => validate_date_value($value)
                ? null
                : sprintf('The %s field must be a valid date.', $field),
            'role' => in_array($value, ['super_admin', 'user'], true)
                ? null
                : sprintf('The %s field must be one of: super_admin, user.', $field),
            'min' => validate_min_rule($field, $value, (float) $ruleParam),
            'max' => validate_max_rule($field, $value, (float) $ruleParam),
            'between' => validate_between_rule($field, $value, $ruleParam),
            'in' => in_array((string) $value, array_map('trim', explode(',', $ruleParam)), true)
                ? null
                : sprintf('The selected %s is invalid.', $field),
            'regex' => is_string($value) && @preg_match($ruleParam, $value) === 1
                ? null
                : sprintf('The %s format is invalid.', $field),
            'confirmed' => isset($allData[$field . '_confirmation']) && $value === $allData[$field . '_confirmation']
                ? null
                : sprintf('The %s confirmation does not match.', $field),
            default => null,
        };
    }
}

if (!function_exists('validate_date_value')) {
    function validate_date_value(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        return strtotime($value) !== false;
    }
}

if (!function_exists('validate_min_rule')) {
    function validate_min_rule(string $field, mixed $value, float $min): ?string
    {
        if (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value) && !str_contains($value, ' '))) {
            return ((float) $value) >= $min
                ? null
                : sprintf('The %s field must be at least %s.', $field, (string) $min);
        }

        if (is_string($value)) {
            return mb_strlen($value, 'UTF-8') >= (int) $min
                ? null
                : sprintf('The %s field must be at least %d characters.', $field, (int) $min);
        }

        if (is_array($value)) {
            return count($value) >= (int) $min
                ? null
                : sprintf('The %s field must have at least %d items.', $field, (int) $min);
        }

        return null;
    }
}

if (!function_exists('validate_max_rule')) {
    function validate_max_rule(string $field, mixed $value, float $max): ?string
    {
        if (is_int($value) || is_float($value)) {
            return ((float) $value) <= $max
                ? null
                : sprintf('The %s field must not exceed %s.', $field, (string) $max);
        }

        if (is_string($value)) {
            return mb_strlen($value, 'UTF-8') <= (int) $max
                ? null
                : sprintf('The %s field must not exceed %d characters.', $field, (int) $max);
        }

        if (is_array($value)) {
            return count($value) <= (int) $max
                ? null
                : sprintf('The %s field must not have more than %d items.', $field, (int) $max);
        }

        return null;
    }
}

if (!function_exists('validate_between_rule')) {
    function validate_between_rule(string $field, mixed $value, string $param): ?string
    {
        $parts = array_map('trim', explode(',', $param));
        if (count($parts) !== 2) {
            return null;
        }

        $min = (float) $parts[0];
        $max = (float) $parts[1];

        if (is_int($value) || is_float($value)) {
            $num = (float) $value;
            return ($num >= $min && $num <= $max)
                ? null
                : sprintf('The %s field must be between %s and %s.', $field, $parts[0], $parts[1]);
        }

        if (is_string($value)) {
            $len = mb_strlen($value, 'UTF-8');
            return ($len >= (int) $min && $len <= (int) $max)
                ? null
                : sprintf('The %s field must be between %d and %d characters.', $field, (int) $min, (int) $max);
        }

        return null;
    }
}

if (!function_exists('normalize_validated_value')) {
    /**
     * Cast validated values cleanly according to declared type rules.
     *
     * @param array<int, string> $rules
     */
    function normalize_validated_value(mixed $value, array $rules): mixed
    {
        if ($value === null) {
            return null;
        }

        if (in_array('integer', $rules, true)) {
            return (int) $value;
        }

        if (in_array('numeric', $rules, true)) {
            return str_contains((string) $value, '.') ? (float) $value : (int) $value;
        }

        if (in_array('boolean', $rules, true)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        if (is_string($value)) {
            return trim($value);
        }

        return $value;
    }
}

if (!function_exists('validate_or_fail')) {
    /**
     * Validate data and immediately return a 422 JSON error response on failure.
     *
     * @param array<string, mixed> $data
     * @param array<string, string|array<int, string>> $rules
     * @return array<string, mixed>
     */
    function validate_or_fail(array $data, array $rules): array
    {
        $result = validate_data($data, $rules);
        if (!$result['valid']) {
            validation_error_response($result['errors']);
        }

        return $result['data'];
    }
}

if (!function_exists('validate_pagination_params')) {
    /**
     * Extract and clamp pagination query parameters.
     *
     * @param array<string, mixed> $query
     * @return array{page: int, per_page: int, offset: int}
     */
    function validate_pagination_params(array $query, int $defaultPerPage = 15, int $maxPerPage = 100): array
    {
        $page = isset($query['page']) && is_numeric($query['page']) ? max(1, (int) $query['page']) : 1;
        $perPage = isset($query['per_page']) && is_numeric($query['per_page'])
            ? max(1, min($maxPerPage, (int) $query['per_page']))
            : $defaultPerPage;

        return [
            'page' => $page,
            'per_page' => $perPage,
            'offset' => ($page - 1) * $perPage,
        ];
    }
}
