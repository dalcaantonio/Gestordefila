<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/expiracao.php';

// Dispositivo vem da sessão
$dispositivo = dispositivoSessao();
if (!$dispositivo || $dispositivo['tipo'] !== 'visualizacao') {
    jsonResponse(['erro' => 'Dispositivo inválido.'], 403);
}

$db = getDB();
expirarSenhasSeNecessario($db);

$hoje = dataOperacional();

// Senhas em espera e pendentes, agrupadas por serviço
$stmt = $db->prepare(
    "SELECT s.id AS servico_id, s.nome AS servico, s.prefixo,
            sn.id AS senha_id, sn.codigo, sn.status, sn.criado_em
     FROM senhas sn
     JOIN servicos s ON s.id = sn.servico_id
     WHERE sn.data_operacional = ? AND sn.status IN ('espera','pendente')
     ORDER BY s.ordem, sn.criado_em"
);
$stmt->execute([$hoje]);
$linhas = $stmt->fetchAll();

$filas = [];
foreach ($linhas as $l) {
    $sid = $l['servico_id'];
    if (!isset($filas[$sid])) {
        $filas[$sid] = [
            'servico_id' => (int)$sid,
            'servico' => $l['servico'],
            'prefixo' => $l['prefixo'],
            'senhas' => [],
        ];
    }
    $filas[$sid]['senhas'][] = [
        'id' => (int)$l['senha_id'],
        'codigo' => $l['codigo'],
        'status' => $l['status'],
        'criado_em' => $l['criado_em'],
    ];
}

// Senhas em atendimento (no máximo 1 por caixa)
$stmt = $db->prepare(
    "SELECT sn.id, sn.codigo, sn.chamado_em, sn.caixa_token,
            s.nome AS servico, u.nome AS funcionario,
            d.nome AS caixa_nome, d.numero AS caixa_numero
     FROM senhas sn
     JOIN servicos s ON s.id = sn.servico_id
     LEFT JOIN usuarios u ON u.id = sn.funcionario_id
     LEFT JOIN dispositivos d ON d.token = sn.caixa_token
     WHERE sn.data_operacional = ? AND sn.status = 'atendimento'
     ORDER BY sn.chamado_em DESC"
);
$stmt->execute([$hoje]);
$atendimentos = $stmt->fetchAll();

// Último chamado (para destaque piscante de 10s)
$ultimoChamado = null;
if ($atendimentos) {
    $u = $atendimentos[0];
    // Número do balcão: usa o campo numero do dispositivo; fallback para dígitos do nome
    $caixaNome = $u['caixa_nome'] ?: '';
    $caixaNumero = trim((string)($u['caixa_numero'] ?? ''));
    if ($caixaNumero === '' && $caixaNome !== '' && preg_match('/\d+/', $caixaNome, $m)) {
        $caixaNumero = $m[0];
    }
    $ultimoChamado = [
        'codigo' => $u['codigo'],
        'servico' => $u['servico'],
        'caixa' => $caixaNumero !== '' ? 'Balcão ' . $caixaNumero : ($caixaNome !== '' ? $caixaNome : 'Balcão'),
        'chamado_em' => $u['chamado_em'],
    ];
}

jsonResponse([
    'ok' => true,
    'hora' => date('H:i:s'),
    'data' => date('d/m/Y'),
    'expediente_fechado' => expedienteFechado(),
    'filas' => array_values($filas),
    'atendimentos' => $atendimentos,
    'ultimo_chamado' => $ultimoChamado,
]);
