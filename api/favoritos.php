<?php
// api/favoritos.php

header("Content-Type: application/json; charset=UTF-8");
require_once '../config.php';

$userId = $_SERVER['HTTP_X_USER_ID'] ?? null;

if (!$userId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            // MUDANÇA 1: Busca a coluna 'imagem' original, sem o alias.
            $stmt = $pdo->prepare("
                SELECT p.id, p.nome, p.descricao, p.preco, p.imagem, p.estoque, p.tamanhos
                FROM favoritos f
                JOIN produtos p ON f.produto_id = p.id
                WHERE f.usuario_id = ?
            ");
            $stmt->execute([$userId]);
            $favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // MUDANÇA 2: Percorre os itens para construir a URL completa da imagem.
            foreach ($favorites as &$fav) {
                if (!empty($fav['imagem'])) {
                    $fav['imageUrl'] = $base_url . '/' . $fav['imagem'];
                } else {
                    $fav['imageUrl'] = ''; // Deixa vazio se não houver imagem
                }
                unset($fav['imagem']); // Remove o campo 'imagem' antigo
            }

            echo json_encode(['success' => true, 'data' => $favorites]);
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            $productId = $input['produto_id'] ?? null;

            if (!$productId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'ID do produto é obrigatório.']);
                exit;
            }

            $stmt = $pdo->prepare("INSERT IGNORE INTO favoritos (usuario_id, produto_id) VALUES (?, ?)");
            $stmt->execute([$userId, $productId]);
            echo json_encode(['success' => true, 'message' => 'Produto adicionado aos favoritos.']);
            break;

        case 'DELETE':
            $productId = $_GET['produto_id'] ?? null;
            
            if (!$productId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'ID do produto é obrigatório.']);
                exit;
            }

            $stmt = $pdo->prepare("DELETE FROM favoritos WHERE usuario_id = ? AND produto_id = ?");
            $stmt->execute([$userId, $productId]);
            echo json_encode(['success' => true, 'message' => 'Produto removido dos favoritos.']);
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não suportado.']);
            break;
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de banco de dados: ' . $e->getMessage()]);
}
?>
