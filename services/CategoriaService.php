<?php
// services/CategoriaService.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

class CategoriaService
{
    private PDO $conn;

    public function __construct()
    {
        $db = new Database();
        $this->conn = $db->connect();
    }

    // LISTAR TODAS
    public function listAll(): array
    {
        $sql = "SELECT id_categoria, nome, descricao, imagem FROM categorias ORDER BY nome ASC";
        $stmt = $this->conn->query($sql);
        $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            "success" => true,
            "message" => "Categorias listadas com sucesso",
            "data" => $categorias
        ];
    }

    // PEGAR UMA
    public function get(int $id_categoria): array
    {
        $stmt = $this->conn->prepare("SELECT id_categoria, nome, descricao, imagem FROM categorias WHERE id_categoria = :id LIMIT 1");
        $stmt->execute([':id' => $id_categoria]);
        $categoria = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$categoria) {
            return [
                "success" => false,
                "message" => "Categoria não encontrada",
                "data" => null
            ];
        }

        return [
            "success" => true,
            "message" => "Categoria encontrada",
            "data" => $categoria
        ];
    }

    // CRIAR
    public function create(array $data): array
    {
        $sql = "INSERT INTO categorias (nome, descricao, imagem) VALUES (:nome, :descricao, :imagem)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':nome' => $data['nome'],
            ':descricao' => $data['descricao'] ?? null,
            ':imagem' => $data['imagem'] ?? null
        ]);

        $novaId = (int)$this->conn->lastInsertId();

        $nova = [
            'id_categoria' => $novaId,
            'nome' => $data['nome'],
            'descricao' => $data['descricao'] ?? null,
            'imagem' => $data['imagem'] ?? null
        ];

        return [
            "success" => true,
            "message" => "Categoria criada com sucesso",
            "data" => $nova
        ];
    }

    // ATUALIZAR
    public function update(int $id_categoria, array $data): array
    {
        $categoriaAtual = $this->get($id_categoria);

        if (!$categoriaAtual['success']) {
            return [
                "success" => false,
                "message" => "Categoria não encontrada",
                "data" => null
            ];
        }

        if (!isset($data['imagem'])) {
            $data['imagem'] = $categoriaAtual['data']['imagem'];
        }

        if (!isset($data['descricao'])) {
            $data['descricao'] = $categoriaAtual['data']['descricao'];
        }

        $sql = "UPDATE categorias SET nome = :nome, descricao = :descricao, imagem = :imagem WHERE id_categoria = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':nome' => $data['nome'],
            ':descricao' => $data['descricao'],
            ':imagem' => $data['imagem'],
            ':id' => $id_categoria
        ]);

        return [
            "success" => true,
            "message" => "Categoria atualizada com sucesso",
            "data" => [
                'id_categoria' => $id_categoria,
                'nome' => $data['nome'],
                'descricao' => $data['descricao'],
                'imagem' => $data['imagem']
            ]
        ];
    }

    // DELETAR
    public function delete(int $id_categoria): array
    {
        $categoria = $this->get($id_categoria);

        if (!$categoria['success']) {
            return [
                "success" => false,
                "message" => "Categoria não encontrada",
                "data" => null
            ];
        }

        $stmt = $this->conn->prepare("DELETE FROM categorias WHERE id_categoria = :id");
        $stmt->execute([':id' => $id_categoria]);

        return [
            "success" => true,
            "message" => "Categoria deletada com sucesso",
            "data" => null
        ];
    }
}
