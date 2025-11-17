<?php
// controllers/AnuncioController.php
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../services/AnuncioService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

use Middleware\AuthMiddleware;

class AnuncioController
{
    private AnuncioService $service;

    public function __construct()
    {
        $this->service = new AnuncioService();
    }

    // GET /anuncios  -> lista todos (query ?estado=ativo)
    public function index()
    {
        $estado = $_GET['estado'] ?? null;
        $result = $this->service->listAll($estado);
        return jsonResponse(200, $result['data'], $result['message']);
    }

    // GET /anuncios/{id}
    public function show($id)
    {
        $result = $this->service->get((int)$id);
        return $result['success']
            ? jsonResponse(200, $result['data'], $result['message'])
            : jsonResponse(404, null, $result['message']);
    }

    // POST /anuncios  (form-data com imagem) -> cria produto + anuncio (só logado)
    public function create()
    {
        $auth = new AuthMiddleware();
        $payload = $auth->proteger();
        $userId = (int)($payload->data->user_id ?? $payload->user_id ?? null);
        if (!$userId) return jsonResponse(401, null, "Usuário não autenticado");

        // Dados do form
        $nome_produto = $_POST['nome_produto'] ?? null;
        $produto_descricao = $_POST['produto_descricao'] ?? null;
        $quantidade = isset($_POST['quantidade']) ? (int)$_POST['quantidade'] : 1;

        $titulo = $_POST['titulo'] ?? null;
        $descricao = $_POST['descricao'] ?? null;
        $preco = $_POST['preco'] ?? null;
        $id_categoria = $_POST['id_categoria'] ?? null;

        if (!$nome_produto || !$titulo || !$preco || !$id_categoria) {
            return jsonResponse(400, null, "Campos obrigatórios ausentes");
        }

        // upload imagem (opcional)
        $imagemPath = null;
        if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
            $targetDir = __DIR__ . '/../public/uploads/produtos/';
            if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);

            $ext = pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION);
            $filename = bin2hex(random_bytes(12)) . '.' . $ext;
            $targetFile = $targetDir . $filename;

            if (!move_uploaded_file($_FILES['imagem']['tmp_name'], $targetFile)) {
                return jsonResponse(500, null, "Falha no upload da imagem");
            }

            $imagemPath = 'uploads/produtos/' . $filename;
        }

        $data = [
            'nome_produto' => $nome_produto,
            'produto_descricao' => $produto_descricao,
            'quantidade' => $quantidade,
            'titulo' => $titulo,
            'descricao' => $descricao,
            'preco' => $preco,
            'id_categoria' => (int)$id_categoria,
            'imagem' => $imagemPath
        ];

        $result = $this->service->createWithProduct($data, $userId);
        if (!$result['success']) return jsonResponse(500, null, $result['message']);
        return jsonResponse(201, $result['data'], $result['message']);
    }

    // PUT /anuncios/{id} (form-data possível)
    public function update($id)
    {
        $auth = new AuthMiddleware();
        $payload = $auth->proteger();
        $userId = (int)($payload->data->user_id ?? $payload->user_id ?? null);
        if (!$userId) return jsonResponse(401, null, "Usuário não autenticado");

        // aceitar dados via form-data (quando for imagem) ou raw JSON
        $data = [];

        // if JSON body
        $raw = file_get_contents("php://input");
        $json = json_decode($raw, true);
        if ($json) $data = $json;

        // override with $_POST (form-data)
        foreach ($_POST as $k => $v) $data[$k] = $v;

        // imagem upload (opcional)
        if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
            $targetDir = __DIR__ . '/../public/uploads/produtos/';
            if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);

            $ext = pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION);
            $filename = bin2hex(random_bytes(12)) . '.' . $ext;
            $targetFile = $targetDir . $filename;

            if (!move_uploaded_file($_FILES['imagem']['tmp_name'], $targetFile)) {
                return jsonResponse(500, null, "Falha no upload da imagem");
            }

            $data['imagem'] = 'uploads/produtos/' . $filename;
        }

        $result = $this->service->update((int)$id, $data, $userId);
        return $result['success'] ? jsonResponse(200, $result['data'], $result['message']) : jsonResponse(403, null, $result['message']);
    }

    // POST /anuncios/{id}/vender  -> marca como vendido (só dono)
    public function vender($id)
    {
        $auth = new AuthMiddleware();
        $payload = $auth->proteger();
        $userId = (int)($payload->data->user_id ?? $payload->user_id ?? null);
        if (!$userId) return jsonResponse(401, null, "Usuário não autenticado");

        $result = $this->service->markAsSold((int)$id, $userId);
        return $result['success'] ? jsonResponse(200, null, $result['message']) : jsonResponse(400, null, $result['message']);
    }

    // DELETE /anuncios/{id}
    public function delete($id)
    {
        $auth = new AuthMiddleware();
        $payload = $auth->proteger();
        $userId = (int)($payload->data->user_id ?? $payload->user_id ?? null);
        if (!$userId) return jsonResponse(401, null, "Usuário não autenticado");

        $result = $this->service->delete((int)$id, $userId);
        return $result['success'] ? jsonResponse(200, null, $result['message']) : jsonResponse(403, null, $result['message']);
    }
}
