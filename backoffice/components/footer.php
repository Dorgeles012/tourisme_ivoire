<?php

declare(strict_types=1);
?>
<footer class="admin-footer">
    <div>&copy; <?= date('Y') ?> <strong>Tourisme Ivoire</strong> — Back Office de gestion de contenus</div>
    <div class="footer-meta">Côte d'Ivoire • Administration</div>
</footer>

<div id="toastContainer" class="toast-container" aria-live="polite" aria-atomic="true"></div>

<div class="modal-backdrop" id="confirmModal" hidden role="dialog" aria-modal="true" aria-labelledby="confirmModalTitle">
    <div class="modal-card modal-sm">
        <div class="modal-header">
            <h3 id="confirmModalTitle">Confirmer l'action</h3>
            <button type="button" class="btn-icon" data-modal-close aria-label="Fermer">&times;</button>
        </div>
        <div class="modal-body">
            <p id="confirmModalMessage">Voulez-vous vraiment continuer ?</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-modal-close>Annuler</button>
            <button type="button" class="btn btn-danger" id="confirmModalAction">Confirmer</button>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="previewModal" hidden role="dialog" aria-modal="true" aria-labelledby="previewModalTitle">
    <div class="modal-card modal-lg">
        <div class="modal-header">
            <h3 id="previewModalTitle">Aperçu du contenu</h3>
            <button type="button" class="btn-icon" data-modal-close aria-label="Fermer">&times;</button>
        </div>
        <div class="modal-body" id="previewModalBody"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-modal-close>Fermer</button>
        </div>
    </div>
</div>
