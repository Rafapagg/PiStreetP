<?php
// admin_check.php
// Arquivo para verificar se usuário é administrador
// Inclua este arquivo no início de páginas que requerem acesso de admin

require_once '../config.php';

// Verificar se usuário está logado
if (!isLoggedIn()) {
    header('Location: ../index.php');
    exit;
}

// Verificar se usuário é admin
if (!isAdmin()) {
    // Se não for admin, redirecionar para a página inicial
    header('Location: ../index.php');
    exit;
}

// Se chegou aqui, é um admin logado
$admin_user = getLoggedUser();
?>