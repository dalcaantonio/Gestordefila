<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/expiracao.php';

requerFuncionario();

$usuario = usuarioLogado();
$dispositivo = $_SESSION['dispositivo'] ?? null;

if (!$dispositivo || $dispositivo['tipo'] !== 'balcao') {
    jsonResponse(['erro' => 'Este dispositivo não é um balcão.'], 403);
}

$caixaToken = $dispositivo['token'];
$db = getDB();
expirarSenhasSeNecessario($db);

$hoje = dataOperacional();

// Atendimento ativo deste caixa
$stmt = $db->prepare(
    "SELECT sn.id, sn.codigo, sn.chamado_em, s.nome AS servico
     FROM senhas sn JOIN servicos s ON s.id = sn.servico_id
     WHERE sn.data_operacional = ? AND sn.status = 'atendimento' AND sn.caixa_token = ?"
);
$stmt->execute([$hoje, $caixaToken]);
$atendimento = $stmt->fetch() ?: null;

// Serviços com senhas em espera/pendente
$stmt = $db->prepare(
    "SELECT s.id, s.nome, s.prefixo,
            (SELECT COUNT(*) FROM senhas sn WHERE sn.servico_id = s.id AND sn.status IN ('espera','pendente') AND sn.data_operacional = ?) AS total
     FROM servicos s WHERE s.ativo = 1 ORDER BY s.ordem"
);
$stmt->execute([$hoje]);
$servicos = $stmt->fetchAll();

// Detalhe da fila do serviço selecionado (se pedido)
$servicoId = (int)($_GET['servico_id'] ?? 0);
$senhas = [];
if ($servicoId) {
    $stmt = $db->prepare(
        "SELECT sn.id, sn.codigo, sn.status, sn.criado_em
         FROM senhas sn
         WHERE sn.servico_id = ? AND sn.data_operacional = ? AND sn.status IN ('espera','pendente')
         ORDER BY FIELD(sn.status,'espera','pendente'), sn.criado_em"
    );
    $stmt->execute([$servicoId, $hoje]);
    $senhas = $stmt->fetchAll();
}

jsonResponse([
    'ok' => true,
    'funcionario' => $usuario['nome'],
    'caixa' => $dispositivo['nome'] ?? 'Balcão',
    'atendimento' => $atendimento,
    'servicos' => $servicos,
    'senhas' => $senhas,
    'expediente_fechado' => expedienteFechado(),
]);
