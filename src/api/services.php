<?php
declare(strict_types=1);
require __DIR__ . '/../lib/config.php';

/*
 * API servizi.
 *   GET  -> elenco per la vista (gli elementi privati solo se admin)
 *   POST -> create / update / delete / reorder  (richiede admin + CSRF)
 *
 * Un record è un indirizzo (kind = 'link') oppure una cartella espandibile
 * (kind = 'folder'). Gli indirizzi dentro una cartella hanno parent_id =
 * id della cartella ed ereditano categoria e posizione della cartella.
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
    $admin = is_admin();

    $rows = db()->query(
        'SELECT id, kind, parent_id, name, description, ip, port, url, scheme,
                icon, icon_url, category, location, is_private
         FROM services
         ORDER BY sort_order ASC, name ASC'
    )->fetchAll();

    // Una cartella privata nasconde anche il proprio contenuto.
    $hiddenFolders = [];
    foreach ($rows as $r) {
        if ($r['kind'] === 'folder' && (int)$r['is_private'] === 1) {
            $hiddenFolders[(int)$r['id']] = true;
        }
    }

    $out = [];
    foreach ($rows as $r) {
        $r['id']         = (int)$r['id'];
        $r['kind']       = $r['kind'] === 'folder' ? 'folder' : 'link';
        $r['parent_id']  = $r['parent_id'] !== null ? (int)$r['parent_id'] : null;
        $r['port']       = $r['port'] !== null ? (int)$r['port'] : null;
        $r['is_private'] = (int)$r['is_private'] === 1;
        $r['link']       = build_link($r);

        // Filtro lato server: chi non è admin non riceve gli elementi privati.
        $inHiddenFolder = $r['parent_id'] !== null && isset($hiddenFolders[$r['parent_id']]);
        if (!$admin && ($r['is_private'] || $inHiddenFolder)) {
            continue;
        }
        $out[] = $r;
    }

    json_out([
        'services'   => $out,
        'categories' => categories_all(),
        'admin'      => $admin,
    ]);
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
        // Se è una cartella, gli indirizzi contenuti non si perdono:
        // tornano semplicemente fuori dalla cartella.
        $stmt = db()->prepare('UPDATE services SET parent_id = NULL WHERE parent_id = ?');
        $stmt->execute([$id]);
        $stmt = db()->prepare('DELETE FROM services WHERE id = ?');
        $stmt->execute([$id]);
        json_out(['ok' => true]);
    }

    if ($action === 'reorder') {
        // Modalità ricca: items = [{id, category, location, parent_id}, ...]
        // Aggiorna ordine + categoria + tipo + cartella (drag tra le griglie).
        $items = $body['items'] ?? null;
        if (is_array($items) && $items) {
            // Mappa dei tipi: serve per validare parent_id (un solo livello).
            $kinds = [];
            foreach (db()->query('SELECT id, kind FROM services')->fetchAll() as $r) {
                $kinds[(int)$r['id']] = (string)$r['kind'];
            }

            $stmt = db()->prepare(
                'UPDATE services SET sort_order = ?, category = ?, location = ?, parent_id = ? WHERE id = ?'
            );
            $pos = 0;
            db()->beginTransaction();
            foreach ($items as $it) {
                $id = (int)($it['id'] ?? 0);
                if ($id <= 0 || !isset($kinds[$id])) {
                    continue;
                }
                $cat = trim((string)($it['category'] ?? ''));
                $cat = $cat === '' ? null : mb_substr($cat, 0, 80);
                $loc = ($it['location'] ?? 'internal') === 'external' ? 'external' : 'internal';

                $pid = (int)($it['parent_id'] ?? 0);
                // niente cartelle dentro cartelle, niente auto-riferimenti
                if ($pid === $id || ($kinds[$pid] ?? '') !== 'folder' || $kinds[$id] === 'folder') {
                    $pid = 0;
                }
                $stmt->execute([$pos++, $cat, $loc, $pid ?: null, $id]);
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
        $isUpdate = $action === 'update';
        $id       = (int)($body['id'] ?? 0);

        if ($isUpdate && $id <= 0) {
            json_out(['error' => 'ID mancante'], 422);
        }

        // Il tipo (indirizzo / cartella) si decide alla creazione e non cambia.
        if ($isUpdate) {
            $stmt = db()->prepare('SELECT kind FROM services WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $cur = $stmt->fetch();
            if (!$cur) {
                json_out(['error' => 'Elemento non trovato'], 404);
            }
            $kind = $cur['kind'] === 'folder' ? 'folder' : 'link';
        } else {
            $kind = ($body['kind'] ?? 'link') === 'folder' ? 'folder' : 'link';
        }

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
        $isPrivate   = (!empty($body['is_private']) && (string)$body['is_private'] !== '0') ? 1 : 0;
        $parentRaw   = $body['parent_id'] ?? '';
        $parentId    = ($parentRaw === '' || $parentRaw === null) ? null : (int)$parentRaw;

        if ($name === '') {
            json_out(['error' => 'Il nome è obbligatorio'], 422);
        }

        $port = ($portRaw === '' || $portRaw === null) ? null : (int)$portRaw;
        if ($port !== null && ($port < 1 || $port > 65535)) {
            json_out(['error' => 'Porta non valida'], 422);
        }

        if ($kind === 'folder') {
            // Una cartella non ha indirizzo e non sta dentro un'altra cartella.
            $ip = '';
            $url = '';
            $port = null;
            $parentId = null;
        } else {
            // deve avere almeno (ip) oppure (url)
            if ($ip === '' && $url === '') {
                json_out(['error' => 'Serve almeno un IP oppure un URL'], 422);
            }
            if ($parentId !== null && $parentId > 0) {
                $stmt = db()->prepare('SELECT id, kind, category, location FROM services WHERE id = ? LIMIT 1');
                $stmt->execute([$parentId]);
                $folder = $stmt->fetch();
                if (!$folder || $folder['kind'] !== 'folder' || (int)$folder['id'] === $id) {
                    $parentId = null;
                } else {
                    // Dentro una cartella, categoria e posizione sono quelle della cartella.
                    $category = trim((string)($folder['category'] ?? ''));
                    $location = $folder['location'] === 'external' ? 'external' : 'internal';
                }
            } else {
                $parentId = null;
            }
        }

        $icon     = mb_substr($icon, 0, 4);
        $iconUrl  = mb_substr($iconUrl, 0, 512);
        $category = mb_substr($category, 0, 80);

        // Una categoria nuova scritta nel form resta salvata per le prossime volte.
        if ($category !== '') {
            category_ensure($category);
        }

        if (!$isUpdate) {
            $stmt = db()->prepare(
                'INSERT INTO services
                   (kind, parent_id, name, description, ip, port, url, scheme,
                    icon, icon_url, category, location, is_private)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $kind, $parentId, $name, $description, $ip ?: null, $port, $url ?: null,
                $scheme, $icon ?: null, $iconUrl ?: null, $category ?: null, $location, $isPrivate,
            ]);
            json_out(['ok' => true, 'id' => (int)db()->lastInsertId()]);
        }

        $stmt = db()->prepare(
            'UPDATE services
             SET parent_id=?, name=?, description=?, ip=?, port=?, url=?, scheme=?,
                 icon=?, icon_url=?, category=?, location=?, is_private=?
             WHERE id=?'
        );
        $stmt->execute([
            $parentId, $name, $description, $ip ?: null, $port, $url ?: null, $scheme,
            $icon ?: null, $iconUrl ?: null, $category ?: null, $location, $isPrivate, $id,
        ]);

        // Se è una cartella, il suo contenuto la segue (categoria/posizione/privacy
        // restano coerenti con quelle della cartella).
        if ($kind === 'folder') {
            $stmt = db()->prepare('UPDATE services SET category=?, location=? WHERE parent_id=?');
            $stmt->execute([$category ?: null, $location, $id]);
        }

        json_out(['ok' => true]);
    }

    json_out(['error' => 'Azione sconosciuta'], 400);
}

json_out(['error' => 'Metodo non supportato'], 405);
