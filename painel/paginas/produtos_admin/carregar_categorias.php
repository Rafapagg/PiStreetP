<?php
require_once("../../../config.php");

try {
    $query = $pdo->query("SELECT * FROM categorias WHERE ativo = true ORDER BY nome ASC");
    $categorias = $query->fetchAll(PDO::FETCH_ASSOC);
    
    echo '<option value="">Selecione uma categoria</option>';
    
    foreach($categorias as $categoria) {
        echo '<option value="'.$categoria['id'].'">'.htmlspecialchars($categoria['nome']).'</option>';
    }
    
} catch (Exception $e) {
    echo '<option value="">Erro ao carregar categorias</option>';
}
?>