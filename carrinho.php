<?php
require_once 'config.php';

// Verificar se usuário está logado
if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Processar ações do carrinho
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $response = array();
    
    if (isset($_POST['action'])) {
        // Normalizar a variável 'tamanho' para todas as ações
        $tamanho = isset($_POST['tamanho']) ? trim($_POST['tamanho']) : null;
        if ($tamanho === '') {
            $tamanho = null;
        }

        switch ($_POST['action']) {
            case 'adicionar':
                $produto_id = (int)$_POST['produto_id'];
                $quantidade = (int)$_POST['quantidade'] ?: 1;
                
                try {
                    // Verificar se produto existe e tem estoque
                    $stmt = $pdo->prepare("SELECT * FROM produtos WHERE id = ? AND estoque >= ?");
                    $stmt->execute([$produto_id, $quantidade]);
                    $produto = $stmt->fetch();
                    
                    if (!$produto) {
                        $response['success'] = false;
                        $response['message'] = 'Produto não encontrado ou sem estoque suficiente';
                    } else {
                        // Verificar se produto já está no carrinho (considerando tamanho) - CORRIGIDO
                        $stmt = $pdo->prepare("SELECT * FROM carrinho WHERE usuario_id = ? AND produto_id = ? AND tamanho <=> ?");
                        $stmt->execute([$user_id, $produto_id, $tamanho]);
                        $item_carrinho = $stmt->fetch();
                        
                        if ($item_carrinho) {
                            // Atualizar quantidade
                            $nova_quantidade = $item_carrinho['quantidade'] + $quantidade;
                            
                            if ($nova_quantidade > $produto['estoque']) {
                                $response['success'] = false;
                                $response['message'] = 'Estoque insuficiente';
                            } else {
                                // CORRIGIDO
                                $stmt = $pdo->prepare("UPDATE carrinho SET quantidade = ? WHERE usuario_id = ? AND produto_id = ? AND tamanho <=> ?");
                                $stmt->execute([$nova_quantidade, $user_id, $produto_id, $tamanho]);
                                $response['success'] = true;
                                $response['message'] = 'Quantidade atualizada no carrinho';
                            }
                        } else {
                            // Adicionar novo item
                            $stmt = $pdo->prepare("INSERT INTO carrinho (usuario_id, produto_id, quantidade, tamanho) VALUES (?, ?, ?, ?)");
                            $stmt->execute([$user_id, $produto_id, $quantidade, $tamanho]);
                            $response['success'] = true;
                            $response['message'] = 'Produto adicionado ao carrinho';
                        }
                    }
                } catch (PDOException $e) {
                    $response['success'] = false;
                    $response['message'] = 'Erro ao adicionar produto';
                    error_log("Erro ao adicionar ao carrinho: " . $e->getMessage());
                }
                break;
                
            case 'remover':
                $produto_id = (int)$_POST['produto_id'];
                
                try {
                    // CORRIGIDO
                    $stmt = $pdo->prepare("DELETE FROM carrinho WHERE usuario_id = ? AND produto_id = ? AND tamanho <=> ?");
                    $stmt->execute([$user_id, $produto_id, $tamanho]);
                    $response['success'] = true;
                    $response['message'] = 'Produto removido do carrinho';
                } catch (PDOException $e) {
                    $response['success'] = false;
                    $response['message'] = 'Erro ao remover produto';
                }
                break;
                
            case 'atualizar':
                $produto_id = (int)$_POST['produto_id'];
                $quantidade = (int)$_POST['quantidade'];
                
                if ($quantidade <= 0) {
                    // CORRIGIDO
                    $stmt = $pdo->prepare("DELETE FROM carrinho WHERE usuario_id = ? AND produto_id = ? AND tamanho <=> ?");
                    $stmt->execute([$user_id, $produto_id, $tamanho]);
                } else {
                    $stmt = $pdo->prepare("SELECT estoque FROM produtos WHERE id = ?");
                    $stmt->execute([$produto_id]);
                    $produto = $stmt->fetch();
                    
                    if ($produto && $quantidade <= $produto['estoque']) {
                        // CORRIGIDO
                        $stmt = $pdo->prepare("UPDATE carrinho SET quantidade = ? WHERE usuario_id = ? AND produto_id = ? AND tamanho <=> ?");
                        $stmt->execute([$quantidade, $user_id, $produto_id, $tamanho]);
                        $response['success'] = true;
                        $response['message'] = 'Quantidade atualizada';
                    } else {
                        $response['success'] = false;
                        $response['message'] = 'Estoque insuficiente';
                    }
                }
                break;
                
            case 'limpar':
                try {
                    $stmt = $pdo->prepare("DELETE FROM carrinho WHERE usuario_id = ?");
                    $stmt->execute([$user_id]);
                    $response['success'] = true;
                    $response['message'] = 'Carrinho limpo';
                } catch (PDOException $e) {
                    $response['success'] = false;
                    $response['message'] = 'Erro ao limpar carrinho';
                }
                break;
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Buscar itens do carrinho
$stmt = $pdo->prepare("
    SELECT c.*, p.nome, p.preco, p.imagem, p.estoque,
           (c.quantidade * p.preco) as subtotal
    FROM carrinho c
    JOIN produtos p ON c.produto_id = p.id
    WHERE c.usuario_id = ?
    ORDER BY c.data_adicionado DESC
");
$stmt->execute([$user_id]);
$itens_carrinho = $stmt->fetchAll();

// Calcular total
$total = 0;
foreach ($itens_carrinho as $item) {
    $total += $item['subtotal'];
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet" />
    <link rel="stylesheet" href="css/styles.css" />
    <title>Carrinho | UrbanStyle</title>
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

    <section class="carrinho-section">
        <div class="section__container">
            <h1 class="section__header">Meu Carrinho</h1>
            
            <?php if (empty($itens_carrinho)): ?>
                <div class="carrinho-vazio">
                    <i class="ri-shopping-cart-line"></i>
                    <h3>Seu carrinho está vazio</h3>
                    <p>Adicione produtos para continuar comprando</p>
                    <a href="produtos.php" class="btn">Ver Produtos</a>
                </div>
            <?php else: ?>
                <div class="carrinho-content">
                    <div class="carrinho-itens">
                        <?php foreach ($itens_carrinho as $item): ?>
                            <div class="carrinho-item" 
                                 data-produto="<?php echo $item['produto_id']; ?>" 
                                 data-tamanho="<?php echo h($item['tamanho']); ?>">
                                <div class="item-image">
                                    <img src="<?php echo h($item['imagem']); ?>" alt="<?php echo h($item['nome']); ?>" />
                                </div>
                                <div class="item-info">
                                    <h3><?php echo h($item['nome']); ?></h3>
                                    <p class="item-price">R$ <?php echo number_format($item['preco'], 2, ',', '.'); ?></p>
                                    <p class="item-estoque">Estoque: <?php echo $item['estoque']; ?></p>
                                    <?php if ($item['tamanho']): ?>
                                        <p class="item-tamanho">Tamanho: <strong><?php echo h($item['tamanho']); ?></strong></p>
                                    <?php endif; ?>
                                </div>
                                <div class="item-controls">
                                    <div class="quantidade-control">
                                        <button class="btn-quantidade" data-action="diminuir" data-produto="<?php echo $item['produto_id']; ?>" data-tamanho="<?php echo h($item['tamanho']); ?>">-</button>
                                        <input type="number" class="quantidade-input" value="<?php echo $item['quantidade']; ?>" min="1" max="<?php echo $item['estoque']; ?>" data-produto="<?php echo $item['produto_id']; ?>" data-tamanho="<?php echo h($item['tamanho']); ?>" />
                                        <button class="btn-quantidade" data-action="aumentar" data-produto="<?php echo $item['produto_id']; ?>" data-tamanho="<?php echo h($item['tamanho']); ?>">+</button>
                                    </div>
                                    <div class="item-subtotal">
                                        <strong>R$ <?php echo number_format($item['subtotal'], 2, ',', '.'); ?></strong>
                                    </div>
                                    <button class="btn-remover" data-produto="<?php echo $item['produto_id']; ?>" data-tamanho="<?php echo h($item['tamanho']); ?>">
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="carrinho-resumo">
                        <div class="resumo-box">
                            <h3>Resumo do Pedido</h3>
                            <div class="resumo-linha">
                                <span>Subtotal:</span>
                                <span id="subtotal">R$ <?php echo number_format($total, 2, ',', '.'); ?></span>
                            </div>
                            <div class="resumo-linha">
                                <span>Frete:</span>
                                <span><?php echo $total >= 199 ? 'Grátis' : 'R$ 15,00'; ?></span>
                            </div>
                            <div class="resumo-linha total">
                                <span>Total:</span>
                                <span id="total">R$ <?php echo number_format($total + ($total >= 199 ? 0 : 15), 2, ',', '.'); ?></span>
                            </div>
                            <div class="resumo-actions">
                                <button class="btn-secundario btn-limpar">Limpar Carrinho</button>
                                <a href="checkout.php" class="btn btn-finalizar">Finalizar Compra</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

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
    <script src="js/carrinho.js"></script>
</body>
</html>