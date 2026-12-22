<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

// Expira senhas abertas se o expediente já fechou (após 15:30)
function expirarSenhasSeNecessario(PDO $db): void {
    if (!expedienteFechado()) return;
    $stmt = $db->prepare(
        "UPDATE senhas SET status = 'expirada'
         WHERE data_operacional = ? AND status IN ('espera','atendimento','pendente')"
    );
    $stmt->execute([dataOperacional()]);
}
