# Credenciais — Gestão de Fila Bancária

## Utilizadores

| Perfil | Nome | Palavra-passe | Acesso |
|--------|------|---------------|--------|
| Gerente | Administrador | `admin123` | `login.php` |
| Funcionário | Teste Func | `1234` | `login.php` (em dispositivo configurado como Balcão) |

## Dispositivos

Os dispositivos **não usam tokens na URL**. Cada equipamento configura-se em `telas/configurar.php`:

1. Abrir `telas/configurar.php` no dispositivo (ou usar o botão **Configurar Dispositivo** no painel do gerente)
2. Escolher a função (Utente / Visualização / Balcão)
3. O token é gerado automaticamente e guardado na sessão

| Função | O que acontece após configurar |
|--------|-------------------------------|
| Utente | Abre `telas/utente.php` (emissão de senhas) |
| Visualização | Abre `telas/visualizacao.php` (TV) |
| Balcão | Abre `login.php` (pede login de funcionário) |

## URLs

- **Página inicial:** `http://localhost/GestaodefilabancoSD/` → redireciona conforme o dispositivo configurado
- **Configurar dispositivo:** `http://localhost/GestaodefilabancoSD/telas/configurar.php`
- **Login:** `http://localhost/GestaodefilabancoSD/login.php`
- **Painel do Gerente:** após login com Administrador
