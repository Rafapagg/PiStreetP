<?php
require_once("../../../config.php");

$id = $_POST['id'] ?? '';

if ($id == '') {
    echo "ID não recebido!";
    exit();
}

$pdo->beginTransaction();

try {
    // Primeiro, exclui os itens do pedido
    $query_itens = $pdo->prepare("DELETE FROM pedido_itens WHERE pedido_id = :id");
    $query_itens->bindValue(":id", $id);
    $query_itens->execute();

    // Depois, exclui o pedido
    $query_pedido = $pdo->prepare("DELETE FROM pedidos WHERE id = :id");
    $query_pedido->bindValue(":id", $id);
    $query_pedido->execute();
    
    $pdo->commit();
    echo "Excluído com Sucesso";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "Erro ao excluir: " . $e->getMessage();
}
?>