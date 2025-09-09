<?php
    $pag = 'produtos_admin';
?>
<a type="button" class="btn btn-primary" data-toggle="modal" data-target="#modalForm" onclick="limparCamposProduto()">
    <span class="fa fa-plus"></span> Novo Produto
</a>

<div class="bs-example widget-shadow" style="padding:15px" id="listar">
    <!-- Conteúdo será carregado via AJAX -->
</div>

<!-- Modal Formulário -->
<div class="modal fade" id="modalForm" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="exampleModalLabel"><span id="titulo_inserir">Inserir Produto</span></h4>
                <button id="btn-fechar" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -25px">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="form">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <label>Nome *</label>
                            <input type="text" class="form-control" id="nome" name="nome" placeholder="Nome do Produto" required>
                        </div>
                        <div class="col-md-6">
                            <label>Preço *</label>
                            <input type="number" step="0.01" class="form-control" id="preco" name="preco" placeholder="0.00" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <label>Categoria *</label>
                            <select class="form-control" id="categoria_id" name="categoria_id" required>
                                <option value="">Selecione uma categoria</option>
                                <!-- Opções serão preenchidas via AJAX -->
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label>Tipo *</label>
                            <select class="form-control" id="tipo_id" name="tipo_id" required>
                                <option value="">Selecione um tipo</option>
                                <!-- Opções serão preenchidas via AJAX -->
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <label>Imagem URL</label>
                            <input type="text" class="form-control" id="imagem" name="imagem" placeholder="URL da imagem">
                        </div>
                        <div class="col-md-6">
                            <label>Estoque *</label>
                            <input type="number" class="form-control" id="estoque" name="estoque" placeholder="Quantidade em estoque" value="0" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <label>Descrição</label>
                            <textarea class="form-control" id="descricao" name="descricao" placeholder="Descrição do produto" rows="3"></textarea>
                        </div>
                    </div>
                    <input type="hidden" class="form-control" id="id" name="id">
                    <br>
                    <small><div id="mensagem" align="center"></div></small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Salvar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Dados -->
