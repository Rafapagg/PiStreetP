<?php
require_once 'config.php';

header('Content-Type: application/json');

$count = 0;
// Só tenta buscar o total se o usuário estiver logado
if (isLoggedIn()) {
    $user_id = $_SESSION['user_id'];
    $stmt = $pdo->prepare("SELECT SUM(quantidade) as total FROM carrinho WHERE usuario_id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    // Garante que o total seja um número, mesmo que o carrinho esteja vazio
    $count = $result['total'] ? (int)$result['total'] : 0;
}

// Retorna o resultado em formato JSON
echo json_encode(['count' => $count]);
?>
