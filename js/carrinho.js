// =================================================================================
// FUNÇÕES GLOBAIS (USADAS EM VÁRIAS PÁGINAS)
// =================================================================================

// Mostrar mensagens de sucesso ou erro
function showMessage(message, isError = false) {
    const existingMessage = document.querySelector('.cart-message');
    if (existingMessage) existingMessage.remove();

    const messageElement = document.createElement('div');
    messageElement.className = isError ? 'cart-message error' : 'cart-message success';
    messageElement.textContent = message;
    messageElement.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${isError ? '#e74c3c' : '#27ae60'};
        color: white;
        padding: 15px 20px;
        border-radius: 5px;
        z-index: 1000;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        animation: slideIn 0.3s ease-out;
    `;
    document.body.appendChild(messageElement);

    setTimeout(() => {
        messageElement.style.animation = 'slideOut 0.3s ease-out';
        setTimeout(() => {
            if (messageElement.parentNode) messageElement.parentNode.removeChild(messageElement);
        }, 300);
    }, 3000);
}

// Adicionar produto ao carrinho (Função Unificada)
function adicionarAoCarrinho(produtoId, quantidade = 1, tamanho = null) {
    const formData = new FormData();
    formData.append('produto_id', produtoId);
    formData.append('quantidade', quantidade);
    if (tamanho !== null) {
        formData.append('tamanho', tamanho);
    }

    // Aponta para o script unificado para adicionar itens
    fetch('adicionar-carrinho.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message);
            atualizarContadorCarrinho();
        } else {
            showMessage(data.message, true);
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        showMessage('Erro ao adicionar produto ao carrinho', true);
    });
}

// Atualizar quantidade de um item no carrinho
function atualizarProdutoNoCarrinho(produtoId, quantidade, tamanho = null) {
    const params = new URLSearchParams();
    params.append('action', 'atualizar');
    params.append('produto_id', produtoId);
    params.append('quantidade', quantidade);
    if (tamanho !== null) {
        params.append('tamanho', tamanho);
    }

    fetch('carrinho.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: params.toString()
    })
    .then(res => res.json())
    .then(data => {
        showMessage(data.message, !data.success);
        if (data.success) location.reload();
    });
}

// Remover um item do carrinho
function removerDoCarrinho(produtoId, tamanho = null) {
    const params = new URLSearchParams();
    params.append('action', 'remover');
    params.append('produto_id', produtoId);
    if (tamanho !== null) {
        params.append('tamanho', tamanho);
    }

    fetch('carrinho.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: params.toString()
    })
    .then(res => res.json())
    .then(data => {
        showMessage(data.message, !data.success);
        if (data.success) location.reload();
    });
}

// Atualizar o número de itens no ícone do carrinho
function atualizarContadorCarrinho() {
    fetch('carrinho-count.php')
        .then(response => response.json())
        .then(data => {
            const contador = document.getElementById('cart-count');
            if (contador) {
                contador.textContent = data.count;
                const cartIcon = document.querySelector('.cart-icon');
                if (cartIcon && data.count > 0) {
                    cartIcon.classList.add('pulse');
                    setTimeout(() => cartIcon.classList.remove('pulse'), 600);
                }
            }
        })
        .catch(error => console.error('Erro ao atualizar contador:', error));
}


// =================================================================================
// EVENT LISTENERS (EXECUTADOS QUANDO A PÁGINA CARREGA)
// =================================================================================

document.addEventListener('DOMContentLoaded', function () {

    // --- LÓGICA PARA PÁGINA DE DETALHES (com <select>) ---
    const detalheContainer = document.querySelector('.produto-info');
    if (detalheContainer) {
        const selectTamanho = detalheContainer.querySelector('#tamanho');
        const btnAdicionar = detalheContainer.querySelector('.btn-adicionar-carrinho');

        if (btnAdicionar) {
            const syncTamanho = () => {
                if (selectTamanho) {
                    btnAdicionar.setAttribute('data-tamanho', selectTamanho.value);
                } else {
                    btnAdicionar.setAttribute('data-tamanho', ''); // Para produtos sem tamanho
                }
            };
            syncTamanho(); // Sincroniza o tamanho ao carregar a página
            if (selectTamanho) {
                selectTamanho.addEventListener('change', syncTamanho); // Sincroniza ao mudar a seleção
            }
        }
    }

    // --- LÓGICA PARA PÁGINAS DE LISTA (com botões de tamanho) ---
    document.querySelectorAll('.produto-card').forEach(card => {
        const botoesTamanho = card.querySelectorAll('.btn-tamanho');
        const btnAdicionar = card.querySelector('.btn-adicionar-carrinho');

        if (botoesTamanho.length > 0 && btnAdicionar) {
            botoesTamanho.forEach(botao => {
                botao.addEventListener('click', function() {
                    botoesTamanho.forEach(b => b.classList.remove('selecionado'));
                    this.classList.add('selecionado');
                    btnAdicionar.setAttribute('data-tamanho', this.dataset.tamanho);
                });
            });
        }
    });

    // --- LÓGICA UNIFICADA PARA O CLIQUE NO BOTÃO DE ADICIONAR ---
    document.querySelectorAll('.btn-adicionar-carrinho').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();

            const produtoId = this.dataset.produto;
            const quantidade = this.dataset.quantidade || 1;
            const tamanho = this.dataset.tamanho;

            const temOpcoesDeTamanho = !!(this.closest('.produto-info')?.querySelector('#tamanho') || this.closest('.produto-card')?.querySelector('.btn-tamanho'));
            if (temOpcoesDeTamanho && (tamanho === null || tamanho === "")) {
                showMessage('Por favor, selecione um tamanho.', true);
                return;
            }

            if (produtoId) {
                adicionarAoCarrinho(produtoId, quantidade, tamanho || null);
            }
        });
    });

    // --- LÓGICA PARA A PÁGINA DO CARRINHO ---
    document.querySelectorAll('.btn-quantidade[data-action="aumentar"]').forEach(btn => {
        btn.addEventListener('click', function () {
            const produtoId = this.dataset.produto;
            const tamanho = this.dataset.tamanho === "" ? null : this.dataset.tamanho;
            const input = document.querySelector(`.quantidade-input[data-produto="${produtoId}"][data-tamanho="${this.dataset.tamanho}"]`);
            let quantidade = parseInt(input.value) + 1;
            atualizarProdutoNoCarrinho(produtoId, quantidade, tamanho);
        });
    });

    document.querySelectorAll('.btn-quantidade[data-action="diminuir"]').forEach(btn => {
        btn.addEventListener('click', function () {
            const produtoId = this.dataset.produto;
            const tamanho = this.dataset.tamanho === "" ? null : this.dataset.tamanho;
            const input = document.querySelector(`.quantidade-input[data-produto="${produtoId}"][data-tamanho="${this.dataset.tamanho}"]`);
            let quantidade = parseInt(input.value);
            if (quantidade > 1) {
                atualizarProdutoNoCarrinho(produtoId, quantidade - 1, tamanho);
            } else {
                removerDoCarrinho(produtoId, tamanho);
            }
        });
    });

    document.querySelectorAll('.btn-remover').forEach(btn => {
        btn.addEventListener('click', function () {
            const produtoId = this.dataset.produto;
            const tamanho = this.dataset.tamanho === "" ? null : this.dataset.tamanho;
            removerDoCarrinho(produtoId, tamanho);
        });
    });

    const limparBtn = document.querySelector('.btn-limpar');
    if (limparBtn) {
        limparBtn.addEventListener('click', function () {
            fetch('carrinho.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=limpar'
            })
            .then(res => res.json())
            .then(data => {
                showMessage(data.message, !data.success);
                if (data.success) location.reload();
            });
        });
    }
});

// =================================================================================
// ESTILOS VISUAIS (INJETADOS VIA JS)
// =================================================================================

const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
    @keyframes slideOut { from { transform: translateX(0); opacity: 1; } to { transform: translateX(100%); opacity: 0; } }
    .cart-message { font-family: inherit; font-size: 14px; font-weight: 500; }
    .btn-tamanho.selecionado { background-color: #333; color: #fff; border-color: #333; }
`;
document.head.appendChild(style);

// Exportar funções para que possam ser usadas em outros scripts, se necessário
window.adicionarAoCarrinho = adicionarAoCarrinho;
window.atualizarContadorCarrinho = atualizarContadorCarrinho;
window.showMessage = showMessage;
