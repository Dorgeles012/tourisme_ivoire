<?php
declare(strict_types=1);

$pageTitle = 'Tableau de bord';
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - Tourisme Ivoire Admin</title>
    <link rel="stylesheet" href="/backoffice/assets/css/admin.css">
</head>
<body>
<div class="admin-wrapper">
    <?php include __DIR__ . '/../components/sidebar.php'; ?>
    <div class="admin-main">
        <?php include __DIR__ . '/../components/header.php'; ?>
        <main class="admin-content dashboard-content">
            <section class="dashboard-welcome">
                <div class="welcome-copy">
                    <span class="welcome-kicker">VOTRE ESPACE DE PILOTAGE</span>
                    <h1>Bonjour, <span id="dashboardAdminName">administrateur</span></h1>
                    <p>Retrouvez en un coup d’œil l’activité de votre plateforme touristique.</p>
                </div>
                <div class="welcome-date">
                    <span class="welcome-date-icon" aria-hidden="true">◷</span>
                    <span><small>Aujourd’hui</small><strong id="dashboardToday"></strong></span>
                </div>
                <div class="welcome-decoration" aria-hidden="true"></div>
            </section>

            <section class="quick-actions" aria-label="Actions rapides">
                <a class="quick-action" href="/backoffice/pages/destinations/form.php">
                    <span class="quick-action-icon">＋</span>
                    <span><strong>Ajouter une destination</strong><small>Enrichir le catalogue touristique</small></span>
                    <span class="quick-action-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="quick-action" href="/backoffice/pages/news/form.php">
                    <span class="quick-action-icon quick-action-icon-sand">✎</span>
                    <span><strong>Rédiger une actualité</strong><small>Partager les nouveautés du tourisme</small></span>
                    <span class="quick-action-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="quick-action" href="/backoffice/pages/media/upload.php">
                    <span class="quick-action-icon quick-action-icon-blue">▧</span>
                    <span><strong>Importer des médias</strong><small>Photos, vidéos et documents</small></span>
                    <span class="quick-action-arrow" aria-hidden="true">↗</span>
                </a>
            </section>

            <div class="dashboard-section-heading">
                <div>
                    <span class="section-kicker">VUE D’ENSEMBLE</span>
                    <h2>Les chiffres clés</h2>
                </div>
                <span class="live-indicator"><span></span>Données en direct</span>
            </div>

            <section class="stats-grid" id="statsGrid" aria-label="Statistiques du site">
                <article class="stat-card">
                    <div class="stat-card-top"><span class="stat-icon stat-icon-green">⌖</span><span class="stat-trend">Contenu</span></div>
                    <div class="stat-value" id="stat-destinations">—</div><div class="stat-label">Destinations</div>
                </article>
                <article class="stat-card">
                    <div class="stat-card-top"><span class="stat-icon stat-icon-blue">⌂</span><span class="stat-trend">Contenu</span></div>
                    <div class="stat-value" id="stat-tourist_sites">—</div><div class="stat-label">Sites touristiques</div>
                </article>
                <article class="stat-card">
                    <div class="stat-card-top"><span class="stat-icon stat-icon-sand">◉</span><span class="stat-trend">Territoire</span></div>
                    <div class="stat-value" id="stat-regions">—</div><div class="stat-label">Régions</div>
                </article>
                <article class="stat-card">
                    <div class="stat-card-top"><span class="stat-icon stat-icon-lilac">◇</span><span class="stat-trend">Organisation</span></div>
                    <div class="stat-value" id="stat-categories">—</div><div class="stat-label">Catégories</div>
                </article>
                <article class="stat-card">
                    <div class="stat-card-top"><span class="stat-icon stat-icon-sand">✦</span><span class="stat-trend">Découverte</span></div>
                    <div class="stat-value" id="stat-activities">—</div><div class="stat-label">Activités</div>
                </article>
                <article class="stat-card">
                    <div class="stat-card-top"><span class="stat-icon stat-icon-lilac">◈</span><span class="stat-trend">Culture</span></div>
                    <div class="stat-value" id="stat-heritage">—</div><div class="stat-label">Patrimoine</div>
                </article>
                <article class="stat-card">
                    <div class="stat-card-top"><span class="stat-icon stat-icon-blue">▣</span><span class="stat-trend">Éditorial</span></div>
                    <div class="stat-value" id="stat-news">—</div><div class="stat-label">Actualités</div>
                </article>
                <article class="stat-card">
                    <div class="stat-card-top"><span class="stat-icon stat-icon-green">◷</span><span class="stat-trend">Agenda</span></div>
                    <div class="stat-value" id="stat-events">—</div><div class="stat-label">Événements</div>
                </article>
                <article class="stat-card">
                    <div class="stat-card-top"><span class="stat-icon stat-icon-lilac">▦</span><span class="stat-trend">Visuels</span></div>
                    <div class="stat-value" id="stat-galleries">—</div><div class="stat-label">Galeries</div>
                </article>
                <article class="stat-card">
                    <div class="stat-card-top"><span class="stat-icon stat-icon-blue">▤</span><span class="stat-trend">Ressources</span></div>
                    <div class="stat-value" id="stat-media">—</div><div class="stat-label">Médias</div>
                </article>
                <article class="stat-card">
                    <div class="stat-card-top"><span class="stat-icon stat-icon-green">♙</span><span class="stat-trend">Comptes</span></div>
                    <div class="stat-value" id="stat-users">—</div><div class="stat-label">Utilisateurs</div>
                </article>
            </section>

            <div class="dashboard-bottom-grid">
                <section class="card activity-card">
                    <div class="card-header">
                        <div><span class="section-kicker">SUIVI</span><h2>Activité récente</h2></div>
                        <a class="text-link" href="/backoffice/pages/logs/index.php">Tous les journaux <span aria-hidden="true">→</span></a>
                    </div>
                    <div class="table-scroll">
                        <table class="data-table">
                            <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Élément</th></tr></thead>
                            <tbody id="activityTable">
                                <tr><td class="table-empty" colspan="4">Chargement de l’activité…</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="card publishing-card">
                    <div class="card-header">
                        <div><span class="section-kicker">ÉDITORIAL</span><h2>État des contenus</h2></div>
                        <span class="publishing-mark" aria-hidden="true">✦</span>
                    </div>
                    <div class="publishing-list">
                        <div class="publishing-row"><span class="publishing-dot dot-published"></span><span>Publiés</span><strong id="stat-published">—</strong></div>
                        <div class="publishing-row"><span class="publishing-dot dot-draft"></span><span>Brouillons</span><strong id="stat-draft">—</strong></div>
                        <div class="publishing-row"><span class="publishing-dot dot-scheduled"></span><span>Programmés</span><strong id="stat-scheduled">—</strong></div>
                    </div>
                    <a class="publishing-link" href="/backoffice/pages/destinations/index.php">Gérer les contenus <span aria-hidden="true">→</span></a>
                </section>
            </div>
        </main>
    </div>
