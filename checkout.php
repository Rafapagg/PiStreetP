<?php
// ========================================================================
// INÍCIO - BLOCO DE DEPURAÇÃO
// ========================================================================
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// ========================================================================
// FIM - BLOCO DE DEPURAÇÃO
// ========================================================================

// Inclui o autoload do Composer para carregar as bibliotecas
require_once 'vendor/autoload.php';
require_once 'config.php';

// Importa as classes necessárias da biblioteca de QR Code (versão 4.x)
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelMedium;
use Endroid\QrCode\Writer\PngWriter;

// ========================================================================
// INÍCIO - FUNÇÕES AUXILIARES PARA GERAÇÃO DO PIX (CORRIGIDAS)
// ========================================================================

/**
 * Formata um campo do payload PIX (BR Code) com ID, tamanho e valor.
 * @param string $id O ID do campo (ex: '00', '26', '54').
 * @param string $valor O valor do campo.
 * @return string
 */
function formatarCampo($id, $valor) {
    // Garante que o tamanho do valor tenha sempre 2 dígitos (ex: '08' em vez de '8')
    $tamanho = str_pad(strlen($valor), 2, '0', STR_PAD_LEFT);
    return $id . $tamanho . $valor;
}

/**
 * Remove acentos e caracteres especiais, mantendo apenas letras, números e espaços.
 * Corrigida para manter espaços e remover apenas caracteres não alfanuméricos
 * @param string $string A string de entrada.
 * @return string
 */
function removerAcentos($string) {
    // Remove acentos primeiro
    $string = iconv('UTF-8', 'ASCII//TRANSLIT', $string);
    // Remove caracteres especiais, mantendo apenas letras, números e espaços
    $string = preg_replace('/[^A-Za-z0-9 ]/', '', $string);
    // Remove espaços múltiplos
    $string = preg_replace('/\s+/', ' ', $string);
    return trim($string);
}

/**
 * Calcula o CRC16 (Cyclic Redundancy Check) para o payload PIX.
 * Corrigida para usar o algoritmo correto do PIX
 * @param string $payload O payload sem o CRC16.
 * @return string
 */
function calcularCRC16($payload) {
    $payload .= '6304'; // Adiciona o ID e tamanho do CRC16 no final
    $crc = 0xFFFF;
    $polynomial = 0x1021;
    
    for ($i = 0; $i < strlen($payload); $i++) {
        $crc ^= (ord($payload[$i]) << 8);
        for ($j = 0; $j < 8; $j++) {
            if ($crc & 0x8000) {
                $crc = (($crc << 1) ^ $polynomial) & 0xFFFF;
            } else {
                $crc = ($crc << 1) & 0xFFFF;
            }
        }
    }
    // Retorna o resultado em hexadecimal maiúsculo com 4 caracteres
    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}

// ========================================================================
// FIM - FUNÇÕES AUXILIARES
// ========================================================================

// Verificar se usuário está logado
if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

// Pega o ID da sessão de forma segura usando a função de config.php
$user = getLoggedUser(); 
if (!$user || !isset($user['id'])) {
    header('Location: index.php');
    exit;
}
$user_id = $user['id'];

// Verificar se há itens no carrinho antes de processar
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM carrinho WHERE usuario_id = ?");
    $stmt->execute([$user_id]);
    if ($stmt->fetchColumn() == 0) {
        header('Location: carrinho.php');
        exit;
    }
}

