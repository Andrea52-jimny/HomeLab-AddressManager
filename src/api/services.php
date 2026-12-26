<?php
declare(strict_types=1);
require __DIR__ . '/../lib/store.php';

/*
 * API servizi.
 *   GET  -> elenco per la vista (gli elementi privati solo se admin)
 *   POST -> create / update / pin / delete / reorder  (richiede admin + CSRF)
 *
 * Un record è un indirizzo (kind = 'link') oppure una cartella espandibile
 * (kind = 'folder'). Gli indirizzi dentro una cartella hanno parent_id =
 * id della cartella ed ereditano categoria e posizione della cartella.
 */

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    require_view_api();
    $admin    = is_admin();
    $services = visible_services(services_all(), $admin);

    json_out([
        'services'   => $services,
        'categories' => categories_for($services, $admin),
        'admin'      => $admin,
        'checks'     => checks_enabled(),
    ]);
}

if ($method === 'POST') {
    require_admin_api();

    $body   = request_body();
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
        db()->prepare('DELETE FROM service_status WHERE service_id = ?')->execute([$id]);
        json_out(['ok' => true]);
    }

    if ($action === 'pin') {
        $stmt = db()->prepare("UPDATE services SET is_pinned = ? WHERE id = ? AND kind = 'link'");
        $stmt->execute([flag($body['is_pinned'] ?? 0), (int)($body['id'] ?? 0)]);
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

        try {
            $data = service_clean($body, $kind);
        } catch (InvalidService $e) {
            json_out(['error' => $e->getMessage()], 422);
        }

        // Una cartella non sta dentro un'altra cartella.
        $parentId = $kind === 'folder' ? 0 : (int)($body['parent_id'] ?? 0);
        if ($parentId > 0) {
            $stmt = db()->prepare("SELECT category, location FROM services WHERE id = ? AND kind = 'folder'");
            $stmt->execute([$parentId]);
            $folder = $stmt->fetch();
            if ($folder) {
                // Dentro una cartella, categoria e posizione sono quelle della cartella.
                $data['category'] = $folder['category'];
                $data['location'] = $folder['location'];
            } else {
                $parentId = 0;
            }
        }

        // Una categoria nuova scritta nel form resta salvata per le prossime volte.
        category_ensure((string)$data['category']);

        if (!$isUpdate) {
            json_out(['ok' => true, 'id' => service_insert($data, $parentId ?: null)]);
        }
        service_update($id, $data, $parentId ?: null);

        // Se è una cartella, il suo contenuto la segue.
        if ($kind === 'folder') {
            $stmt = db()->prepare('UPDATE services SET category=?, location=? WHERE parent_id=?');
            $stmt->execute([$data['category'], $data['location'], $id]);
        }

        json_out(['ok' => true]);
    }

    json_out(['error' => 'Azione sconosciuta'], 400);
}

json_out(['error' => 'Metodo non supportato'], 405);
