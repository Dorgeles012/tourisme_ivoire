<?php
declare(strict_types=1);

function render_content_editor(string $name = 'content', string $value = ''): void
{
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeValue = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    ?>
    <div class="content-editor" data-content-editor><label for="<?= $safeName ?>-source">Contenu par blocs</label><textarea class="form-control" id="<?= $safeName ?>-source" name="<?= $safeName ?>" rows="14" placeholder="Saisissez le contenu éditorial…"><?= $safeValue ?></textarea><p class="form-help">Le texte est envoyé au backend puis affiché en échappant le HTML fourni.</p></div>
    <?php
}
