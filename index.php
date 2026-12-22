<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

if (usuarioLogado()) {
    header('Location: ' . (usuarioLogado()['perfil'] === 'gerente' ? 'telas/gerente.php' : 'telas/balcao.php'));
    exit;
}

// Dispositivo configurado nesta sessão → abrir a respetiva tela
$disp = dispositivoSessao();
if ($disp) {
    if ($disp['tipo'] === 'visualizacao') {
        header('Location: telas/visualizacao.php');
    } elseif ($disp['tipo'] === 'balcao') {
        header('Location: login.php');
    } else {
        header('Location: telas/utente.php');
    }
    exit;
}

// Sem dispositivo configurado → ecrã de configuração
header('Location: telas/configurar.php');
exit;
