<?php
/**
 * Back Office - Login Page
 * Tourisme Ivoire Administration
 */
$pageTitle = 'Connexion - Tourisme Ivoire Admin';
$loginConfig = require __DIR__ . '/../config/config.php';
$apiBaseUrl = rtrim((string) $loginConfig['api']['base_url'], '/');
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="/backoffice/assets/css/admin.css">
</head>
<body>
    <div class="login-page">
        <div class="login-card">
            <div class="login-logo">
                <span class="login-brand-mark">TI</span>
                <span class="login-kicker">ESPACE SÉCURISÉ</span>
                <h1>Tourisme Ivoire</h1>
                <p>Connectez-vous à votre espace d’administration.</p>
            </div>
            <div id="alert" class="alert alert-error"></div>
            <form id="loginForm" onsubmit="handleLogin(event)">
                <div class="form-group">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" required placeholder="admin@tourisme-ivoire.ci" autofocus>
                </div>
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" required placeholder="Votre mot de passe" minlength="8">
                </div>
                <div class="remember-row">
                    <label><input type="checkbox" id="remember"> Garder ma session ouverte</label>
                </div>
                <button type="submit" class="btn-login" id="btnLogin">Se connecter</button>
            </form>
            <p class="login-footnote"><span class="status-dot"></span>Accès réservé aux super administrateurs</p>
        </div>
    </div>
    <script>
    const API_BASE = <?= json_encode($apiBaseUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    async function handleLogin(e) {
        e.preventDefault();
        const btn = document.getElementById('btnLogin');
        const alert = document.getElementById('alert');
        btn.disabled = true;
        btn.textContent = 'Connexion...';
        alert.style.display = 'none';

        try {
            const res = await fetch(API_BASE + '/auth/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    email: document.getElementById('email').value,
                    password: document.getElementById('password').value
                })
            });
            const responseText = await res.text();
            let data;
            try {
                data = JSON.parse(responseText);
            } catch {
                throw new Error(`Réponse API invalide (HTTP ${res.status}).`);
            }

            if (res.ok && data.success && data.data?.token && data.data?.user) {
                // Check if user is super_admin
                const user = data.data.user;
                const role = user.role_name || (typeof user.role === 'string' ? user.role : user.role?.name) || '';
                if (role !== 'super_admin') {
                    throw new Error('Accès refusé. Seuls les super administrateurs peuvent accéder au Back Office.');
                }

                localStorage.setItem('admin_token', data.data.token);
                localStorage.setItem('admin_refresh_token', data.data.refresh_token || '');
                localStorage.setItem('admin_user', JSON.stringify(user));
                window.location.assign(new URL('dashboard.php', window.location.href).toString());
            } else {
                throw new Error(data.message || `Échec de connexion (HTTP ${res.status}).`);
            }
        } catch (err) {
            alert.textContent = err instanceof TypeError
                ? 'Impossible de joindre l’API. Vérifiez son URL dans API_BASE_URL et que le serveur API est démarré.'
                : (err.message || 'Erreur de connexion.');
            alert.style.display = 'block';
        } finally {
            btn.disabled = false;
            btn.textContent = 'Se connecter';
        }
    }
    </script>
</body>
</html>
