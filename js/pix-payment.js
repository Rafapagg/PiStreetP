document.addEventListener('DOMContentLoaded', function() {
    const confirmPaymentBtn = document.getElementById('confirm-payment-btn');

    if (confirmPaymentBtn) {
        confirmPaymentBtn.addEventListener('click', async function() {
            const pedidoId = this.dataset.pedidoId;

            if (!pedidoId) {
                showMessage('ID do pedido não encontrado.', true);
                return;
            }

            try {
                const response = await fetch('pedido-acao.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        acao: 'confirmar_pagamento',
                        pedido_id: pedidoId
                    })
                });

                const data = await response.json();

                if (data.success) {
                    showMessage('Pagamento confirmado com sucesso! Redirecionando...');
                    setTimeout(() => {
                        window.location.href = 'meus-pedidos.php';
                    }, 2000);
                } else {
                    showMessage(data.message, true);
                }
            } catch (error) {
                showMessage('Erro ao confirmar pagamento. Tente novamente.', true);
            }
        });
    }
});