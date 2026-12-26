<?php
declare(strict_types=1);
require __DIR__ . '/../lib/store.php';

/* API impostazioni (POST, admin + CSRF): password / view_private / checks_enabled */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'Metodo non supportato'], 405);
}
require_admin_api();
$body   = request_body();
$action = $body['action'] ?? '';

if ($action === 'password') {
    $new = (string)($body['new'] ?? '');
    if (!password_verify((string)($body['current'] ?? ''), setting_get('admin_password') ?? '')) {
        json_out(['error' => 'La password attuale non è corretta'], 422);
    }
    if (strlen($new) < 8) {
        json_out(['error' => 'La nuova password deve avere almeno 8 caratteri'], 422);
    }
    setting_set('admin_password', password_hash($new, PASSWORD_BCRYPT));
    admin_login();   // questa sessione resta aperta, le altre decadono
    json_out(['ok' => true]);
}

if ($action === 'view_private' || $action === 'checks_enabled') {
    setting_set($action, (string)flag($body['value'] ?? 0));
    json_out(['ok' => true]);
}

json_out(['error' => 'Azione sconosciuta'], 400);
