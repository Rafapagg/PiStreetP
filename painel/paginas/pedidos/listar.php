<?php
require_once("../../../config.php");
$tabela = 'pedidos';

$query = $pdo->query("SELECT p.*, u.nome as nome_usuario FROM $tabela p JOIN usuarios u ON p.usuario_id = u.id ORDER BY p.id DESC");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$linhas = count($res);

if ($linhas > 0) {
    echo <<<HTML
    <small>
        <table class="table table-hover" id="tabela">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Usuário</th>
                    <th>Total</th>
                    <th class="esc">Status</th>
                    <th class="esc">Data</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
    HTML;

    for ($i = 0; $i < $linhas; $i++) {
        $id = $res[$i]['id'];
        $usuario_id = $res[$i]['usuario_id'];
        $nome_usuario = htmlspecialchars($res[$i]['nome_usuario'], ENT_QUOTES);
        $total = 'R$ ' . number_format($res[$i]['total'], 2, ',', '.');
        $status = ucfirst($res[$i]['status']);
        $endereco_entrega = htmlspecialchars($res[$i]['endereco_entrega'], ENT_QUOTES);
        $data_pedido = implode('/', array_reverse(explode('-', substr($res[$i]['data_pedido'], 0, 10))));

        echo <<<HTML
            <tr>
                <td>{$id}</td>
                <td>{$nome_usuario}</td>
                <td>{$total}</td>
                <td class="esc">{$status}</td>
                <td class="esc">{$data_pedido}</td>
                <td>
                    <big><a href="#" onclick="editar('{$id}', '{$usuario_id}', '{$res[$i]['status']}', '{$endereco_entrega}')" title="Editar Dados"><i class="fa fa-edit text-primary"></i></a></big>

                    <li class="dropdown head-dpdn2" style="display: inline-block;">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><big><i class="fa fa-trash-o text-danger"></i></big></a>
                        <ul class="dropdown-menu" style="margin-left: -230px;">
                            <li>
                                <div class="notification_desc2">
                                    <p>Confirmar Exclusão? <a href="#" onclick="excluir('{$id}')"><span class="text-danger">Sim</span></a></p>
                                </div>
                            </li>
                        </ul>
                    </li>

                    <big><a href="#" onclick="mostrar('{$id}')" title="Ver Detalhes"><i class="fa fa-info-circle text-primary"></i></a></big>
                </td>
            </tr>
        HTML;
    }

    echo <<<HTML
            </tbody>
        </table>
    </small>
    HTML;
} else {
    echo '<small>Nenhum Pedido Encontrado</small>';
}
?>

<script type="text/javascript">
    $(document).ready(function() {
        $('#tabela').DataTable({
            "language": { "url": "//cdn.datatables.net/plug-ins/2.3.1/i18n/pt-BR.json" },
            "ordering": false,
            "stateSave": true
        });
    });
</script>