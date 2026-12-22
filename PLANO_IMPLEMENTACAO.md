# Plano de Implementação — Sistema de Gestão de Fila Bancária

**Stack:** PHP + MySQL/MariaDB + HTML + CSS + JavaScript (polling 3s)
**Idioma:** Português (Moçambique)
**Data:** 18/12/2026

---

## Decisões Confirmadas

| # | Decisão |
|---|---------|
| 1 | Código com prefixo por serviço (ex: `A001`) |
| 2 | Senha pendente fica marcada como pendente (não volta automaticamente) |
| 3 | Senhas expiram automaticamente às **15:30** (fim do expediente) |
| 4 | Sem impressão física — documento apenas exibido na tela |
| 5 | Dispositivo identificado por **token gerado pelo gerente** |
| 6 | Funcionário pode atender qualquer serviço |
| 7 | Fila por tipo de serviço |
| 8 | "Pessoas à frente" conta apenas senhas `espera` do mesmo serviço |
| 9 | Senhas zeram às 15:30 |
| 10 | Um caixa = um atendimento por vez |
| 11 | Atualização da TV por polling a cada 3 segundos |
| 12 | Sem impressão no balcão |
| 13 | Interface em Português (Moçambique) |
| 14 | Perfis: Gerente e Funcionário |

---

## Estrutura de Pastas

```
/gestao-fila/
├── config/
│   └── database.php
├── includes/
│   ├── db.php
│   ├── auth.php
│   ├── helpers.php
│   └── header.php / footer.php
├── api/
│   ├── emitir_senha.php
│   ├── estado_fila.php
│   ├── login.php / logout.php
│   ├── chamar.php / concluir.php / pendente.php / expirar.php
│   ├── servicos.php
│   ├── funcionarios.php
│   └── dispositivos.php
├── telas/
│   ├── utente.php
│   ├── visualizacao.php
│   ├── balcao.php
│   ├── login.php
│   └── gerente.php
├── assets/
│   ├── css/style.css
│   └── js/app.js
└── banco.sql
```

---

## FASE 1 — Fundação (Banco + Autenticação + Dispositivos)

**Objetivo:** base de dados e segurança funcionando.

### Tarefas
- [ ] Criar `banco.sql` com tabelas:
  - `usuarios` (id, nome, senha_hash, perfil ENUM('gerente','funcionario'), ativo)
  - `servicos` (id, nome, prefixo CHAR(1), ativo, ordem)
  - `dispositivos` (id, token UNIQUE, tipo ENUM('utente','visualizacao','balcao'), nome, ativo)
  - `senhas` (id, codigo, servico_id, status ENUM('espera','atendimento','pendente','concluida','expirada'), caixa_token, funcionario_id, criado_em, chamado_em, concluido_em, data_operacional)
- [ ] `config/database.php` com credenciais
- [ ] `includes/db.php` (PDO), `includes/auth.php` (sessão PHP), `includes/helpers.php`
- [ ] Gerente: tela para gerar token de dispositivo e definir tipo (UTENTE / VISUALIZAÇÃO / BALCÃO)
- [ ] Login: funcionário só entra se dispositivo atual tiver token tipo `BALCAO`; gerente pode logar em qualquer dispositivo
- [ ] Seed inicial: 1 gerente padrão + 4 serviços:
  - Depósitos → prefixo `A`
  - Atendimento Geral → prefixo `B`
  - Cartões e Cheques → prefixo `C`
  - Abertura de Conta → prefixo `D`

**Entregável:** login funcional, gerente consegue cadastrar dispositivos com token.

---

## FASE 2 — Tela do Utente + Emissão de Senhas

**Objetivo:** utente escolhe serviço e recebe código único.

### Tarefas
- [ ] `telas/utente.php`: lista serviços ativos (cards com nome do serviço)
- [ ] `api/emitir_senha.php`:
  - Recebe `servico_id` + `token_dispositivo` (deve ser tipo `utente`)
  - Gera próximo código sequencial do dia para o prefixo do serviço (ex: `A001`)
  - Insere senha com status `espera`
  - Retorna: código, serviço, pessoas à frente, data/hora
