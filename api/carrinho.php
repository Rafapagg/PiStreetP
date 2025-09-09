<?php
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
            $stmt = $pdo->prepare("
                SELECT c.id, c.produto_id, c.quantidade, c.tamanho, p.nome, p.preco, p.imagem
                FROM carrinho c
                JOIN produtos p ON c.produto_id = p.id
                WHERE c.usuario_id = ?
            ");
            $stmt->execute([$userId]);
            $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // MUDANÇA AQUI: Percorre os itens para construir a URL completa da imagem.
            // Isso usa a variável $base_url do seu config.php.
            foreach ($cartItems as &$item) {
                if (!empty($item['imagem'])) {
                    $item['imagem'] = $base_url . '/' . $item['imagem'];
                }
            }

            echo json_encode(['success' => true, 'data' => $cartItems]);
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            $productId = $input['produto_id'] ?? 0;
            $quantity = $input['quantidade'] ?? 1;
            $size = $input['tamanho'] ?? null;

            $stmt = $pdo->prepare("
                INSERT INTO carrinho (usuario_id, produto_id, quantidade, tamanho)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE quantidade = quantidade + VALUES(quantidade)
            ");
            $stmt->execute([$userId, $productId, $quantity, $size]);
            echo json_encode(['success' => true, 'message' => 'Item adicionado ao carrinho.']);
            break;

        case 'PUT':
            $input = json_decode(file_get_contents('php://input'), true);
            $cartItemId = $input['cart_item_id'] ?? 0;
            $newQuantity = $input['quantidade'] ?? 1;

            if ($newQuantity > 0) {
                $stmt = $pdo->prepare("UPDATE carrinho SET quantidade = ? WHERE id = ? AND usuario_id = ?");
                $stmt->execute([$newQuantity, $cartItemId, $userId]);
            } else {
                $stmt = $pdo->prepare("DELETE FROM carrinho WHERE id = ? AND usuario_id = ?");
                $stmt->execute([$cartItemId, $userId]);
            }
            echo json_encode(['success' => true, 'message' => 'Carrinho atualizado.']);
            break;

        case 'DELETE':
            $cartItemId = $_GET['id'] ?? null;
            
            if ($cartItemId) {
                $stmt = $pdo->prepare("DELETE FROM carrinho WHERE id = ? AND usuario_id = ?");
                $stmt->execute([$cartItemId, $userId]);
                echo json_encode(['success' => true, 'message' => 'Item removido do carrinho.']);
            } else {
                $stmt = $pdo->prepare("DELETE FROM carrinho WHERE usuario_id = ?");
                $stmt->execute([$userId]);
                echo json_encode(['success' => true, 'message' => 'Carrinho limpo com sucesso.']);
            }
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
