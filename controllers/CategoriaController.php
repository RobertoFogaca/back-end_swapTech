<?php

require_once __DIR__ . '/../services/CategoriaService.php';
require_once __DIR__ . '/../helpers/response.php';

class CategoriaController
{
    private CategoriaService $service;

    public function __construct()
    {
        $this->service = new CategoriaService();
    }

    // GET /categorias
    public function index()
    {
        $result = $this->service->listAll();
        return jsonResponse(200, $result["data"], "Categorias listadas com sucesso");
    }

    // GET /categorias/{id}
    public function show($id)
    {
        $result = $this->service->get((int)$id);

        if (!$result["success"]) {
            return jsonResponse(404, null, $result["message"]);
        }

        return jsonResponse(200, $result["data"], "Categoria encontrada");
    }

    // POST /categorias
    public function create()
    {
        $data = $_POST;

        // tratar upload de imagem
        if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../public/uploads/categorias/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $fileName = basename($_FILES['imagem']['name']);
            $filePath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['imagem']['tmp_name'], $filePath)) {
                $data['imagem'] = 'uploads/categorias/' . $fileName;
            } else {
                return jsonResponse(500, null, "Erro ao fazer upload da imagem");
            }
        }

        $result = $this->service->create($data);

        return jsonResponse($result["success"] ? 201 : 400, $result["data"], $result["message"]);
    }

    // PUT /categorias/{id}
    public function update($id)
    {
        $data = $_POST;

        // tratar upload de imagem
        if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../public/uploads/categorias/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $fileName = basename($_FILES['imagem']['name']);
            $filePath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['imagem']['tmp_name'], $filePath)) {
                $data['imagem'] = 'uploads/categorias/' . $fileName;
            }
        }

        $result = $this->service->update((int)$id, $data);

        if (!$result["success"]) {
            return jsonResponse(404, null, $result["message"]);
        }

        return jsonResponse(200, $result["data"], "Categoria atualizada com sucesso");
    }

    // DELETE /categorias/{id}
    public function delete($id)
    {
        $result = $this->service->delete((int)$id);

        if (!$result["success"]) {
            return jsonResponse(404, null, $result["message"]);
        }

        return jsonResponse(204, null, "Categoria deletada com sucesso");
    }
}
