<?php

require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;

class UsuarioService
{
    private PDO $db;
    private Usuario $usuarioModel;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->usuarioModel = new Usuario($db);
    }

    /**
     * Registrar novo usuário
     */
    public function register(array $data): array
    {
        // Validação
        $required = ["nome_usuario", "email", "senha"];

        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ["error" => "Campo obrigatório ausente: $field"];
            }
        }

        // Verifica se email já existe
        if ($this->usuarioModel->findByEmail($data["email"])) {
            return ["error" => "E-mail já cadastrado"];
        }

        // Criptografa a senha
        $senhaHash = password_hash($data["senha"], PASSWORD_BCRYPT);

        // Salva no banco
        $this->usuarioModel->nome_usuario = $data["nome_usuario"];
        $this->usuarioModel->email = $data["email"];
        $this->usuarioModel->senha = $senhaHash;
        $this->usuarioModel->endereco = $data["endereco"] ?? null;
        $this->usuarioModel->telefone = $data["telefone"] ?? null;
        $this->usuarioModel->cpf = $data["cpf"] ?? null;

        if (!$this->usuarioModel->create()) {
            return ["error" => "Erro ao criar usuário"];
        }

        return ["success" => true, "message" => "Usuário criado com sucesso"];
    }

    /**
     * Login
     */
    public function login(array $data): array
    {
        if (empty($data["email"]) || empty($data["senha"])) {
            return ["error" => "E-mail e senha são obrigatórios"];
        }

        $user = $this->usuarioModel->findByEmail($data["email"]);

        if (!$user) {
            return ["error" => "Usuário não encontrado"];
        }

        if (!password_verify($data["senha"], $user["senha"])) {
            return ["error" => "Senha incorreta"];
        }

        // Gera JWT
        $payload = [
            "id" => $user["id"],
            "email" => $user["email"],
            "exp" => time() + (60 * 60 * 24 * 7) // 7 dias
        ];

        $secret = $_ENV['JWT_SECRET'] ?? null;
        if (!$secret) {
            return ["error" => "JWT_SECRET não configurado no .env"];
        }

        $token = JWT::encode($payload, $secret, 'HS256');

        return [
            "success" => true,
            "token" => $token,
            "usuario" => [
                "id" => $user["id"],
                "nome_usuario" => $user["nome_usuario"],
                "email" => $user["email"]
            ]
        ];
    }

    /**
     * Buscar por ID
     */
    public function findById(int $id): ?array
    {
        return $this->usuarioModel->findById($id);
    }
}
