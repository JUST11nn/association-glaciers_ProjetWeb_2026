<?php

ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');

session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax'
]);

session_start();

$_SESSION['jeton'] ??= bin2hex(random_bytes(32));

define('BASE_URL', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));

require_once __DIR__.'/../app/core/Http.php';
require_once __DIR__.'/../app/core/Database.php';
require_once __DIR__.'/../app/core/ImageUpload.php';
// Chargement des modeles
foreach ([
    'Province',
    'Ville',
    'Utilisateur',
    'CompteClient',
    'Cremerie',
    'Favori',
    'Commande',
'Avis'
] as $model) {
    require_once __DIR__.'/../app/models/'.$model.'.php';
}

// Chargement des controleurs
foreach ([
    'AccountController',
    'ApiController',
    'CremerieController',
    'FavoriController',
    'CommandeController',
'AvisController'
] as $controller) {
    require_once __DIR__.'/../app/controllers/'.$controller.'.php';
}

// Chargement de Twig
if (is_file(__DIR__.'/../vendor/autoload.php')) {
    require_once __DIR__.'/../vendor/autoload.php';
}

// Gestion des URL
$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

$path = rtrim(substr(
    $uri,
    strlen(rawurldecode(BASE_URL))
), '/') ?: '/';

if ($path === '/index.php') {
    $path = '/';
}

$method = $_SERVER['REQUEST_METHOD'];

try { 
        // Affichage des images téléversées
    if (preg_match(
        '~^/uploads/([a-f0-9]{32}\.(jpg|png|webp))$~',
        $path,
        $matches
    )) {

        if ($method !== 'GET') {
            header('Allow: GET');
            http_response_code(405);
            exit;
        }

        $file = __DIR__ . '/../app/uploads/' . $matches[1];

        if (!is_file($file)) {
            http_response_code(404);
            exit('Image introuvable.');
        }

        $types = [
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp'
        ];

        header('Content-Type: ' . $types[$matches[2]]);
        header('X-Content-Type-Options: nosniff');

        readfile($file);
        exit;
    }

    // Routes des Sprints 1 et 2
    $routes = [

        // Publication des avis
        '/api/reviews' => [
            ['POST'], 'avis', 'create'
        ],

        // Comptes utilisateurs
        '/register' => [
            ['GET', 'POST'], 'account', 'register'
        ],

        '/login' => [
            ['GET', 'POST'], 'account', 'login'
        ],

        '/account' => [
            ['GET'], 'account', 'profile'
        ],

        '/account/edit' => [
            ['GET', 'POST'], 'account', 'edit'
        ],

        '/logout' => [
            ['POST'], 'account', 'logout'
        ],

        // API du Sprint 1
        '/api/cities' => [
            ['POST'], 'api', 'cities'
        ],

        '/api/account/password/validate' => [
            ['POST'], 'api', 'password'
        ],
        // Mes commandes
'/account/orders' => [
    ['GET'], 'commande', 'index'
],

        // Page d'accueil
        '/' => [
            ['GET'], 'cremerie', 'index'
        ],

        // Ajouter une cremerie
        '/shops/create' => [
            ['GET', 'POST'], 'cremerie', 'create'
        ],

        // Mes cremeries
        '/shops/owned' => [
            ['GET'], 'cremerie', 'owned'
        ],

        // Recherche, filtres et tri
        '/api/stores' => [
            ['GET'], 'cremerie', 'stores'
        ],

        // Page Mes favoris
        '/shops/favorites' => [
            ['GET'], 'favori', 'index'
        ],

        // Ajouter ou retirer un favori
        '/api/favorites' => [
            ['POST'], 'favori', 'update'
        ]
    ];

    $arguments = [];

    // Fiche detaillee
    if (preg_match('~^/shops/([1-9][0-9]*)$~', $path, $matches)) {

        $routes[$path] = [
            ['GET'], 'cremerie', 'show'
        ];

        $arguments = [(int)$matches[1]];
    }

    // Modifier une cremerie
    if (preg_match('~^/shops/([1-9][0-9]*)/edit$~', $path, $matches)) {

        $routes[$path] = [
            ['GET', 'POST'], 'cremerie', 'edit'
        ];

        $arguments = [(int)$matches[1]];
    }

    // Supprimer une cremerie
    if (preg_match('~^/shops/([1-9][0-9]*)/delete$~', $path, $matches)) {

        $routes[$path] = [
            ['POST'], 'cremerie', 'delete'
        ];

        $arguments = [(int)$matches[1]];
    }
    // Details d'une commande
if (preg_match(
    '~^/account/orders/([1-9][0-9]*)$~',
    $path,
    $matches
)) {

    $routes[$path] = [
        ['GET'], 'commande', 'show'
    ];

    $arguments = [(int)$matches[1]];
}

    // Verification de la route
    if (!isset($routes[$path])) {

        if (str_starts_with($path, '/api/')) {

            jsonResponse([
                'erreur' => 'Route API introuvable.'
            ], 404);

            return;
        }

        http_response_code(404);
        exit('Page introuvable.');
    }

    [$methods, $type, $action] = $routes[$path];

    // Verification de la methode HTTP
    if (!in_array($method, $methods, true)) {

        header('Allow: '.implode(', ', $methods));

        if (str_starts_with($path, '/api/')) {

            jsonResponse([
                'erreur' => 'Méthode non autorisée.'
            ], 405);

            return;
        }

        http_response_code(405);
        exit('Méthode non autorisée.');
    }

    // Connexion a MySQL
    $db = Database::connect();

    

    // Selection du controleur
    switch ($type) {

        case 'account':
            $controller = new AccountController($db);
            break;

        case 'api':
            $controller = new ApiController($db);
            break;

        case 'cremerie':
            $controller = new CremerieController($db);
            break;

        case 'favori':
            $controller = new FavoriController($db);
            break;

        case 'commande':
    $controller = new CommandeController($db);
    break;

    case 'avis':
    $controller = new AvisController($db);
    break;

        default:
            throw new RuntimeException('Contrôleur invalide.');
    }

    // Execution de la fonction
    $controller->$action(...$arguments);

} catch (DomainException $e) {

    if (str_starts_with($path, '/api/')) {

        jsonResponse([
            'erreur' => $e->getMessage()
        ], 400);

        return;
    }

    http_response_code(400);

    exit(e($e->getMessage()));

} catch (Throwable $e) {

    error_log($e->getMessage());

    if (str_starts_with($path, '/api/')) {

        jsonResponse([
            'erreur' => 'Erreur serveur.'
        ], 500);

        return;
    }

    http_response_code(500);

    exit('Erreur serveur. Vérifie la configuration et les journaux PHP.');
}