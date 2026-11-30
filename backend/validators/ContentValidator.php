<?php
declare(strict_types=1);
require_once __DIR__ . '/Validator.php';

abstract class ContentValidator extends Validator
{
    protected static string $primaryField = 'title';

    public static function rules(): array
    {
        $rules = [
            'title' => 'nullable|string|min:2|max:255',
            'name' => 'nullable|string|min:2|max:255',
            'slug' => 'nullable|string|alpha_dash|max:255',
            'description' => 'nullable|string|max:20000',
            'short_description' => 'nullable|string|max:1000',
            'status' => 'nullable|in:draft,published,archived,scheduled',
            'region_id' => 'nullable|integer|min:1',
            'category_id' => 'nullable|integer|min:1',
            'scheduled_at' => 'nullable|date',
            'is_featured' => 'nullable|boolean',
        ];
        $rules[static::$primaryField] = 'required|string|min:2|max:255';
        return $rules;
    }
}
