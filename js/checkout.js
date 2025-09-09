// Função para mostrar mensagem
function showMessage(message, isError = false) {
    const messageElement = document.getElementById('checkout-message');
    messageElement.textContent = message;
    messageElement.className = isError ? 'message error' : 'message success';
    messageElement.style.display = 'block';
    
    setTimeout(() => {
        messageElement.style.display = 'none';
    }, 5000);
}

// Máscara para CEP
function aplicarMascaraCEP(input) {
    let valor = input.value.replace(/\D/g, '');
    if (valor.length > 5) {
        valor = valor.substring(0, 5) + '-' + valor.substring(5, 8);
    }
    input.value = valor;
}

// Máscara para telefone
function aplicarMascaraTelefone(input) {
    let valor = input.value.replace(/\D/g, '');
    if (valor.length > 10) {
        valor = valor.replace(/^(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
    } else if (valor.length > 5) {
        valor = valor.replace(/^(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3');
    } else if (valor.length > 2) {
        valor = valor.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
    }
    input.value = valor;
}

// Buscar CEP
async function buscarCEP(cep) {
    try {
        const response = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
        const data = await response.json();
        
        if (!data.erro) {
            document.getElementById('cidade').value = data.localidade + ' - ' + data.uf;
            document.getElementById('endereco').focus();
        }
    } catch (error) {
        console.error('Erro ao buscar CEP:', error);
    }
}

// Validar formulário
function validarFormulario() {
    const endereco = document.getElementById('endereco').value.trim();
    const cidade = document.getElementById('cidade').value.trim();
    const cep = document.getElementById('cep').value.trim();
    const telefone = document.getElementById('telefone').value.trim();
    
    if (!endereco || !cidade || !cep || !telefone) {
        showMessage('Preencha todos os campos obrigatórios', true);
        return false;
    }
    
    // Validar CEP
    if (cep.length < 9) {
        showMessage('CEP inválido', true);
        return false;
    }
    
    // Validar telefone
    if (telefone.length < 14) {
        showMessage('Telefone inválido', true);
        return false;
    }
    
    return true;
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Máscara para CEP
    const cepInput = document.getElementById('cep');
    cepInput.addEventListener('input', function() {
        aplicarMascaraCEP(this);
    });
    
    // Buscar CEP ao perder foco
    cepInput.addEventListener('blur', function() {
        const cep = this.value.replace(/\D/g, '');
        if (cep.length === 8) {
            buscarCEP(cep);
        }
    });
    
    // Máscara para telefone
    const telefoneInput = document.getElementById('telefone');
    telefoneInput.addEventListener('input', function() {
        aplicarMascaraTelefone(this);
    });
    
    // Submissão do formulário
    const checkoutForm = document.getElementById('checkout-form');
    checkoutForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        if (!validarFormulario()) {
            return;
        }
        
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        // Desabilitar botão e mostrar loading
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="ri-loader-4-line"></i> Processando...';
        
        try {
            const formData = new FormData(this);
            formData.append('finalizar_pedido', '1');
            
            const response = await fetch('checkout.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                document.getElementById('pix-qrcode').src = data.pix_qrcode_url;
                document.getElementById('pix-expiration').textContent = data.pix_data_expiracao;
                document.getElementById('pix-payment-area').style.display = 'block';
                document.getElementById('checkout-form').style.display = 'none';
                document.getElementById('confirm-payment-btn').dataset.pedidoId = data.pedido_id;
            } else {
                showMessage(data.message, true);
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        } catch (error) {
            showMessage('Erro ao processar pedido. Tente novamente.', true);
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    });
});

// Confirmação antes de sair da página
window.addEventListener('beforeunload', function(e) {
    const form = document.getElementById('checkout-form');
    const formData = new FormData(form);
    
    // Verificar se há dados no formulário
    let hasData = false;
    for (let value of formData.values()) {
        if (value.trim()) {
            hasData = true;
            break;
        }
    }
    
    if (hasData) {
        e.preventDefault();
        e.returnValue = '';
    }
});