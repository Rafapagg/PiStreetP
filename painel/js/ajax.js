$(document).ready(function(){
    listar();
});

function listar(){
    $.ajax({
        url: 'paginas/' + pag + '/listar.php',
        method: 'POST',
        data: {},
        dataType: "html",
        success: function(result){
            $("#listar").html(result);
        }
    });
}

// Submissão do Formulário
$("#form").submit(function (event) {
    event.preventDefault();
    const formData = new FormData(this);

    $.ajax({
        url: 'paginas/' + pag + '/inserir.php',
        type: 'POST',
        data: formData,
        success: function (mensagem) {
            $('#mensagem').removeClass();
            if (mensagem.trim() === "Salvo com Sucesso") {
                // Não precisa resetar o form aqui, o evento 'hidden.bs.modal' cuidará disso.
                $('#btn-fechar').click();
                listar();
            } else {
                $('#mensagem').addClass('text-danger').text(mensagem);
            }
        },
        cache: false,
        contentType: false,
        processData: false
    });
});

function excluir(id) {
    // A sua lógica de exclusão com 'confirm' está ótima e foi mantida.
    // Para maior consistência, usei o dropdown de confirmação do seu HTML.
    // Se preferir o 'confirm', pode descomentar a linha abaixo e remover a chamada do dropdown em listar.php
    // if (confirm("Deseja realmente excluir este pedido?")) {
        $.ajax({
            url: 'paginas/' + pag + '/excluir.php',
            type: 'POST',
            data: { id: id },
            success: function (mensagem) {
                if (mensagem.trim() === "Excluído com Sucesso") {
                    listar();
                } else {
                    // Em vez de alert, podemos usar um modal de erro no futuro.
                    alert("Erro: " + mensagem);
                }
            }
        });
    // }
}


// ##### FUNÇÃO EDITAR ATUALIZADA #####
function editar(id, usuario_id, status, endereco_entrega) {
    $('#mensagem').text('');
    $('#titulo_inserir').text('Editar Pedido');
    $('#id').val(id);
    $('#usuario_id').val(usuario_id);
    $('#status').val(status);
    $('#endereco_entrega').val(endereco_entrega);

    $('#pedido_itens').empty();
    itemIndex = 0;

    $.ajax({
        url: 'paginas/' + pag + '/buscar_dados.php',
        method: 'POST',
        data: { id: id },
        dataType: 'json',
        success: function(response) {
            if (response.itens) {
                response.itens.forEach(item => {
                    // MODIFICADO: Agora passa o 'item.tamanho' como quarto parâmetro.
                    // Isso fará com que o tamanho correto seja selecionado no formulário de edição.
                    adicionarItem(item.produto_id, item.quantidade, parseFloat(item.preco_unitario), item.tamanho);
                });
            }
            $('#modalForm').modal('show');
        }
    });
}


// ##### FUNÇÃO MOSTRAR ATUALIZADA #####
function mostrar(id) {
    $.ajax({
        url: 'paginas/' + pag + '/buscar_dados.php',
        method: 'POST',
        data: { id: id },
        dataType: 'json',
        success: function(response) {
            if (response.error) {
                alert(response.error);
                return;
            }

            const pedido = response.pedido;
            const itens = response.itens;
            
            $('#titulo_dados').text(`Pedido #${pedido.id}`);
            
            let html = `
                <p><strong>Cliente:</strong> ${pedido.nome_usuario}</p>
                <p><strong>Endereço:</strong> ${pedido.endereco_entrega}</p>
                <p><strong>Status:</strong> ${pedido.status}</p>
                <p><strong>Total:</strong> R$ ${parseFloat(pedido.total).toFixed(2).replace('.', ',')}</p>
                <hr>
                <h5>Itens do Pedido</h5>
                <table class="table table-sm table-bordered">
                    <thead style="background-color: #f2f2f2;">
                        <tr>
                            <th>Produto</th>
                            <th>Tamanho</th> <th>Qtd.</th>
                            <th>Preço Unit.</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            itens.forEach(item => {
                const subtotal = parseFloat(item.subtotal).toFixed(2).replace('.', ',');
                const preco = parseFloat(item.preco_unitario).toFixed(2).replace('.', ',');
                html += `
                        <tr>
                            <td>${item.nome_produto}</td>
                            <td>${item.tamanho}</td> <td>${item.quantidade}</td>
                            <td>R$ ${preco}</td>
                            <td>R$ ${subtotal}</td>
                        </tr>
                `;
            });

            html += `
                    </tbody>
                </table>
            `;

            $('#corpo_dados').html(html);
            $('#modalDados').modal('show');
        }
    });
}


// Adiciona um listener para limpar o formulário sempre que o modal for fechado
$('#modalForm').on('hidden.bs.modal', function () {
    $('#form')[0].reset();
    $('#pedido_itens').empty();
    itemIndex = 0;
    $('#id').val('');
    $('#titulo_inserir').text('Novo Pedido');
    $('#mensagem').text('').removeClass('text-danger');
});