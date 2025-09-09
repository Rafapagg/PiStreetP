<?php
require_once 'config.php';

// Verificar se usuário está logado
if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Buscar pedidos do usuário
$stmt = $pdo->prepare("
    SELECT p.*, 
           COUNT(pi.id) as total_itens,
           GROUP_CONCAT(pr.nome SEPARATOR ', ') as produtos
    FROM pedidos p
    LEFT JOIN pedido_itens pi ON p.id = pi.pedido_id
    LEFT JOIN produtos pr ON pi.produto_id = pr.id
    WHERE p.usuario_id = ?
    GROUP BY p.id
    ORDER BY p.data_pedido DESC
");
$stmt->execute([$user_id]);
$pedidos = $stmt->fetchAll();

// Função para obter cor do status
function getStatusColor($status) {
    switch($status) {
        case 'pendente': return '#f39c12';
        case 'processando': return '#3498db';
        case 'enviado': return '#9b59b6';
        case 'entregue': return '#27ae60';
        case 'cancelado': return '#e74c3c';
        default: return '#95a5a6';
    }
}

// Função para obter ícone do status
function getStatusIcon($status) {
    switch($status) {
        case 'pendente': return 'ri-time-line';
        case 'processando': return 'ri-settings-5-line';
        case 'enviado': return 'ri-truck-line';
        case 'entregue': return 'ri-check-double-line';
        case 'cancelado': return 'ri-close-circle-line';
        default: return 'ri-information-line';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet" />
    <link rel="stylesheet" href="css/styles.css" />
    <title>Meus Pedidos | UrbanStyle</title>
</head>
<body>
    <header class="header-simple">
        <nav>
            <div class="nav__logo"><a href="index.php">UrbanStyle</a></div>
            <ul class="nav__links" id="nav-links">
                <li class="link"><a href="index.php">Home</a></li>
                <li class="link"><a href="index.php#sobre">Sobre</a></li>
                <li class="link"><a href="produtos.php">Produtos</a></li>
                <li class="link"><a href="index.php#collection">Coleção</a></li>
            </ul>
            <div class="nav__menu__btn" id="menu-btn">
                <span><i class="ri-menu-line"></i></span>
            </div>
            <div class="nav__actions">
                <span><i class="ri-search-fill"></i></span>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="carrinho.php" class="cart-icon">
                        <span><i class="ri-shopping-cart-line"></i></span>
                        <span class="cart-count" id="cart-count">
                          <?php
                          if (isset($_SESSION['user_id'])) {
                              $count_stmt = $pdo->prepare("SELECT SUM(quantidade) as total FROM carrinho WHERE usuario_id = ?");
                              $count_stmt->execute([$_SESSION['user_id']]);
                              $result = $count_stmt->fetch();
                              echo $result['total'] ? (int)$result['total'] : 0;
                          } else {
                              echo 0;
                          }
                          ?>
                        </span>
                    </a>
                <?php endif; ?>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="user-menu">
                        <span class="user-name">Olá, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                        <div class="user-menu-dropdown">
                            <a href="favoritos.php">Meus Favoritos</a>
                            <a href="meus-pedidos.php">Meus Pedidos</a>
                            <a href="auth.php?logout=1" class="logout-btn">Sair</a>
                        </div>
                    </div>
                <?php else: ?>
                    <span class="login-btn" style="cursor: pointer;"><i class="ri-user-fill"></i></span>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <section class="pedidos-section">
        <div class="section__container">
            <h1 class="section__header">Meus Pedidos</h1>
            
            <?php if (empty($pedidos)): ?>
                <div class="pedidos-vazio">
                    <i class="ri-shopping-bag-line"></i>
                    <h3>Você ainda não fez nenhum pedido</h3>
                    <p>Que tal dar uma olhada em nossos produtos?</p>
                    <a href="produtos.php" class="btn">Ver Produtos</a>
                </div>
            <?php else: ?>
                <div class="pedidos-lista">
                    <?php foreach ($pedidos as $pedido): ?>
                        <div class="pedido-card">
                            <div class="pedido-header">
                                <div class="pedido-numero">
                                    <h3>Pedido #<?php echo str_pad($pedido['id'], 6, '0', STR_PAD_LEFT); ?></h3>
                                    <span class="pedido-data">
                                        <?php echo date('d/m/Y H:i', strtotime($pedido['data_pedido'])); ?>
                                    </span>
                                </div>
                                <div class="pedido-status">
                                    <span class="status-badge" style="background-color: <?php echo getStatusColor($pedido['status']); ?>">
                                        <i class="<?php echo getStatusIcon($pedido['status']); ?>"></i>
                                        <?php echo ucfirst($pedido['status']); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="pedido-content">
                                <div class="pedido-info">
                                    <div class="info-item">
                                        <span class="label">Produtos:</span>
                                        <span class="value"><?php echo h($pedido['produtos']); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="label">Total de itens:</span>
                                        <span class="value"><?php echo $pedido['total_itens']; ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="label">Endereço:</span>
                                        <span class="value"><?php echo h($pedido['endereco_entrega']); ?></span>
                                    </div>
                                </div>
                                
                                <div class="pedido-total">
                                    <span class="total-label">Total:</span>
                                    <span class="total-value">R$ <?php echo number_format($pedido['total'], 2, ',', '.'); ?></span>
                                </div>
                            </div>
                            
                            <div class="pedido-actions">
                                <button class="btn-detalhes" onclick="verDetalhes(<?php echo $pedido['id']; ?>)">
                                    <i class="ri-eye-line"></i>
                                    Ver Detalhes
                                </button>
                                
                                <?php if ($pedido['status'] == 'pendente'): ?>
                                    <button class="btn-cancelar" onclick="cancelarPedido(<?php echo $pedido['id']; ?>)">
                                        <i class="ri-close-line"></i>
                                        Cancelar
                                    </button>
                                <?php endif; ?>
                                
                                <?php if ($pedido['status'] == 'entregue'): ?>
                                    <button class="btn-recomprar" onclick="recomprar(<?php echo $pedido['id']; ?>)">
                                        <i class="ri-repeat-line"></i>
                                        Comprar Novamente
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Modal de Detalhes -->
    <div class="modal" id="detalhes-modal">
        <div class="modal-content modal-large">
            <span class="close-btn" onclick="fecharModal()">&times;</span>
            <div id="detalhes-content">
                <!-- Conteúdo carregado via JavaScript -->
            </div>
        </div>
    </div>

    <footer class="footer">
        <div class="section__container footer__container">
            <div class="footer__content">
                <h4>RECEBA NOVIDADES E LANÇAMENTOS</h4>
                <p>Cadastre-se para receber promoções, cupons e novas coleções.</p>
            </div>
            <div class="footer__form">
                <form action="/">
                    <input type="text" placeholder="Digite seu e-mail" />
                    <button>Assinar</button>
                </form>
            </div>
        </div>
        <div class="section__container footer__bar">
            <div class="footer__logo">
                <h4><a href="#">UrbanStyle</a></h4>
                <p>© 2025 UrbanStyle. Todos os direitos reservados.</p>
            </div>
            <ul class="footer__nav">
                <li class="footer__link"><a href="#">Sobre</a></li>
                <li class="footer__link"><a href="#">Parcerias</a></li>
                <li class="footer__link"><a href="#">Política de Privacidade</a></li>
            </ul>
        </div>
    </footer>

    <script src="js/main.js"></script>
    <script src="js/pedidos.js"></script>
</body>
</html>