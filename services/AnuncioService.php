<?php
// services/AnuncioService.php
require_once __DIR__ . '/../config/database.php';

class AnuncioService
{
    private PDO $db;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->connect();
    }

    /**
     * Listar anúncios (opcional filter: estado)
     */
    public function listAll(?string $estado = null): array
    {
        $sql = "SELECT a.*, p.nome_produto, p.quantidade, c.nome AS categoria_nome
                FROM anuncios a
                JOIN produtos p ON p.id_produto = a.id_produto
                JOIN categorias c ON c.id_categoria = a.id_categoria";

        if ($estado) {
            $sql .= " WHERE a.estado = :estado";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':estado' => $estado]);
        } else {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
        }

        $rows = $stmt->fetchAll();
        return ["success"=>true, "message"=>"Anúncios listados", "data"=>$rows];
    }

    /**
     * Pegar anúncio pelo id
     */
    public function get(int $id): array
    {
        $stmt = $this->db->prepare(
            "SELECT a.*, p.nome_produto, p.descricao as produto_descricao, p.quantidade, c.nome AS categoria_nome
             FROM anuncios a
             JOIN produtos p ON p.id_produto = a.id_produto
             JOIN categorias c ON c.id_categoria = a.id_categoria
             WHERE a.id_anuncio = :id LIMIT 1"
        );
        $stmt->execute([':id'=>$id]);
        $row = $stmt->fetch();

        if (!$row) return ["success"=>false,"message"=>"Anúncio não encontrado","data"=>null];
        return ["success"=>true,"message"=>"Anúncio encontrado","data"=>$row];
    }

    /**
     * Criar produto + anúncio (transaction)
     * $data esperado: nome_produto, produto_descricao (opcional), quantidade (opcional),
     * titulo, descricao (do anuncio), preco, id_categoria, imagem (caminho relativo)
     * $userId = id do usuário logado (vendedor)
     */
    public function createWithProduct(array $data, int $userId): array
    {
        try {
            $this->db->beginTransaction();

            // Inserir produto
            $stmt = $this->db->prepare(
                "INSERT INTO produtos (nome_produto, descricao, quantidade, id_vendedor)
                 VALUES (:nome_produto, :descricao, :quantidade, :id_vendedor)"
            );

            $stmt->execute([
                ':nome_produto' => $data['nome_produto'],
                ':descricao' => $data['produto_descricao'] ?? null,
                ':quantidade' => isset($data['quantidade']) ? (int)$data['quantidade'] : 1,
                ':id_vendedor' => $userId
            ]);

            $produtoId = (int)$this->db->lastInsertId();

            // Inserir anúncio
            $stmt = $this->db->prepare(
                "INSERT INTO anuncios (titulo, descricao, preco, estado, id_usuario, id_categoria, id_produto, ultima_atividade)
                 VALUES (:titulo, :descricao, :preco, 'ativo', :id_usuario, :id_categoria, :id_produto, NOW())"
            );

            $stmt->execute([
                ':titulo' => $data['titulo'],
                ':descricao' => $data['descricao'] ?? null,
                ':preco' => $data['preco'],
                ':id_usuario' => $userId,
                ':id_categoria' => $data['id_categoria'],
                ':id_produto' => $produtoId
            ]);

            $anuncioId = (int)$this->db->lastInsertId();

            $this->db->commit();

            // Retornar o anúncio completo
            return $this->get($anuncioId);

        } catch (Exception $e) {
            $this->db->rollBack();
            return ["success"=>false, "message"=>"Erro ao criar anúncio: ".$e->getMessage(), "data"=>null];
        }
    }

    /**
     * Atualizar anuncio (só campos permitidos)
     * $userId usado para checar dono
     */
    public function update(int $anuncioId, array $data, int $userId): array
    {
        // verificar existencia e dono
        $an = $this->get($anuncioId);
        if (!$an['success']) return $an;

        if ((int)$an['data']['id_usuario'] !== $userId) {
            return ["success"=>false, "message"=>"Você não tem permissão para editar este anúncio","data"=>null];
        }

        try {
            $this->db->beginTransaction();

            // Atualiza produto se necessário (nome/descricao/quantidade)
            $produtoId = (int)$an['data']['id_produto'];

            if (isset($data['nome_produto']) || isset($data['produto_descricao']) || isset($data['quantidade'])) {
                $stmt = $this->db->prepare(
                    "UPDATE produtos SET nome_produto = :nome_produto, descricao = :descricao, quantidade = :quantidade
                     WHERE id_produto = :id_produto"
                );

                $stmt->execute([
                    ':nome_produto' => $data['nome_produto'] ?? $an['data']['nome_produto'],
                    ':descricao' => $data['produto_descricao'] ?? $an['data']['produto_descricao'] ?? null,
                    ':quantidade' => isset($data['quantidade']) ? (int)$data['quantidade'] : $an['data']['quantidade'],
                    ':id_produto' => $produtoId
                ]);
            }

            // Atualiza anuncio
            $fields = [];
            $params = [':id_anuncio' => $anuncioId];

            if (isset($data['titulo'])) { $fields[] = "titulo = :titulo"; $params[':titulo'] = $data['titulo']; }
            if (isset($data['descricao'])) { $fields[] = "descricao = :descricao"; $params[':descricao'] = $data['descricao']; }
            if (isset($data['preco'])) { $fields[] = "preco = :preco"; $params[':preco'] = $data['preco']; }
            if (isset($data['id_categoria'])) { $fields[] = "id_categoria = :id_categoria"; $params[':id_categoria'] = $data['id_categoria']; }
            if (isset($data['estado'])) { $fields[] = "estado = :estado"; $params[':estado'] = $data['estado']; }

            if (!empty($fields)) {
                $sql = "UPDATE anuncios SET " . implode(', ', $fields) . ", ultima_atividade = NOW() WHERE id_anuncio = :id_anuncio";
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
            }

            $this->db->commit();
            return $this->get($anuncioId);

        } catch (Exception $e) {
            $this->db->rollBack();
            return ["success"=>false, "message"=>"Erro ao atualizar: ".$e->getMessage(), "data"=>null];
        }
    }

    /**
     * Marcar como vendido (só dono)
     */
    public function markAsSold(int $anuncioId, int $userId): array
    {
        $an = $this->get($anuncioId);
        if (!$an['success']) return $an;

        if ((int)$an['data']['id_usuario'] !== $userId) {
            return ["success"=>false, "message"=>"Não autorizado", "data"=>null];
        }

        try {
            $this->db->beginTransaction();

            // diminuir estoque
            $produtoId = (int)$an['data']['id_produto'];
            $stmt = $this->db->prepare("UPDATE produtos SET quantidade = quantidade - 1 WHERE id_produto = :pid");
            $stmt->execute([':pid'=>$produtoId]);

            // marcar anuncio como vendido
            $stmt = $this->db->prepare("UPDATE anuncios SET estado = 'vendido', ultima_atividade = NOW() WHERE id_anuncio = :id");
            $stmt->execute([':id'=>$anuncioId]);

            // Se estoque chegou a 0, atualiza (você pode decidir se expira)
            $stmt = $this->db->prepare("SELECT quantidade FROM produtos WHERE id_produto = :pid");
            $stmt->execute([':pid'=>$produtoId]);
            $q = (int)$stmt->fetchColumn();

            if ($q <= 0) {
                // opcional: setar anúncios vinculados como expirado
                $stmt = $this->db->prepare("UPDATE anuncios SET estado = 'expirado' WHERE id_produto = :pid AND estado = 'ativo'");
                $stmt->execute([':pid'=>$produtoId]);
            }

            $this->db->commit();
            return ["success"=>true,"message"=>"Anúncio marcado como vendido","data"=>null];

        } catch (Exception $e) {
            $this->db->rollBack();
            return ["success"=>false,"message"=>"Erro ao marcar vendido: ".$e->getMessage(),"data"=>null];
        }
    }

    /**
     * Deletar anuncio (só dono). Aqui deletamos o anuncio e opcionalmente o produto.
     */
    public function delete(int $anuncioId, int $userId): array
    {
        $an = $this->get($anuncioId);
        if (!$an['success']) return $an;

        if ((int)$an['data']['id_usuario'] !== $userId) {
            return ["success"=>false, "message"=>"Não autorizado", "data"=>null];
        }

        try {
            $this->db->beginTransaction();

            $produtoId = (int)$an['data']['id_produto'];

            // Deleta o anuncio
            $stmt = $this->db->prepare("DELETE FROM anuncios WHERE id_anuncio = :id");
            $stmt->execute([':id'=>$anuncioId]);

            // Opcional: deletar produto se quiser — aqui deixamos o produto, mas você pode remover
            // $stmt = $this->db->prepare("DELETE FROM produtos WHERE id_produto = :pid");
            // $stmt->execute([':pid'=>$produtoId]);

            $this->db->commit();
            return ["success"=>true,"message"=>"Anúncio deletado com sucesso","data"=>null];

        } catch (Exception $e) {
            $this->db->rollBack();
            return ["success"=>false,"message"=>"Erro ao deletar: ".$e->getMessage(),"data"=>null];
        }
    }

    /**
     * Atualiza ultima_atividade (ao receber nova mensagem)
     */
    public function touchActivity(int $anuncioId): void
    {
        $stmt = $this->db->prepare("UPDATE anuncios SET ultima_atividade = NOW() WHERE id_anuncio = :id");
        $stmt->execute([':id'=>$anuncioId]);
    }
}
