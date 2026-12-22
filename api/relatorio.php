<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

requerGerente();
$db = getDB();
$hoje = dataOperacional();

// Resumo por serviço
$stmt = $db->prepare(
    "SELECT s.nome AS servico,
            SUM(sn.status = 'concluida') AS concluidas,
            SUM(sn.status = 'expirada') AS expiradas,
            SUM(sn.status IN ('espera','pendente','atendimento')) AS em_fila,
            COUNT(*) AS emitidas
     FROM senhas sn JOIN servicos s ON s.id = sn.servico_id
     WHERE sn.data_operacional = ?
     GROUP BY s.id ORDER BY s.ordem"
);
$stmt->execute([$hoje]);
$porServico = $stmt->fetchAll();

// Totais gerais
$stmt = $db->prepare(
    "SELECT COUNT(*) AS emitidas,
            SUM(status = 'concluida') AS concluidas,
            SUM(status = 'expirada') AS expiradas,
            SUM(status IN ('espera','pendente','atendimento')) AS em_fila,
            AVG(TIMESTAMPDIFF(SECOND, criado_em, concluido_em)) AS tempo_medio_seg
     FROM senhas WHERE data_operacional = ?"
);
$stmt->execute([$hoje]);
$totais = $stmt->fetch();

// Atendimentos por funcionário
$stmt = $db->prepare(
    "SELECT u.nome, COUNT(*) AS total
     FROM senhas sn JOIN usuarios u ON u.id = sn.funcionario_id
     WHERE sn.data_operacional = ? AND sn.status = 'concluida'
     GROUP BY u.id ORDER BY total DESC"
);
$stmt->execute([$hoje]);
$porFuncionario = $stmt->fetchAll();

jsonResponse([
    'ok' => true,
    'data' => date('d/m/Y'),
    'totais' => $totais,
    'por_servico' => $porServico,
    'por_funcionario' => $porFuncionario,
]);
