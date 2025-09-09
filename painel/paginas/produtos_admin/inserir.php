<?php
require_once("../../../config.php");

$nome = $_POST['nome'] ?? '';
$preco = $_POST['preco'] ?? '';
$categoria_id = $_POST['categoria_id'] ?? '';
$tipo_id = $_POST['tipo_id'] ?? '';
$descricao = $_POST['descricao'] ?? '';
$imagem = $_POST['imagem'] ?? '';
$estoque = $_POST['estoque'] ?? '';
$id = $_POST['id'] ?? '';

// Validações básicas
if(empty($nome) || empty($preco) || empty($categoria_id) || empty($tipo_id)){
    echo "Preencha todos os campos obrigatórios!";
    exit();
}

// Validar se o preço é um número válido
if(!is_numeric($preco) || $preco < 0){
    echo "Preço deve ser um número válido!";
    exit();
}

// Validar se o estoque é um número válido
if(!is_numeric($estoque) || $estoque < 0){
    echo "Estoque deve ser um número válido!";
    exit();
}

// Validar se categoria existe
try {
    $query_cat = $pdo->prepare("SELECT id FROM categorias WHERE id = :categoria_id AND ativo = true");
    $query_cat->bindValue(":categoria_id", $categoria_id);
    $query_cat->execute();
    
    if($query_cat->rowCount() == 0){
        echo "Categoria selecionada não existe!";
        exit();
    }
} catch (Exception $e) {
    echo "Erro ao validar categoria: " . $e->getMessage();
    exit();
}

// Validar se tipo existe
try {
    $query_tipo = $pdo->prepare("SELECT id FROM tipos_produto WHERE id = :tipo_id AND ativo = true");
    $query_tipo->bindValue(":tipo_id", $tipo_id);
    $query_tipo->execute();
    
    if($query_tipo->rowCount() == 0){
        echo "Tipo selecionado não existe!";
        exit();
    }
} catch (Exception $e) {
    echo "Erro ao validar tipo: " . $e->getMessage();
    exit();
}

try {
    if ($id == "") {
        // Inserir novo produto
        $query = $pdo->prepare("INSERT INTO produtos SET 
                                nome = :nome, 
                                preco = :preco, 
                                categoria_id = :categoria_id, 
                                tipo_id = :tipo_id, 
                                descricao = :descricao, 
                                imagem = :imagem, 
                                estoque = :estoque, 
                                ativo = true, 
                                data_criacao = NOW()");
    } else {
        // Verificar se o produto existe
        $query_check = $pdo->prepare("SELECT id FROM produtos WHERE id = :id");
        $query_check->bindValue(":id", $id);
        $query_check->execute();
        
        if($query_check->rowCount() == 0){
            echo "Produto não encontrado!";
            exit();
        }
        
        // Atualizar produto existente
        $query = $pdo->prepare("UPDATE produtos SET 
                                nome = :nome, 
                                preco = :preco, 
                                categoria_id = :categoria_id, 
                                tipo_id = :tipo_id, 
                                descricao = :descricao, 
                                imagem = :imagem, 
                                estoque = :estoque 
                                WHERE id = :id");
        $query->bindValue(":id", $id);
    }

    $query->bindValue(":nome", $nome);
    $query->bindValue(":preco", $preco);
    $query->bindValue(":categoria_id", $categoria_id);
    $query->bindValue(":tipo_id", $tipo_id);
    $query->bindValue(":descricao", $descricao);
    $query->bindValue(":imagem", $imagem);
    $query->bindValue(":estoque", $estoque);

    $query->execute();

    echo "Salvo com Sucesso";
    
} catch (Exception $e) {
    echo "Erro ao salvar: " . $e->getMessage();
}
?>