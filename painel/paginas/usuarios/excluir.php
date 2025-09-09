<?php
require_once("../../../config.php");

$id = $_POST['id'] ?? '';

if ($id == '') {
    echo "ID não recebido!";
    exit();
}

// Exemplo simples de delete
try {
    $query = $pdo->prepare("DELETE FROM usuarios WHERE id = :id");
    $query->bindValue(":id", $id);
    $query->execute();
    echo "Excluído com Sucesso";
} catch (Exception $e) {
    echo "Erro ao excluir: " . $e->getMessage();
}
?>
