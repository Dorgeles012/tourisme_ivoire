<?php
declare(strict_types=1);
require_once __DIR__ . '/Validator.php';
final class ContentPlacementValidator extends Validator { public static function rules(): array { return ['page_id'=>'required|integer|min:1','content_type'=>'required|string|max:80','content_id'=>'required|integer|min:1','platform'=>'required|in:web,flutter,both','position'=>'nullable|integer|min:1','is_active'=>'nullable|boolean']; } }
