<?php
declare(strict_types=1);

function render_catalog_page(string $key, ?string $slug = null): void
{
    $catalogs = [
        'destinations'=>['label'=>'Destinations','endpoint'=>'/destinations','type'=>'destination','plural'=>'destinations'],
        'tourist-sites'=>['label'=>'Sites touristiques','endpoint'=>'/tourist-sites','type'=>'tourist_site','plural'=>'sites-touristiques'],
        'regions'=>['label'=>'Régions','endpoint'=>'/regions','type'=>'region','plural'=>'regions'],
        'activities'=>['label'=>'Activités','endpoint'=>'/activities','type'=>'activity','plural'=>'activites'],
        'heritage'=>['label'=>'Patrimoine','endpoint'=>'/heritage','type'=>'heritage','plural'=>'patrimoine'],
        'news'=>['label'=>'Actualités','endpoint'=>'/news','type'=>'news','plural'=>'actualites'],
        'events'=>['label'=>'Événements','endpoint'=>'/events','type'=>'event','plural'=>'evenements'],
        'galleries'=>['label'=>'Galeries','endpoint'=>'/galleries','type'=>'gallery','plural'=>'galeries'],
    ];
    $cfg = $catalogs[$key] ?? null;
    if ($cfg === null) { http_response_code(404); echo 'Page introuvable.'; return; }
    $pageTitle = $slug !== null ? $cfg['label'] : $cfg['label'] . ' en Côte d’Ivoire';
    $pageDescription = 'Découvrez ' . strtolower($cfg['label']) . ' à travers la Côte d’Ivoire.';
    $extraStyles = [asset('css/pages/home.css'), asset('css/pages/detail.css'), asset('css/components/cards.css'), asset('css/components/buttons.css')];
    if ($slug !== null) {
        $typeForApi = match($key) { 'tourist-sites'=>'tourist-sites', 'activities'=>'activities', 'heritage'=>'heritage', 'news'=>'news', 'events'=>'events', default=>$key };
        $response = api()->get('/public-content/'.$typeForApi.'/'.rawurlencode($slug));
        $item = api()->extractItem($response);
        if ($item === null) { http_response_code(404); $content='<div class="container home-empty"><h1>Contenu introuvable</h1><a class="btn btn-primary" href="'.e(url('/'.$cfg['plural'])).'">Retour à la liste</a></div>'; }
        else {
            $pageTitle = (string)($item['name'] ?? $item['title'] ?? $cfg['label']);
            $pageDescription = (string)($item['short_description'] ?? $item['excerpt'] ?? '');
            ob_start(); ?>
            <article class="container detail-page"><a class="text-link" href="<?= e(url('/'.$cfg['plural'])) ?>">← <?= e($cfg['label']) ?></a><header><p class="eyebrow"><?= e($item['region_name'] ?? $cfg['label']) ?></p><h1><?= e($item['name'] ?? $item['title'] ?? '') ?></h1><?php if(!empty($item['short_description'])||!empty($item['excerpt'])): ?><p class="detail-lead"><?= e($item['short_description'] ?? $item['excerpt']) ?></p><?php endif; ?></header><?php $image=item_image($item); if($image!==''): ?><img class="detail-image" src="<?= e($image) ?>" alt="<?= e($item['name'] ?? $item['title'] ?? '') ?>"><?php endif; ?><div class="detail-copy"><?php $body=$item['description'] ?? $item['content'] ?? ''; if($body!==''): ?><div><?= nl2br(e(strip_tags((string)$body))) ?></div><?php endif; ?><dl><?php foreach(['address'=>'Adresse','location'=>'Lieu','start_date'=>'Début','end_date'=>'Fin','schedule'=>'Horaires','pricing'=>'Tarifs','duration'=>'Durée','difficulty'=>'Difficulté','historical_period'=>'Période historique'] as $field=>$label): if(!empty($item[$field])): ?><div><dt><?= e($label) ?></dt><dd><?= e($item[$field]) ?></dd></div><?php endif; endforeach; ?></dl></div></article>
            <?php $content=(string)ob_get_clean();
        }
    } else {
        $query=['per_page'=>100]; if(!in_array($key,['regions','galleries'],true)) $query['status']='published';
        $response=api()->get($cfg['endpoint'],$query);
        $items=api()->extractList($response);
        ob_start(); ?>
        <section class="container catalog-page"><header class="catalog-heading"><p class="eyebrow">Tourisme Ivoire</p><h1><?= e($cfg['label']) ?></h1><p>Parcourez les contenus publiés par les équipes de Tourisme Ivoire.</p></header><div class="content-grid"><?php foreach($items as $item): $type=$cfg['type']; include CLIENT_COMPONENTS.'/content-card.php'; endforeach; ?></div><?php if($items===[]): ?><p class="home-empty">Aucun contenu publié pour le moment.</p><?php endif; ?></section>
        <?php $content=(string)ob_get_clean();
    }
    include CLIENT_LAYOUTS.'/main.php';
}
