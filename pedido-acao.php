<?php
// Carrega as configurações, conexão com o banco e funções principais
require_once 'config.php';

// Define o cabeçalho da resposta como JSON
header('Content-Type: application/json');

/**
 * Função auxiliar para padronizar e enviar respostas JSON.
 * @param bool $success - true se a operação foi bem-sucedida, false caso contrário.
 * @param string $message - Mensagem opcional para o cliente.
 */
function json_response($success, $message = '') {
    echo json_encode(['success' => $success, 'message' => $message]);
    exit;
}

// 1. Verifica se o usuário está logado. Se não, retorna erro.
if (!isLoggedIn()) {
    json_response(false, 'Acesso negado. Por favor, faça login para continuar.');
}

// 2. Pega os dados enviados via POST (espera-se um corpo JSON)
$input = json_decode(file_get_contents('php://input'), true);

// Valida se os dados necessários (acao e pedido_id) foram recebidos
if (!$input || !isset($input['acao']) || !isset($input['pedido_id'])) {
    json_response(false, 'Requisição inválida. Dados ausentes.');
}

$user_id = $_SESSION['user_id'];
$acao = $input['acao'];
$pedido_id = intval($input['pedido_id']);

try {
    // 3. Executa a ação correspondente
    switch ($acao) {
        
        // ---- CASO DE CANCELAMENTO ----
        case 'cancelar':
            // Busca o pedido para verificar se ele pertence ao usuário e se o status é 'pendente'
            $stmt = $pdo->prepare("SELECT status FROM pedidos WHERE id = ? AND usuario_id = ?");
            $stmt->execute([$pedido_id, $user_id]);
            $pedido = $stmt->fetch();

            if (!$pedido) {
                json_response(false, 'Pedido não encontrado ou não pertence a este usuário.');
            }

            // Apenas pedidos com status 'pendente' podem ser cancelados
            if ($pedido['status'] !== 'pendente') {
                json_response(false, 'Este pedido não pode mais ser cancelado, pois já está em processamento.');
            }

            // Atualiza o status do pedido para 'cancelado'
            $update_stmt = $pdo->prepare("UPDATE pedidos SET status = 'cancelado' WHERE id = ?");
            $success = $update_stmt->execute([$pedido_id]);

            if ($success) {
                json_response(true, 'Pedido cancelado com sucesso.');
            } else {
                json_response(false, 'Ocorreu um erro ao tentar cancelar o pedido.');
            }
            break;

        // ---- CASO DE RECOMPRA ----
        case 'recomprar':
            $pdo->beginTransaction();

            // Verifica se o pedido realmente existe e pertence ao usuário
            $check_stmt = $pdo->prepare("SELECT id FROM pedidos WHERE id = ? AND usuario_id = ?");
            $check_stmt->execute([$pedido_id, $user_id]);
            if ($check_stmt->fetchColumn() === false) {
                $pdo->rollBack();
                json_response(false, 'Pedido não encontrado ou não pertence a este usuário.');
            }

            // Busca todos os itens do pedido a ser recomprado
            $items_stmt = $pdo->prepare("SELECT produto_id, quantidade, tamanho FROM pedido_itens WHERE pedido_id = ?");
            $items_stmt->execute([$pedido_id]);
            $itens_pedido = $items_stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($itens_pedido)) {
                $pdo->rollBack();
                json_response(false, 'Não há itens neste pedido para recomprar.');
            }
            
            // Prepara a query para inserir no carrinho.
            // Se o item (produto + tamanho) já existir, ele soma a quantidade.
            $cart_stmt = $pdo->prepare("
                INSERT INTO carrinho (usuario_id, produto_id, quantidade, tamanho)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE quantidade = quantidade + VALUES(quantidade)
            ");

            // Itera sobre cada item do pedido antigo e o insere/atualiza no carrinho
            foreach ($itens_pedido as $item) {
                $cart_stmt->execute([
                    $user_id,
                    $item['produto_id'],
                    $item['quantidade'],
                    $item['tamanho']
                ]);
            }

            $pdo->commit();
            json_response(true, 'Itens adicionados ao carrinho com sucesso!');
            break;
            
        // ---- CASO DE CONFIRMAÇÃO DE PAGAMENTO ----
        case 'confirmar_pagamento':
            // Busca o pedido para verificar se ele pertence ao usuário
            $stmt = $pdo->prepare("SELECT status FROM pedidos WHERE id = ? AND usuario_id = ?");
            $stmt->execute([$pedido_id, $user_id]);
            $pedido = $stmt->fetch();

            if (!$pedido) {
                json_response(false, 'Pedido não encontrado ou não pertence a este usuário.');
            }

            // Atualiza o status do pedido para 'pagamento_aprovado'
            $update_stmt = $pdo->prepare("UPDATE pedidos SET status = 'pagamento_aprovado' WHERE id = ?");
            $success = $update_stmt->execute([$pedido_id]);

            if ($success) {
                json_response(true, 'Pagamento confirmado com sucesso.');
            } else {
                json_response(false, 'Ocorreu um erro ao confirmar o pagamento.');
            }
            break;

        default:
            json_response(false, 'Ação desconhecida.');
            break;
    }

} catch (PDOException $e) {
    // Se estiver em uma transação, desfaz as alterações em caso de erro
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Em um ambiente de produção, seria ideal logar o erro em vez de exibi-lo
    json_response(false, 'Erro de banco de dados: ' . $e->getMessage());
}