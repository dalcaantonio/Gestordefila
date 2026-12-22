<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/expiracao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['erro' => 'Método não permitido'], 405);
}

$servicoId = (int)($_POST['servico_id'] ?? 0);

// Dispositivo vem da sessão
$dispositivo = dispositivoSessao();
if (!$dispositivo || $dispositivo['tipo'] !== 'utente') {
    jsonResponse(['erro' => 'Dispositivo inválido.'], 403);
}

// Expediente fechado — não emite novas senhas
if (expedienteFechado()) {
    jsonResponse(['erro' => 'O atendimento já encerrou por hoje (15:30). Volte amanhã.'], 403);
}

$db = getDB();
expirarSenhasSeNecessario($db);

// Serviço válido e ativo
$stmt = $db->prepare("SELECT * FROM servicos WHERE id = ? AND ativo = 1");
$stmt->execute([$servicoId]);
$servico = $stmt->fetch();
if (!$servico) {
    jsonResponse(['erro' => 'Serviço inválido ou inativo.'], 400);
}

$hoje = dataOperacional();
$prefixo = $servico['prefixo'];

// Gerar próximo código sequencial do dia (com transação + lock)
$db->beginTransaction();
try {
    $stmt = $db->prepare(
        "SELECT MAX(CAST(SUBSTRING(codigo, 2) AS UNSIGNED)) AS max_num
         FROM senhas
         WHERE data_operacional = ? AND codigo LIKE ?"
    );
    $stmt->execute([$hoje, $prefixo . '%']);
    $row = $stmt->fetch();
    $proximo = ((int)($row['max_num'] ?? 0)) + 1;
    $codigo = $prefixo . str_pad((string)$proximo, 3, '0', STR_PAD_LEFT);

    $stmt = $db->prepare(
        "INSERT INTO senhas (codigo, servico_id, status, data_operacional)
         VALUES (?, ?, 'espera', ?)"
    );
    $stmt->execute([$codigo, $servicoId, $hoje]);
    $novoId = (int)$db->lastInsertId();

    $db->commit();
} catch (PDOException $e) {
    $db->rollBack();
    // Se colidiu no unique key, tentar novamente com novo número
    if ($e->getCode() === '23000') {
        jsonResponse(['erro' => 'Fila ocupada, tente novamente.'], 409);
    }
    throw $e;
}

// Pessoas à frente: senhas 'espera' do mesmo serviço criadas antes desta
$stmt = $db->prepare(
    "SELECT COUNT(*) AS total FROM senhas
     WHERE servico_id = ? AND status = 'espera'
       AND data_operacional = ? AND id < ?"
);
$stmt->execute([$servicoId, $hoje, $novoId]);
$aFrente = (int)$stmt->fetch()['total'];

jsonResponse([
    'ok' => true,
    'codigo' => $codigo,
    'servico' => $servico['nome'],
    'pessoas_a_frente' => $aFrente,
    'data' => date('d/m/Y'),
    'hora' => date('H:i'),
]);