</div>
<script src="/backoffice/assets/js/admin.js"></script>
<script>
const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
}[char]));

function setStat(key, value) {
    const element = document.getElementById('stat-' + key);
    if (element) element.textContent = Number(value || 0).toLocaleString('fr-FR');
}

async function loadDashboard() {
    const adminUser = JSON.parse(localStorage.getItem('admin_user') || '{}');
    const adminName = [adminUser.first_name, adminUser.last_name].filter(Boolean).join(' ').trim() || 'administrateur';
    document.getElementById('dashboardAdminName').textContent = adminName;
    document.getElementById('dashboardToday').textContent = new Intl.DateTimeFormat('fr-FR', {
        weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
    }).format(new Date());

    const statsRes = await AdminAPI.get('/api/v1/admin/dashboard');
    if (statsRes?.success && statsRes.data) {
        Object.entries(statsRes.data).forEach(([key, value]) => setStat(key, value));
    }

    const activityRes = await AdminAPI.get('/api/v1/admin/dashboard/recent-activity');
    const tbody = document.getElementById('activityTable');
    if (activityRes?.success && Array.isArray(activityRes.data) && activityRes.data.length > 0) {
        tbody.innerHTML = activityRes.data.slice(0, 8).map(log => {
            const timestamp = new Date(log.created_at);
            const date = Number.isNaN(timestamp.getTime())
                ? escapeHtml(log.created_at || '—')
                : escapeHtml(timestamp.toLocaleString('fr-FR', { dateStyle: 'medium', timeStyle: 'short' }));
            const name = [log.first_name, log.last_name].filter(Boolean).join(' ').trim() || 'Système';
            const actionClass = log.action === 'create' ? 'badge-published' : log.action === 'delete' ? 'badge-unpublished' : 'badge-draft';
            const entity = `${log.entity_type || 'contenu'}${log.entity_id ? ' #' + log.entity_id : ''}`;
            return `<tr>
                <td>${date}</td>
                <td class="activity-user">${escapeHtml(name)}</td>
                <td><span class="badge ${actionClass}">${escapeHtml(log.action || 'action')}</span></td>
                <td>${escapeHtml(entity)}</td>
            </tr>`;
        }).join('');
    } else {
        tbody.innerHTML = '<tr><td class="table-empty" colspan="4">Aucune activité récente à afficher.</td></tr>';
    }
}

loadDashboard();
</script>
</body>
</html>
