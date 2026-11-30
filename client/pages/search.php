<?php
declare(strict_types=1);
$query = trim((string) ($_GET['q'] ?? ''));
$types = [
    'all' => 'Tout', 'destinations' => 'Destinations', 'tourist_sites' => 'Sites touristiques',
    'activities' => 'Activités', 'heritage' => 'Patrimoine', 'news' => 'Actualités', 'events' => 'Événements',
];
$selected = (string) ($_GET['type'] ?? 'all');
if (!isset($types[$selected])) $selected = 'all';
$results = [];
$error = '';
if ($query !== '') {
    $response = api()->get('/search', ['q' => $query, 'type' => $selected, 'per_page' => 20]);
    if ($response['success'] ?? false) $results = $response['data']['results'] ?? [];
    else $error = (string) ($response['message'] ?? 'La recherche est momentanément indisponible.');
}
$pageTitle = 'Recherche';
$extraStyles = [asset('css/pages/home.css'), asset('css/components/cards.css'), asset('css/components/buttons.css')];
ob_start(); ?>
<section class="container catalog-page">
    <header class="catalog-heading"><p class="eyebrow">Recherche</p><h1>Trouvez votre prochaine découverte</h1></header>
    <form class="home-search" action="<?= e(url('/recherche')) ?>" method="get">
        <label class="sr-only" for="searchQuery">Rechercher</label>
        <input id="searchQuery" name="q" type="search" value="<?= e($query) ?>" placeholder="Destination, activité, patrimoine…">
        <select class="form-control" name="type" aria-label="Type de contenu"><?php foreach ($types as $value => $label): ?><option value="<?= e($value) ?>" <?= $selected === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
        <button class="btn btn-primary">Rechercher</button>
    </form>
    <?php if ($error !== ''): ?><p role="status"><?= e($error) ?></p>
    <?php elseif ($query !== ''): ?>
        <p><?= count($results) ?> résultat(s) pour « <?= e($query) ?> ».</p>
        <div class="content-grid"><?php foreach ($results as $item): $type = (string) ($item['_type'] ?? 'destination'); include CLIENT_COMPONENTS . '/content-card.php'; endforeach; ?></div>
        <?php if ($results === []): ?><p>Aucun résultat pour cette recherche.</p><?php endif; ?>
    <?php endif; ?>
</section>
<?php $content = (string) ob_get_clean(); include CLIENT_LAYOUTS . '/main.php';
