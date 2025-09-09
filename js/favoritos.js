document.addEventListener('DOMContentLoaded', function() {
    // Delegação de evento para suportar múltiplos botões na mesma página (como na página de favoritos)
    document.body.addEventListener('click', function(e) {
        
        // Verifica se o elemento clicado (ou um de seus pais) é o botão de favorito
        const btnFavorito = e.target.closest('.btn-favorito');

        if (btnFavorito) {
            const produtoId = btnFavorito.dataset.produto;

            if (!produtoId) {
                console.error("Botão de favorito não possui 'data-produto'.");
                return;
            }

            // Prepara os dados para enviar
            const formData = new FormData();
            formData.append('produto_id', produtoId);

            fetch('favoritos_action.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                // Se a resposta não for OK (ex: erro 404 ou 500), lança um erro para o catch
                if (!response.ok) {
                    throw new Error(`HTTP error! Status: ${response.status} - ${response.statusText}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    const icon = btnFavorito.querySelector('i');
                    
                    if (data.action === 'adicionado') {
                        btnFavorito.classList.add('favoritado');
                        icon.classList.remove('ri-heart-line');
                        icon.classList.add('ri-heart-fill');
                        btnFavorito.setAttribute('title', 'Remover dos Favoritos');
                    } else if (data.action === 'removido') {
                        btnFavorito.classList.remove('favoritado');
                        icon.classList.remove('ri-heart-fill');
                        icon.classList.add('ri-heart-line');
                        btnFavorito.setAttribute('title', 'Adicionar aos Favoritos');
                    }
                    
                    // Opcional: mostrar uma mensagem de sucesso
                    // showMessage('global-message', data.message);

                } else {
                    // Exibe a mensagem de erro vinda do PHP (ex: usuário não logado)
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Erro detalhado na requisição:', error);
                alert('Não foi possível atualizar os favoritos. Verifique o console do navegador para mais detalhes (pressione F12).');
            });
        }
    });
});