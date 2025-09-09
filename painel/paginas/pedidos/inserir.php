<?php
require_once("../../../config.php");

$id = $_POST['id'] ?? '';
$usuario_id = $_POST['usuario_id'] ?? 0;
$status = $_POST['status'] ?? 'pendente';
$endereco_entrega = $_POST['endereco_entrega'] ?? '';
$itens_pedido = $_POST['produtos'] ?? [];

if ($usuario_id == 0 || $endereco_entrega == '' || empty($itens_pedido)) {
    echo "Preencha todos os campos obrigatórios e adicione ao menos um item!";
    exit();
}

$pdo->beginTransaction();

try {
    // Calcula o total do pedido
    $total = 0;
    foreach ($itens_pedido as $item) {
        if (!isset($item['preco']) || !isset($item['quantidade'])) continue;
        $total += (float) $item['preco'] * (int) $item['quantidade'];
    }

    if ($id == "") {
        // INSERIR NOVO PEDIDO
        $query = $pdo->prepare("INSERT INTO pedidos (usuario_id, total, status, endereco_entrega) VALUES (:usuario_id, :total, :status, :endereco_entrega)");
    } else {
        // ATUALIZAR PEDIDO EXISTENTE
        $query = $pdo->prepare("UPDATE pedidos SET usuario_id = :usuario_id, total = :total, status = :status, endereco_entrega = :endereco_entrega WHERE id = :id");
        $query->bindValue(":id", $id);
    }

    $query->bindValue(":usuario_id", $usuario_id);
    $query->bindValue(":total", $total);
    $query->bindValue(":status", $status);
    $query->bindValue(":endereco_entrega", $endereco_entrega);
    $query->execute();

    $pedido_id = ($id == "") ? $pdo->lastInsertId() : $id;

    // Limpa itens antigos ao editar
    if ($id != "") {
        $query_delete = $pdo->prepare("DELETE FROM pedido_itens WHERE pedido_id = :pedido_id");
        $query_delete->bindValue(":pedido_id", $pedido_id);
        $query_delete->execute();
    }

    // MODIFICADO: Prepara a query para inserir também o tamanho
    $query_item = $pdo->prepare(
        "INSERT INTO pedido_itens (pedido_id, produto_id, quantidade, preco_unitario, subtotal, tamanho) 
         VALUES (:pedido_id, :produto_id, :quantidade, :preco_unitario, :subtotal, :tamanho)"
    );

    foreach ($itens_pedido as $item) {
        if (!isset($item['produto_id']) || empty($item['produto_id']) || !isset($item['tamanho']) || empty($item['tamanho'])) continue;

        $produto_id = $item['produto_id'];
        $quantidade = (int) $item['quantidade'];
        $preco_unitario = (float) $item['preco'];
        $tamanho = $item['tamanho']; // Captura o tamanho
        $subtotal = $quantidade * $preco_unitario;

        $query_item->bindValue(":pedido_id", $pedido_id);
        $query_item->bindValue(":produto_id", $produto_id);
        $query_item->bindValue(":quantidade", $quantidade);
        $query_item->bindValue(":preco_unitario", $preco_unitario);
        $query_item->bindValue(":subtotal", $subtotal);
        $query_item->bindValue(":tamanho", $tamanho); // Adiciona o tamanho ao binding
        $query_item->execute();
    }

    $pdo->commit();
    echo "Salvo com Sucesso";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "Erro ao salvar: " . $e->getMessage();
}
?>