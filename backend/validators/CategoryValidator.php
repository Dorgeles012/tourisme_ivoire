<?php
declare(strict_types=1);
require_once __DIR__ . '/Validator.php';
final class CategoryValidator extends Validator { public static function rules(): array { return ['name'=>'required|string|min:2|max:150','slug'=>'nullable|string|alpha_dash|max:180','module'=>'required|string|max:80','parent_id'=>'nullable|integer|min:1','display_order'=>'nullable|integer|min:0']; } }
