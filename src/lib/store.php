<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/services.php';

/* Lettura e scrittura degli indirizzi sul database. */

const SERVICE_FIELDS = [
    'kind', 'parent_id', 'name', 'description', 'ip', 'port', 'url', 'scheme', 'icon',
    'icon_url', 'category', 'location', 'is_private', 'is_pinned', 'check_status',
];

/** Tutti gli indirizzi e le cartelle, nell'ordine scelto dall'admin */
function services_all(): array
{
    $rows = db()->query(
        'SELECT id, ' . implode(', ', SERVICE_FIELDS) . ' FROM services ORDER BY sort_order ASC, name ASC'
    )->fetchAll();

    foreach ($rows as &$r) {
        $r['id']        = (int)$r['id'];
        $r['kind']      = $r['kind'] === 'folder' ? 'folder' : 'link';
        $r['parent_id'] = $r['parent_id'] !== null ? (int)$r['parent_id'] : null;
        $r['port']      = $r['port'] !== null ? (int)$r['port'] : null;
        foreach (['is_private', 'is_pinned', 'check_status'] as $f) {
            $r[$f] = (int)$r[$f] === 1;
        }
        $r['link'] = build_link($r);
    }
    unset($r);
    return $rows;
}

/** Le categorie da mostrare: a chi non è admin, solo quelle con qualcosa di visibile */
function categories_for(array $visible, bool $admin): array
{
    $cats = categories_all();
    if ($admin) {
        return $cats;
    }
    $used = array_column($visible, 'category');
    return array_values(array_filter($cats, static fn(array $c): bool => in_array($c['name'], $used, true)));
}

/** Aggiunge un elemento in fondo alla griglia e restituisce il suo id */
function service_insert(array $data, ?int $parentId): int
{
    $data['parent_id']  = $parentId;
    $data['sort_order'] = 1 + (int)db()->query('SELECT COALESCE(MAX(sort_order), -1) FROM services')->fetchColumn();
    $cols = [...SERVICE_FIELDS, 'sort_order'];
    $stmt = db()->prepare(
        'INSERT INTO services (' . implode(', ', $cols) . ') VALUES (' . rtrim(str_repeat('?, ', count($cols)), ', ') . ')'
    );
    $stmt->execute(array_map(static fn(string $c) => $data[$c], $cols));
    return (int)db()->lastInsertId();
}

/** Aggiorna un elemento; il tipo (indirizzo o cartella) non cambia mai */
function service_update(int $id, array $data, ?int $parentId): void
{
    $data['parent_id'] = $parentId;
    $cols = array_values(array_diff(SERVICE_FIELDS, ['kind']));
    $stmt = db()->prepare(
        'UPDATE services SET ' . implode(', ', array_map(static fn(string $c) => "$c = ?", $cols)) . ' WHERE id = ?'
    );
    $stmt->execute([...array_map(static fn(string $c) => $data[$c], $cols), $id]);
    // L'indirizzo può essere cambiato: il vecchio esito non vale più.
    db()->prepare('DELETE FROM service_status WHERE service_id = ?')->execute([$id]);
}

/** Corpo JSON della richiesta (o i campi del form) */
function request_body(): array
{
    $body = json_decode((string)file_get_contents('php://input'), true);
    return is_array($body) ? $body : $_POST;
}
