<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/models/usuario.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../src/services/JwtService.php';

class AuthMiddleware
{
    public static function usuarioAutenticado()
    {
        $headers = getallheaders();

        if (!isset($headers["Authorization"])) {
            errorResponse(401, "Token não enviado.");
        }

        $token = explode(" ", $headers["Authorization"])[1] ?? null;

        if (!$token) {
            errorResponse(401, "Token inválido.");
        }

        // -----------------------
        // Usa o JwtService correto
        // -----------------------
        $jwt = new \Services\JwtService();
        $payload = $jwt->validarToken($token);

        if (!$payload) {
            errorResponse(401, "Token inválido ou expirado.");
        }

        // -----------------------
        // Campo correto (user_id)
        // -----------------------
        $userId = $payload['user_id'] ?? $payload['id'] ?? null;

        if (!$userId) {
            errorResponse(401, "Token inválido.");
        }

        $db = (new Database())->connect();
        $usuarioModel = new Usuario($db);

        $usuario = $usuarioModel->findById($userId);

        if (!$usuario) {
            errorResponse(401, "Usuário não encontrado.");
        }

        return $usuario;
    }
}
