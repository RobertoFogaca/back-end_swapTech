<?php

class Usuario
{
    private PDO $conn;
    private string $table = "usuarios";

    public $id;
    public $nome_usuario;
    public $email;
    public $senha;
    public $endereco;
    public $telefone;
    public $cpf;

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    /**
     * Criar usuário
     */
    public function create(): bool
    {
        $sql = "INSERT INTO {$this->table} 
                (nome_usuario, email, senha, endereco, telefone, cpf)
                VALUES (:nome_usuario, :email, :senha, :endereco, :telefone, :cpf)";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ":nome_usuario" => $this->nome_usuario,
            ":email"        => $this->email,
            ":senha"        => $this->senha,
            ":endereco"     => $this->endereco,
            ":telefone"     => $this->telefone,
            ":cpf"          => $this->cpf
        ]);
    }

    /**
     * Lista todos os usuários
     */
    public function read(): PDOStatement
    {
        $sql = "SELECT id, nome_usuario, email, endereco, telefone, cpf 
                FROM {$this->table} ORDER BY id DESC";

        return $this->conn->query($sql);
    }

    /**
     * Buscar por ID
     */
    public function findById(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([":id" => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Buscar por email (login)
     */
    public function findByEmail(string $email): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE email = :email LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([":email" => $email]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Atualizar usuário
     */
    public function update(): bool
    {
        $sql = "UPDATE {$this->table}
                SET nome_usuario = :nome_usuario,
                    email = :email,
                    endereco = :endereco,
                    telefone = :telefone,
                    cpf = :cpf
                WHERE id = :id";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ":nome_usuario" => $this->nome_usuario,
            ":email"        => $this->email,
            ":endereco"     => $this->endereco,
            ":telefone"     => $this->telefone,
            ":cpf"          => $this->cpf,
            ":id"           => $this->id
        ]);
    }

    /**
     * Deletar usuário
     */
    public function delete(): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";

        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([":id" => $this->id]);
    }
}
