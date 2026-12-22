<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

requerGerente();
$db = getDB();
$acao = $_POST['acao'] ?? '';

if ($acao === 'criar') {
    $nome = trim($_POST['nome'] ?? '');
    $prefixo = strtoupper(trim($_POST['prefixo'] ?? ''));
    $ordem = (int)($_POST['ordem'] ?? 0);
    if ($nome === '' || strlen($prefixo) !== 1 || !ctype_alpha($prefixo)) {
        jsonResponse(['erro' => 'Nome obrigatório e prefixo deve ser uma letra (A-Z).'], 400);
    }
    try {
        $stmt = $db->prepare("INSERT INTO servicos (nome, prefixo, ordem) VALUES (?, ?, ?)");
        $stmt->execute([$nome, $prefixo, $ordem]);
        jsonResponse(['ok' => true, 'id' => $db->lastInsertId()]);
    } catch (PDOException $e) {
        jsonResponse(['erro' => 'Prefixo já está em uso por outro serviço.'], 409);
    }
}

if ($acao === 'atualizar') {
    $id = (int)($_POST['id'] ?? 0);
    $nome = trim($_POST['nome'] ?? '');
    $prefixo = strtoupper(trim($_POST['prefixo'] ?? ''));
    $ordem = (int)($_POST['ordem'] ?? 0);
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    if ($nome === '' || strlen($prefixo) !== 1 || !ctype_alpha($prefixo)) {
        jsonResponse(['erro' => 'Nome obrigatório e prefixo deve ser uma letra (A-Z).'], 400);
    }
    try {
        $stmt = $db->prepare("UPDATE servicos SET nome = ?, prefixo = ?, ordem = ?, ativo = ? WHERE id = ?");
        $stmt->execute([$nome, $prefixo, $ordem, $ativo, $id]);
        jsonResponse(['ok' => true]);
    } catch (PDOException $e) {
        jsonResponse(['erro' => 'Prefixo já está em uso por outro serviço.'], 409);
    }
}

if ($acao === 'listar') {
    $stmt = $db->query(
        "SELECT s.*, (SELECT COUNT(*) FROM senhas sn WHERE sn.servico_id = s.id AND sn.status IN ('espera','pendente','atendimento') AND sn.data_operacional = CURDATE()) AS na_fila
         FROM servicos s ORDER BY s.ordem"
    );
    jsonResponse(['servicos' => $stmt->fetchAll()]);
}

jsonResponse(['erro' => 'Ação inválida'], 400);
