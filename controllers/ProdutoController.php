<?php

require_once __DIR__ . '/../services/ProdutoService.php';
require_once __DIR__ . '/../helpers/response.php';

class ProdutoController {
    private ProdutoService $service;

    public function __construct() {
        $this->service = new ProdutoService();
    }

    // GET /produtos
    public function index() {
        $result = $this->service->listAll();
        return jsonResponse(200, $result['data'], $result['message']);
    }

    // GET /produtos/{id}
    public function show($id) {
        $result = $this->service->get((int)$id);
        if (!$result['success']) {
            return jsonResponse(404, null, $result['message']);
        }
        return jsonResponse(200, $result['data'], $result['message']);
    }

    // POST /produtos
    public function create() {
        $data = $_POST;
        $data['imagem'] = $_FILES['imagem']['name'] ?? null;

        $result = $this->service->create($data);
        if (!$result['success']) {
            return jsonResponse(400, null, $result['message']);
        }
        return jsonResponse(201, $result['data'], $result['message']);
    }

    // PUT /produtos/{id}
    public function update($id) {
        $data = $_POST;
        $data['imagem'] = $_FILES['imagem']['name'] ?? null;

        $result = $this->service->update((int)$id, $data);
        if (!$result['success']) {
            return jsonResponse(404, null, $result['message']);
        }
        return jsonResponse(200, $result['data'], $result['message']);
    }

    // DELETE /produtos/{id}
    public function delete($id) {
        $result = $this->service->delete((int)$id);
        if (!$result['success']) {
            return jsonResponse(404, null, $result['message']);
        }
        return jsonResponse(204, null, $result['message']);
    }
}
