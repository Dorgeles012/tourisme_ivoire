<?php
declare(strict_types=1);

abstract class Validator
{
    /** @return array<string, mixed> */
    abstract public static function rules(): array;

    /** @return array{valid:bool,data:array,errors:array} */
    public static function validate(array $input): array
    {
        if (!function_exists('validate_data')) {
            require_once __DIR__ . '/../helpers/validation.php';
        }
        return validate_data($input, static::rules());
    }
}
