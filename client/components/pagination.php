<?php
declare(strict_types=1);
$current = max(1, (int) ($current ?? 1));
$last = max(1, (int) ($last ?? 1));
$query = is_array($query ?? null) ? $query : $_GET;
if ($last > 1): ?>
<nav class="pagination" aria-label="Pagination">
    <?php for ($page = 1; $page <= $last; $page++): $query['page'] = $page; $href = '?' . http_build_query($query); ?>
        <?php if ($page === $current): ?><span aria-current="page"><?= $page ?></span><?php else: ?><a href="<?= e($href) ?>"><?= $page ?></a><?php endif; ?>
    <?php endfor; ?>
</nav>
<?php endif; ?>
