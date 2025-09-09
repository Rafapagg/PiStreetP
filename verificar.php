<?php
// verificar.php
// Arquivo para verificar se usuário está logado no painel

// Verifica se alguma das variáveis de sessão está definida
if (!isset($_SESSION['id']) && !isset($_SESSION['user_id'])) {
    echo "<script>window.location='../index.php'</script>";
    exit;
}

// Se chegou aqui, usuário está logado
// Você pode adicionar mais verificações aqui se necessário
?>