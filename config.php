<?php

$base_url = 'http://10.10.142.4/php/PiStreet';
// config.php
// Configurações do banco de dados
$host = 'localhost';
$dbname = 'urbanstyle';
$username = 'root';
$password = '';

// Iniciar sessão
session_start();


define('PIX_CHAVE', '02648535047');
define('PIX_NOME_RECEBEDOR', 'Rafael Soares Pagnussatt');
define('PIX_CIDADE_RECEBEDOR', 'SAO PAULO');
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch(PDOException $e) {
    die("Erro na conexão com o banco de dados. Tente novamente mais tarde.");
}

// Função para verificar se usuário está logado
function isLoggedIn() {
    return (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) || 
           (isset($_SESSION['id']) && !empty($_SESSION['id']));
}

// Função para verificar se usuário é admin
function isAdmin() {
    return isLoggedIn() && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

// Função para verificar se usuário é comum
function isComum() {
    return isLoggedIn() && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'comum';
}

// Função para obter dados do usuário logado
function getLoggedUser() {
    if (isLoggedIn()) {
        return [
            'id' => $_SESSION['user_id'] ?? $_SESSION['id'] ?? null,
            'nome' => $_SESSION['user_name'] ?? '',
            'email' => $_SESSION['user_email'] ?? '',
            'tipo' => $_SESSION['user_type'] ?? 'comum'
        ];
    }
    return null;
}

// Função para redirecionar usuário baseado no tipo
function redirectUserByType() {
    if (isAdmin()) {
        header('Location: painel/index.php');
        exit;
    } elseif (isComum()) {
        header('Location: index.php');
        exit;
    }
}


// Função para formatar preço
function formatPrice($price) {
    return 'R$ ' . number_format($price, 2, ',', '.');
}
?>

<?php

// Função para escapar HTML
function h($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}



// Função para debug (remover em produção)
function debug($data) {
    echo '<pre>';
    print_r($data);
    echo '</pre>';
}
?>