<?php
declare(strict_types=1);
$section = is_array($section ?? null) ? $section : [];
$types = ['destinations'=>['/destinations','destination'],'tourist_sites'=>['/tourist-sites','tourist_site'],'regions'=>['/regions','region'],'activities'=>['/activities','activity'],'heritage'=>['/heritage','heritage'],'news'=>['/news','news'],'events'=>['/events','event'],'galleries'=>['/galleries','gallery']];
$kind = (string) ($section['type'] ?? '');
if (!isset($types[$kind])) return;
[$endpoint,$itemType] = $types[$kind];
$response = api()->get($endpoint, ['per_page'=>max(1,min(20,(int)($section['items_count']??6))), ...($kind==='regions'||$kind==='galleries'?[]:['status'=>'published'])]);
$items = api()->extractList($response);
?>
<?php if ($items !== []): ?><section class="home-section"><div class="section-heading"><div><p class="eyebrow">Tourisme Ivoire</p><h2><?= e($section['title'] ?? '') ?></h2></div></div><div class="content-grid"><?php foreach ($items as $item): $type=$itemType; include CLIENT_COMPONENTS.'/content-card.php'; endforeach; ?></div></section><?php endif; ?>
