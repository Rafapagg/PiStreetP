<?php
// api/produtos.php

header("Content-Type: application/json; charset=UTF-8");
require_once '../config.php'; 

try {
    // MUDANÇA 1: Buscamos a coluna 'imagem' original, sem o alias.
    $stmt = $pdo->query("SELECT id, nome, descricao, preco, imagem, estoque, tamanhos FROM produtos WHERE ativo = TRUE");
    $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // MUDANÇA 2: Percorremos cada produto para construir a URL completa da imagem.
    // Isso usa a variável $base_url que você deve ter definido no seu config.php.
    foreach ($produtos as &$produto) {
        if (!empty($produto['imagem'])) {
            // Concatena o caminho base com o caminho relativo da imagem
            $produto['imageUrl'] = $base_url . '/' . $produto['imagem'];
        } else {
            $produto['imageUrl'] = ''; // Deixa vazio se não houver imagem
        }
        unset($produto['imagem']); // Remove o campo 'imagem' antigo para não confundir o app
    }

    echo json_encode(['success' => true, 'data' => $produtos]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro no servidor: ' . $e->getMessage()]);
}
?>
