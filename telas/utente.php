<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/expiracao.php';

// Dispositivo vem da sessão (configurado em telas/configurar.php)
$dispositivo = dispositivoSessao();

if (!$dispositivo || $dispositivo['tipo'] !== 'utente') {
    header('Location: configurar.php');
    exit;
}

$db = getDB();
expirarSenhasSeNecessario($db);

$servicos = $db->query(
    "SELECT s.*, (SELECT COUNT(*) FROM senhas sn WHERE sn.servico_id = s.id AND sn.status = 'espera' AND sn.data_operacional = CURDATE()) AS na_fila
     FROM servicos s WHERE s.ativo = 1 ORDER BY s.ordem"
)->fetchAll();

$expedienteFechado = expedienteFechado();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emissão de Senha — Gestão de Fila</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .servicos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1rem; }
        .servico-card {
            background: #fff; border-radius: 10px; padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,.1); cursor: pointer;
            text-align: center; transition: transform .15s, box-shadow .15s;
            border: 2px solid transparent;
        }
        .servico-card:hover { transform: translateY(-3px); box-shadow: 0 6px 16px rgba(0,0,0,.15); border-color: #2e6da4; }
        .servico-card h3 { color: #1a3a6b; margin-bottom: .5rem; }
        .servico-card .fila { font-size: .85rem; color: #888; }
        .ticket {
            background: #fff; border-radius: 12px; padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,.15); text-align: center; max-width: 420px; margin: 0 auto;
        }
        .ticket .codigo { font-size: 3.5rem; font-weight: bold; color: #1a3a6b; letter-spacing: 2px; }
        .ticket .info { margin-top: 1rem; font-size: 1.05rem; line-height: 1.7; }
        .ticket .info strong { color: #2e6da4; }
        .btn-voltar { margin-top: 1.5rem; }
        .aviso-expediente { background: #fdecea; color: #c0392b; padding: 1rem; border-radius: 8px; text-align: center; margin-bottom: 1.5rem; }
    </style>
</head>
<body>
    <header class="topbar">
        <h1>Emissão de Senha</h1>
        <span class="topbar-user"><?= e($dispositivo['nome'] ?? 'Terminal Utente') ?></span>
    </header>

    <main class="container" style="max-width: 900px;">
        <?php if ($expedienteFechado): ?>
            <div class="aviso-expediente">
                <strong>Atendimento encerrado.</strong><br>
                O expediente termina às 15:30. Volte amanhã para emitir uma nova senha.
            </div>
        <?php endif; ?>

        <div id="ecras-servicos">
            <h2 style="margin-bottom: 1rem; color: #1a3a6b;">Escolha o serviço pretendido</h2>
            <div class="servicos-grid">
                <?php foreach ($servicos as $s): ?>
                    <div class="servico-card" data-id="<?= (int)$s['id'] ?>">
                        <h3><?= e($s['nome']) ?></h3>
                        <div class="fila"><?= (int)$s['na_fila'] ?> pessoa(s) na fila</div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div id="ecras-ticket" class="hidden">
            <div class="ticket">
                <h2 style="color:#1a3a6b; margin-bottom:.5rem;">A sua senha</h2>
                <div class="codigo" id="tk-codigo"></div>
                <div class="info">
                    <div>Serviço: <strong id="tk-servico"></strong></div>
                    <div>Pessoas à frente: <strong id="tk-frente"></strong></div>
                    <div>Data: <span id="tk-data"></span> &nbsp;|&nbsp; Hora: <span id="tk-hora"></span></div>
                </div>
                <p style="margin-top:1rem; color:#888; font-size:.85rem;">
                    Anote o seu código e aguarde ser chamado no painel de visualização.
                </p>
                <button class="btn btn-primary btn-voltar" onclick="voltar()">Emitir outra senha</button>
            </div>
        </div>
    </main>

    <script>
    const EXPEDIENTE_FECHADO = <?= $expedienteFechado ? 'true' : 'false' ?>;

    document.querySelectorAll('.servico-card').forEach(card => {
        card.addEventListener('click', async () => {
            if (EXPEDIENTE_FECHADO) return;
            card.style.opacity = '.5';
            const fd = new FormData();
            fd.append('servico_id', card.dataset.id);
            try {
                const r = await fetch('../api/emitir_senha.php', { method: 'POST', body: fd });
                const data = await r.json();
                if (data.ok) {
                    mostrarTicket(data);
                } else {
                    alert(data.erro || 'Erro ao emitir senha.');
                }
            } catch (e) {
                alert('Erro de ligação. Tente novamente.');
            }
            card.style.opacity = '1';
        });
    });

    function mostrarTicket(d) {
        document.getElementById('tk-codigo').textContent = d.codigo;
        document.getElementById('tk-servico').textContent = d.servico;
        document.getElementById('tk-frente').textContent = d.pessoas_a_frente;
        document.getElementById('tk-data').textContent = d.data;
        document.getElementById('tk-hora').textContent = d.hora;
        document.getElementById('ecras-servicos').classList.add('hidden');
        document.getElementById('ecras-ticket').classList.remove('hidden');
    }

    function voltar() {
        document.getElementById('ecras-ticket').classList.add('hidden');
        document.getElementById('ecras-servicos').classList.remove('hidden');
        location.reload();
    }
    </script>
</body>
</html>
