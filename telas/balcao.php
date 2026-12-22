<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

requerFuncionario();
$usuario = usuarioLogado();
$dispositivo = $_SESSION['dispositivo'] ?? null;
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Balcão — Gestão de Fila</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .balcao-layout { display: grid; grid-template-columns: 280px 1fr; gap: 1.5rem; }
        .atendimento-ativo {
            background: #1a3a6b; color: #fff; border-radius: 10px;
            padding: 1.5rem; text-align: center; margin-bottom: 1rem;
        }
        .atendimento-ativo .codigo { font-size: 3rem; font-weight: bold; color: #ffd54f; }
        .atendimento-ativo .acoes { display: flex; gap: .6rem; justify-content: center; margin-top: 1rem; flex-wrap: wrap; }
        .btn-concluir { background: #2e7d32; }
        .btn-concluir:hover { background: #388e3c; }
        .btn-pendente { background: #ef6c00; }
        .btn-pendente:hover { background: #f57c00; }
        .btn-expirar { background: #c62828; }
        .btn-expirar:hover { background: #d32f2f; }
        .servico-item {
            display: flex; justify-content: space-between; align-items: center;
            padding: .8rem 1rem; background: #fff; border-radius: 8px;
            margin-bottom: .6rem; cursor: pointer; box-shadow: 0 1px 4px rgba(0,0,0,.08);
            border: 2px solid transparent; transition: border-color .15s;
        }
        .servico-item:hover, .servico-item.ativo { border-color: #2e6da4; }
        .servico-item .total { background: #1a3a6b; color: #fff; border-radius: 12px; padding: .15rem .6rem; font-size: .85rem; }
        .fila-tabela { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .fila-tabela th { background: #1a3a6b; color: #fff; padding: .7rem 1rem; text-align: left; font-size: .9rem; }
        .fila-tabela td { padding: .7rem 1rem; border-bottom: 1px solid #eee; font-size: .95rem; }
        .fila-tabela tr:hover { background: #f0f6ff; }
        .status-chip { padding: .2rem .6rem; border-radius: 10px; font-size: .78rem; font-weight: 600; }
        .status-espera { background: #e3f2fd; color: #1565c0; }
        .status-pendente { background: #fff3e0; color: #e65100; }
        .btn-chamar { padding: .35rem .9rem; font-size: .85rem; }
        .sem-atendimento { color: #888; font-style: italic; padding: 1rem; text-align: center; }
        @media (max-width: 800px) { .balcao-layout { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <header class="topbar">
        <h1>Balcão — Gestão de Fila</h1>
        <div class="topbar-user">
            <span id="info-user"></span>
            <a href="../api/logout.php" class="btn btn-sm">Sair</a>
        </div>
    </header>

    <main class="container">
        <div id="aviso-expediente" class="alert alert-erro hidden">Atendimento encerrado (15:30). Não é possível chamar novas senhas.</div>

        <div class="balcao-layout">
            <aside>
                <h2 style="margin-bottom:.8rem; color:#1a3a6b; font-size:1rem;">Serviços</h2>
                <div id="lista-servicos"></div>
            </aside>

            <section>
                <div id="painel-atendimento"></div>
                <div id="painel-fila"></div>
            </section>
        </div>
    </main>

    <script>
    const API_FILA = '../api/fila_balcao.php';
    const API_CHAMAR = '../api/chamar.php';
    const API_ATEND = '../api/atendimento.php';
    let servicoSelecionado = null;
    let estado = null;

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    async function api(url, dados = {}) {
        const fd = new FormData();
        for (const k in dados) fd.append(k, dados[k]);
        const r = await fetch(url, { method: 'POST', body: fd });
        return r.json();
    }

    async function carregar() {
        const url = API_FILA + (servicoSelecionado ? '?servico_id=' + servicoSelecionado : '');
        const r = await fetch(url);
        estado = await r.json();
        if (!estado.ok) { alert(estado.erro || 'Erro'); return; }
        render();
    }

    function render() {
        document.getElementById('info-user').textContent = `${estado.funcionario} — ${estado.caixa}`;
        document.getElementById('aviso-expediente').classList.toggle('hidden', !estado.expediente_fechado);
        renderServicos();
        renderAtendimento();
        renderFila();
    }

    function renderServicos() {
        const el = document.getElementById('lista-servicos');
        el.innerHTML = estado.servicos.map(s => `
            <div class="servico-item ${servicoSelecionado == s.id ? 'ativo' : ''}" onclick="selecionarServico(${s.id})">
                <span>${esc(s.nome)}</span>
                <span class="total">${s.total}</span>
            </div>
        `).join('');
    }

    function selecionarServico(id) {
        servicoSelecionado = (servicoSelecionado == id) ? null : id;
        carregar();
    }

    function renderAtendimento() {
        const el = document.getElementById('painel-atendimento');
        const a = estado.atendimento;
        if (!a) {
            el.innerHTML = '<div class="sem-atendimento">Nenhum atendimento em curso neste caixa</div>';
            return;
        }
        el.innerHTML = `
            <div class="atendimento-ativo">
                <div class="label" style="font-size:.85rem; opacity:.8;">Em atendimento</div>
                <div class="codigo">${esc(a.codigo)}</div>
                <div>${esc(a.servico)}</div>
                <div class="acoes">
                    <button class="btn btn-concluir" onclick="acaoAtendimento('concluir')">Concluir</button>
                    <button class="btn btn-pendente" onclick="acaoAtendimento('pendente')">Pendente</button>
                    <button class="btn btn-expirar" onclick="acaoAtendimento('expirar')">Expirar</button>
                </div>
            </div>`;
    }

    function renderFila() {
        const el = document.getElementById('painel-fila');
        if (!servicoSelecionado) {
            el.innerHTML = '<p class="hint">Selecione um serviço à esquerda para ver a fila e chamar senhas.</p>';
            return;
        }
        if (!estado.senhas.length) {
            el.innerHTML = '<p class="hint">Sem senhas em espera neste serviço.</p>';
            return;
        }
        const podeChamar = !estado.atendimento && !estado.expediente_fechado;
        el.innerHTML = `
            <table class="fila-tabela">
                <thead><tr><th>Código</th><th>Estado</th><th>Hora</th><th></th></tr></thead>
                <tbody>
                    ${estado.senhas.map(s => `
                        <tr>
                            <td><strong>${esc(s.codigo)}</strong></td>
                            <td><span class="status-chip status-${s.status}">${s.status === 'pendente' ? 'Pendente' : 'Espera'}</span></td>
                            <td>${esc((s.criado_em || '').substring(11, 16))}</td>
                            <td>${podeChamar ? `<button class="btn btn-primary btn-chamar" onclick="chamar(${s.id})">Chamar</button>` : ''}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>`;
    }

    async function chamar(senhaId) {
        const r = await api(API_CHAMAR, { senha_id: senhaId });
        if (r.ok) {
            alert(`Senha ${r.codigo} chamada!`);
        } else {
            alert(r.erro || 'Erro ao chamar.');
        }
        carregar();
    }

    async function acaoAtendimento(acao) {
        if (!estado.atendimento) return;
        if (!confirm(`Confirma ${acao} da senha ${estado.atendimento.codigo}?`)) return;
        const r = await api(API_ATEND, { acao, senha_id: estado.atendimento.id });
        if (r.ok) {
            alert(`Senha ${r.codigo}: ${acao} com sucesso.`);
        } else {
            alert(r.erro || 'Erro.');
        }
        carregar();
    }

    carregar();
    setInterval(carregar, 5000);
    </script>
</body>
</html>
