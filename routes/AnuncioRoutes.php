<?php
// routes/AnuncioRoutes.php

require_once __DIR__ . '/../controllers/AnuncioController.php';

// Remova headers se já são definidos no public/index.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

$controller = new AnuncioController();
$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = rtrim($uri, '/');

// Remover prefixo se tiver
$uri = str_replace('/swaptech_api/public', '', $uri);
$uri = str_replace('/swaptech_api', '', $uri);

// rotas básicas
if ($method === 'GET' && preg_match('#^/anuncios/?$#', $uri)) {
    $controller->index();
    exit;
}

if ($method === 'GET' && preg_match('#^/anuncios/(\d+)$#', $uri, $m)) {
    $controller->show((int)$m[1]);
    exit;
}

if ($method === 'POST' && preg_match('#^/anuncios/?$#', $uri)) {
    $controller->create();
    exit;
}

if (($method === 'PUT' || $method === 'POST') && preg_match('#^/anuncios/(\d+)$#', $uri, $m)) {
    // caso uses _method=PUT via form-data, public/index.php deve ajustar
    $controller->update((int)$m[1]);
    exit;
}

if ($method === 'POST' && preg_match('#^/anuncios/(\d+)/vender$#', $uri, $m)) {
    $controller->vender((int)$m[1]);
    exit;
}

if ($method === 'DELETE' && preg_match('#^/anuncios/(\d+)$#', $uri, $m)) {
    $controller->delete((int)$m[1]);
    exit;
}

// rota nao encontrada
http_response_code(404);
echo json_encode(["success"=>false,"message"=>"Rota não encontrada"]);
