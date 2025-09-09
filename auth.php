<?php
// auth.php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $response = array();
    
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'login') {
            $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
            $senha = trim($_POST['senha']);
            
            if (empty($email) || empty($senha)) {
                $response['success'] = false;
                $response['message'] = 'Preencha todos os campos';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $response['success'] = false;
                $response['message'] = 'Email inválido';
            } else {
                try {
                    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
                    $stmt->execute([$email]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($user && password_verify($senha, $user['senha'])) {
                        // Regenerar ID da sessão para segurança
                        session_regenerate_id(true);
                        
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['id'] = $user['id']; // Compatibilidade com sistema existente
                        $_SESSION['user_name'] = $user['nome'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_type'] = $user['tipo']; // Adicionar tipo do usuário na sessão
                        
                        $response['success'] = true;
                        $response['message'] = 'Login realizado com sucesso!';

                        // Redireciona conforme tipo de usuário
                        if ($user['tipo'] === 'admin') {
                            $response['redirect'] = 'painel/index.php';
                        } else {
                            $response['redirect'] = 'index.php';
                        }
                    } else {
                        $response['success'] = false;
                        $response['message'] = 'Email ou senha inválidos';
                    }
                } catch (PDOException $e) {
                    $response['success'] = false;
                    $response['message'] = 'Erro interno. Tente novamente.';
                    // Log do erro (em produção, use um sistema de log adequado)
                    error_log("Erro no login: " . $e->getMessage());
                }
            }
            
        } elseif ($_POST['action'] == 'register') {
            $nome = filter_var(trim($_POST['nome']), FILTER_SANITIZE_STRING);
            $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
            $senha = trim($_POST['senha']);
            
            if (empty($nome) || empty($email) || empty($senha)) {
                $response['success'] = false;
                $response['message'] = 'Preencha todos os campos';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $response['success'] = false;
                $response['message'] = 'Email inválido';
            } elseif (strlen($senha) < 6) {
                $response['success'] = false;
                $response['message'] = 'Senha deve ter pelo menos 6 caracteres';
            } elseif (strlen($nome) < 2) {
                $response['success'] = false;
                $response['message'] = 'Nome deve ter pelo menos 2 caracteres';
            } else {
                try {
                    // Verificar se email já existe
                    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
                    $stmt->execute([$email]);
                    
                    if ($stmt->rowCount() > 0) {
                        $response['success'] = false;
                        $response['message'] = 'Email já cadastrado';
                    } else {
                        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                        
                        $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha) VALUES (?, ?, ?)");
                        
                        if ($stmt->execute([$nome, $email, $senha_hash])) {
                            $response['success'] = true;
                            $response['message'] = 'Cadastro realizado com sucesso! Faça login para continuar.';
                            $response['action'] = 'switch_to_login';
                        } else {
                            $response['success'] = false;
                            $response['message'] = 'Erro ao cadastrar usuário. Tente novamente.';
                        }
                    }
                } catch (PDOException $e) {
                    $response['success'] = false;
                    $response['message'] = 'Erro interno. Tente novamente.';
                    // Log do erro (em produção, use um sistema de log adequado)
                    error_log("Erro no cadastro: " . $e->getMessage());
                }
            }
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Logout
if (isset($_GET['logout'])) {
    // Destruir todas as variáveis de sessão
    $_SESSION = array();
    
    // Apagar o cookie de sessão
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destruir a sessão
    session_destroy();
    
    header('Location: index.php');
    exit;
}

// Se chegou aqui sem ser POST nem logout, redirecionar
header('Location: index.php');
exit;
?>