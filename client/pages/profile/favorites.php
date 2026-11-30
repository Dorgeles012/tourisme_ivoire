<?php
declare(strict_types=1);require_auth();$r=api()->get('/favorites');$items=api()->extractList($r);$pageTitle='Mes favoris';$extraStyles=[asset('css/pages/home.css'),asset('css/components/cards.css')];ob_start(); ?>
<section class="container catalog-page"><h1>Mes favoris</h1><div class="content-grid"><?php foreach($items as $favorite):$item=$favorite['content']??[];$type=(string)($favorite['content_type']??'destination');include CLIENT_COMPONENTS.'/content-card.php';endforeach; ?></div><?php if($items===[]): ?><p>Vous n’avez pas encore ajouté de favori.</p><?php endif; ?></section>
<?php $content=(string)ob_get_clean();include CLIENT_LAYOUTS.'/main.php';
