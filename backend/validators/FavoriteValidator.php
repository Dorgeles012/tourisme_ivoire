<?php
declare(strict_types=1);
require_once __DIR__ . '/Validator.php';
final class FavoriteValidator extends Validator { public static function rules(): array { return ['content_type'=>'required|in:destination,tourist_site,activity,heritage,news,event,gallery','content_id'=>'required|integer|min:1']; } }
