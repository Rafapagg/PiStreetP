<?php
require_once 'config.php';
@session_start();

// Buscar filtros
$search = isset($_GET['search']) ? $_GET['search'] : '';
$categoria = isset($_GET['categoria']) ? $_GET['categoria'] : '';

// Montar consulta de produtos com JOIN para nome da categoria
$sql = "SELECT p.*, c.nome AS categoria_nome 
        FROM produtos p
        JOIN categorias c ON p.categoria_id = c.id
        WHERE 1=1";

$params = [];

if (!empty($search)) {
    $sql .= " AND p.nome LIKE ?";
    $params[] = "%$search%";
}

if (!empty($categoria)) {
    $sql .= " AND p.categoria_id = ?";
    $params[] = $categoria;
}

$sql .= " ORDER BY p.data_criacao DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produtos = $stmt->fetchAll();

// Buscar categorias para o filtro
$stmt = $pdo->prepare("SELECT id, nome FROM categorias WHERE ativo = 1");
$stmt->execute();
$categorias = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet" />
    <link rel="stylesheet" href="css/styles.css" />
    <title>Produtos | UrbanStyle</title>
</head>
<body>
    <header class="header-simple">
        <nav>
            <div class="nav__logo"><a href="index.php">UrbanStyle</a></div>
            <ul class="nav__links" id="nav-links">
                <li class="link"><a href="index.php">Home</a></li>
                <li class="link"><a href="index.php#collection">Coleção</a></li>
                <li class="link"><a href="index.php#sobre">Sobre</a></li>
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

    <!-- Modal de login/cadastro -->
    <div class="modal" id="auth-modal" style="display: none;">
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

    <section class="produtos-section">
        <div class="section__container">
            <h1 class="section__header">Nossos Produtos</h1>

            <!-- Filtros -->
            <div class="produtos-filters">
                <form method="GET" class="filter-form">
                    <input type="text" name="search" placeholder="Buscar produto..." value="<?php echo htmlspecialchars($search); ?>" />
                    <select name="categoria">
                        <option value="">Todas as categorias</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($categoria == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn">Filtrar</button>
                </form>
            </div>

            <!-- Produtos -->
            <div class="produtos-grid">
                <?php if (empty($produtos)): ?>
                    <div class="no-products">
                        <p>Nenhum produto encontrado.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($produtos as $produto): ?>
                        <div class="produto-card">
                            <div class="produto-image">
                                <img src="<?php echo htmlspecialchars($produto['imagem']); ?>" alt="<?php echo htmlspecialchars($produto['nome']); ?>" />
                                <div class="produto-overlay">
                                    <?php if ($produto['estoque'] > 0): ?>
                                        <a href="produto_detalhe.php?id=<?= $produto['id'] ?>" 
                                            class="btn-detalhe">
                                            Ver Detalhes
                                        </a>

                                    <?php else: ?>
                                        <button class="btn-indisponivel" disabled>
                                            <i class="ri-close-line"></i> Indisponível
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="produto-info">
                                <h3><?php echo htmlspecialchars($produto['nome']); ?></h3>
                                <p class="produto-categoria"><?php echo htmlspecialchars($produto['categoria_nome']); ?></p>
                                <div class="produto-price">
                                    <span class="price">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></span>
                                </div>
                                <?php if ($produto['estoque'] > 0): ?>
                                    <div class="produto-estoque">
                                        <span class="estoque-disponivel">Em estoque (<?php echo $produto['estoque']; ?>)</span>
                                    </div>
                                <?php else: ?>
                                    <div class="produto-estoque">
                                        <span class="estoque-indisponivel">Fora de estoque</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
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

    <!-- Incluir o carrinho.js primeiro -->
    <script src="js/carrinho.js"></script>
    <script src="js/main.js"></script>
    
    <!-- JavaScript específico da página de produtos -->
    <script>
        // Event listeners para botões de comprar
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.btn-comprar').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // Verificar se usuário está logado
                    const userMenu = document.querySelector('.user-menu');
                    if (!userMenu) {
                        // Mostrar modal de login se não estiver logado
                        document.getElementById('auth-modal').style.display = 'block';
                        return;
                    }
                    
                    const produtoId = this.dataset.produto;
                    const quantidade = 1;
                    
                    // Desabilitar botão temporariamente
                    this.disabled = true;
                    this.innerHTML = '<i class="ri-loader-line"></i> Adicionando...';
                    
                    // Adicionar ao carrinho
                    const originalBtn = this;
                    adicionarAoCarrinho(produtoId, quantidade).then(result => {
                        // Reabilitar botão
                        originalBtn.disabled = false;
                        originalBtn.innerHTML = '<i class="ri-shopping-cart-line"></i> Comprar';
                        
                        if (result && result.success) {
                            // Animar botão de sucesso
                            originalBtn.innerHTML = '<i class="ri-check-line"></i> Adicionado!';
                            originalBtn.style.backgroundColor = '#27ae60';
                            
                            setTimeout(() => {
                                originalBtn.innerHTML = '<i class="ri-shopping-cart-line"></i> Comprar';
                                originalBtn.style.backgroundColor = '';
                            }, 2000);
                        }
                    });
                });
            });
            
            // Modal de login/cadastro
            const modal = document.getElementById('auth-modal');
            const loginBtn = document.querySelector('.login-btn');
            const closeBtn = document.getElementById('close-modal');
            
            if (loginBtn) {
                loginBtn.addEventListener('click', function() {
                    modal.style.display = 'block';
                });
            }
            
            if (closeBtn) {
                closeBtn.addEventListener('click', function() {
                    modal.style.display = 'none';
                });
            }
            
            // Fechar modal clicando fora
            window.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.style.display = 'none';
                }
            });
            
            // Tabs do modal
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const tab = this.dataset.tab;
                    
                    // Remover classe active de todos
                    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                    document.querySelectorAll('.modal-tab-content').forEach(c => c.classList.remove('active'));
                    
                    // Adicionar classe active ao clicado
                    this.classList.add('active');
                    document.getElementById(tab).classList.add('active');
                });
            });
            
            // Formulário de login
            const loginForm = document.getElementById('login-form');
            if (loginForm) {
                loginForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    formData.append('action', 'login');
                    
                    fetch('auth.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        const messageDiv = document.getElementById('login-message');
                        if (data.success) {
                            messageDiv.innerHTML = '<p style="color: green;">' + data.message + '</p>';
                            setTimeout(() => {
                                window.location.reload();
                            }, 1000);
                        } else {
                            messageDiv.innerHTML = '<p style="color: red;">' + data.message + '</p>';
                        }
                    })
                    .catch(error => {
                        console.error('Erro:', error);
                        document.getElementById('login-message').innerHTML = '<p style="color: red;">Erro ao fazer login</p>';
                    });
                });
            }
            
            // Formulário de cadastro
            const registerForm = document.getElementById('register-form');
            if (registerForm) {
                registerForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    formData.append('action', 'register');
                    
                    fetch('auth.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        const messageDiv = document.getElementById('register-message');
                        if (data.success) {
                            messageDiv.innerHTML = '<p style="color: green;">' + data.message + '</p>';
                            setTimeout(() => {
                                window.location.reload();
                            }, 1000);
                        } else {
                            messageDiv.innerHTML = '<p style="color: red;">' + data.message + '</p>';
                        }
                    })
                    .catch(error => {
                        console.error('Erro:', error);
                        document.getElementById('register-message').innerHTML = '<p style="color: red;">Erro ao cadastrar</p>';
                    });
                });
            }
        });
    </script>
</body>
</html>