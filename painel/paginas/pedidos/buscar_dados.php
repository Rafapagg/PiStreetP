<?php
require_once("../../../config.php");

$id = $_POST['id'] ?? '';

if ($id == '') {
    echo json_encode(['error' => 'ID não fornecido']);
    exit();
}

try {
    // Busca dados do pedido
    $query_pedido = $pdo->prepare("SELECT p.*, u.nome as nome_usuario FROM pedidos p JOIN usuarios u ON p.usuario_id = u.id WHERE p.id = :id");
    $query_pedido->bindValue(":id", $id);
    $query_pedido->execute();
    $pedido = $query_pedido->fetch(PDO::FETCH_ASSOC);

    if(!$pedido) {
        echo json_encode(['error' => 'Pedido não encontrado']);
        exit();
    }
    
    // Busca itens do pedido
    $query_itens = $pdo->prepare("SELECT pi.*, pr.nome as nome_produto FROM pedido_itens pi JOIN produtos pr ON pi.produto_id = pr.id WHERE pi.pedido_id = :id ORDER BY pr.nome");
    $query_itens->bindValue(":id", $id);
    $query_itens->execute();
    $itens = $query_itens->fetchAll(PDO::FETCH_ASSOC);

    $response = [
        'pedido' => $pedido,
        'itens' => $itens
    ];

    echo json_encode($response);

} catch (Exception $e) {
    echo json_encode(['error' => 'Erro ao buscar dados: ' . $e->getMessage()]);
}

?>