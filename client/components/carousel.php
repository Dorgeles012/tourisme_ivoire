<?php
declare(strict_types=1);
$slug = (string) ($slug ?? '');
$carousel = $slug !== '' ? api()->extractItem(api()->get('/carousels/' . rawurlencode($slug))) : null;
$slides = is_array($carousel['slides'] ?? null) ? $carousel['slides'] : [];
?>
<?php if ($slides !== []): ?><section class="content-carousel" data-carousel aria-label="<?= e($carousel['name'] ?? 'Carrousel') ?>">
    <?php foreach ($slides as $index => $slide): ?><article data-slide <?= $index === 0 ? '' : 'hidden' ?> aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>">
        <img src="<?= e(media_url($slide['image'] ?? null)) ?>" alt="<?= e($slide['title'] ?? '') ?>">
        <?php if (!empty($slide['title'])): ?><h2><?= e($slide['title']) ?></h2><?php endif; ?>
        <?php if (!empty($slide['subtitle'])): ?><p><?= e($slide['subtitle']) ?></p><?php endif; ?>
        <?php if (!empty($slide['button_link']) && !empty($slide['button_text'])): ?><a href="<?= e($slide['button_link']) ?>"><?= e($slide['button_text']) ?></a><?php endif; ?>
    </article><?php endforeach; ?>
    <button type="button" data-carousel-prev aria-label="Diapositive précédente">←</button><button type="button" data-carousel-next aria-label="Diapositive suivante">→</button>
</section><?php endif; ?>
