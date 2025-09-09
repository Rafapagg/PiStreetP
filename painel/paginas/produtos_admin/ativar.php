<?php
require_once("../../../config.php");

$id = $_POST['id'] ?? '';
$acao = $_POST['acao'] ?? '';

if ($id == '' || $acao == '') {
    echo "Dados não recebidos!";
    exit();
}

try {
    $acao_bool = ($acao == 1) ? true : false;
    
    $query = $pdo->prepare("UPDATE produtos SET ativo = :ativo WHERE id = :id");
    $query->bindValue(":id", $id);
    $query->bindValue(":ativo", $acao_bool, PDO::PARAM_BOOL);
    $query->execute();
    
    if($acao == 1){
        echo "Ativado com Sucesso";
    } else {
        echo "Desativado com Sucesso";
    }
} catch (Exception $e) {
    echo "Erro ao atualizar: " . $e->getMessage();
}
?>