<?php
require_once 'config.php';

// Redireciona para a home se o usuário não estiver logado
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$usuario_id = $_SESSION['user_id'];

// Busca os produtos favoritados pelo usuário
$stmt = $pdo->prepare("
    SELECT p.* FROM produtos p
    JOIN favoritos f ON p.id = f.produto_id
    WHERE f.usuario_id = ? AND p.ativo = 1
    ORDER BY f.data_adicionado DESC
");
$stmt->execute([$usuario_id]);
$favoritos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Favoritos | UrbanStyle</title>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet" />
    <link rel="stylesheet" href="css/styles.css" />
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

    <main class="container-geral">
        <section class="produtos">
            <h1 class="section__header">Meus Favoritos</h1>

            <?php if (empty($favoritos)): ?>
                <p style="text-align: center; margin-top: 50px;">Você ainda não adicionou nenhum produto aos favoritos.</p>
            <?php else: ?>
                <div class="produtos__grid">
                    <?php foreach ($favoritos as $produto): ?>
                        <div class="produto__card">
                            <a href="produto_detalhe.php?id=<?= $produto['id'] ?>">
                                <img src="<?= htmlspecialchars($produto['imagem']) ?>" alt="<?= htmlspecialchars($produto['nome']) ?>">
                            </a>
                            <div class="produto__content">
                                <h4 class="produto__nome"><?= htmlspecialchars($produto['nome']) ?></h4>
                                <p class="produto__preco">R$ <?= number_format($produto['preco'], 2, ',', '.') ?></p>
                                <a href="produto_detalhe.php?id=<?= $produto['id'] ?>" class="btn">Ver Detalhes</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <script src="js/main.js"></script>
</body>
</html>