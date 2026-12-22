# Sistema de Gestão de Fila Bancária

Sistema de gestão de filas de atendimento para banco, desenvolvido em PHP + MySQL + HTML/CSS/JavaScript.

## Requisitos

- PHP 8+ (com PDO MySQL)
- MySQL 8+ ou MariaDB
- Apache/Nginx (Laragon incluído)

## Instalação

1. **Importar a base de dados:**
   ```bash
   mysql -u root < banco.sql
   ```
   Ou importe `banco.sql` pelo phpMyAdmin.

2. **Configurar credenciais** em `config/database.php`:
   ```php
   'host' => '127.0.0.1',
   'dbname' => 'gestao_fila',
   'user' => 'root',
   'pass' => '',
   ```

3. **Aceder** a `http://localhost/GestaodefilabancoSD/` (ou o caminho do projeto).

## Credenciais iniciais

| Perfil | Utilizador | Palavra-passe |
|--------|-----------|---------------|
| Gerente | Administrador | admin123 |

> Consulte `SENHAS.md` para a lista completa de credenciais.

## Configuração de dispositivos

Cada equipamento **configura-se a si próprio** — não é preciso token na URL:

1. No dispositivo, abrir `telas/configurar.php`
2. Escolher a função:
   - **Utente** → terminal de emissão de senhas
   - **Visualização** → ecrã de TV com as filas
   - **Balcão** → caixa de atendimento (pede login de funcionário)
3. O sistema gera um token automaticamente e guarda-o na sessão do dispositivo
4. O dispositivo é redirecionado automaticamente para a respetiva tela

> O `index.php` deteta o dispositivo configurado e abre a tela correta. Para reconfigurar, basta voltar a `telas/configurar.php`.

## Como usar

### 1. Gerente — painel de administração

1. Iniciar sessão em `login.php` com `Administrador` / `admin123`
2. Separadores disponíveis:
   - **Serviços** — criar/ativar serviços com prefixo (A, B, C...)
   - **Funcionários** — criar funcionários e redefinir palavras-passe
   - **Dispositivos** — listar dispositivos registados, atribuir **número de balcão** e ativar/desativar
   - **Relatório do Dia** — estatísticas + botão **Encerrar Expediente**

### 2. Terminal Utente

Após configurar como **Utente**:
- Lista os serviços ativos
- Ao clicar, emite senha com código único (ex: `A001`)
- Mostra pessoas à frente, data e hora

### 3. TV de Visualização

Após configurar como **Visualização**:
- Mostra senhas em espera por serviço
- Mostra senha em atendimento + **número do balcão** + serviço
- Destaque piscante de 10s no último chamado
- Atualiza a cada 3 segundos

### 4. Balcão (Funcionário)

1. O gerente cria funcionários no painel (separador Funcionários)
2. No dispositivo configurado como **Balcão**, abre-se o login
3. Iniciar sessão com nome + palavra-passe do funcionário
4. No ecrã do balcão:
   - Selecione um serviço para ver a fila
   - **Chamar** → chama a próxima senha (aparece na TV)
   - **Concluir** → atendimento terminado
   - **Pendente** → utente não respondeu (volta à fila)
   - **Expirar** → utente não compareceu

### 5. Encerrar expediente

No painel do gerente, separador **Relatório do Dia** → botão **Encerrar Expediente**.
Também ocorre automaticamente às **15:30**.

## Estrutura do projeto

```
├── banco.sql              # Schema + seed inicial
├── config/database.php    # Credenciais BD
├── includes/              # db.php, auth.php, helpers.php, expiracao.php
├── api/                   # Endpoints JSON
│   ├── emitir_senha.php
│   ├── estado_fila.php
│   ├── fila_balcao.php
│   ├── chamar.php / atendimento.php
│   ├── servicos.php / funcionarios.php / dispositivos.php
│   ├── relatorio.php / encerrar_expediente.php
│   └── login.php / logout.php
├── telas/                 # Páginas
│   ├── configurar.php     # Configuração do dispositivo (função + token automático)
│   ├── utente.php         # Emissão de senhas
│   ├── visualizacao.php   # TV
│   ├── balcao.php         # Painel do funcionário
│   └── gerente.php        # Administração
└── assets/                # CSS e JS partilhados
```

## Regras de negócio

- Códigos com prefixo por serviço (A, B, C, D...)
- Um caixa = um atendimento por vez
- Senhas `pendente` podem ser rechamadas
- "Pessoas à frente" conta apenas senhas `espera` do mesmo serviço
- Expediente termina às 15:30 — senhas abertas expiram automaticamente
- Novo dia operacional reinicia os contadores
- Interface em português de Portugal ("palavra-passe", "utilizador", "ecrã")
- Dispositivos identificam-se por sessão — sem tokens em URLs
- O gerente atribui o **número do balcão** a cada dispositivo; a TV direciona o cliente para "Balcão N"

## Limpar dados de teste

```sql
DELETE FROM senhas;
DELETE FROM dispositivos;
```
