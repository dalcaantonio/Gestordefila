<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['erro' => 'Método não permitido'], 405);
}

$token = $_POST['token'] ?? '';
$nome = trim($_POST['nome'] ?? '');
$senha = $_POST['senha'] ?? '';

$stmt = getDB()->prepare("SELECT * FROM dispositivos WHERE token = ? AND ativo = 1");
$stmt->execute([$token]);
$dispositivo = $stmt->fetch();

if (!$dispositivo) {
    jsonResponse(['erro' => 'Dispositivo não reconhecido'], 403);
}
if (!in_array($dispositivo['tipo'], ['balcao', 'visualizacao'], true)) {
    jsonResponse(['erro' => 'Este dispositivo não permite login'], 403);
}

$stmt = getDB()->prepare("SELECT * FROM usuarios WHERE nome = ? AND ativo = 1");
$stmt->execute([$nome]);
$user = $stmt->fetch();

if (!$user || !password_verify($senha, $user['senha_hash'])) {
    jsonResponse(['erro' => 'Credenciais inválidas'], 401);
}

if ($user['perfil'] === 'funcionario') {
    if (!$dispositivo) {
        jsonResponse(['erro' => 'Dispositivo não reconhecido. Verifique o token ou contacte o gerente.'], 403);
    }
    if ($dispositivo['tipo'] !== 'balcao') {
        jsonResponse(['erro' => 'Funcionários só podem iniciar sessão em dispositivos de balcão'], 403);
    }
}

loginUsuario([
    'id' => $user['id'],
    'nome' => $user['nome'],
    'perfil' => $user['perfil'],
]);
$_SESSION['dispositivo'] = $dispositivo;

jsonResponse(['ok' => true, 'redirect' => $user['perfil'] === 'gerente' ? 'telas/gerente.php' : 'telas/balcao.php']);
