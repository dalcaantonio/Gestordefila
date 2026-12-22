<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$erro = '';
$db = getDB();

// Se o dispositivo já estiver configurado nesta sessão, mostrar o estado atual
$atual = $_SESSION['dispositivo'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = $_POST['tipo'] ?? '';
    $nome = trim($_POST['nome'] ?? '');

    if (!in_array($tipo, ['utente', 'visualizacao', 'balcao'], true)) {
        $erro = 'Escolha uma função válida.';
    } else {
        $token = gerarTokenDispositivo();

        if (!empty($_SESSION['dispositivo_id'])) {
            // Reconfigurar o dispositivo já associado a esta sessão
            $stmt = $db->prepare("UPDATE dispositivos SET tipo = ?, nome = ?, token = ?, ativo = 1 WHERE id = ?");
            $stmt->execute([$tipo, $nome !== '' ? $nome : null, $token, $_SESSION['dispositivo_id']]);
            $dispId = $_SESSION['dispositivo_id'];
        } else {
            $stmt = $db->prepare("INSERT INTO dispositivos (tipo, nome, token, ativo) VALUES (?, ?, ?, 1)");
            $stmt->execute([$tipo, $nome !== '' ? $nome : null, $token]);
            $dispId = (int)$db->lastInsertId();
        }

        // Balcão precisa do ecrã de login — terminar sessão atual antes de gravar
        if ($tipo === 'balcao' && usuarioLogado()) {
            logoutUsuario();
        }

        $_SESSION['dispositivo_id'] = $dispId;
        $_SESSION['dispositivo'] = [
            'id' => $dispId,
            'tipo' => $tipo,
            'nome' => $nome !== '' ? $nome : null,
            'token' => $token,
        ];

        // Redirecionar conforme a função escolhida
        if ($tipo === 'balcao') {
            header('Location: ../login.php');
        } elseif ($tipo === 'visualizacao') {
            header('Location: visualizacao.php');
        } else {
            header('Location: utente.php');
        }
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurar Dispositivo — Gestão de Fila</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .funcoes { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 1rem; }
        .funcao-card {
            border: 2px solid #dfe6ee; border-radius: 10px; padding: 1.5rem;
            text-align: center; cursor: pointer; transition: border-color .15s, background .15s;
        }
        .funcao-card:hover { border-color: #2e6da4; background: #f0f6ff; }
        .funcao-card h3 { color: #1a3a6b; margin-bottom: .4rem; }
        .funcao-card p { font-size: .85rem; color: #666; }
    </style>
</head>
<body class="login-body">
    <div class="login-card" style="max-width: 640px;">
        <h1>Configurar Dispositivo</h1>
        <p class="login-sub">Escolha a função deste dispositivo. Será gerado um token automaticamente.</p>
        <?php if ($erro): ?><div class="alert alert-erro"><?= e($erro) ?></div><?php endif; ?>

        <?php if ($atual): ?>
            <p class="hint" style="margin-bottom:1rem;">
                Função atual: <strong><?= e($atual['nome'] ?: $atual['tipo']) ?></strong>
                (<?= e($atual['tipo']) ?>)
            </p>
        <?php endif; ?>

        <form method="POST">
            <label>Nome do dispositivo (opcional)
                <input type="text" name="nome" placeholder="Ex: Balcão 1, TV Hall, Terminal 2">
            </label>
            <div class="funcoes">
                <div class="funcao-card" onclick="document.querySelector('[name=tipo][value=utente]').checked=true; this.closest('form').submit();">
                    <input type="radio" name="tipo" value="utente" required style="display:none;">
                    <h3>Utente</h3>
                    <p>Terminal de emissão de senhas</p>
                </div>
                <div class="funcao-card" onclick="document.querySelector('[name=tipo][value=visualizacao]').checked=true; this.closest('form').submit();">
                    <input type="radio" name="tipo" value="visualizacao" required style="display:none;">
                    <h3>Visualização</h3>
                    <p>Ecrã de TV com as filas</p>
                </div>
                <div class="funcao-card" onclick="document.querySelector('[name=tipo][value=balcao]').checked=true; this.closest('form').submit();">
                    <input type="radio" name="tipo" value="balcao" required style="display:none;">
                    <h3>Balcão</h3>
                    <p>Caixa de atendimento (pede login)</p>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block" style="margin-top:1rem;">Confirmar</button>
        </form>
    </div>
</body>
</html>