// Processar o pedido quando o formulário for enviado
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['finalizar_pedido'])) {
    
    $response = array();
    
    // Validar dados do formulário de entrega
    $endereco = trim($_POST['endereco'] ?? '');
    $cidade = trim($_POST['cidade'] ?? '');
    $cep = trim($_POST['cep'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    
    if (empty($endereco) || empty($cidade) || empty($cep) || empty($telefone)) {
        $response = ['success' => false, 'message' => 'Preencha todos os campos de entrega obrigatórios.'];
    } else {
        try {
            $pdo->beginTransaction();
            
            // 1. Buscar itens do carrinho e verificar estoque
            $stmt = $pdo->prepare("
                SELECT c.quantidade, p.nome, p.preco, p.estoque, p.id as produto_id, (c.quantidade * p.preco) as subtotal
                FROM carrinho c JOIN produtos p ON c.produto_id = p.id
                WHERE c.usuario_id = ?
            ");
            $stmt->execute([$user_id]);
            $itens = $stmt->fetchAll();
            
            if (empty($itens)) {
                throw new Exception('Seu carrinho está vazio.');
            }
            
            foreach ($itens as $item) {
                if ($item['quantidade'] > $item['estoque']) {
                    throw new Exception("Estoque insuficiente para o produto: " . htmlspecialchars($item['nome']));
                }
            }
            
            // 2. Calcular total
            $total = array_sum(array_column($itens, 'subtotal'));
            $frete = $total >= 199 ? 0 : 15;
            $total_com_frete = $total + $frete;
            
            // 3. Montar endereço completo
            $endereco_completo = "$endereco, $cidade, CEP: $cep, Tel: $telefone";
            
            // ========================================================================
            // INÍCIO - GERAÇÃO DO PAYLOAD PIX E QR CODE (CORRIGIDA)
            // ========================================================================
            
            // Gerar um identificador único para a transação (máximo 25 caracteres)
            $txid = substr('PED' . $user_id . time(), 0, 25);

            // Validar e limitar nomes conforme especificação PIX
            $nome_recebedor = substr(removerAcentos(strtoupper(PIX_NOME_RECEBEDOR)), 0, 25);
            $cidade_recebedor = substr(removerAcentos(strtoupper(PIX_CIDADE_RECEBEDOR)), 0, 15);
            
            // Formatar valor com 2 casas decimais (obrigatório no PIX)
            $valor_formatado = number_format($total_com_frete, 2, '.', '');
            
            // Montagem do payload (BR Code) seguindo rigorosamente a especificação
            $payload = '';
            
            // Campo 00: Payload Format Indicator (obrigatório)
            $payload .= formatarCampo('00', '01');
            
            // Campo 01: Point of Initiation Method (opcional, se presente deve ser '11' ou '12')
            $payload .= formatarCampo('01', '12'); // 12 = pode ser usado múltiplas vezes
            
            // Campo 26: Merchant Account Information - PIX (obrigatório)
            $pix_info = '';
            $pix_info .= formatarCampo('00', 'br.gov.bcb.pix'); // GUI obrigatório
            $pix_info .= formatarCampo('01', PIX_CHAVE); // Chave PIX
            // Campo 02 (txid) é opcional, mas recomendado
            if (!empty($txid)) {
                $pix_info .= formatarCampo('02', $txid);
            }
            $payload .= formatarCampo('26', $pix_info);
            
            // Campo 52: Merchant Category Code (obrigatório)
            $payload .= formatarCampo('52', '0000');
            
            // Campo 53: Transaction Currency (obrigatório) - 986 = Real Brasileiro
            $payload .= formatarCampo('53', '986');
            
            // Campo 54: Transaction Amount (opcional, mas recomendado)
            $payload .= formatarCampo('54', $valor_formatado);
            
            // Campo 58: Country Code (obrigatório)
            $payload .= formatarCampo('58', 'BR');
            
            // Campo 59: Merchant Name (obrigatório)
            $payload .= formatarCampo('59', $nome_recebedor);
            
            // Campo 60: Merchant City (obrigatório)
            $payload .= formatarCampo('60', $cidade_recebedor);
            
            // Campo 62: Additional Data Field Template (opcional)
            if (!empty($txid)) {
                $additional_data = formatarCampo('05', $txid); // Reference Label
                $payload .= formatarCampo('62', $additional_data);
            }
            
            // Campo 63: CRC16 será adicionado pela função calcularCRC16
            $crc16 = calcularCRC16($payload);
            $pix_copia_e_cola = $payload . '63' . '04' . $crc16;

            // Gerar QR Code usando a nova API do endroid/qr-code versão 4.x
            $result = Builder::create()
                ->writer(new PngWriter())
                ->data($pix_copia_e_cola)
                ->encoding(new Encoding('UTF-8'))
                ->errorCorrectionLevel(new ErrorCorrectionLevelMedium())
                ->size(300)
                ->margin(10)
                ->build();

            $pix_qrcode_data_uri = $result->getDataUri();

            // Definir tempo de expiração do PIX (ex: 30 minutos)
            $pix_data_expiracao = (new DateTime())->add(new DateInterval('PT30M'));
            
            // ========================================================================
            // FIM - GERAÇÃO DO PAYLOAD PIX
            // ========================================================================
            
            // 4. Criar o pedido no banco de dados
            $stmt = $pdo->prepare("
                INSERT INTO pedidos (usuario_id, total, endereco_entrega, metodo_pagamento, pix_qrcode_url, pix_copia_e_cola, pix_data_expiracao, txid, status) 
                VALUES (?, ?, ?, 'pix', ?, ?, ?, ?, 'aguardando_pagamento')
            ");
            $stmt->execute([$user_id, $total_com_frete, $endereco_completo, $pix_qrcode_data_uri, $pix_copia_e_cola, $pix_data_expiracao->format('Y-m-d H:i:s'), $txid]);
            $pedido_id = $pdo->lastInsertId();

            // 5. Inserir os itens do pedido na tabela 'pedido_itens' e atualizar estoque
            $stmt_item = $pdo->prepare("
                INSERT INTO pedido_itens (pedido_id, produto_id, quantidade, preco_unitario, subtotal) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt_estoque = $pdo->prepare("UPDATE produtos SET estoque = estoque - ? WHERE id = ?");

            foreach ($itens as $item) {
                $stmt_item->execute([$pedido_id, $item['produto_id'], $item['quantidade'], $item['preco'], $item['subtotal']]);
                $stmt_estoque->execute([$item['quantidade'], $item['produto_id']]);
            }
            
            // 6. Limpar o carrinho do usuário
            $stmt = $pdo->prepare("DELETE FROM carrinho WHERE usuario_id = ?");
            $stmt->execute([$user_id]);
            
            $pdo->commit();
            
            // 7. Preparar a resposta de sucesso para o JavaScript
            $response = [
                'success' => true,
                'pedido_id' => $pedido_id,
                'pix_qrcode_url' => $pix_qrcode_data_uri,
                'pix_copia_e_cola' => $pix_copia_e_cola,
                'pix_data_expiracao' => $pix_data_expiracao->format('d/m/Y H:i'),
                'txid' => $txid,
                'valor' => $valor_formatado
            ];
            
        } catch (Exception $e) {
            $pdo->rollback();
            $response = ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    // Retorna a resposta em formato JSON para o front-end
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// O restante do arquivo permanece igual...
// Buscar itens do carrinho para exibir no resumo
$stmt = $pdo->prepare("
    SELECT c.*, p.nome, p.preco, p.imagem, (c.quantidade * p.preco) as subtotal
    FROM carrinho c JOIN produtos p ON c.produto_id = p.id
    WHERE c.usuario_id = ? ORDER BY c.data_adicionado DESC
");
$stmt->execute([$user_id]);
$itens_carrinho = $stmt->fetchAll();

// Calcular totais para exibição
$subtotal = array_sum(array_column($itens_carrinho, 'subtotal'));
$frete = $subtotal >= 199 ? 0 : 15;
$total = $subtotal + $frete;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet" />
    <link rel="stylesheet" href="css/styles.css" />
    <style>
        .form-help {
            font-size: 0.85em;
            color: #6c757d;
            margin-top: 4px;
            display: block;
        }
        .form-group input:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
            transition: all 0.3s ease;
        }
        .form-group input.valid {
            border-color: #28a745;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }
        .form-group input.invalid {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
        }
        .form-group input {
            transition: all 0.3s ease;
        }
    </style>
    <title>Checkout | UrbanStyle</title>
</head>
<body>
    <header class="header-simple">
    </header>

    <section class="checkout-section">
        <div class="section__container">
            <h1 class="section__header">Finalizar Compra</h1>
            
            <div class="checkout-content">
                <div class="checkout-form">
                    <h2>Dados de Entrega</h2>
                    <form id="checkout-form">
                        <div class="form-group">
                            <label for="endereco">Endereço Completo *</label>
                            <input type="text" id="endereco" name="endereco" required placeholder="Rua, número, complemento, bairro" />
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cidade">Cidade *</label>
                                <input type="text" id="cidade" name="cidade" required />
                            </div>
                            <div class="form-group">
                                <label for="cep">CEP *</label>
                                <input type="text" id="cep" name="cep" required placeholder="00000-000" maxlength="9" />
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="telefone">Telefone *</label>
                            <input type="tel" id="telefone" name="telefone" required placeholder="(00) 00000-0000" />
                        </div>
                        <h2>Pagamento</h2>
                        <div class="payment-method">
                            <input type="radio" id="pix" name="payment_method" value="pix" checked>
                            <label for="pix"><i class="ri-qr-code-line"></i> PIX</label>
                        </div>
                        <button type="submit" class="btn btn-finalizar">
                            <i class="ri-secure-payment-line"></i>
                            Finalizar e Pagar com PIX
                        </button>
                    </form>
                    
                    <div id="pix-payment-area" style="display: none; margin-top: 20px; border-top: 1px solid #ddd; padding-top: 20px;">
                        <h3 style="color: #4CAF50;">Pedido Recebido! Pague para confirmar.</h3>
                        <p>Escaneie o QR Code abaixo com o app do seu banco.</p>
                        <img id="pix-qrcode" src="" alt="PIX QR Code" style="max-width: 300px; margin: 15px auto; display: block; border: 2px solid #4CAF50; border-radius: 8px; padding: 10px; background: white;">
                        
                        <div style="margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 8px; border-left: 4px solid #4CAF50;">
                            <p style="margin: 0 0 10px 0; font-weight: bold; color: #333;">Código Copia e Cola PIX:</p>
                            <textarea id="pix-copia-e-cola" rows="4" style="width: 100%; font-family: monospace; font-size: 12px; word-break: break-all; padding: 10px; border: 1px solid #ddd; border-radius: 4px; background: white;" readonly></textarea>
                            <button id="copy-pix-code-btn" class="btn" style="background-color: #4CAF50; color: white; margin-top: 10px; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer;">
                                <i class="ri-file-copy-line"></i> Copiar Código PIX
                            </button>
                        </div>
                        
                        <div style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 15px; margin: 20px 0;">
                            <p style="margin: 0; font-weight: bold; color: #856404;">
                                <i class="ri-time-line"></i> Este código expira em: 
                                <span id="pix-expiration" style="color: #d9534f;"></span>
                            </p>
                        </div>
                        
                        <div style="text-align: center; margin-top: 25px;">
                            <a href="meus-pedidos.php" id="payment-done-btn" class="btn" style="background-color: #007bff; color: white; text-decoration: none; padding: 12px 24px; border-radius: 4px; display: inline-block;">
                                <i class="ri-check-line"></i> Já paguei, ver meus pedidos
                            </a>
                        </div>
                    </div>

                    <div class="message" id="checkout-message" style="display: none; margin-top: 15px;"></div>
                </div>
                
                <div class="checkout-resumo">
                    <div class="resumo-box">
                        <h3>Resumo do Pedido</h3>
                        <div class="resumo-produtos">
                            <?php foreach ($itens_carrinho as $item): ?>
                                <div class="resumo-produto">
                                    <img src="<?php echo htmlspecialchars($item['imagem']); ?>" alt="<?php echo htmlspecialchars($item['nome']); ?>" />
                                    <div class="produto-info">
                                        <h4><?php echo htmlspecialchars($item['nome']); ?></h4>
                                        <p>Qtd: <?php echo $item['quantidade']; ?></p>
                                        <span class="preco"><?php echo formatPrice($item['subtotal']); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="resumo-totais">
                            <div class="resumo-linha">
                                <span>Subtotal:</span>
                                <span><?php echo formatPrice($subtotal); ?></span>
                            </div>
                            <div class="resumo-linha">
                                <span>Frete:</span>
                                <span><?php echo $frete == 0 ? 'Grátis' : formatPrice($frete); ?></span>
                            </div>
                            <div class="resumo-linha total">
                                <span>Total:</span>
                                <span><?php echo formatPrice($total); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
    </footer>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const checkoutForm = document.getElementById('checkout-form');
        const pixPaymentArea = document.getElementById('pix-payment-area');
        const checkoutMessage = document.getElementById('checkout-message');
        const submitButton = checkoutForm.querySelector('button[type="submit"]');

        checkoutForm.addEventListener('submit', function(e) {
            e.preventDefault();
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="ri-loader-4-line ri-spin"></i> Processando...';

            const formData = new FormData(checkoutForm);
            formData.append('finalizar_pedido', '1');

            fetch('checkout.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Esconde o formulário e mostra a área de pagamento PIX
                    checkoutForm.style.display = 'none';
                    pixPaymentArea.style.display = 'block';

                    // Preenche os dados do PIX retornados pelo PHP
                    document.getElementById('pix-qrcode').src = data.pix_qrcode_url;
                    document.getElementById('pix-copia-e-cola').value = data.pix_copia_e_cola;
                    document.getElementById('pix-expiration').textContent = data.pix_data_expiracao;
                    
                    // Log para debug (remover em produção)
                    console.log('PIX Code gerado:', data.pix_copia_e_cola);
                    console.log('TXID:', data.txid);
                    console.log('Valor:', data.valor);
                    
                    // Atualiza o contador do carrinho no header para 0
                    const cartCount = document.getElementById('cart-count');
                    if (cartCount) {
                        cartCount.textContent = '0';
                    }

                } else {
                    // Exibe a mensagem de erro
                    checkoutMessage.textContent = data.message || 'Ocorreu um erro. Tente novamente.';
                    checkoutMessage.className = 'message error';
                    checkoutMessage.style.display = 'block';
                    submitButton.disabled = false;
                    submitButton.innerHTML = '<i class="ri-secure-payment-line"></i> Finalizar e Pagar com PIX';
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                checkoutMessage.textContent = 'Erro de conexão. Verifique sua internet e tente novamente.';
                checkoutMessage.className = 'message error';
                checkoutMessage.style.display = 'block';
                submitButton.disabled = false;
                submitButton.innerHTML = '<i class="ri-secure-payment-line"></i> Finalizar e Pagar com PIX';
            });
        });

        // Funcionalidade do botão de copiar
        const copyBtn = document.getElementById('copy-pix-code-btn');
        const pixCodeTextarea = document.getElementById('pix-copia-e-cola');
        
        copyBtn.addEventListener('click', function() {
            pixCodeTextarea.select();
            pixCodeTextarea.setSelectionRange(0, 99999); // Para mobile
            
            try {
                document.execCommand('copy');
                copyBtn.innerHTML = '<i class="ri-check-line"></i> Copiado!';
                copyBtn.style.backgroundColor = '#28a745';
                setTimeout(() => {
                    copyBtn.innerHTML = '<i class="ri-file-copy-line"></i> Copiar Código PIX';
                    copyBtn.style.backgroundColor = '#4CAF50';
                }, 2000);
            } catch (err) {
                console.error('Erro ao copiar:', err);
                copyBtn.textContent = 'Erro ao copiar';
            }
        });

        // Formatação automática do CEP
        const cepInput = document.getElementById('cep');
        cepInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 5) {
                value = value.substring(0, 5) + '-' + value.substring(5, 8);
            }
            e.target.value = value;
        });

        // Formatação automática do telefone
        const telefoneInput = document.getElementById('telefone');
        telefoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 10) {
                value = value.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
            } else if (value.length > 5) {
                value = value.replace(/(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3');
            } else if (value.length > 2) {
                value = value.replace(/(\d{2})(\d{0,5})/, '($1) $2');
            }
            e.target.value = value;
        });
    });
    </script>
</body>
</html>