<?php
declare(strict_types=1);
require_once __DIR__ . '/Validator.php';
final class RegionValidator extends Validator { public static function rules(): array { return ['name'=>'required|string|min:2|max:255','slug'=>'nullable|string|alpha_dash|max:255','description'=>'nullable|string|max:20000']; } }
