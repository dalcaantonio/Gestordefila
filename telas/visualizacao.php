<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

// Dispositivo vem da sessão (configurado em telas/configurar.php)
$dispositivo = dispositivoSessao();

if (!$dispositivo || $dispositivo['tipo'] !== 'visualizacao') {
    header('Location: configurar.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel de Visualização — Gestão de Fila</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #0d1b2a;
            color: #fff;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .tv-header {
            background: #1a3a6b;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .tv-header h1 { font-size: 1.4rem; }
        .tv-header .relogio { font-size: 1.6rem; font-weight: bold; font-variant-numeric: tabular-nums; }
        .tv-main {
            flex: 1;
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 1.5rem;
            padding: 1.5rem 2rem;
        }
        .painel-atendimento {
            background: #16283f;
            border-radius: 12px;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }
        .painel-atendimento .label { font-size: 1rem; color: #8fb3d9; text-transform: uppercase; letter-spacing: 2px; }
        .painel-atendimento .codigo-atual {
            font-size: 5rem;
            font-weight: bold;
            color: #ffd54f;
            margin: .5rem 0;
            letter-spacing: 3px;
        }
        .painel-atendimento .detalhes { font-size: 1.2rem; line-height: 1.8; }
        .painel-atendimento .detalhes strong { color: #4fc3f7; }
        .destaque-piscar { animation: piscar 0.5s step-start infinite; }
        @keyframes piscar {
            50% { opacity: 0.15; }
        }
        .secao-filas h2 { font-size: 1.1rem; color: #8fb3d9; margin-bottom: 1rem; text-transform: uppercase; letter-spacing: 1px; }
        .fila-servico {
            background: #16283f;
            border-radius: 10px;
            padding: 1rem 1.25rem;
            margin-bottom: 1rem;
        }
        .fila-servico h3 { font-size: 1rem; color: #4fc3f7; margin-bottom: .6rem; }
        .fila-codigos { display: flex; flex-wrap: wrap; gap: .5rem; }
        .codigo-chip {
            background: #0d1b2a;
            border: 1px solid #2a4a6b;
            border-radius: 6px;
            padding: .35rem .8rem;
            font-size: 1.1rem;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
        }
        .codigo-chip.pendente { border-color: #ff9800; color: #ffb74d; }
        .sem-senhas { color: #5a7a9a; font-style: italic; padding: 2rem; text-align: center; }
        .tv-footer {
            padding: .8rem 2rem;
            text-align: center;
            color: #5a7a9a;
            font-size: .85rem;
        }
        .expediente-aviso {
            background: #7b1fa2;
            color: #fff;
            text-align: center;
            padding: .6rem;
            font-weight: bold;
            display: none;
        }
        @media (max-width: 900px) {
            .tv-main { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="expediente-aviso" id="aviso-expediente">Atendimento encerrado — volte amanhã</div>
    <header class="tv-header">
        <h1>Gestão de Fila Bancária</h1>
        <div class="relogio" id="relogio">--:--:--</div>
    </header>

    <main class="tv-main">
        <section class="painel-atendimento" id="painel-atendimento">
            <div class="label">Em atendimento</div>
            <div class="codigo-atual" id="codigo-atual">—</div>
            <div class="detalhes" id="detalhes-atual">Aguardando chamada…</div>
        </section>

        <section class="secao-filas">
            <h2>Filas por serviço</h2>
            <div id="filas-container">
                <div class="sem-senhas">A carregar…</div>
            </div>
        </section>
    </main>

    <footer class="tv-footer">
        Por favor, aguarde ser chamado. Verifique o seu número no painel.
    </footer>

    <script>
    const API = '../api/estado_fila.php';

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    async function atualizar() {
        try {
            const r = await fetch(API, { cache: 'no-store' });
            const d = await r.json();
            if (!d.ok) return;

            document.getElementById('relogio').textContent = d.hora;
            document.getElementById('aviso-expediente').style.display = d.expediente_fechado ? 'block' : 'none';

            renderAtendimento(d);
            renderFilas(d.filas || []);
        } catch (e) {
            // silencioso — tenta novamente no próximo ciclo
        }
    }

    function renderAtendimento(d) {
        const painel = document.getElementById('painel-atendimento');
        const cod = document.getElementById('codigo-atual');
        const det = document.getElementById('detalhes-atual');

        if (d.ultimo_chamado) {
            const u = d.ultimo_chamado;
            cod.textContent = u.codigo;
            let html = `Serviço: <strong>${esc(u.servico)}</strong><br>`;
            html += `Caixa: <strong>${esc(u.caixa)}</strong>`;
            if (u.funcionario) html += ` — ${esc(u.funcionario)}`;
            det.innerHTML = html;

            // Destaque piscante durante 10s após a chamada
            const chamadoEm = new Date(u.chamado_em.replace(' ', 'T'));
            const decorridos = (new Date() - chamadoEm) / 1000;
            painel.classList.toggle('destaque-piscar', decorridos < 10);
        } else {
            cod.textContent = '—';
            det.textContent = 'Aguardando chamada…';
            painel.classList.remove('destaque-piscar');
        }
    }

    function renderFilas(filas) {
        const container = document.getElementById('filas-container');
        if (!filas.length) {
            container.innerHTML = '<div class="sem-senhas">Sem senhas em espera</div>';
            return;
        }
        container.innerHTML = filas.map(f => `
            <div class="fila-servico">
                <h3>${esc(f.servico)} (${f.senhas.length})</h3>
                <div class="fila-codigos">
                    ${f.senhas.map(s =>
                        `<span class="codigo-chip ${s.status === 'pendente' ? 'pendente' : ''}">${esc(s.codigo)}</span>`
                    ).join('')}
                </div>
            </div>
        `).join('');
    }

    atualizar();
    setInterval(atualizar, 3000);
    </script>
</body>
</html>
