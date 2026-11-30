<?php
declare(strict_types=1);
require_once __DIR__ . '/Validator.php';
final class NotificationValidator extends Validator { public static function rules(): array { return ['title'=>'required|string|max:255','message'=>'required|string|max:5000','type'=>'nullable|string|max:80','user_id'=>'nullable|integer|min:1']; } }
