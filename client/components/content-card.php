<?php
declare(strict_types=1);
$type = (string) ($type ?? 'destination');
$item = is_array($item ?? null) ? $item : [];
$name = (string) ($item['name'] ?? $item['title'] ?? '');
$slug = (string) ($item['slug'] ?? '');
$summary = (string) ($item['short_description'] ?? $item['excerpt'] ?? $item['description'] ?? '');
$image = item_image($item);
$href = entity_url($type, $item);
?>
<article class="content-card">
    <a class="content-card__image" href="<?= e($href) ?>"><img src="<?= e($image) ?>" alt="<?= e($name) ?>" loading="lazy"></a>
    <div class="content-card__body">
        <?php if (!empty($item['region_name'])): ?><span class="content-card__eyebrow"><?= e($item['region_name']) ?></span><?php endif; ?>
        <h3><a href="<?= e($href) ?>"><?= e($name) ?></a></h3>
        <?php if ($summary !== ''): ?><p><?= e(function_exists('mb_strimwidth') ? mb_strimwidth(strip_tags($summary), 0, 130, '…', 'UTF-8') : substr(strip_tags($summary), 0, 127) . '…') ?></p><?php endif; ?>
        <a class="text-link" href="<?= e($href) ?>">Découvrir <span aria-hidden="true">→</span></a>
    </div>
</article>
