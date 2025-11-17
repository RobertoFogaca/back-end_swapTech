<?php
require_once __DIR__ . '/../config/Database.php';

class ProdutoService {
    private $conn;

    public function __construct() {
        $this->conn = Database::getConnection();
    }

    // LISTAR TODOS
    public function listAll(): array {
        $stmt = $this->conn->prepare("SELECT * FROM produtos");
        $stmt->execute();
        $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            "success" => true,
            "message" => "Produtos listados com sucesso",
            "data" => $produtos
        ];
    }

    // PEGAR UM PRODUTO PELO ID
    public function get(int $id): array {
        $stmt = $this->conn->prepare("SELECT * FROM produtos WHERE id_produto = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $produto = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$produto) {
            return [
                "success" => false,
                "message" => "Produto não encontrado",
                "data" => null
            ];
        }

        return [
            "success" => true,
            "message" => "Produto encontrado",
            "data" => $produto
        ];
    }

    // CRIAR PRODUTO
    public function create(array $data): array {
        $sql = "INSERT INTO produtos (nome, descricao, preco, imagem, id_categoria) VALUES (:nome, :descricao, :preco, :imagem, :id_categoria)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':nome' => $data['nome'],
            ':descricao' => $data['descricao'] ?? null,
            ':preco' => $data['preco'],
            ':imagem' => $data['imagem'] ?? null,
            ':id_categoria' => $data['id_categoria'] ?? null
        ]);

        $novoId = (int)$this->conn->lastInsertId();

        return [
            "success" => true,
            "message" => "Produto criado com sucesso",
            "data" => [
                'id_produto' => $novoId,
                'nome' => $data['nome'],
                'descricao' => $data['descricao'] ?? null,
                'preco' => $data['preco'],
                'imagem' => $data['imagem'] ?? null,
                'id_categoria' => $data['id_categoria'] ?? null
            ]
        ];
    }

    // ATUALIZAR PRODUTO
    public function update(int $id, array $data): array {
        $stmt = $this->conn->prepare("SELECT * FROM produtos WHERE id_produto = :id");
        $stmt->execute([':id' => $id]);
        $produto = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$produto) {
            return [
                "success" => false,
                "message" => "Produto não encontrado",
                "data" => null
            ];
        }

        $sql = "UPDATE produtos SET nome=:nome, descricao=:descricao, preco=:preco, imagem=:imagem, id_categoria=:id_categoria WHERE id_produto=:id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':nome' => $data['nome'] ?? $produto['nome'],
            ':descricao' => $data['descricao'] ?? $produto['descricao'],
            ':preco' => $data['preco'] ?? $produto['preco'],
            ':imagem' => $data['imagem'] ?? $produto['imagem'],
            ':id_categoria' => $data['id_categoria'] ?? $produto['id_categoria'],
            ':id' => $id
        ]);

        return [
            "success" => true,
            "message" => "Produto atualizado com sucesso",
            "data" => $this->get($id)['data']
        ];
    }

    // DELETAR PRODUTO
    public function delete(int $id): array {
        $stmt = $this->conn->prepare("SELECT * FROM produtos WHERE id_produto = :id");
        $stmt->execute([':id' => $id]);
        $produto = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$produto) {
            return [
                "success" => false,
                "message" => "Produto não encontrado",
                "data" => null
            ];
        }

        $stmt = $this->conn->prepare("DELETE FROM produtos WHERE id_produto = :id");
        $stmt->execute([':id' => $id]);

        return [
            "success" => true,
            "message" => "Produto deletado com sucesso",
            "data" => null
        ];
    }
}
