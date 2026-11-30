<?php
declare(strict_types=1);

/**
 * Tourisme Ivoire API - Entry Point
 * All requests are routed through this file.
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Set headers
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

// Load helpers
require_once __DIR__ . '/../helpers/env.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/validation.php';
require_once __DIR__ . '/../helpers/security.php';
require_once __DIR__ . '/../helpers/upload.php';
foreach (glob(__DIR__ . '/../validators/*Validator.php') as $validatorFile) {
    require_once $validatorFile;
}

// Load .env
load_env(dirname(__DIR__, 2) . '/.env');

// CORS handling
$allowedOrigins = env_array('CORS_ALLOWED_ORIGINS', ['http://localhost:3000', 'http://localhost:8080']);
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: {$origin}");
} elseif (env('APP_ENV') === 'development') {
    header('Access-Control-Allow-Origin: *');
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-Token');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Max-Age: 86400');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Set global exception handler
set_exception_handler(function (Throwable $e) {
    log_message('error', $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString(),
    ]);

    $code = $e->getCode();
    if ($code < 400 || $code > 599) $code = 500;

    http_response_code($code);
    echo json_encode([
        'success' => false,
        'message' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error.',
    ]);
    exit;
});

// Load core
require_once __DIR__ . '/../database/Connection.php';
require_once __DIR__ . '/../routes/api.php';
require_once __DIR__ . '/../middlewares/AuthMiddleware.php';
require_once __DIR__ . '/../middlewares/RoleMiddleware.php';

// Load repositories
foreach (glob(__DIR__ . '/../repositories/*.php') as $repoFile) {
    require_once $repoFile;
}

// Load controllers
foreach (glob(__DIR__ . '/../controllers/*.php') as $ctrlFile) {
    require_once $ctrlFile;
}

// Initialize router
$router = new Router();

// ============================================
// PUBLIC ROUTES (No auth required)
// ============================================

// Auth
$router->post('/api/v1/auth/register', ['AuthController', 'register']);
$router->post('/api/v1/auth/login', ['AuthController', 'login']);
$router->post('/api/v1/auth/forgot-password', ['AuthController', 'forgotPassword']);
$router->post('/api/v1/auth/reset-password', ['AuthController', 'resetPassword']);

// Public content endpoints
$router->get('/api/v1/destinations', ['DestinationController', 'index']);
$router->get('/api/v1/destinations/{id}', ['DestinationController', 'show']);
$router->get('/api/v1/tourist-sites', ['TouristSiteController', 'index']);
$router->get('/api/v1/tourist-sites/{id}', ['TouristSiteController', 'show']);
$router->get('/api/v1/categories', ['CategoryController', 'index']);
$router->get('/api/v1/categories/{id}', ['CategoryController', 'show']);
$router->get('/api/v1/regions', ['RegionController', 'index']);
$router->get('/api/v1/regions/{id}', ['RegionController', 'show']);
$router->get('/api/v1/activities', ['ActivityController', 'index']);
$router->get('/api/v1/activities/{id}', ['ActivityController', 'show']);
$router->get('/api/v1/heritage', ['HeritageController', 'index']);
$router->get('/api/v1/heritage/{id}', ['HeritageController', 'show']);
$router->get('/api/v1/news', ['NewsController', 'index']);
$router->get('/api/v1/news/{id}', ['NewsController', 'show']);
$router->get('/api/v1/events', ['EventController', 'index']);
$router->get('/api/v1/events/upcoming', ['EventController', 'upcoming']);
$router->get('/api/v1/events/{id}', ['EventController', 'show']);
$router->get('/api/v1/galleries', ['GalleryController', 'index']);
$router->get('/api/v1/galleries/{id}', ['GalleryController', 'show']);
$router->get('/api/v1/pages/{slug}', ['PageController', 'showBySlug']);
$router->get('/api/v1/carousels/{slug}', ['CarouselController', 'showBySlug']);
$router->get('/api/v1/search', ['SearchController', 'search']);
$router->get('/api/v1/public-content/{type}/{slug}', ['PublicContentController', 'show']);
$router->get('/api/v1/sitemap.xml', ['SitemapController', 'index']);
$router->get('/api/v1/settings/public', ['SettingsController', 'publicSettings']);

// ============================================
// AUTHENTICATED USER ROUTES
// ============================================

$router->group('/api/v1', ['App\\Middlewares\\AuthMiddleware'], function (Router $r) {
    $r->post('/auth/logout', ['AuthController', 'logout']);
    $r->post('/auth/refresh', ['AuthController', 'refreshToken']);
    $r->get('/profile', ['UserController', 'profile']);
    $r->put('/profile', ['UserController', 'updateProfile']);
    $r->put('/profile/password', ['UserController', 'changePassword']);
    $r->get('/favorites', ['FavoriteController', 'index']);
    $r->post('/favorites/toggle', ['FavoriteController', 'toggle']);
    $r->get('/favorites/check', ['FavoriteController', 'check']);
    $r->get('/notifications', ['NotificationController', 'index']);
    $r->put('/notifications/{id}/read', ['NotificationController', 'markAsRead']);
    $r->put('/notifications/read-all', ['NotificationController', 'markAllAsRead']);
});

// ============================================
// ADMIN ROUTES (super_admin only)
// ============================================

$router->group('/api/v1/admin', ['App\\Middlewares\\AuthMiddleware', function() {
    App\Middlewares\RoleMiddleware::requireSuperAdmin();
}], function (Router $r) {
    // Dashboard
    $r->get('/dashboard', ['DashboardController', 'stats']);
    $r->get('/dashboard/recent-activity', ['DashboardController', 'recentActivity']);

    // Users Management
    $r->get('/roles', ['UserController', 'roles']);
    $r->get('/users', ['UserController', 'index']);
    $r->get('/users/{id}', ['UserController', 'show']);
    $r->post('/users', ['UserController', 'store']);
    $r->put('/users/{id}', ['UserController', 'update']);
    $r->delete('/users/{id}', ['UserController', 'destroy']);
    $r->put('/users/{id}/toggle-active', ['UserController', 'toggleActive']);

    // Destinations
    $r->get('/destinations', ['DestinationController', 'index']);
    $r->get('/destinations/{id}', ['DestinationController', 'show']);
    $r->post('/destinations', ['DestinationController', 'store']);
    $r->put('/destinations/{id}', ['DestinationController', 'update']);
    $r->delete('/destinations/{id}', ['DestinationController', 'destroy']);
    $r->put('/destinations/{id}/publish', ['DestinationController', 'publish']);
    $r->put('/destinations/{id}/unpublish', ['DestinationController', 'unpublish']);
    $r->put('/destinations/{id}/schedule', ['DestinationController', 'schedule']);
    $r->put('/destinations/{id}/archive', ['DestinationController', 'archive']);

    // Tourist Sites
    $r->get('/tourist-sites', ['TouristSiteController', 'index']);
    $r->get('/tourist-sites/{id}', ['TouristSiteController', 'show']);
    $r->post('/tourist-sites', ['TouristSiteController', 'store']);
    $r->put('/tourist-sites/{id}', ['TouristSiteController', 'update']);
    $r->delete('/tourist-sites/{id}', ['TouristSiteController', 'destroy']);
    $r->put('/tourist-sites/{id}/publish', ['TouristSiteController', 'publish']);
    $r->put('/tourist-sites/{id}/unpublish', ['TouristSiteController', 'unpublish']);
    $r->put('/tourist-sites/{id}/schedule', ['TouristSiteController', 'schedule']);
    $r->put('/tourist-sites/{id}/archive', ['TouristSiteController', 'archive']);

    // Categories
    $r->get('/categories', ['CategoryController', 'index']);
    $r->get('/categories/{id}', ['CategoryController', 'show']);
    $r->post('/categories', ['CategoryController', 'store']);
    $r->put('/categories/reorder', ['CategoryController', 'reorder']);
    $r->put('/categories/{id}', ['CategoryController', 'update']);
    $r->delete('/categories/{id}', ['CategoryController', 'destroy']);
    $r->put('/categories/{id}/toggle-active', ['CategoryController', 'toggleActive']);

    // Regions
    $r->get('/regions', ['RegionController', 'index']);
    $r->get('/regions/{id}', ['RegionController', 'show']);
    $r->post('/regions', ['RegionController', 'store']);
    $r->put('/regions/{id}', ['RegionController', 'update']);
    $r->delete('/regions/{id}', ['RegionController', 'destroy']);

    // Activities
    $r->get('/activities', ['ActivityController', 'index']);
    $r->get('/activities/{id}', ['ActivityController', 'show']);
    $r->post('/activities', ['ActivityController', 'store']);
    $r->put('/activities/{id}', ['ActivityController', 'update']);
    $r->delete('/activities/{id}', ['ActivityController', 'destroy']);
    $r->put('/activities/{id}/publish', ['ActivityController', 'publish']);
    $r->put('/activities/{id}/unpublish', ['ActivityController', 'unpublish']);
    $r->put('/activities/{id}/schedule', ['ActivityController', 'schedule']);
    $r->put('/activities/{id}/archive', ['ActivityController', 'archive']);

    // Heritage
    $r->get('/heritage', ['HeritageController', 'index']);
    $r->get('/heritage/{id}', ['HeritageController', 'show']);
    $r->post('/heritage', ['HeritageController', 'store']);
    $r->put('/heritage/{id}', ['HeritageController', 'update']);
    $r->delete('/heritage/{id}', ['HeritageController', 'destroy']);
    $r->put('/heritage/{id}/publish', ['HeritageController', 'publish']);
    $r->put('/heritage/{id}/unpublish', ['HeritageController', 'unpublish']);
    $r->put('/heritage/{id}/schedule', ['HeritageController', 'schedule']);
    $r->put('/heritage/{id}/archive', ['HeritageController', 'archive']);

    // News
    $r->get('/news', ['NewsController', 'index']);
    $r->get('/news/{id}', ['NewsController', 'show']);
    $r->post('/news', ['NewsController', 'store']);
    $r->put('/news/{id}', ['NewsController', 'update']);
    $r->delete('/news/{id}', ['NewsController', 'destroy']);
    $r->put('/news/{id}/publish', ['NewsController', 'publish']);
    $r->put('/news/{id}/unpublish', ['NewsController', 'unpublish']);
    $r->put('/news/{id}/schedule', ['NewsController', 'schedule']);
    $r->put('/news/{id}/archive', ['NewsController', 'archive']);

    // Events
    $r->get('/events', ['EventController', 'index']);
    $r->get('/events/{id}', ['EventController', 'show']);
    $r->post('/events', ['EventController', 'store']);
    $r->put('/events/{id}', ['EventController', 'update']);
    $r->delete('/events/{id}', ['EventController', 'destroy']);
    $r->put('/events/{id}/publish', ['EventController', 'publish']);
    $r->put('/events/{id}/unpublish', ['EventController', 'unpublish']);
    $r->put('/events/{id}/schedule', ['EventController', 'schedule']);
    $r->put('/events/{id}/archive', ['EventController', 'archive']);

    // Galleries
    $r->get('/galleries', ['GalleryController', 'index']);
    $r->get('/galleries/{id}', ['GalleryController', 'show']);
    $r->post('/galleries', ['GalleryController', 'store']);
    $r->put('/galleries/{id}', ['GalleryController', 'update']);
    $r->delete('/galleries/{id}', ['GalleryController', 'destroy']);

    // Media
    $r->get('/media', ['MediaController', 'index']);
    $r->get('/media/unused', ['MediaController', 'unused']);
    $r->get('/media/{id}', ['MediaController', 'show']);
    $r->post('/media/upload', ['MediaController', 'upload']);
    $r->put('/media/{id}', ['MediaController', 'update']);
    $r->delete('/media/{id}', ['MediaController', 'destroy']);

    // Pages
    $r->get('/pages', ['PageController', 'index']);
    $r->put('/pages/reorder', ['PageController', 'reorder']);
    $r->get('/pages/{id}', ['PageController', 'show']);
    $r->post('/pages', ['PageController', 'store']);
    $r->put('/pages/{id}', ['PageController', 'update']);
    $r->delete('/pages/{id}', ['PageController', 'destroy']);

    // Page Sections
    $r->get('/sections', ['PageSectionController', 'index']);
    $r->put('/sections/reorder', ['PageSectionController', 'reorder']);
    $r->get('/sections/{id}', ['PageSectionController', 'show']);
    $r->post('/sections', ['PageSectionController', 'store']);
    $r->put('/sections/{id}', ['PageSectionController', 'update']);
    $r->delete('/sections/{id}', ['PageSectionController', 'destroy']);

    // Carousels
    $r->get('/carousels', ['CarouselController', 'index']);
    $r->get('/carousels/{id}', ['CarouselController', 'show']);
    $r->post('/carousels', ['CarouselController', 'store']);
    $r->put('/carousels/{id}', ['CarouselController', 'update']);
    $r->delete('/carousels/{id}', ['CarouselController', 'destroy']);

    // Carousel Slides
    $r->post('/carousel-slides', ['CarouselSlideController', 'store']);
    $r->put('/carousel-slides/reorder', ['CarouselSlideController', 'reorder']);
    $r->put('/carousel-slides/{id}', ['CarouselSlideController', 'update']);
    $r->delete('/carousel-slides/{id}', ['CarouselSlideController', 'destroy']);

    // Content Placements
    $r->get('/placements', ['ContentPlacementController', 'index']);
    $r->post('/placements', ['ContentPlacementController', 'store']);
    $r->put('/placements/{id}', ['ContentPlacementController', 'update']);
    $r->delete('/placements/{id}', ['ContentPlacementController', 'destroy']);

    // Settings
    $r->get('/settings', ['SettingsController', 'index']);
    $r->put('/settings', ['SettingsController', 'update']);

    // Activity Logs
    $r->get('/logs', ['ActivityLogController', 'index']);
    $r->get('/logs/entity/{type}/{id}', ['ActivityLogController', 'getByEntity']);
});

// Dispatch the request
$method = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'] ?? '/';

$router->dispatch($method, $uri);
