<?php
session_start();
require 'conexao.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $acao = isset($_POST['acao']) ? $_POST['acao'] : ''; 
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $senha = isset($_POST['senha']) ? $_POST['senha'] : '';

    if ($acao === 'cadastro') {
        $nome = isset($_POST['nome']) ? trim($_POST['nome']) : '';
        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha) VALUES (?, ?, ?)");
        
        try {
            $stmt->execute([$nome, $email, $senhaHash]);
            echo "<script>alert('Conta criada com sucesso! Faça login.'); window.location.href='login.html';</script>";
        } catch(PDOException $e) {
            die("<h3 style='color:red;'>Erro ao registrar usuário. Tente novamente ou contate o suporte.</h3>");
        }

    } elseif ($acao === 'login') {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usuario && password_verify($senha, $usuario['senha'])) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['email'] = $usuario['email'];
            header("Location: dashboard.php");
            exit;
        } else {
            echo "<script>alert('Email ou senha incorretos!'); window.location.href='login.html';</script>";
        }
    } else {
        die("<h3 style='color:orange;'>Requisição inválida.</h3>");
    }
}
?>