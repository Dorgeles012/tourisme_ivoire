<?php
declare(strict_types=1);
require_once __DIR__ . '/Validator.php';
final class UserValidator extends Validator { public static function rules(): array { return ['first_name'=>'required|string|min:1|max:120','last_name'=>'required|string|min:1|max:120','email'=>'required|email|max:255','password'=>'nullable|string|min:12|max:200','role_id'=>'nullable|integer|min:1','is_active'=>'nullable|boolean']; } }
