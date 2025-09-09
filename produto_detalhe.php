<?php
require_once 'config.php';

// Verifica se veio ID pela URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Produto inválido!");
}

$id = intval($_GET['id']);

// Busca o produto
$stmt = $pdo->prepare("
    SELECT p.*, c.nome AS categoria, t.nome AS tipo
    FROM produtos p
    JOIN categorias c ON p.categoria_id = c.id
    JOIN tipos_produto t ON p.tipo_id = t.id
    WHERE p.id = ? AND p.ativo = 1
");
$stmt->execute([$id]);
$produto = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produto) {
    die("Produto não encontrado!");
}

$tamanhos = [];
if (!empty($produto['tamanhos'])) {
    $tamanhos = explode(',', $produto['tamanhos']);
}

// Verifica se o usuário está logado e se o produto já é um favorito
$is_favorito = false;
if (isset($_SESSION['user_id'])) {
    $fav_stmt = $pdo->prepare("SELECT COUNT(*) FROM favoritos WHERE usuario_id = ? AND produto_id = ?");
    $fav_stmt->execute([$_SESSION['user_id'], $id]);
    if ($fav_stmt->fetchColumn() > 0) {
        $is_favorito = true;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($produto['nome']) ?> | UrbanStyle</title>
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

    <main class="produto-detalhe">
        <div class="produto-detalhe-container">
            <div class="produto-imagem">
                <img src="<?= htmlspecialchars($produto['imagem']) ?>" 
                     alt="<?= htmlspecialchars($produto['nome']) ?>">
            </div>

            <div class="produto-info">
                <h1><?= htmlspecialchars($produto['nome']) ?></h1>
                <p class="preco">R$ <?= number_format($produto['preco'], 2, ',', '.') ?></p>
                <p class="descricao"><?= htmlspecialchars($produto['descricao']) ?></p>
                <p class="meta">Categoria: <?= htmlspecialchars($produto['categoria']) ?> | 
                    Tipo: <?= htmlspecialchars($produto['tipo']) ?></p>

                <?php if ($tamanhos): ?>
                    <div class="opcoes-tamanho-detalhe">
                        <label for="tamanho">Tamanho:</label>
                        <select id="tamanho">
                            <?php foreach ($tamanhos as $t): ?>
                                <option value="<?= trim($t) ?>"><?= trim($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="botoes-acao">
                    <button 
                        class="btn btn-carrinho btn-adicionar-carrinho" 
                        data-produto="<?= $produto['id'] ?>" 
                        data-quantidade="1"
                        data-tamanho="">
                        Adicionar ao Carrinho
                    </button>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <button 
                            class="btn btn-favorito <?= $is_favorito ? 'favoritado' : '' ?>" 
                            data-produto="<?= $produto['id'] ?>"
                            title="<?= $is_favorito ? 'Remover dos Favoritos' : 'Adicionar aos Favoritos' ?>">
                            <i class="ri-heart-<?= $is_favorito ? 'fill' : 'line' ?>"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script src="js/main.js"></script>
    <script src="js/carrinho.js"></script>
    <script src="js/favoritos.js"></script>

</body>
</html>