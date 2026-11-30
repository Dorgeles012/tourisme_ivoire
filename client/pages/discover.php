<?php
declare(strict_types=1);
$response=api()->get('/regions',['per_page'=>100]);
$regions=api()->extractList($response);
$pageTitle='Découvrir la Côte d’Ivoire';
$extraStyles=[asset('css/pages/home.css'),asset('css/pages/detail.css'),asset('css/components/cards.css')];
ob_start(); ?>
<section class="container catalog-page"><header class="catalog-heading"><p class="eyebrow">À votre rythme</p><h1>Découvrir la Côte d’Ivoire</h1><p>Choisissez une région pour commencer votre voyage.</p></header><div class="content-grid"><?php foreach($regions as $item): $type='region'; include CLIENT_COMPONENTS.'/content-card.php'; endforeach; ?></div><?php if($regions===[]): ?><p class="home-empty">Les régions publiées apparaîtront ici.</p><?php endif; ?></section>
<?php $content=(string)ob_get_clean(); include CLIENT_LAYOUTS.'/main.php';
