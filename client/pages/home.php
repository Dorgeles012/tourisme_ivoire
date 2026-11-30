<?php
declare(strict_types=1);
$catalog = [
    'destinations' => ['type'=>'destination','label'=>'Destinations','endpoint'=>'/destinations'],
    'tourist-sites' => ['type'=>'tourist_site','label'=>'Sites touristiques','endpoint'=>'/tourist-sites'],
    'regions' => ['type'=>'region','label'=>'Régions','endpoint'=>'/regions'],
    'activities' => ['type'=>'activity','label'=>'Activités','endpoint'=>'/activities'],
    'heritage' => ['type'=>'heritage','label'=>'Patrimoine','endpoint'=>'/heritage'],
    'news' => ['type'=>'news','label'=>'Actualités','endpoint'=>'/news'],
    'events' => ['type'=>'event','label'=>'Événements','endpoint'=>'/events'],
];
$data = [];
foreach ($catalog as $key => $section) {
    $query=['per_page'=>6,'page'=>1]; if($key!=='regions') $query['status']='published';
    $response = api()->get($section['endpoint'], $query);
    $data[$key] = api()->extractList($response);
}
$pageTitle = 'Explorez la Côte d’Ivoire';
$pageDescription = (string) (site_settings()['site_description'] ?? 'Destinations, culture et expériences touristiques en Côte d’Ivoire.');
$extraStyles = [asset('css/pages/home.css'), asset('css/components/cards.css'), asset('css/components/buttons.css')];
ob_start();
?>
<section class="home-hero">
    <div class="home-hero__content container">
        <p class="eyebrow">Bienvenue en Côte d’Ivoire</p>
        <h1>Une terre de rencontres,<br><em>mille horizons à explorer.</em></h1>
        <p>Des plages du Sud aux savanes du Nord, composez votre prochaine découverte.</p>
        <form class="home-search" action="<?= e(url('/recherche')) ?>" method="get"><label class="sr-only" for="homeQuery">Que souhaitez-vous découvrir ?</label><input id="homeQuery" name="q" type="search" placeholder="Que souhaitez-vous découvrir ?"><button class="btn btn-primary" type="submit">Rechercher</button></form>
    </div>
</section>
<div class="container home-content">
<?php foreach ($catalog as $key=>$section): $items=$data[$key]??[]; if($items===[]) continue; ?>
    <section class="home-section" aria-labelledby="section-<?= e($key) ?>">
        <div class="section-heading"><div><p class="eyebrow">Explorez</p><h2 id="section-<?= e($key) ?>"><?= e($section['label']) ?></h2></div><a class="text-link" href="<?= e(url('/'.match($key){'tourist-sites'=>'sites-touristiques','activities'=>'activites','heritage'=>'patrimoine','news'=>'actualites','events'=>'evenements',default=>$key})) ?>">Tout voir <span aria-hidden="true">→</span></a></div>
        <div class="content-grid"><?php foreach($items as $item): $type=$section['type']; include CLIENT_COMPONENTS.'/content-card.php'; endforeach; ?></div>
    </section>
<?php endforeach; ?>
<?php if (array_sum(array_map('count',$data))===0): ?><section class="home-empty"><h2>Votre prochaine découverte commence ici.</h2><p>Les contenus touristiques publiés apparaîtront dans cette page.</p></section><?php endif; ?>
</div>
<?php
$content = (string) ob_get_clean();
include CLIENT_LAYOUTS . '/main.php';
