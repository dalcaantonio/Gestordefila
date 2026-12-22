<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

requerGerente();
$usuario = usuarioLogado();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Gerente — Gestão de Fila</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .tabs { display: flex; gap: .5rem; margin-bottom: 1.5rem; flex-wrap: wrap; }
        .tab {
            padding: .6rem 1.2rem; border: none; border-radius: 6px 6px 0 0;
            background: #dfe6ee; cursor: pointer; font-size: .95rem; font-weight: 600;
        }
        .tab.ativa { background: #1a3a6b; color: #fff; }
        .tab-content { display: none; }
        .tab-content.ativa { display: block; }
        .form-inline input[type="number"] { width: 80px; }
        .btn-danger { background: #c62828; }
        .btn-danger:hover { background: #d32f2f; }
        .btn-warn { background: #ef6c00; }
        .btn-warn:hover { background: #f57c00; }
        .relatorio-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .stat-card { background: #f0f6ff; border-radius: 8px; padding: 1rem; text-align: center; }
        .stat-card .num { font-size: 2rem; font-weight: bold; color: #1a3a6b; }
        .stat-card .lbl { font-size: .85rem; color: #666; }
    </style>
</head>
<body>
    <header class="topbar">
        <h1>Gestão de Fila Bancária</h1>
        <div class="topbar-user">
            <span><?= e($usuario['nome']) ?> (Gerente)</span>
            <a href="configurar.php" target="_blank" class="btn btn-sm">Configurar Dispositivo</a>
            <a href="../api/logout.php" class="btn btn-sm">Sair</a>
        </div>
    </header>

    <main class="container">
        <div class="tabs">
            <button class="tab ativa" onclick="mostrarAba('servicos')">Serviços</button>
            <button class="tab" onclick="mostrarAba('funcionarios')">Funcionários</button>
            <button class="tab" onclick="mostrarAba('dispositivos')">Dispositivos</button>
            <button class="tab" onclick="mostrarAba('relatorio')">Relatório do Dia</button>
        </div>

        <!-- SERVIÇOS -->
        <section id="aba-servicos" class="tab-content ativa">
            <div class="card">
                <h2>Serviços</h2>
                <form id="form-servico" class="form-inline">
                    <input type="text" name="nome" placeholder="Nome do serviço" required>
                    <input type="text" name="prefixo" placeholder="Prefixo (A-Z)" maxlength="1" required style="width:90px;">
                    <input type="number" name="ordem" placeholder="Ordem" value="0">
                    <button type="submit" class="btn btn-primary">Adicionar</button>
                </form>
                <table class="table" id="tabela-servicos">
                    <thead><tr><th>Nome</th><th>Prefixo</th><th>Ordem</th><th>Na fila</th><th>Ativo</th><th></th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </section>

        <!-- FUNCIONÁRIOS -->
        <section id="aba-funcionarios" class="tab-content">
            <div class="card">
                <h2>Funcionários</h2>
                <form id="form-funcionario" class="form-inline">
                    <input type="text" name="nome" placeholder="Nome completo" required>
                    <input type="password" name="senha" placeholder="Palavra-passe (mín. 4)" required>
                    <select name="perfil">
                        <option value="funcionario">Funcionário</option>
                        <option value="gerente">Gerente</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Adicionar</button>
                </form>
                <table class="table" id="tabela-funcionarios">
                    <thead><tr><th>Nome</th><th>Perfil</th><th>Ativo</th><th>Nova palavra-passe</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </section>

        <!-- DISPOSITIVOS -->
        <section id="aba-dispositivos" class="tab-content">
            <div class="card">
                <h2>Dispositivos</h2>
                <p class="hint">Os dispositivos configuram-se sozinhos: abra <code>telas/configurar.php</code> em cada equipamento, escolha a função e o token é gerado automaticamente. A lista abaixo mostra os dispositivos registados.</p>
                <form id="form-dispositivo" class="form-inline">
                    <input type="text" name="nome" placeholder="Nome do dispositivo (ex: Terminal 1)" required>
                    <input type="text" name="numero" placeholder="Nº balcão (ex: 1)" style="max-width:120px;">
                    <select name="tipo" required>
                        <option value="utente">Utente</option>
                        <option value="visualizacao">Visualização</option>
                        <option value="balcao">Balcão</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Registar</button>
                </form>
                <table class="table" id="tabela-dispositivos">
                    <thead><tr><th>Nome</th><th>Nº Balcão</th><th>Tipo</th><th>Token</th><th>Ativo</th><th>Ações</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </section>

        <!-- RELATÓRIO -->
        <section id="aba-relatorio" class="tab-content">
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
                    <h2>Relatório do Dia — <span id="rel-data"></span></h2>
                    <button class="btn btn-warn" onclick="encerrarExpediente()">Encerrar Expediente</button>
                </div>
                <div class="relatorio-cards" id="rel-totais"></div>
                <h3 style="margin-bottom:.6rem; color:#1a3a6b;">Por serviço</h3>
                <table class="table" id="tabela-rel-servico">
                    <thead><tr><th>Serviço</th><th>Emitidas</th><th>Concluídas</th><th>Expiradas</th><th>Em fila</th></tr></thead>
                    <tbody></tbody>
                </table>
                <h3 style="margin:1.2rem 0 .6rem; color:#1a3a6b;">Por funcionário</h3>
                <table class="table" id="tabela-rel-func">
                    <thead><tr><th>Funcionário</th><th>Atendimentos concluídos</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </section>
    </main>

    <script>
    const API_SERV = '../api/servicos.php';
    const API_FUNC = '../api/funcionarios.php';
    const API_DISP = '../api/dispositivos.php';
    const API_REL = '../api/relatorio.php';
    const API_ENC = '../api/encerrar_expediente.php';

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    async function api(url, dados) {
        const fd = new FormData();
        for (const k in dados) fd.append(k, dados[k]);
        const r = await fetch(url, { method: 'POST', body: fd });
        return r.json();
    }

    function mostrarAba(nome) {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('ativa'));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('ativa'));
        event.target.classList.add('ativa');
        document.getElementById('aba-' + nome).classList.add('ativa');
        if (nome === 'relatorio') carregarRelatorio();
    }

    // ===== SERVIÇOS =====
    async function carregarServicos() {
        const r = await api(API_SERV, { acao: 'listar' });
        const tbody = document.querySelector('#tabela-servicos tbody');
        tbody.innerHTML = '';
        (r.servicos || []).forEach(s => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${esc(s.nome)}</td>
                <td><strong>${esc(s.prefixo)}</strong></td>
                <td>${s.ordem}</td>
                <td>${s.na_fila}</td>
                <td>${s.ativo == 1 ? 'Sim' : 'Não'}</td>
                <td><button class="btn btn-sm" onclick="toggleServico(${s.id}, '${esc(s.nome)}', '${esc(s.prefixo)}', ${s.ordem}, ${s.ativo})">${s.ativo == 1 ? 'Desativar' : 'Ativar'}</button></td>`;
            tbody.appendChild(tr);
        });
    }

    async function toggleServico(id, nome, prefixo, ordem, ativo) {
        await api(API_SERV, { acao: 'atualizar', id, nome, prefixo, ordem, ativo: ativo == 1 ? 0 : 1 });
        carregarServicos();
    }

    document.getElementById('form-servico').addEventListener('submit', async (e) => {
        e.preventDefault();
        const f = new FormData(e.target);
        const r = await api(API_SERV, { acao: 'criar', nome: f.get('nome'), prefixo: f.get('prefixo'), ordem: f.get('ordem') });
        if (r.ok) { e.target.reset(); carregarServicos(); }
        else alert(r.erro || 'Erro ao adicionar serviço.');
    });

    // ===== FUNCIONÁRIOS =====
    async function carregarFuncionarios() {
        const r = await api(API_FUNC, { acao: 'listar' });
        const tbody = document.querySelector('#tabela-funcionarios tbody');
        tbody.innerHTML = '';
        (r.usuarios || []).forEach(u => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${esc(u.nome)}</td>
                <td>${u.perfil}</td>
                <td>${u.ativo == 1 ? 'Sim' : 'Não'}</td>
                <td><button class="btn btn-sm" onclick="resetSenha(${u.id}, '${esc(u.nome)}')">Redefinir</button></td>`;
            tbody.appendChild(tr);
        });
    }

    document.getElementById('form-funcionario').addEventListener('submit', async (e) => {
        e.preventDefault();
        const f = new FormData(e.target);
        const r = await api(API_FUNC, { acao: 'criar', nome: f.get('nome'), senha: f.get('senha'), perfil: f.get('perfil') });
        if (r.ok) { e.target.reset(); carregarFuncionarios(); }
        else alert(r.erro || 'Erro ao adicionar.');
    });

    async function resetSenha(id, nome) {
        const senha = prompt(`Nova palavra-passe para ${nome}:`);
        if (!senha) return;
        const r = await api(API_FUNC, { acao: 'resetar_senha', id, senha });
        alert(r.ok ? 'Palavra-passe atualizada.' : (r.erro || 'Erro'));
    }

    // ===== DISPOSITIVOS =====
    function tipoLabel(t) {
        return { utente: 'Utente', visualizacao: 'Visualização', balcao: 'Balcão' }[t] || t;
    }

    async function carregarDispositivos() {
        const r = await api(API_DISP, { acao: 'listar' });
        const tbody = document.querySelector('#tabela-dispositivos tbody');
        tbody.innerHTML = '';
        (r.dispositivos || []).forEach(d => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${esc(d.nome || '—')}</td>
                <td>${d.numero ? esc(d.numero) : '—'}</td>
                <td>${tipoLabel(d.tipo)}</td>
                <td><code>${d.token.substring(0, 12)}…</code></td>
                <td>${d.ativo == 1 ? 'Sim' : 'Não'}</td>
                <td><button class="btn btn-sm" onclick="editarNumero(${d.id}, '${esc(d.nome || '')}', '${esc(d.tipo)}', '${esc(d.numero || '')}', ${d.ativo})">Nº</button> <button class="btn btn-sm" onclick="toggleDisp(${d.id}, '${d.tipo}', '${esc(d.nome || '')}', '${esc(d.numero || '')}', ${d.ativo})">${d.ativo == 1 ? 'Desativar' : 'Ativar'}</button></td>`;
            tbody.appendChild(tr);
        });
    }

    async function toggleDisp(id, tipo, nome, numero, ativo) {
        await api(API_DISP, { acao: 'atualizar', id, tipo, nome, numero, ativo: ativo == 1 ? 0 : 1 });
        carregarDispositivos();
    }

    async function editarNumero(id, nome, tipo, numero, ativo) {
        const novo = prompt('Número do balcão:', numero);
        if (novo === null) return;
        await api(API_DISP, { acao: 'atualizar', id, tipo, nome, numero: novo, ativo });
        carregarDispositivos();
    }

    document.getElementById('form-dispositivo').addEventListener('submit', async (e) => {
        e.preventDefault();
        const f = new FormData(e.target);
        const r = await api(API_DISP, { acao: 'gerar', nome: f.get('nome'), tipo: f.get('tipo'), numero: f.get('numero') });
        if (r.ok) {
            e.target.reset();
            carregarDispositivos();
        } else {
            alert(r.erro || 'Erro ao registar dispositivo');
        }
    });

    function copiarToken() {
        navigator.clipboard.writeText(document.getElementById('token-valor').textContent);
    }

    // ===== RELATÓRIO =====
    async function carregarRelatorio() {
        const r = await api(API_REL, {});
        if (!r.ok) return;
        document.getElementById('rel-data').textContent = r.data;
        const t = r.totais || {};
        const tempo = t.tempo_medio_seg ? Math.round(t.tempo_medio_seg) + 's' : '—';
        document.getElementById('rel-totais').innerHTML = `
            <div class="stat-card"><div class="num">${t.emitidas || 0}</div><div class="lbl">Emitidas</div></div>
            <div class="stat-card"><div class="num">${t.concluidas || 0}</div><div class="lbl">Concluídas</div></div>
            <div class="stat-card"><div class="num">${t.expiradas || 0}</div><div class="lbl">Expiradas</div></div>
            <div class="stat-card"><div class="num">${t.em_fila || 0}</div><div class="lbl">Em fila</div></div>
            <div class="stat-card"><div class="num">${tempo}</div><div class="lbl">Tempo médio</div></div>`;
        document.querySelector('#tabela-rel-servico tbody').innerHTML = (r.por_servico || []).map(s => `
            <tr><td>${esc(s.servico)}</td><td>${s.emitidas}</td><td>${s.concluidas}</td><td>${s.expiradas}</td><td>${s.em_fila}</td></tr>`).join('');
        document.querySelector('#tabela-rel-func tbody').innerHTML = (r.por_funcionario || []).map(f => `
            <tr><td>${esc(f.nome)}</td><td>${f.total}</td></tr>`).join('') || '<tr><td colspan="2">Sem atendimentos concluídos</td></tr>';
    }

    async function encerrarExpediente() {
        if (!confirm('Confirma encerrar o expediente? Todas as senhas abertas serão expiradas.')) return;
        const r = await api(API_ENC, {});
        alert(r.ok ? `Expediente encerrado. ${r.expiradas} senha(s) expirada(s).` : (r.erro || 'Erro'));
        carregarRelatorio();
    }

    carregarServicos();
    carregarFuncionarios();
    carregarDispositivos();
    </script>
</body>
</html>
