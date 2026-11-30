<?php
declare(strict_types=1);
$items = is_array($items ?? null) ? $items : [];
?>
<nav class="breadcrumb" aria-label="Fil d’Ariane"><a href="<?= e(url('/')) ?>">Accueil</a><?php foreach ($items as $item): ?><span aria-hidden="true">/</span><?php if (!empty($item['url'])): ?><a href="<?= e($item['url']) ?>"><?= e($item['label'] ?? '') ?></a><?php else: ?><span aria-current="page"><?= e($item['label'] ?? '') ?></span><?php endif; ?><?php endforeach; ?></nav>
