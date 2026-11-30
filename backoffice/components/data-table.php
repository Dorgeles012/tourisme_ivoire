<?php
declare(strict_types=1);

/** Render a reusable escaped HTML table. @param array<string,string> $columns @param array<int,array<string,mixed>> $rows */
function render_data_table(array $columns, array $rows, ?callable $actions = null): void
{
    $escape = static fn(mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    ?>
    <div class="card-body" style="overflow-x:auto"><table class="data-table"><thead><tr><?php foreach ($columns as $label): ?><th><?= $escape($label) ?></th><?php endforeach; ?><?php if ($actions): ?><th>Actions</th><?php endif; ?></tr></thead><tbody>
    <?php if ($rows === []): ?><tr><td colspan="<?= count($columns) + ($actions ? 1 : 0) ?>">Aucun résultat.</td></tr><?php endif; ?>
    <?php foreach ($rows as $row): ?><tr><?php foreach ($columns as $key => $_label): ?><td><?= $escape($row[$key] ?? '') ?></td><?php endforeach; ?><?php if ($actions): ?><td><?= $actions($row) ?></td><?php endif; ?></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php
}
