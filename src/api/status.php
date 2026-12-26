<?php
declare(strict_types=1);
require __DIR__ . '/../lib/store.php';
require __DIR__ . '/../lib/probe.php';

/*
 * API stato dei servizi (GET). Gli esiti valgono un minuto e sono condivisi:
 * per quante pagine siano aperte, ogni servizio riceve una richiesta al minuto.
 */

const STATUS_TTL = 60;

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_out(['error' => 'Metodo non supportato'], 405);
}
require_view_api();
$admin = is_admin();
session_write_close();   // il controllo dura qualche secondo: non bloccare le altre richieste

if (!checks_enabled()) {
    json_out(['enabled' => false, 'status' => (object)[]]);
}

$services = array_filter(services_all(), static fn(array $s): bool => $s['kind'] === 'link' && $s['check_status']);

/** @return array<int,array> esiti ancora validi, per id */
function fresh_status(): array
{
    $rows = db()->query(
        'SELECT service_id, state, http_code, ms, UNIX_TIMESTAMP(checked_at) AS checked_at
         FROM service_status WHERE checked_at > NOW() - INTERVAL ' . STATUS_TTL . ' SECOND'
    )->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $out[(int)$r['service_id']] = [
            'state'      => $r['state'],
            'http_code'  => $r['http_code'] !== null ? (int)$r['http_code'] : null,
            'ms'         => $r['ms'] !== null ? (int)$r['ms'] : null,
            'checked_at' => (int)$r['checked_at'],
        ];
    }
    return $out;
}

$stale = static function () use ($services): array {
    $links = array_column($services, 'link', 'id');
    return array_diff_key($links, fresh_status());
};

if ($stale()) {
    // Un solo controllo alla volta; chi arriva nel frattempo aspetta il risultato.
    $lock = 'addressmanager_probe';
    $got  = db()->prepare('SELECT GET_LOCK(?, 15)');
    $got->execute([$lock]);
    if ((int)$got->fetchColumn() === 1) {
        $save = db()->prepare(
            'REPLACE INTO service_status (service_id, state, http_code, ms, checked_at) VALUES (?, ?, ?, ?, NOW())'
        );
        foreach (probe_links($stale()) as $id => $r) {
            $save->execute([$id, $r['state'], $r['http_code'], $r['ms']]);
        }
        db()->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
    }
}

$visible = array_column(visible_services(services_all(), $admin), 'id');
$status  = array_intersect_key(fresh_status(), array_flip($visible));
json_out(['enabled' => true, 'status' => (object)$status]);
