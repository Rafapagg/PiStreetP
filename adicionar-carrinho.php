<?php
require_once 'config.php';

header('Content-Type: application/json'); //

if (!isLoggedIn()) { //
    echo json_encode(['success' => false, 'message' => 'Você precisa estar logado para adicionar produtos ao carrinho']); //
    exit; //
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { //
    echo json_encode(['success' => false, 'message' => 'Método não permitido']); //
    exit; //
}

$user_id = $_SESSION['user_id']; //
$produto_id = isset($_POST['produto_id']) ? (int)$_POST['produto_id'] : 0; //
$quantidade = isset($_POST['quantidade']) ? (int)$_POST['quantidade'] : 1; //

// 1. Capturar e normalizar a variável 'tamanho'
$tamanho = isset($_POST['tamanho']) ? trim($_POST['tamanho']) : null; //
if ($tamanho === '') { //
    $tamanho = null; //
}

if ($produto_id <= 0) { //
    echo json_encode(['success' => false, 'message' => 'Produto inválido']); //
    exit; //
}

if ($quantidade <= 0) { //
    echo json_encode(['success' => false, 'message' => 'Quantidade inválida']); //
    exit; //
}

try { //
    // Verificar se produto existe e tem estoque
    $stmt = $pdo->prepare("SELECT * FROM produtos WHERE id = ? AND ativo = 1"); //
    $stmt->execute([$produto_id]); //
    $produto = $stmt->fetch(); //
    
    if (!$produto) { //
        echo json_encode(['success' => false, 'message' => 'Produto não encontrado']); //
        exit; //
    }
    
    // 2. Verificar se produto já está no carrinho CONSIDERANDO O TAMANHO
    $stmt = $pdo->prepare("SELECT * FROM carrinho WHERE usuario_id = ? AND produto_id = ? AND tamanho <=> ?"); //
    $stmt->execute([$user_id, $produto_id, $tamanho]); //
    $item_carrinho = $stmt->fetch(); //
    
    if ($item_carrinho) { //
        // Atualizar quantidade
        $nova_quantidade = $item_carrinho['quantidade'] + $quantidade; //
        
        // Verificar se há estoque suficiente
        if ($nova_quantidade > $produto['estoque']) { //
            echo json_encode(['success' => false, 'message' => 'Estoque insuficiente. Disponível: ' . $produto['estoque']]); //
            exit; //
        }
        
        // 3. Atualizar o item específico com o TAMANHO CORRETO
        $stmt = $pdo->prepare("UPDATE carrinho SET quantidade = ? WHERE usuario_id = ? AND produto_id = ? AND tamanho <=> ?"); //
        $stmt->execute([$nova_quantidade, $user_id, $produto_id, $tamanho]); //
        
        echo json_encode(['success' => true, 'message' => 'Quantidade atualizada no carrinho']); //
    } else { //
        // Verificar estoque antes de adicionar
        if ($quantidade > $produto['estoque']) { //
            echo json_encode(['success' => false, 'message' => 'Estoque insuficiente. Disponível: ' . $produto['estoque']]); //
            exit; //
        }
        
        // 4. Adicionar novo item com o TAMANHO
        $stmt = $pdo->prepare("INSERT INTO carrinho (usuario_id, produto_id, quantidade, tamanho) VALUES (?, ?, ?, ?)"); //
        $stmt->execute([$user_id, $produto_id, $quantidade, $tamanho]); //
        
        echo json_encode(['success' => true, 'message' => 'Produto adicionado ao carrinho']); //
    }
    
} catch (PDOException $e) { //
    error_log("Erro ao adicionar ao carrinho: " . $e->getMessage()); //
    echo json_encode(['success' => false, 'message' => 'Erro interno do servidor']); //
}
?>