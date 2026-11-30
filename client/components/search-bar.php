<?php
declare(strict_types=1);
$action = $action ?? url('/recherche');
$query = (string) ($query ?? ($_GET['q'] ?? ''));
?>
<form class="home-search" action="<?= e($action) ?>" method="get" data-live-search>
    <label class="sr-only" for="siteSearch">Rechercher</label>
    <input id="siteSearch" name="q" type="search" value="<?= e($query) ?>" placeholder="Que souhaitez-vous découvrir ?">
    <button class="btn btn-primary" type="submit">Rechercher</button>
</form>
