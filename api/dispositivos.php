<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

requerGerente();
$db = getDB();
$acao = $_POST['acao'] ?? '';

if ($acao === 'gerar') {
    $tipo = $_POST['tipo'] ?? '';
    $nome = trim($_POST['nome'] ?? '');
    $numero = trim($_POST['numero'] ?? '');
    if (!in_array($tipo, ['utente', 'visualizacao', 'balcao'], true)) {
        jsonResponse(['erro' => 'Tipo de dispositivo inválido'], 400);
    }
    $token = gerarTokenDispositivo();
    $stmt = $db->prepare("INSERT INTO dispositivos (token, tipo, nome, numero) VALUES (?, ?, ?, ?)");
    $stmt->execute([$token, $tipo, $nome ?: null, $numero !== '' ? $numero : null]);
    jsonResponse(['ok' => true, 'token' => $token, 'tipo' => $tipo, 'nome' => $nome, 'numero' => $numero]);
}

if ($acao === 'atualizar') {
    $id = (int)($_POST['id'] ?? 0);
    $tipo = $_POST['tipo'] ?? '';
    $nome = trim($_POST['nome'] ?? '');
    $numero = trim($_POST['numero'] ?? '');
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    if (!in_array($tipo, ['utente', 'visualizacao', 'balcao'], true)) {
        jsonResponse(['erro' => 'Tipo de dispositivo inválido'], 400);
    }
    $stmt = $db->prepare("UPDATE dispositivos SET tipo = ?, nome = ?, numero = ?, ativo = ? WHERE id = ?");
    $stmt->execute([$tipo, $nome ?: null, $numero !== '' ? $numero : null, $ativo, $id]);
    jsonResponse(['ok' => true]);
}

if ($acao === 'listar') {
    $stmt = $db->query("SELECT * FROM dispositivos ORDER BY criado_em DESC");
    jsonResponse(['dispositivos' => $stmt->fetchAll()]);
}

jsonResponse(['erro' => 'Ação inválida'], 400);
