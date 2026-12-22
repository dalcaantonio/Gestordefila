<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

requerGerente();
$db = getDB();
$acao = $_POST['acao'] ?? '';

if ($acao === 'criar') {
    $nome = trim($_POST['nome'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $perfil = $_POST['perfil'] ?? 'funcionario';
    if ($nome === '' || strlen($senha) < 4) {
        jsonResponse(['erro' => 'Nome obrigatório e senha com mínimo 4 caracteres'], 400);
    }
    if (!in_array($perfil, ['gerente', 'funcionario'], true)) {
        jsonResponse(['erro' => 'Perfil inválido'], 400);
    }
    $hash = password_hash($senha, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO usuarios (nome, senha_hash, perfil) VALUES (?, ?, ?)");
    $stmt->execute([$nome, $hash, $perfil]);
    jsonResponse(['ok' => true, 'id' => $db->lastInsertId()]);
}

if ($acao === 'atualizar') {
    $id = (int)($_POST['id'] ?? 0);
    $nome = trim($_POST['nome'] ?? '');
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    $stmt = $db->prepare("UPDATE usuarios SET nome = ?, ativo = ? WHERE id = ?");
    $stmt->execute([$nome, $ativo, $id]);
    jsonResponse(['ok' => true]);
}

if ($acao === 'resetar_senha') {
    $id = (int)($_POST['id'] ?? 0);
    $senha = $_POST['senha'] ?? '';
    if (strlen($senha) < 4) {
        jsonResponse(['erro' => 'Senha com mínimo 4 caracteres'], 400);
    }
    $hash = password_hash($senha, PASSWORD_DEFAULT);
    $stmt = $db->prepare("UPDATE usuarios SET senha_hash = ? WHERE id = ?");
    $stmt->execute([$hash, $id]);
    jsonResponse(['ok' => true]);
}

if ($acao === 'listar') {
    $stmt = $db->query("SELECT id, nome, perfil, ativo, criado_em FROM usuarios ORDER BY nome");
    jsonResponse(['usuarios' => $stmt->fetchAll()]);
}

jsonResponse(['erro' => 'Ação inválida'], 400);
