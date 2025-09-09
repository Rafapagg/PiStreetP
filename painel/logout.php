<?php
session_start();      // Inicia a sessão (sem o @, para ver erros reais)
session_destroy();    // Destroi a sessão

// Redireciona para a página inicial (ou login)
header('Location: ../index.php');
exit();
