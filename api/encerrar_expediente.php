<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

requerGerente();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['erro' => 'Método não permitido'], 405);
}

$db = getDB();
$hoje = dataOperacional();

// Expirar todas as senhas abertas do dia
$stmt = $db->prepare(
    "UPDATE senhas SET status = 'expirada', concluido_em = NOW()
     WHERE data_operacional = ? AND status IN ('espera','pendente','atendimento')"
);
$stmt->execute([$hoje]);

jsonResponse(['ok' => true, 'expiradas' => $stmt->rowCount()]);
