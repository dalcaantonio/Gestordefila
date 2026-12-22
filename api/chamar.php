<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/expiracao.php';

requerFuncionario();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['erro' => 'Método não permitido'], 405);
}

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

// Verificar se o caixa já tem atendimento ativo
$stmt = $db->prepare(
    "SELECT id FROM senhas WHERE data_operacional = ? AND status = 'atendimento' AND caixa_token = ?"
);
$stmt->execute([$hoje, $caixaToken]);
if ($stmt->fetch()) {
    jsonResponse(['erro' => 'Já existe um atendimento em curso neste caixa. Conclua, marque pendente ou expire antes de chamar outro.'], 409);
}

// Senha deve estar em espera ou pendente
$stmt = $db->prepare(
    "SELECT * FROM senhas WHERE id = ? AND data_operacional = ? AND status IN ('espera','pendente')"
);
$stmt->execute([$senhaId, $hoje]);
$senha = $stmt->fetch();
if (!$senha) {
    jsonResponse(['erro' => 'Senha não encontrada ou já não está disponível.'], 404);
}

$stmt = $db->prepare(
    "UPDATE senhas SET status = 'atendimento', caixa_token = ?, funcionario_id = ?, chamado_em = NOW()
     WHERE id = ? AND status IN ('espera','pendente')"
);
$stmt->execute([$caixaToken, $usuario['id'], $senhaId]);

if ($stmt->rowCount() === 0) {
    jsonResponse(['erro' => 'Não foi possível chamar a senha. Tente novamente.'], 409);
}

jsonResponse(['ok' => true, 'codigo' => $senha['codigo']]);
