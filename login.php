<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

if (usuarioLogado()) {
    header('Location: ' . (usuarioLogado()['perfil'] === 'gerente' ? 'telas/gerente.php' : 'telas/balcao.php'));
    exit;
}

$erro = '';

// Dispositivo vem da sessão (configurado em telas/configurar.php)
$dispositivo = dispositivoSessao();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($nome === '' || $senha === '') {
        $erro = 'Preencha o nome de utilizador e a palavra-passe.';
    } elseif ($dispositivo && !in_array($dispositivo['tipo'], ['balcao', 'visualizacao'], true)) {
        $erro = 'Este dispositivo não permite o início de sessão de funcionários.';
    } else {
        $stmt = getDB()->prepare("SELECT * FROM usuarios WHERE nome = ? AND ativo = 1");
        $stmt->execute([$nome]);
        $user = $stmt->fetch();

        if ($user && password_verify($senha, $user['senha_hash'])) {
            // Gerente pode entrar em qualquer dispositivo (mesmo sem token);
            // funcionário exige dispositivo BALCAO identificado por token
            if ($user['perfil'] === 'funcionario') {
                if (!$dispositivo) {
                    $erro = 'Dispositivo não configurado. Configure o dispositivo antes de iniciar sessão.';
                } elseif ($dispositivo['tipo'] !== 'balcao') {
                    $erro = 'Funcionários só podem iniciar sessão em dispositivos de balcão.';
                }
            }
            if ($erro === '') {
                loginUsuario([
                    'id' => $user['id'],
                    'nome' => $user['nome'],
                    'perfil' => $user['perfil'],
                ]);
                $_SESSION['dispositivo'] = $dispositivo;
                if ($dispositivo) {
                    $_SESSION['dispositivo_id'] = $dispositivo['id'];
                }
                header('Location: ' . ($user['perfil'] === 'gerente' ? 'telas/gerente.php' : 'telas/balcao.php'));
                exit;
            }
        } else {
            $erro = 'Credenciais inválidas.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Gestão de Fila</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">
    <div class="login-card">
        <h1>Gestão de Fila Bancária</h1>
        <p class="login-sub">Inicie sessão para continuar</p>
        <?php if ($erro): ?><div class="alert alert-erro"><?= e($erro) ?></div><?php endif; ?>
        <form method="POST">
            <label>Nome de utilizador
                <input type="text" name="nome" required autofocus>
            </label>
            <label>Palavra-passe
                <input type="password" name="senha" required>
            </label>
            <button type="submit" class="btn btn-primary btn-block">Entrar</button>
        </form>
        <?php if ($dispositivo): ?>
            <p class="login-dispositivo">Dispositivo: <?= e($dispositivo['nome'] ?: $dispositivo['tipo']) ?> (<?= e($dispositivo['tipo']) ?>)</p>
        <?php else: ?>
            <p class="login-dispositivo"><a href="telas/configurar.php">Configurar dispositivo</a></p>
        <?php endif; ?>
    </div>
</body>
</html>
