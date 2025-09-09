<?php
// api/meus-pedidos.php

header("Content-Type: application/json; charset=UTF-8");
require_once '../config.php';

$userId = $_SERVER['HTTP_X_USER_ID'] ?? null;

if (!$userId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido.']);
    exit;
}

try {
    // 1. Busca todos os pedidos do usuário
    $stmtPedidos = $pdo->prepare("
        SELECT id, total, status, endereco_entrega, DATE_FORMAT(data_pedido, '%d/%m/%Y às %H:%i') as data_formatada
        FROM pedidos
        WHERE usuario_id = ?
        ORDER BY data_pedido DESC
    ");
    $stmtPedidos->execute([$userId]);
    $pedidos = $stmtPedidos->fetchAll(PDO::FETCH_ASSOC);

    if (empty($pedidos)) {
        echo json_encode(['success' => true, 'data' => []]);
        exit;
    }

    // Prepara a query para buscar os itens de um pedido
    $stmtItens = $pdo->prepare("
        SELECT
            pi.quantidade,
            pi.preco_unitario,
            pi.subtotal,
            pi.tamanho,
            p.nome as produto_nome,
            p.imagem as produto_imagem
        FROM pedido_itens pi
        JOIN produtos p ON pi.produto_id = p.id
        WHERE pi.pedido_id = ?
    ");

    // 2. Para cada pedido, busca seus itens
    foreach ($pedidos as $key => $pedido) {
        $stmtItens->execute([$pedido['id']]);
        $itens = $stmtItens->fetchAll(PDO::FETCH_ASSOC);
        $pedidos[$key]['itens'] = $itens;
    }

    echo json_encode(['success' => true, 'data' => $pedidos]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Falha ao buscar pedidos: ' . $e->getMessage()]);
}
?>
