<?php
declare(strict_types=1);
require_once __DIR__ . '/Validator.php';
final class CarouselSlideValidator extends Validator { public static function rules(): array { return ['carousel_id'=>'required|integer|min:1','title'=>'nullable|string|max:255','image'=>'required|string|max:2048','link'=>'nullable|string|max:2048','display_order'=>'nullable|integer|min:0']; } }
