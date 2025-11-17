<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

use Routes\UserRoutes;
use Routes\CategoryRoutes;

// Permitir PUT/DELETE via POST<?php

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

// Carregar rotas como arrays
$userRoutes = require __DIR__ . '/../routes/UserRoutes.php';
$categoryRoutes = require __DIR__ . '/../routes/CategoryRoutes.php';

// Permitir PUT/DELETE via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_method'])) {
    $_SERVER['REQUEST_METHOD'] = strtoupper($_POST['_method']);
    unset($_POST['_method']);
}

// Rota atual
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = str_replace('/swaptech_api/public', '', $uri);

// Função simples para tratar rotas
function handleRoutes(array $routes, string $uri, string $method)
{
    foreach ($routes as $route) {
        if ($route['route'] === $uri && $route['method'] === $method) {
            [$controller, $action] = explode('@', $route['action']);
            require_once __DIR__ . '/../controllers/' . $controller . '.php';
            $ctrl = new $controller();
            $ctrl->$action();
            exit;
        }
    }
    return false;
}

// Chamar rotas
if (strpos($uri, '/usuarios') === 0) {
    if (!handleRoutes($userRoutes, $uri, $_SERVER['REQUEST_METHOD'])) {
        jsonResponse(false, 404, "Rota de usuários não encontrada.");
    }
} elseif (strpos($uri, '/categorias') === 0) {
    if (!handleRoutes($categoryRoutes, $uri, $_SERVER['REQUEST_METHOD'])) {
        jsonResponse(false, 404, "Rota de categorias não encontrada.");
    }
} else {
    jsonResponse(false, 404, "Endpoint não encontrado.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_method'])) {
    $_SERVER['REQUEST_METHOD'] = strtoupper($_POST['_method']);
    unset($_POST['_method']);
}

// Rota atual
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = str_replace('/swaptech_api/public', '', $uri);

try {
    if (strpos($uri, '/usuarios') === 0) {
        (new UserRoutes())->handle($uri);
    } elseif (strpos($uri, '/categorias') === 0) {
        (new CategoryRoutes())->handle($uri);
    } else {
        jsonResponse(false, 404, "Endpoint não encontrado.");
    }

} catch (Exception $e) {
    jsonResponse(false, 500, "Erro interno: " . $e->getMessage());
}
