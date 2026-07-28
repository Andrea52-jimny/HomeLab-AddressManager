<?php
declare(strict_types=1);
require __DIR__ . '/../lib/config.php';

/*
 * API servizi.
 *   GET  -> elenco pubblico (per la vista)
 *   POST -> create / update / delete  (richiede admin + CSRF)
 */

$method = $_SERVER['REQUEST_METHOD'];

/** Costruisce il link cliccabile da ip/porta/url */
function build_link(array $s): string
{
    if (!empty($s['url'])) {
        $u = trim($s['url']);
        // aggiunge lo schema se manca
        if (!preg_match('~^https?://~i', $u)) {
            $u = 'http://' . $u;
        }
        return $u;
    }
    if (!empty($s['ip'])) {
        $scheme = $s['scheme'] ?: 'http';
        $link = $scheme . '://' . $s['ip'];
        if (!empty($s['port'])) {
            $link .= ':' . $s['port'];
        }
        return $link;
    }
    return '#';
}

if ($method === 'GET') {
    $rows = db()->query(
        'SELECT id, name, description, ip, port, url, scheme, icon, icon_url, category, location
         FROM services
         ORDER BY sort_order ASC, name ASC'
    )->fetchAll();

    foreach ($rows as &$r) {
        $r['port'] = $r['port'] !== null ? (int)$r['port'] : null;
        $r['link'] = build_link($r);
    }
    unset($r);

    json_out(['services' => $rows]);
}

if ($method === 'POST') {
    require_admin_api();

    $body   = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $action = $body['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($body['id'] ?? 0);
        if ($id <= 0) {
            json_out(['error' => 'ID mancante'], 422);
        }
        $stmt = db()->prepare('DELETE FROM services WHERE id = ?');
        $stmt->execute([$id]);
        json_out(['ok' => true]);
    }

    if ($action === 'reorder') {
        // Modalità ricca: items = [{id, category, location}, ...]
        // Aggiorna ordine + categoria + tipo (per il drag tra gruppi).
        $items = $body['items'] ?? null;
        if (is_array($items) && $items) {
            $stmt = db()->prepare(
                'UPDATE services SET sort_order = ?, category = ?, location = ? WHERE id = ?'
            );
            $pos = 0;
            db()->beginTransaction();
            foreach ($items as $it) {
                $id = (int)($it['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $cat = trim((string)($it['category'] ?? ''));
                $cat = $cat === '' ? null : mb_substr($cat, 0, 80);
                $loc = ($it['location'] ?? 'internal') === 'external' ? 'external' : 'internal';
                $stmt->execute([$pos++, $cat, $loc, $id]);
            }
            db()->commit();
            json_out(['ok' => true]);
        }

        // Modalità semplice (retrocompatibile): solo ordine.
        $ids = $body['ids'] ?? [];
        if (!is_array($ids)) {
            json_out(['error' => 'Lista ID non valida'], 422);
        }
        $stmt = db()->prepare('UPDATE services SET sort_order = ? WHERE id = ?');
        $pos = 0;
        foreach ($ids as $id) {
            $stmt->execute([$pos++, (int)$id]);
        }
        json_out(['ok' => true]);
    }

    if ($action === 'create' || $action === 'update') {
        $name        = trim((string)($body['name'] ?? ''));
        $description = trim((string)($body['description'] ?? ''));
        $ip          = trim((string)($body['ip'] ?? ''));
        $portRaw     = $body['port'] ?? '';
        $url         = trim((string)($body['url'] ?? ''));
        $scheme      = ($body['scheme'] ?? 'http') === 'https' ? 'https' : 'http';
        $icon        = trim((string)($body['icon'] ?? ''));
        $iconUrl     = trim((string)($body['icon_url'] ?? ''));
        $category    = trim((string)($body['category'] ?? ''));
        $location    = ($body['location'] ?? 'internal') === 'external' ? 'external' : 'internal';

        if ($name === '') {
            json_out(['error' => 'Il nome è obbligatorio'], 422);
        }
        // deve avere almeno (ip) oppure (url)
        if ($ip === '' && $url === '') {
            json_out(['error' => 'Serve almeno un IP oppure un URL'], 422);
        }

        $port = ($portRaw === '' || $portRaw === null) ? null : (int)$portRaw;
        if ($port !== null && ($port < 1 || $port > 65535)) {
            json_out(['error' => 'Porta non valida'], 422);
        }
        $icon = mb_substr($icon, 0, 4);
        $iconUrl = mb_substr($iconUrl, 0, 512);
        $category = mb_substr($category, 0, 80);

        if ($action === 'create') {
            $stmt = db()->prepare(
                'INSERT INTO services (name, description, ip, port, url, scheme, icon, icon_url, category, location)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $name, $description, $ip ?: null, $port, $url ?: null,
                $scheme, $icon ?: null, $iconUrl ?: null, $category ?: null, $location,
            ]);
            json_out(['ok' => true, 'id' => (int)db()->lastInsertId()]);
        } else {
            $id = (int)($body['id'] ?? 0);
            if ($id <= 0) {
                json_out(['error' => 'ID mancante'], 422);
            }
            $stmt = db()->prepare(
                'UPDATE services
                 SET name=?, description=?, ip=?, port=?, url=?, scheme=?, icon=?, icon_url=?, category=?, location=?
                 WHERE id=?'
            );
            $stmt->execute([
                $name, $description, $ip ?: null, $port, $url ?: null,
                $scheme, $icon ?: null, $iconUrl ?: null, $category ?: null, $location, $id,
            ]);
            json_out(['ok' => true]);
        }
    }

    json_out(['error' => 'Azione sconosciuta'], 400);
}

json_out(['error' => 'Metodo non supportato'], 405);
