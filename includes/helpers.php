<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function dataOperacional(): string {
    return date('Y-m-d');
}

function horaAtual(): string {
    return date('H:i:s');
}

function expedienteFechado(): bool {
    // Expediente fecha às 15:30
    return date('H:i:s') >= '15:30:00';
}

function gerarTokenDispositivo(): string {
    return bin2hex(random_bytes(16));
}

function dispositivoSessao(): ?array {
    if (empty($_SESSION['dispositivo_id'])) {
        return null;
    }
    $stmt = getDB()->prepare("SELECT * FROM dispositivos WHERE id = ? AND ativo = 1");
    $stmt->execute([$_SESSION['dispositivo_id']]);
    $disp = $stmt->fetch();
    return $disp ?: null;
}
