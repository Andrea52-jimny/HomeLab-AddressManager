<?php
declare(strict_types=1);
require __DIR__ . '/lib/config.php';

// Primo avvio: manda alla configurazione password
if (!is_setup_done()) {
    header('Location: setup.php');
    exit;
}
if (is_admin()) {
    header('Location: index.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $error = 'Sessione scaduta, riprova.';
    } else {
        // Al massimo 10 errori in 5 minuti dallo stesso indirizzo.
        $addr = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        db()->exec('DELETE FROM login_attempts WHERE at < NOW() - INTERVAL 5 MINUTE');
        $stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE addr = ?');
        $stmt->execute([$addr]);

        if ((int)$stmt->fetchColumn() >= 10) {
            http_response_code(429);
            $error = 'Troppi tentativi. Riprova tra 5 minuti.';
        } elseif (password_verify((string)($_POST['password'] ?? ''), setting_get('admin_password') ?? '')) {
            db()->prepare('DELETE FROM login_attempts WHERE addr = ?')->execute([$addr]);
            admin_login();
            header('Location: index.php');
            exit;
        } else {
            db()->prepare('INSERT INTO login_attempts (addr) VALUES (?)')->execute([$addr]);
            $error = 'Password errata.';
        }
    }
}

$mode  = 'login';
$title = 'Accesso';
require __DIR__ . '/lib/auth_form.php';
