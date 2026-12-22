<?php
session_start();

function usuarioLogado(): ?array {
    return $_SESSION['usuario'] ?? null;
}

function loginUsuario(array $usuario): void {
    $_SESSION['usuario'] = $usuario;
}

function logoutUsuario(): void {
    session_destroy();
}

function requerLogin(): void {
    if (!usuarioLogado()) {
        header('Location: login.php');
        exit;
    }
}

function requerGerente(): void {
    requerLogin();
    if (usuarioLogado()['perfil'] !== 'gerente') {
        http_response_code(403);
        exit('Acesso negado. Apenas gerentes.');
    }
}

function requerFuncionario(): void {
    requerLogin();
    if (usuarioLogado()['perfil'] !== 'funcionario') {
        http_response_code(403);
        exit('Acesso negado. Apenas funcionários.');
    }
}
