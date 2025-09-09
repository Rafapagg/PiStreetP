<?php
require_once("../../../config.php");

try {
    $query = $pdo->query("SELECT * FROM tipos_produto WHERE ativo = true ORDER BY nome ASC");
    $tipos = $query->fetchAll(PDO::FETCH_ASSOC);
    
    echo '<option value="">Selecione um tipo</option>';
    
    foreach($tipos as $tipo) {
        echo '<option value="'.$tipo['id'].'">'.htmlspecialchars($tipo['nome']).'</option>';
    }
    
} catch (Exception $e) {
    echo '<option value="">Erro ao carregar tipos</option>';
}
?>