<?php
declare(strict_types=1);

function render_image_picker(string $inputId = 'image', string $label = 'Choisir une image'): void
{
    $safeId = htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8');
    ?>
    <div class="image-picker-field"><label for="<?= $safeId ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></label><div class="toolbar"><input class="form-control" id="<?= $safeId ?>" name="<?= $safeId ?>" type="url"><button class="btn btn-outline" type="button" data-open-image-picker="<?= $safeId ?>">Parcourir les médias</button></div><img id="<?= $safeId ?>-preview" class="image-picker-preview" alt="Aperçu" hidden></div>
    <dialog class="image-picker-dialog" data-image-picker-dialog><div class="modal-header"><h2>Bibliothèque de médias</h2><button type="button" data-close-image-picker aria-label="Fermer">×</button></div><div class="modal-body"><input type="search" class="form-control" data-media-search placeholder="Rechercher un média"><div class="media-grid" data-media-grid></div></div></dialog>
    <script src="/backoffice/assets/js/image-picker.js" defer></script>
    <?php
}
