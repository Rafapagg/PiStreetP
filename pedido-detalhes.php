<?php
require_once 'config.php'; // Carrega as configurações e a conexão com o banco

// Define o cabeçalho da resposta como JSON
header('Content-Type: application/json');

/**
 * Função auxiliar para padronizar e enviar respostas JSON.
 * @param bool $success - true se a operação foi bem-sucedida, false caso contrário.
 * @param string $message - Mensagem de erro (se houver).
 * @param string $html - Conteúdo HTML (se houver).
 */
function json_response($success, $message = '', $html = '') {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'html' => $html
    ]);
    exit;
}

// 1. Validações iniciais
if (!isLoggedIn()) {
    json_response(false, 'Usuário não autenticado.');
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    json_response(false, 'ID do pedido inválido.');
}

$pedido_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

try {
    // 2. Busca os dados principais do pedido
    // A query garante que o pedido pertence ao usuário logado
    $stmt = $pdo->prepare("SELECT * FROM pedidos WHERE id = ? AND usuario_id = ?");
    $stmt->execute([$pedido_id, $user_id]);
    $pedido = $stmt->fetch();

    if (!$pedido) {
        json_response(false, 'Pedido não encontrado ou não pertence a você.');
    }

    // 3. Busca os itens associados a este pedido
    $items_stmt = $pdo->prepare("
        SELECT 
            pi.quantidade, 
            pi.preco_unitario, 
            pi.subtotal, 
            pi.tamanho,
            p.nome,
            p.imagem
        FROM pedido_itens pi
        JOIN produtos p ON pi.produto_id = p.id
        WHERE pi.pedido_id = ?
    ");
    $items_stmt->execute([$pedido_id]);
    $itens_pedido = $items_stmt->fetchAll();

    // 4. Inicia a captura do buffer de saída para gerar o HTML
    ob_start();
    ?>

    <h2 class="modal-header">Detalhes do Pedido #<?= str_pad($pedido['id'], 6, '0', STR_PAD_LEFT) ?></h2>
    
    <div class="pedido-detalhes-grid">
        <div class="detalhe-item">
            <strong>Data do Pedido:</strong>
            <span><?= date('d/m/Y H:i', strtotime($pedido['data_pedido'])) ?></span>
        </div>
        <div class="detalhe-item">
            <strong>Status:</strong>
            <span><?= ucfirst($pedido['status']) ?></span>
        </div>
        <div class="detalhe-item full-width">
            <strong>Endereço de Entrega:</strong>
            <span><?= htmlspecialchars($pedido['endereco_entrega']) ?></span>
        </div>
    </div>

    <h3 class="modal-subheader">Itens do Pedido</h3>
    <div class="pedido-itens-lista">
        <?php if (empty($itens_pedido)): ?>
            <p>Não foi possível carregar os itens deste pedido.</p>
        <?php else: ?>
            <?php foreach ($itens_pedido as $item): ?>
                <div class="item-card">
                    <div class="item-imagem">
                        <img src="<?= htmlspecialchars($item['imagem']) ?>" alt="<?= htmlspecialchars($item['nome']) ?>">
                    </div>
                    <div class="item-info">
                        <p class="item-nome"><?= htmlspecialchars($item['nome']) ?></p>
                        <p class="item-meta">
                            Tamanho: <?= htmlspecialchars($item['tamanho']) ?> | 
                            Qtd: <?= $item['quantidade'] ?>
                        </p>
                    </div>
                    <div class="item-preco">
                        <p class="subtotal">R$ <?= number_format($item['subtotal'], 2, ',', '.') ?></p>
                        <p class="preco-unitario">(<?= $item['quantidade'] ?> x R$ <?= number_format($item['preco_unitario'], 2, ',', '.') ?>)</p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="pedido-total-final">
        <strong>Total do Pedido:</strong>
        <span>R$ <?= number_format($pedido['total'], 2, ',', '.') ?></span>
    </div>

    <?php
    // 5. Captura o HTML gerado e limpa o buffer
    $html_content = ob_get_clean();

    // 6. Envia a resposta JSON com sucesso e o HTML
    json_response(true, '', $html_content);

} catch (PDOException $e) {
    // Em caso de erro no banco de dados, retorna uma mensagem genérica
    // Em produção, seria ideal logar o erro: error_log($e->getMessage());
    json_response(false, 'Erro ao conectar com o banco de dados.');
}
?>