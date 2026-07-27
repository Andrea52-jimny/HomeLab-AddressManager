<?php
declare(strict_types=1);
require __DIR__ . '/lib/config.php';

// Se già configurato, non permettere di rifare il setup
if (is_setup_done()) {
    header('Location: login.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $error = 'Sessione scaduta, riprova.';
    } else {
        $p1 = (string)($_POST['password'] ?? '');
        $p2 = (string)($_POST['password2'] ?? '');
        if (strlen($p1) < 8) {
            $error = 'La password deve avere almeno 8 caratteri.';
        } elseif ($p1 !== $p2) {
            $error = 'Le due password non coincidono.';
        } else {
            $hash = password_hash($p1, PASSWORD_BCRYPT);
            setting_set('admin_password', $hash);
            $_SESSION['is_admin'] = true;
            session_regenerate_id(true);
            header('Location: admin.php');
            exit;
        }
    }
}

$mode  = 'setup';
$title = 'Configurazione iniziale';
require __DIR__ . '/lib/auth_form.php';
