<?php
declare(strict_types=1);
require __DIR__ . '/lib/config.php';

// Primo avvio: manda alla configurazione password
if (!is_setup_done()) {
    header('Location: setup.php');
    exit;
}
if (is_admin()) {
    header('Location: admin.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $error = 'Sessione scaduta, riprova.';
    } else {
        $pass = (string)($_POST['password'] ?? '');
        $hash = setting_get('admin_password') ?? '';
        if ($hash !== '' && password_verify($pass, $hash)) {
            $_SESSION['is_admin'] = true;
            session_regenerate_id(true);
            header('Location: admin.php');
            exit;
        }
        $error = 'Password errata.';
        usleep(400000); // piccolo ritardo anti brute-force
    }
}

$mode  = 'login';
$title = 'Accesso amministratore';
require __DIR__ . '/lib/auth_form.php';
