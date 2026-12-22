<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/expiracao.php';

requerFuncionario();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['erro' => 'Método não permitido'], 405);
}

$acao = $_POST['acao'] ?? '';
$senhaId = (int)($_POST['senha_id'] ?? 0);
$usuario = usuarioLogado();
$dispositivo = $_SESSION['dispositivo'] ?? null;

if (!$dispositivo || $dispositivo['tipo'] !== 'balcao') {
    jsonResponse(['erro' => 'Este dispositivo não é um balcão.'], 403);
}

$db = getDB();
expirarSenhasSeNecessario($db);
$hoje = dataOperacional();
$caixaToken = $dispositivo['token'];

// A senha tem de estar em atendimento neste caixa
$stmt = $db->prepare(
    "SELECT * FROM senhas WHERE id = ? AND data_operacional = ? AND status = 'atendimento' AND caixa_token = ?"
);
$stmt->execute([$senhaId, $hoje, $caixaToken]);
$senha = $stmt->fetch();
if (!$senha) {
    jsonResponse(['erro' => 'Senha não encontrada ou não está em atendimento neste caixa.'], 404);
}

if ($acao === 'concluir') {
    $stmt = $db->prepare(
        "UPDATE senhas SET status = 'concluida', concluido_em = NOW() WHERE id = ?"
    );
    $stmt->execute([$senhaId]);
    jsonResponse(['ok' => true, 'codigo' => $senha['codigo']]);
}

if ($acao === 'pendente') {
    $stmt = $db->prepare(
        "UPDATE senhas SET status = 'pendente', caixa_token = NULL, funcionario_id = NULL WHERE id = ?"
    );
    $stmt->execute([$senhaId]);
    jsonResponse(['ok' => true, 'codigo' => $senha['codigo']]);
}

if ($acao === 'expirar') {
    $stmt = $db->prepare(
        "UPDATE senhas SET status = 'expirada', concluido_em = NOW() WHERE id = ?"
    );
    $stmt->execute([$senhaId]);
    jsonResponse(['ok' => true, 'codigo' => $senha['codigo']]);
}

jsonResponse(['erro' => 'Ação inválida'], 400);
