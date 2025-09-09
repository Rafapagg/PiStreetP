<?php
require_once 'config.php';

// Buscar produtos em destaque
$stmt = $pdo->prepare("SELECT * FROM produtos ORDER BY data_criacao DESC LIMIT 3");
$stmt->execute();
$produtos_destaque = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link
      href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css"
      rel="stylesheet"
    />
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css"
    />
    <link rel="stylesheet" href="css/styles.css" />
    <title>UrbanStyle | Streetwear Shop</title>
  </head>
  <body>
  <header class="header-simple">
        <nav>
            <div class="nav__logo"><a href="index.php">UrbanStyle</a></div>
            <ul class="nav__links" id="nav-links">
                <li class="link"><a href="index.php">Home</a></li>
                <li class="link"><a href="index.php#collection">Coleção</a></li>
                <li class="link"><a href="#sobre">Sobre</a></li>
                <li class="link"><a href="produtos.php">Produtos</a></li>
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

    <div class="modal" id="auth-modal">
      <div class="modal-content">
        <span class="close-btn" id="close-modal">&times;</span>
        <div class="modal-tabs">
          <button class="tab-btn active" data-tab="login">Login</button>
          <button class="tab-btn" data-tab="register">Cadastro</button>
        </div>
        <div class="modal-tab-content active" id="login">
          <h2>Entrar</h2>
          <form id="login-form">
            <input type="email" name="email" placeholder="E-mail" required />
            <input type="password" name="senha" placeholder="Senha" required />
            <button type="submit">Entrar</button>
          </form>
          <div class="message" id="login-message"></div>
        </div>
        <div class="modal-tab-content" id="register">
          <h2>Cadastrar</h2>
          <form id="register-form">
            <input type="text" name="nome" placeholder="Nome" required />
            <input type="email" name="email" placeholder="E-mail" required />
            <input type="password" name="senha" placeholder="Senha" required />
            <button type="submit">Cadastrar</button>
          </form>
          <div class="message" id="register-message"></div>
        </div>
      </div>
    </div>

    <section class="offer__container" id="offers">
      <div class="offer__grid__top">
        <img src="img/streetwear-1.webp" alt="look" />
        <img src="img/streetwear-2.webp" alt="look" />
        <img src="img/streetwear-3.webp" alt="look" />
        <div class="offer__content">
          <h2 class="section__header">Ofertas Exclusivas</h2>
          <p class="section__subheader">
            Descontos nas peças mais estilosas da temporada. Só por tempo limitado.
          </p>
          <a href="produtos.php" class="btn">Comprar Agora</a>
        </div>
      </div>
      <div class="offer__grid__bottom">
        <img src="img/streetwear-4.webp" alt="look" />
        <img src="img/streetwear-5.webp" alt="look" />
        <img src="img/streetwear-6.webp" alt="look" />
        <img src="img/streetwear-7.webp" alt="look" />
      </div>
    </section>

    <section class="section__container craft__container" id="collection">
      <div class="craft__content">
        <h2 class="section__header">Coleção 2025</h2>
        <p class="section__subheader">
          Explore as novas peças que definem o streetwear moderno.
        </p>
        <a href="produtos.php" class="btn">Ver Coleção</a>
      </div>
      
      <?php foreach ($produtos_destaque as $produto): ?>
      <div class="craft__image">
        <div class="craft__image__content">
          <img src="<?php echo htmlspecialchars($produto['imagem']); ?>" alt="<?php echo htmlspecialchars($produto['nome']); ?>" />
          <p><?php echo htmlspecialchars($produto['nome']); ?></p>
          <h4>R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></h4>
        </div>
        <a href="produtos.php?id=<?php echo $produto['id']; ?>"><i class="ri-add-line"></i></a>
      </div>
      <?php endforeach; ?>
    </section>

    <section id="sobre" class="section__container choose__container">
      <div class="choose__content">
        <h2 class="section__header">Por que comprar na UrbanStyle?</h2>
        <p class="section__subheader">
          Mais do que roupa, representamos um movimento. Sua expressão começa aqui.
        </p>
        <div class="choose__grid">
          <div class="choose__card">
            <span><i class="ri-truck-line"></i></span>
            <h4>Envio Rápido</h4>
            <p>Receba seu pedido em tempo recorde com frete grátis nas compras acima de R$ 199.</p>
          </div>
          <div class="choose__card">
            <span><i class="ri-shopping-bag-3-line"></i></span>
            <h4>Compra Fácil</h4>
            <p>Site simples e rápido para você garantir seus looks com poucos cliques.</p>
          </div>
          <div class="choose__card">
            <span><i class="ri-customer-service-2-line"></i></span>
            <h4>Suporte 24/7</h4>
            <p>Fale conosco a qualquer hora pelo WhatsApp ou chat.</p>
          </div>
          <div class="choose__card">
            <span><i class="ri-loop-right-line"></i></span>
            <h4>Troca Garantida</h4>
            <p>Não serviu? A gente troca rapidinho sem dor de cabeça.</p>
          </div>
        </div>
      </div>
      <div class="choose__image">
        <img src="img/dot-bg.webp" alt="loja streetwear" />
      </div>
    </section>

    <footer class="footer">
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

    <script src="https://unpkg.com/scrollreveal"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
    <script src="js/main.js"></script>
  </body>
</html>