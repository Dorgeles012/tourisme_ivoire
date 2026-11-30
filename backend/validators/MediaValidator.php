<?php
declare(strict_types=1);
require_once __DIR__ . '/Validator.php';
final class MediaValidator extends Validator { public static function rules(): array { return ['filename'=>'required|string|max:255','mime_type'=>'required|string|max:120','size'=>'required|integer|min:1','alt_text'=>'nullable|string|max:500']; } }
