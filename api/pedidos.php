<?php
// api/pedidos.php

header("Content-Type: application/json; charset=UTF-8");
require_once '../config.php';

$userId = $_SERVER['HTTP_X_USER_ID'] ?? null;

if (!$userId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido.']);
    exit;
}

// --- MUDANÇA 1: LER O ENDEREÇO ENVIADO PELO FLUTTER ---
// Pega os dados JSON enviados no corpo da requisição
$data = json_decode(file_get_contents('php://input'), true);
$endereco = $data['endereco_entrega'] ?? null;

if (empty($endereco)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Endereço de entrega não foi fornecido.']);
    exit;
}
// --- FIM DA MUDANÇA 1 ---


// Inicia uma transação para garantir a integridade dos dados
$pdo->beginTransaction();

try {
    // 1. Pega os itens do carrinho do usuário
    $stmt = $pdo->prepare("
        SELECT p.id as produto_id, p.preco, c.quantidade, c.tamanho, (p.preco * c.quantidade) as subtotal
        FROM carrinho c
        JOIN produtos p ON c.produto_id = p.id
        WHERE c.usuario_id = ?
    ");
    $stmt->execute([$userId]);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($cartItems)) {
        throw new Exception("O carrinho está vazio.");
    }

    // 2. Calcula o total
    $total = array_sum(array_column($cartItems, 'subtotal'));
    
    // O endereço agora vem da requisição, não do banco de dados de usuários.

    // 3. Insere o pedido na tabela 'pedidos'
    // --- MUDANÇA 2: USAR O ENDEREÇO CORRETO ---
    $stmtPedido = $pdo->prepare("INSERT INTO pedidos (usuario_id, total, endereco_entrega) VALUES (?, ?, ?)");
    $stmtPedido->execute([$userId, $total, $endereco]); // Agora usa o endereço recebido
    $pedidoId = $pdo->lastInsertId();
    // --- FIM DA MUDANÇA 2 ---

    // 4. Insere cada item do carrinho na tabela 'pedido_itens'
    $stmtItens = $pdo->prepare(
        "INSERT INTO pedido_itens (pedido_id, produto_id, quantidade, preco_unitario, subtotal, tamanho) VALUES (?, ?, ?, ?, ?, ?)"
    );
    foreach ($cartItems as $item) {
        $stmtItens->execute([$pedidoId, $item['produto_id'], $item['quantidade'], $item['preco'], $item['subtotal'], $item['tamanho']]);
    }

    // 5. Limpa o carrinho do usuário
    $stmtClearCart = $pdo->prepare("DELETE FROM carrinho WHERE usuario_id = ?");
    $stmtClearCart->execute([$userId]);

    // Confirma a transação
    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Pedido finalizado com sucesso!', 'pedido_id' => $pedidoId]);

} catch (Exception $e) {
    // Desfaz a transação em caso de erro
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Falha ao finalizar o pedido: ' . $e->getMessage()]);
}
?>
