$(document).ready(function(){
    listar();
});

function listar(){
    $.ajax({
        url: 'paginas/' + pag + '/listar.php',
        method: 'POST',
        dataType: "html",
        success:function(result){
            $("#listar").html(result);
        }
    });
}

// Função para inserir/editar produtos
$("#form").submit(function(e){
    e.preventDefault();
    
    $.ajax({
        url: 'paginas/' + pag + '/inserir.php',
        method: 'POST',
        data: $("#form").serialize(),
        dataType: "html",
        success:function(mensagem){
            if(mensagem.trim() == "Salvo com Sucesso"){
                $('#btn-fechar').click();
                listar();
                limparCamposProduto();
            } else {
                $('#mensagem').addClass('text-danger');
                $('#mensagem').text(mensagem);
            }
        }
    });
});

// Função para excluir produtos
function excluirProduto(id){
    $('#mensagem-excluir').text('Excluindo...');
    
    $.ajax({
        url: 'paginas/' + pag + '/excluir.php',
        method: 'POST',
        data: {id},
        dataType: "html",
        success:function(mensagem){
            if(mensagem.trim() == "Excluído com Sucesso"){
                listar();
            } else {
                $('#mensagem-excluir').addClass('text-danger');
                $('#mensagem-excluir').text(mensagem);
            }
        }
    });
}

// Função para ativar/desativar produtos
function ativarProduto(id, acao){
    $.ajax({
        url: 'paginas/' + pag + '/ativar.php',
        method: 'POST',
        data: {id, acao},
        dataType: "html",
        success:function(mensagem){
            if(mensagem.trim() == "Ativado com Sucesso" || mensagem.trim() == "Desativado com Sucesso"){
                listar();
            } else {
                $('#mensagem-excluir').addClass('text-danger');
                $('#mensagem-excluir').text(mensagem);
            }
        }
    });
}

// Função para limpar campos do formulário de produtos
function limparCamposProduto(){
    $('#id').val('');
    $('#nome').val('');
    $('#preco').val('');
    $('#categoria_id').val('');
    $('#tipo_id').val('');
    $('#descricao').val('');
    $('#imagem').val('');
    $('#estoque').val('');
    $('#titulo_inserir').text('Inserir Produto');
    $('#mensagem').text('');
}

// Função para carregar categorias
function carregarCategoriasProduto(){
    $.ajax({
        url: 'paginas/' + pag + '/carregar_categorias.php',
        method: 'POST',
        dataType: "html",
        success:function(result){
            $("#categoria_id").html(result);
        }
    });
}

// Função para carregar tipos
function carregarTiposProduto(){
    $.ajax({
        url: 'paginas/' + pag + '/carregar_tipos.php',
        method: 'POST',
        dataType: "html",
        success:function(result){
            $("#tipo_id").html(result);
        }
    });
}

// Função para editar produtos
function editarProduto(id, nome, preco, categoria_id, tipo_id, descricao, imagem, estoque){
    $('#mensagem').text('');
    $('#titulo_inserir').text('Editar Produto');

    $('#id').val(id);
    $('#nome').val(nome);
    $('#preco').val(preco);
    $('#descricao').val(descricao);
    $('#imagem').val(imagem);
    $('#estoque').val(estoque);
    
    // Carregar categorias e tipos específicos para produtos
    carregarCategoriasProduto();
    carregarTiposProduto();
    
    // Aguardar um pouco para garantir que os selects foram carregados
    setTimeout(function(){
        $('#categoria_id').val(categoria_id);
        $('#tipo_id').val(tipo_id);
    }, 500);

    $('#modalForm').modal('show');
}

// Função para mostrar dados do produto
function mostrarProduto(nome, preco, categoria, tipo, estoque, ativo, data, descricao, imagem){
    $('#titulo_dados').text(nome);
    $('#preco_dados').text(preco);
    $('#categoria_dados').text(categoria);
    $('#tipo_dados').text(tipo);
    $('#estoque_dados').text(estoque);
    $('#ativo_dados').text(ativo);
    $('#data_dados').text(data);
    $('#descricao_dados').text(descricao);
    $('#imagem_dados').attr("src", imagem);

    $('#modalDados').modal('show');
}

// Eventos para fechar modais e limpar campos
$('#btn-fechar').click(function(){
    $('#mensagem').text('');
    $('#mensagem').removeClass('text-danger');
});

$('#modalForm').on('hidden.bs.modal', function(){
    limparCamposProduto();
});

// Compatibilidade com chamadas antigas
function excluir(id){
    excluirProduto(id);
}

function ativar(id, acao){
    ativarProduto(id, acao);
}

function editar(id, nome, preco, categoria_id, tipo_id, descricao, imagem, estoque){
    editarProduto(id, nome, preco, categoria_id, tipo_id, descricao, imagem, estoque);
}

function mostrar(nome, preco, categoria, tipo, estoque, ativo, data, descricao, imagem){
    mostrarProduto(nome, preco, categoria, tipo, estoque, ativo, data, descricao, imagem);
}

function limparCampos(){
    limparCamposProduto();
}

function carregarCategorias(){
    carregarCategoriasProduto();
}

function carregarTipos(){
    carregarTiposProduto();
}