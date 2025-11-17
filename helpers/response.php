<?php

/**
 * Envia uma resposta JSON padronizada
 *
 * @param int $status Código HTTP (200, 400, 401, 404, etc.)
 * @param mixed $data Dados de retorno (array, objeto, bool, etc.)
 * @param string|null $message Mensagem opcional
 */
function jsonResponse(int $status, $data = null, string $message = null): void
{
    http_response_code($status);
    header("Content-Type: application/json; charset=utf-8");

    echo json_encode([
        "status" => $status,
        "message" => $message,
        "data" => $data
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    exit;
}

/**
 * Atalho para erro
 */
function errorResponse(int $status, string $message): void
{
    jsonResponse($status, null, $message);
}

/**
 * Atalho para sucesso
 */
function successResponse($data = null, string $message = "OK", int $status = 200): void
{
    jsonResponse($status, $data, $message);
}
