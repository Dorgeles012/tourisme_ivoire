<?php
declare(strict_types=1); require_auth();
$response=api()->get('/profile');$user=$response['data']??[];$pageTitle='Mon profil';
ob_start(); ?>
<section class="container catalog-page"><p class="eyebrow">Espace personnel</p><h1>Bonjour <?= e($user['first_name']??'') ?></h1><div class="profile-menu"><a class="btn btn-primary" href="<?= e(url('/profil/modifier')) ?>">Modifier mon profil</a><a class="btn btn-outline" href="<?= e(url('/profil/favoris')) ?>">Mes favoris</a><a class="btn btn-outline" href="<?= e(url('/profil/notifications')) ?>">Notifications</a></div><dl class="profile-data"><div><dt>Nom</dt><dd><?= e(trim(($user['first_name']??'').' '.($user['last_name']??''))) ?></dd></div><div><dt>E-mail</dt><dd><?= e($user['email']??'') ?></dd></div><div><dt>Téléphone</dt><dd><?= e($user['phone']??'—') ?></dd></div></dl></section>
<?php $content=(string)ob_get_clean();include CLIENT_LAYOUTS.'/main.php';
