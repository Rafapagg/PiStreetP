<?php
require_once 'config.php';

// Verifica se a sessão AINDA NÃO foi iniciada antes de chamar a função
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Garante que a resposta será em formato JSON
header('Content-Type: application/json');

// A partir daqui, o restante do seu código permanece o mesmo.
// A única mudança foi a verificação inteligente da sessão acima.

$response = ['success' => false, 'message' => 'Ocorreu um erro desconhecido.'];

if (!isset($pdo)) {
    $response['message'] = 'Erro Crítico: Falha na conexão com o banco de dados.';
    echo json_encode($response);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Você precisa estar logado para favoritar produtos.';
    echo json_encode($response);
    exit;
}

if (!isset($_POST['produto_id']) || !is_numeric($_POST['produto_id'])) {
    $response['message'] = 'ID de produto inválido.';
    echo json_encode($response);
    exit;
}

$usuario_id = $_SESSION['user_id'];
$produto_id = intval($_POST['produto_id']);

try {
    $stmt = $pdo->prepare("SELECT id FROM favoritos WHERE usuario_id = ? AND produto_id = ?");
    $stmt->execute([$usuario_id, $produto_id]);
    $favorito_existente = $stmt->fetch();

    if ($favorito_existente) {
        $delete_stmt = $pdo->prepare("DELETE FROM favoritos WHERE id = ?");
        $delete_stmt->execute([$favorito_existente['id']]);
        
        $response['success'] = true;
        $response['action'] = 'removido';
        $response['message'] = 'Produto removido dos favoritos!';
    } else {
        $insert_stmt = $pdo->prepare("INSERT INTO favoritos (usuario_id, produto_id) VALUES (?, ?)");
        $insert_stmt->execute([$usuario_id, $produto_id]);

        $response['success'] = true;
        $response['action'] = 'adicionado';
        $response['message'] = 'Produto adicionado aos favoritos!';
    }
} catch (PDOException $e) {
    error_log('Erro no banco de dados em favoritos_action.php: ' . $e->getMessage());
    $response['message'] = 'Ocorreu um erro no servidor. Tente novamente mais tarde.';
}

echo json_encode($response);
?>