<div class="modal fade" id="modalDados" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="exampleModalLabel"><span id="titulo_dados"></span></h4>
                <button id="btn-fechar-dados" type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin-top: -25px">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row" style="margin-top: 0px">
                    <div class="col-md-6" style="margin-bottom: 5px">
                        <span><b>Preço: </b></span>
                        <span id="preco_dados"></span>
                    </div>
                    <div class="col-md-6" style="margin-bottom: 5px">
                        <span><b>Categoria: </b></span><span id="categoria_dados"></span>
                    </div>
                    <div class="col-md-6" style="margin-bottom: 5px">
                        <span><b>Tipo: </b></span><span id="tipo_dados"></span>
                    </div>
                    <div class="col-md-6" style="margin-bottom: 5px">
                        <span><b>Estoque: </b></span><span id="estoque_dados"></span>
                    </div>
                    <div class="col-md-6" style="margin-bottom: 5px">
                        <span><b>Ativo: </b></span><span id="ativo_dados"></span>
                    </div>
                    <div class="col-md-6" style="margin-bottom: 5px">
                        <span><b>Data Cadastro: </b></span><span id="data_dados"></span>
                    </div>
                    <div class="col-md-12" style="margin-bottom: 5px">
                        <span><b>Descrição: </b></span><span id="descricao_dados"></span>
                    </div>
                    <div class="col-md-12" style="margin-bottom: 5px">
                        <div align="center">
                            <img src="" id="imagem_dados" width="200px" style="max-height: 200px; display: none;">
                            <div id="sem_imagem" style="display: none; color: #666;">Nenhuma imagem disponível</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    var pag = "<?=$pag?>";
    
    $(document).ready(function(){
        listar();
        
        // Carregar categorias e tipos ao abrir o modal
        $('#modalForm').on('show.bs.modal', function (e) {
            carregarCategoriasProduto();
            carregarTiposProduto();
        });
        
        // Submissão do formulário
        $('#form').submit(function(e) {
            e.preventDefault();
            
            var formData = new FormData(this);
            
            $.ajax({
                url: 'paginas/' + pag + '/inserir.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(mensagem) {
                    $('#mensagem').removeClass();
                    if(mensagem.trim() == "Salvo com Sucesso") {
                        $('#mensagem').addClass('text-success');
                        $('#mensagem').text(mensagem);
                        setTimeout(function() {
                            $('#modalForm').modal('hide');
                            listar();
                        }, 1500);
                    } else {
                        $('#mensagem').addClass('text-danger');
                        $('#mensagem').text(mensagem);
                    }
                },
                error: function() {
                    $('#mensagem').addClass('text-danger');
                    $('#mensagem').text('Erro ao processar solicitação');
                }
            });
        });
    });
    
    function listar() {
        $.ajax({
            url: 'paginas/' + pag + '/listar.php',
            method: 'GET',
            dataType: "html",
            success: function(result) {
                $("#listar").html(result);
            }
        });
    }
    
    // Funções específicas para produtos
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
    
    function limparCamposProduto(){
        $('#id').val('');
        $('#nome').val('');
        $('#preco').val('');
        $('#categoria_id').val('');
        $('#tipo_id').val('');
        $('#descricao').val('');
        $('#imagem').val('');
        $('#estoque').val('0');
        $('#titulo_inserir').text('Inserir Produto');
        $('#mensagem').text('');
    }
    
    function editarProduto(id, nome, preco, categoria_id, tipo_id, descricao, imagem, estoque){
        $('#mensagem').text('');
        $('#titulo_inserir').text('Editar Produto');

        $('#id').val(id);
        $('#nome').val(nome);
        $('#preco').val(preco);
        $('#descricao').val(descricao);
        $('#imagem').val(imagem);
        $('#estoque').val(estoque);
        
        // Carregar categorias e tipos
        carregarCategoriasProduto();
        carregarTiposProduto();
        
        // Aguardar um pouco para garantir que os selects foram carregados
        setTimeout(function(){
            $('#categoria_id').val(categoria_id);
            $('#tipo_id').val(tipo_id);
        }, 500);

        $('#modalForm').modal('show');
    }

    function mostrarProduto(nome, preco, categoria, tipo, estoque, ativo, data, descricao, imagem){
        $('#titulo_dados').text(nome);
        $('#preco_dados').text(preco);
        $('#categoria_dados').text(categoria);
        $('#tipo_dados').text(tipo);
        $('#estoque_dados').text(estoque);
        $('#ativo_dados').text(ativo);
        $('#data_dados').text(data);
        $('#descricao_dados').text(descricao);
        
        if(imagem && imagem.trim() !== '') {
            $('#imagem_dados').attr("src", imagem).show();
            $('#sem_imagem').hide();
        } else {
            $('#imagem_dados').hide();
            $('#sem_imagem').show();
        }

        $('#modalDados').modal('show');
    }

    function excluirProduto(id){
        if(!confirm('Tem certeza que deseja excluir este produto?')) {
            return;
        }
        
        $.ajax({
            url: 'paginas/' + pag + '/excluir.php',
            method: 'POST',
            data: {id: id},
            dataType: "html",
            success: function(mensagem){
                if(mensagem.trim() == "Excluído com Sucesso"){
                    listar();
                } else {
                    alert(mensagem);
                }
            }
        });
    }

    function ativarProduto(id, acao){
        $.ajax({
            url: 'paginas/' + pag + '/ativar.php',
            method: 'POST',
            data: {id: id, acao: acao},
            dataType: "html",
            success: function(mensagem){
                if(mensagem.trim() == "Ativado com Sucesso" || mensagem.trim() == "Desativado com Sucesso"){
                    listar();
                } else {
                    alert(mensagem);
                }
            }
        });
    }
</script>