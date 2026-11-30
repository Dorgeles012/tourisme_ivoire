<?php
declare(strict_types=1);
require_once __DIR__ . '/ContentValidator.php';
final class ActivityValidator extends ContentValidator { protected static string $primaryField = 'name'; }
