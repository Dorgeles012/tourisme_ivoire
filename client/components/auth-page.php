<?php
declare(strict_types=1);

function render_auth_page(string $mode): void
{
    $definitions=[
        'login'=>['title'=>'Connexion','description'=>'Retrouvez vos favoris et vos découvertes enregistrées.'],
        'register'=>['title'=>'Créer un compte','description'=>'Créez votre compte Tourisme Ivoire.'],
        'forgot-password'=>['title'=>'Mot de passe oublié','description'=>'Recevez les instructions de réinitialisation si cette adresse est associée à un compte.'],
        'reset-password'=>['title'=>'Réinitialiser le mot de passe','description'=>'Choisissez un nouveau mot de passe.'],
    ];
    $cfg=$definitions[$mode]??$definitions['login'];$message='';$success=false;
    if($_SERVER['REQUEST_METHOD']==='POST'){
        if(!verify_csrf((string)($_POST['_csrf']??''))){$message='Votre session a expiré. Rechargez la page et réessayez.';}
        elseif($mode==='login'||$mode==='register'){
            require_once CLIENT_ROOT.'/services/AuthService.php';$service=new AuthService([],api());
            if($mode==='login'){$result=$service->login((string)($_POST['email']??''),(string)($_POST['password']??''));}
            else{$result=$service->register($_POST);}
            $success=(bool)($result['success']??false);$message=(string)($result['message']??($success?'Opération réussie.':'Échec de l’opération.'));
            if($success){header('Location: '.url($mode==='login'?'/':'/profil'));exit;}
        }else{
            $payload=['email'=>trim((string)($_POST['email']??''))];$endpoint='/auth/forgot-password';
            if($mode==='reset-password'){$endpoint='/auth/reset-password';$payload=['token'=>(string)($_POST['token']??''),'password'=>(string)($_POST['password']??''),'password_confirmation'=>(string)($_POST['password_confirmation']??'')];}
            $result=api()->post($endpoint,$payload);$success=(bool)($result['success']??false);$message=(string)($result['message']??'Une erreur est survenue.');
        }
    }
    $pageTitle=$cfg['title'];$extraStyles=[asset('css/pages/auth.css'),asset('css/components/buttons.css')];
    ob_start(); ?>
    <section class="auth-page"><div class="auth-card"><p class="eyebrow">Tourisme Ivoire</p><h1><?= e($cfg['title']) ?></h1><p><?= e($cfg['description']) ?></p><?php if($message!==''): ?><div class="auth-message <?= $success?'success':'error' ?>" role="status"><?= e($message) ?></div><?php endif; ?><form method="post" class="auth-form"><?= csrf_field() ?>
    <?php if($mode==='register'): ?><label>Prénom<input name="first_name" autocomplete="given-name" required></label><label>Nom<input name="last_name" autocomplete="family-name" required></label><?php endif; ?>
    <?php if($mode==='reset-password'): ?><label>Jeton de réinitialisation<input name="token" value="<?= e($_GET['token']??'') ?>" required></label><?php elseif($mode!=='reset-password'): ?><label>Adresse e-mail<input type="email" name="email" autocomplete="email" required></label><?php endif; ?>
    <?php if($mode==='login'||$mode==='register'||$mode==='reset-password'): ?><label>Mot de passe<input type="password" name="password" minlength="8" autocomplete="<?= $mode==='login'?'current-password':'new-password' ?>" required></label><?php endif; ?>
    <?php if($mode==='register'||$mode==='reset-password'): ?><label>Confirmer le mot de passe<input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required></label><?php endif; ?>
    <button class="btn btn-primary" type="submit"><?= e($cfg['title']) ?></button></form><nav class="auth-links"><?php if($mode==='login'): ?><a href="<?= e(url('/inscription')) ?>">Créer un compte</a><a href="<?= e(url('/mot-de-passe-oublie')) ?>">Mot de passe oublié ?</a><?php elseif($mode==='register'): ?><a href="<?= e(url('/connexion')) ?>">Déjà inscrit ? Se connecter</a><?php else: ?><a href="<?= e(url('/connexion')) ?>">Retour à la connexion</a><?php endif; ?></nav></div></section>
    <?php $content=(string)ob_get_clean();include CLIENT_LAYOUTS.'/main.php';
}
