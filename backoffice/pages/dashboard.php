<?php
/**
 * Back Office - Dashboard
 * Main admin dashboard with real statistics from API
 */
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
        <div class="admin-content">
            <div class="page-title">
                <h1>Tableau de bord</h1>
                <p>Vue d'ensemble de Tourisme Ivoire</p>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid" id="statsGrid">
                <div class="stat-card"><div class="stat-icon" style="background:#fff3e0;">📍</div><div class="stat-value" id="stat-destinations">-</div><div class="stat-label">Destinations</div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#e8f5e9;">🏛️</div><div class="stat-value" id="stat-tourist_sites">-</div><div class="stat-label">Sites Touristiques</div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#e3f2fd;">🌍</div><div class="stat-value" id="stat-regions">-</div><div class="stat-label">Régions</div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#f3e5f5;">🏷️</div><div class="stat-value" id="stat-categories">-</div><div class="stat-label">Catégories</div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#fce4ec;">🎯</div><div class="stat-value" id="stat-activities">-</div><div class="stat-label">Activités</div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#e0f2f1;">🏺</div><div class="stat-value" id="stat-heritage">-</div><div class="stat-label">Patrimoine</div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#fff8e1;">📰</div><div class="stat-value" id="stat-news">-</div><div class="stat-label">Actualités</div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#e8eaf6;">📅</div><div class="stat-value" id="stat-events">-</div><div class="stat-label">Événements</div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#efebe9;">📁</div><div class="stat-value" id="stat-media">-</div><div class="stat-label">Médias</div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#e0f7fa;">👥</div><div class="stat-value" id="stat-users">-</div><div class="stat-label">Utilisateurs</div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#e8f5e9;">✅</div><div class="stat-value" id="stat-published">-</div><div class="stat-label">Publiés</div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#fff3e0;">📝</div><div class="stat-value" id="stat-draft">-</div><div class="stat-label">Brouillons</div></div>
            </div>

            <!-- Recent Activity -->
            <div class="card">
                <div class="card-header">
                    <h3>Activité récente</h3>
                </div>
                <div class="card-body">
                    <table class="data-table">
                        <thead>
                            <tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Élément</th></tr>
                        </thead>
                        <tbody id="activityTable">
                            <tr><td colspan="4" style="text-align:center; color:var(--text-muted);">Chargement...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/backoffice/assets/js/admin.js"></script>
<script>
async function loadDashboard() {
    // Load stats
    const statsRes = await AdminAPI.get('/api/v1/admin/dashboard');
    if (statsRes?.success && statsRes.data) {
        const d = statsRes.data;
        for (const [key, val] of Object.entries(d)) {
            const el = document.getElementById('stat-' + key);
            if (el) el.textContent = val.toLocaleString('fr-FR');
        }
    }

    // Load recent activity
    const actRes = await AdminAPI.get('/api/v1/admin/dashboard/recent-activity');
    const tbody = document.getElementById('activityTable');
    if (actRes?.success && actRes.data?.length > 0) {
        tbody.innerHTML = actRes.data.slice(0, 15).map(log => `
            <tr>
                <td>${new Date(log.created_at).toLocaleString('fr-FR')}</td>
                <td>${log.first_name || ''} ${log.last_name || ''}</td>
                <td><span class="badge badge-${log.action === 'create' ? 'published' : log.action === 'delete' ? 'unpublished' : 'draft'}">${log.action}</span></td>
                <td>${log.entity_type} ${log.entity_id ? '#' + log.entity_id : ''}</td>
            </tr>
        `).join('');
    } else {
        tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; color:var(--text-muted);">Aucune activité récente.</td></tr>';
    }
}

loadDashboard();
</script>
</body>
</html>
