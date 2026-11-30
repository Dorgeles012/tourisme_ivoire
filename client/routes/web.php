<?php

declare(strict_types=1);

return [
    ['GET', '#^/?$#', 'home.php'],
    ['GET', '#^/decouvrir/?$#', 'discover.php'],

    // Destinations
    ['GET', '#^/destinations/?$#', 'destinations/index.php'],
    ['GET', '#^/destinations/([^/]+)/?$#', 'destinations/detail.php', ['slug']],

    // Sites touristiques
    ['GET', '#^/sites-touristiques/?$#', 'tourist-sites/index.php'],
    ['GET', '#^/sites-touristiques/([^/]+)/?$#', 'tourist-sites/detail.php', ['slug']],

    // Régions
    ['GET', '#^/regions/?$#', 'regions/index.php'],
    ['GET', '#^/regions/([^/]+)/?$#', 'regions/detail.php', ['slug']],

    // Activités
    ['GET', '#^/activites/?$#', 'activities/index.php'],
    ['GET', '#^/activites/([^/]+)/?$#', 'activities/detail.php', ['slug']],

    // Patrimoine culturel
    ['GET', '#^/patrimoine/?$#', 'heritage/index.php'],
    ['GET', '#^/patrimoine/([^/]+)/?$#', 'heritage/detail.php', ['slug']],

    // Actualités
    ['GET', '#^/actualites/?$#', 'news/index.php'],
    ['GET', '#^/actualites/([^/]+)/?$#', 'news/detail.php', ['slug']],

    // Événements
    ['GET', '#^/evenements/?$#', 'events/index.php'],
    ['GET', '#^/evenements/([^/]+)/?$#', 'events/detail.php', ['slug']],

    // Galeries
    ['GET', '#^/galeries/?$#', 'galleries/index.php'],
    ['GET', '#^/galeries/([^/]+)/?$#', 'galleries/detail.php', ['slug']],

    // Recherche globale
    ['GET', '#^/recherche/?$#', 'search.php'],

    // Authentification
    ['GET|POST', '#^/connexion/?$#', 'auth/login.php'],
    ['GET|POST', '#^/inscription/?$#', 'auth/register.php'],
    ['GET|POST', '#^/mot-de-passe-oublie/?$#', 'auth/forgot-password.php'],
    ['GET|POST', '#^/reinitialiser-mot-de-passe/?$#', 'auth/reset-password.php'],
    ['GET|POST', '#^/deconnexion/?$#', 'auth/logout'],

    // Espace utilisateur
    ['GET', '#^/profil/?$#', 'profile/index.php'],
    ['GET|POST', '#^/profil/modifier/?$#', 'profile/edit.php'],
    ['GET|POST', '#^/profil/favoris/?$#', 'profile/favorites.php'],
    ['GET|POST', '#^/profil/notifications/?$#', 'profile/notifications.php'],

    // Pages institutionnelles
    ['GET|POST', '#^/contact/?$#', 'contact.php'],
    ['GET', '#^/mentions-legales/?$#', 'legal.php'],
    ['GET', '#^/confidentialite/?$#', 'privacy.php'],
];
