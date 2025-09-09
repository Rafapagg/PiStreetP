/**
 * Adiciona os listeners de evento quando o conteúdo do DOM estiver totalmente carregado.
 */
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('detalhes-modal');
    
    // Fecha o modal se o usuário clicar no botão de fechar (X)
    const closeBtn = document.querySelector('.modal .close-btn');
    if (closeBtn) {
        closeBtn.addEventListener('click', fecharModal);
    }

    // Fecha o modal se o usuário clicar fora da área de conteúdo
    if (modal) {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                fecharModal();
            }
        });
    }
});

/**
 * Busca e exibe os detalhes de um pedido específico em um modal.
 * @param {number} pedidoId - O ID do pedido a ser detalhado.
 */
async function verDetalhes(pedidoId) {
    try {
        // Busca os detalhes do pedido no servidor
        const response = await fetch(`pedido-detalhes.php?id=${pedidoId}`);
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        const data = await response.json();
        
        // Se a resposta for bem-sucedida, exibe os detalhes no modal
        if (data.success) {
            document.getElementById('detalhes-content').innerHTML = data.html;
            document.getElementById('detalhes-modal').style.display = 'flex';
        } else {
            alert(data.message || 'Erro ao carregar detalhes do pedido.');
        }
    } catch (error) {
        console.error('Erro na requisição fetch:', error);
        alert('Ocorreu um erro de comunicação ao tentar carregar os detalhes do pedido.');
    }
}

/**
 * Solicita a confirmação para cancelar um pedido e envia a requisição ao servidor.
 * @param {number} pedidoId - O ID do pedido a ser cancelado.
 */
async function cancelarPedido(pedidoId) {
    if (confirm('Tem certeza de que deseja cancelar este pedido?')) {
        try {
            const response = await fetch('pedido-acao.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ acao: 'cancelar', pedido_id: pedidoId })
            });

            const data = await response.json();

            if (data.success) {
                alert('Pedido cancelado com sucesso!');
                location.reload(); // Recarrega a página para refletir a mudança de status
            } else {
                alert(data.message || 'Não foi possível cancelar o pedido.');
            }
        } catch (error) {
            console.error('Erro ao cancelar pedido:', error);
            alert('Ocorreu um erro de comunicação ao tentar cancelar o pedido.');
        }
    }
}

/**
 * Adiciona os itens de um pedido antigo ao carrinho novamente.
 * @param {number} pedidoId - O ID do pedido cujos itens serão recomprados.
 */
async function recomprar(pedidoId) {
    if (confirm('Deseja adicionar todos os itens deste pedido ao seu carrinho novamente?')) {
        try {
            const response = await fetch('pedido-acao.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ acao: 'recomprar', pedido_id: pedidoId })
            });

            const data = await response.json();

            if (data.success) {
                alert('Itens adicionados ao carrinho com sucesso!');
                window.location.href = 'carrinho.php'; // Redireciona para o carrinho
            } else {
                alert(data.message || 'Não foi possível adicionar os itens ao carrinho.');
            }
        } catch (error) {
            console.error('Erro ao recomprar:', error);
            alert('Ocorreu um erro de comunicação ao tentar recomprar os itens.');
        }
    }
}

/**
 * Fecha o modal de detalhes do pedido.
 */
function fecharModal() {
    const modal = document.getElementById('detalhes-modal');
    if (modal) {
        modal.style.display = 'none';
        document.getElementById('detalhes-content').innerHTML = ''; // Limpa o conteúdo
    }
}