- [ ] Tela de confirmação com os dados (sem impressão)
- [ ] Expiração: senhas `espera`/`pendente`/`atendimento` viram `expirada` após 15:30; novo dia reinicia contadores
- [ ] Proteção contra duplicados: unique key em (`codigo`, `data_operacional`) + transação

**Entregável:** senha emitida e visível na fila.

---

## FASE 3 — Tela de Visualização (TV)

**Objetivo:** painel público em tempo real.

### Tarefas
- [ ] `telas/visualizacao.php`: acessível via token tipo `visualizacao` (sem login)
- [ ] Layout:
  - Lista de senhas em espera por serviço
  - Painel central: senha em atendimento + nome do serviço + caixa + funcionário
- [ ] `api/estado_fila.php`: retorna JSON com estado atual
- [ ] JavaScript com `setInterval(fetch, 3000)`:
  - Atualiza listas
  - Se `chamado_em` do último chamado < 10s → classe CSS `piscar`
- [ ] Design fullscreen, fonte grande, alto contraste

**Entregável:** TV atualizando a cada 3s com destaque piscante de 10s.

---

## FASE 4 — Balcão (Painel do Funcionário)

**Objetivo:** funcionário chama, conclui e gerencia senhas.

### Tarefas
- [ ] `telas/balcao.php`: requer login de funcionário + dispositivo `balcao`
- [ ] Lista serviços com contagem de senhas `espera`/`pendente`
- [ ] Ao selecionar serviço: mostra fila ordenada por `criado_em`
- [ ] Ações:
  - **Chamar próximo** → status `atendimento`, grava `caixa_token` + `funcionario_id` + `chamado_em` → TV pisca
  - **Concluir** → status `concluida`, grava `concluido_em` → some da fila
  - **Pendente** → status `pendente` (fica marcada; pode ser rechamada)
  - **Expirar** → status `expirada` (utente não compareceu)
- [ ] Regra: 1 atendimento ativo por caixa
- [ ] Botão "Rechamar pendentes"

**Entregável:** fluxo completo emitir → chamar → atender → concluir.

---

## FASE 5 — Painel do Gerente

**Objetivo:** administração completa.

### Tarefas
- [ ] `telas/gerente.php` (requer perfil gerente):
  - **Serviços:** CRUD (nome, prefixo, ativo, ordem)
  - **Funcionários:** CRUD (nome, senha, ativo, resetar senha)
  - **Dispositivos:** listar tokens, gerar novo, definir tipo, desativar
  - **Relatório do dia:** senhas emitidas/concluídas/expiradas por serviço (opcional)
- [ ] Botão "Encerrar expediente" → força expiração de todas as senhas abertas

**Entregável:** sistema administrável sem tocar no banco.

---

## FASE 6 — Acabamento e Testes

### Tarefas
- [ ] Tratamento de erros e mensagens amigáveis
- [ ] Validações:
  - Impedir emissão após 15:30
  - Impedir login em dispositivo errado
- [ ] Teste de concorrência: dois utentes simultâneos não recebem o mesmo código
- [ ] Responsividade básica das telas
- [ ] README com instruções de instalação

**Entregável:** sistema pronto para uso.

---

## Ordem de Dependências

```
Fase 1 (base) → Fase 2 (emissão) → Fase 3 (TV) → Fase 4 (Balcão) → Fase 5 (Gerente) → Fase 6 (polish)
```

> Fases 3 e 4 podem ser desenvolvidas em paralelo após a Fase 2, pois consomem a mesma API de estado.

---

## Status

- [x] Fase 1 — Fundação
- [x] Fase 2 — Tela do Utente
- [x] Fase 3 — Tela de Visualização
- [x] Fase 4 — Balcão
- [x] Fase 5 — Painel do Gerente
- [x] Fase 6 — Acabamento

**Projeto concluído em 21/12/2026.** Ver `README.md` para instruções de instalação e uso.
