<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/models/usuario.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class UsuarioController
{
    /**
     * Registrar usuário
     */
    public function create()
    {
        $data = json_decode(file_get_contents("php://input"), true);

        if (!$data || !isset($data['nome_usuario']) || !isset($data['email']) || !isset($data['senha'])) {
            return jsonResponse(400, null, "Dados incompletos.");
        }

        $db = (new Database())->connect();
        $usuario = new Usuario($db);

        $existe = $usuario->findByEmail($data['email']);
        if ($existe) {
            return jsonResponse(409, null, "Email já cadastrado.");
        }

        $usuario->nome_usuario = $data['nome_usuario'];
        $usuario->email = $data['email'];
        $usuario->senha = password_hash($data['senha'], PASSWORD_DEFAULT);
        $usuario->endereco = $data['endereco'] ?? null;
        $usuario->telefone = $data['telefone'] ?? null;
        $usuario->cpf = $data['cpf'] ?? null;

        if ($usuario->create()) {
            return jsonResponse(201, null, "Usuário criado com sucesso.");
        }

        return jsonResponse(500, null, "Erro ao criar usuário.");
    }

    /**
     * Login
     */
    public function login()
    {
        $data = json_decode(file_get_contents("php://input"), true);

        if (!$data || !isset($data['email']) || !isset($data['senha'])) {
            return jsonResponse(400, null, "Dados incompletos.");
        }

        $db = (new Database())->connect();
        $usuario = new Usuario($db);

        $userData = $usuario->findByEmail($data['email']);

        if (!$userData || !password_verify($data['senha'], $userData['senha'])) {
            return jsonResponse(401, null, "Email ou senha incorretos.");
        }

        $payload = [
            "id"    => $userData["id"],
            "email" => $userData["email"],
            "nome_usuario"  => $userData["nome_usuario"],
            "iat"   => time(),
            "exp"   => time() + (60 * 60 * 24 * 7) // 7 dias
        ];

        $token = $this->gerarJWT($payload);

        return jsonResponse(200, ["token" => $token], "Login realizado com sucesso.");
    }

    /**
     * Dados do usuário logado
     */
    public function me()
    {
        $user = AuthMiddleware::usuarioAutenticado();

        return jsonResponse(200, [
            "id"           => $user["id"],
            "nome_usuario" => $user["nome_usuario"],
            "email"        => $user["email"],
            "endereco"     => $user["endereco"],
            "telefone"     => $user["telefone"],
            "cpf"          => $user["cpf"]
        ], "Usuário autenticado.");
    }

    /**
     * Função interna para gerar JWT
     */
    private function gerarJWT(array $payload)
    {
        $secret = $_ENV["JWT_SECRET"] ?? "123";

        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode($payload);

        $base64Header = str_replace('=', '', strtr(base64_encode($header), '+/', '-_'));
        $base64Payload = str_replace('=', '', strtr(base64_encode($payload), '+/', '-_'));

        $signature = hash_hmac('sha256', "$base64Header.$base64Payload", $secret, true);
        $base64Signature = str_replace('=', '', strtr(base64_encode($signature), '+/', '-_'));

        return "$base64Header.$base64Payload.$base64Signature";
    }
}
