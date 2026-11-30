<?php
declare(strict_types=1);
require_once __DIR__ . '/Validator.php';
final class SettingValidator extends Validator { public static function rules(): array { return ['key'=>'required|string|alpha_dash|max:150','value'=>'nullable|string|max:10000','group'=>'nullable|string|max:100','is_public'=>'nullable|boolean']; } }
