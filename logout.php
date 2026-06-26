<?php
// 1. Inicia/Recupera a sessão atual para o PHP saber quem está logado
session_start();

// 2. Destrói todas as informações da sessão (apaga o id, nome, email, etc.)
session_destroy();

// 3. Redireciona o usuário de volta para a tela de login inicial
header("Location: login.html");

// 4. Garante que o script pare de executar imediatamente após o redirecionamento
exit;
?>