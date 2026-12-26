<?php
declare(strict_types=1);
require __DIR__ . '/../lib/store.php';

/*
 * API categorie.
 *   GET  -> elenco categorie salvate
 *   POST -> create / rename / delete / reorder  (richiede admin + CSRF)
 *
 * Le categorie vivono in tabella: restano disponibili anche quando nessun
 * servizio le usa, così non vanno riscritte a mano ogni volta.
 */

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    require_view_api();
    $admin = is_admin();
    json_out(['categories' => categories_for(visible_services(services_all(), $admin), $admin)]);
}

if ($method === 'POST') {
    require_admin_api();

    $body   = request_body();
    $action = $body['action'] ?? '';
    $name   = mb_substr(trim((string)($body['name'] ?? '')), 0, 80);
    $id     = (int)($body['id'] ?? 0);

    if ($action === 'create') {
        if ($name === '') {
            json_out(['error' => 'Il nome è obbligatorio'], 422);
        }
        if (category_exists($name)) {
            json_out(['error' => 'Categoria già presente'], 409);
        }
        category_ensure($name);
        json_out(['ok' => true, 'categories' => categories_all()]);
    }

    if ($action === 'rename') {
        if ($id <= 0 || $name === '') {
            json_out(['error' => 'Dati mancanti'], 422);
        }
        $stmt = db()->prepare('SELECT name FROM categories WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $old = $stmt->fetch();
        if (!$old) {
            json_out(['error' => 'Categoria non trovata'], 404);
        }
        if ($old['name'] !== $name && category_exists($name)) {
            json_out(['error' => 'Categoria già presente'], 409);
        }

        db()->beginTransaction();
        $stmt = db()->prepare('UPDATE categories SET name = ? WHERE id = ?');
        $stmt->execute([$name, $id]);
        // I servizi seguono il nuovo nome.
        $stmt = db()->prepare('UPDATE services SET category = ? WHERE category = ?');
        $stmt->execute([$name, $old['name']]);
        db()->commit();

        json_out(['ok' => true, 'categories' => categories_all()]);
    }

    if ($action === 'delete') {
        if ($id <= 0) {
            json_out(['error' => 'ID mancante'], 422);
        }
        $stmt = db()->prepare('SELECT name FROM categories WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            json_out(['error' => 'Categoria non trovata'], 404);
        }

        db()->beginTransaction();
        // I servizi non si cancellano: finiscono in "Senza categoria".
        $stmt = db()->prepare('UPDATE services SET category = NULL WHERE category = ?');
        $stmt->execute([$row['name']]);
        $stmt = db()->prepare('DELETE FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        db()->commit();

        json_out(['ok' => true, 'categories' => categories_all()]);
    }

    if ($action === 'reorder') {
        $ids = $body['ids'] ?? [];
        if (!is_array($ids)) {
            json_out(['error' => 'Lista ID non valida'], 422);
        }
        $stmt = db()->prepare('UPDATE categories SET sort_order = ? WHERE id = ?');
        $pos = 0;
        db()->beginTransaction();
        foreach ($ids as $cid) {
            $stmt->execute([$pos++, (int)$cid]);
        }
        db()->commit();
        json_out(['ok' => true, 'categories' => categories_all()]);
    }

    json_out(['error' => 'Azione sconosciuta'], 400);
}

json_out(['error' => 'Metodo non supportato'], 405);
