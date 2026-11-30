<?php
declare(strict_types=1);
require_once __DIR__ . '/Validator.php';
final class PageSectionValidator extends Validator { public static function rules(): array { return ['page_id'=>'required|integer|min:1','type'=>'required|string|max:100','title'=>'nullable|string|max:255','display_order'=>'nullable|integer|min:0','is_active'=>'nullable|boolean']; } }
