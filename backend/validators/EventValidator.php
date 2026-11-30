<?php
declare(strict_types=1);
require_once __DIR__ . '/ContentValidator.php';
final class EventValidator extends ContentValidator
{
    public static function rules(): array
    {
        return parent::rules() + ['start_date' => 'nullable|date', 'end_date' => 'nullable|date', 'location' => 'nullable|string|max:500'];
    }
}
