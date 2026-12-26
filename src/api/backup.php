<?php
declare(strict_types=1);
require __DIR__ . '/../lib/store.php';

/*
 * Esportazione e importazione su file (solo admin).
 *   GET  -> scarica categorie, cartelle e indirizzi, anche privati.
 *           ?ids=1,2,3 solo gli elementi scelti
 *           ?format=html preferiti leggibili da ogni browser, invece del JSON completo
 *   POST -> importa: aggiunge ciò che manca e non modifica né elimina nulla
 */

const BACKUP_FORMAT = 'homelab-address-manager';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (!is_admin()) {
        json_out(['error' => 'Non autenticato'], 401);
    }
    $rows   = services_all();
    $chosen = null;
    if (isset($_GET['ids'])) {
        $chosen = array_flip(array_map('intval', explode(',', (string)$_GET['ids'])));
    }
    $items = export_items($rows, $chosen);
    // Le categorie vuote escono solo con l'esportazione completa.
    $used  = array_column($items, 'category');
    $names = array_values(array_filter(
        array_column(categories_all(), 'name'),
        static fn(string $n): bool => $chosen === null || in_array($n, $used, true)
    ));

    $html = ($_GET['format'] ?? '') === 'html';
    header('Content-Type: ' . ($html ? 'text/html' : 'application/json') . '; charset=utf-8');
    header('Content-Disposition: attachment; filename="indirizzi-' . date('Y-m-d') . ($html ? '.html' : '.json') . '"');
    echo $html ? bookmarks_html($items, $names) : json_encode([
        'format'      => BACKUP_FORMAT,
        'version'     => 1,
        'exported_at' => date('c'),
        'categories'  => $names,
        'items'       => $items,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

if ($method === 'POST') {
    require_admin_api();
    $data = request_body();
    if (($data['format'] ?? '') !== BACKUP_FORMAT || !is_array($data['items'] ?? null)) {
        json_out(['error' => 'Questo file non è un backup di Address Manager'], 422);
    }
    if (($data['version'] ?? 0) !== 1) {
        json_out(['error' => 'Backup creato da una versione più recente: aggiorna prima l\'app'], 422);
    }

    $known = [];
    foreach (services_all() as $s) {
        $known[service_key($s)] = $s['id'];
    }
    $added = 0;
    $skipped = 0;

    $add = static function (array $in, ?int $parentId, ?array $folder) use (&$known, &$added, &$skipped): array {
        $clean = service_clean($in, ($in['kind'] ?? '') === 'folder' && $folder === null ? 'folder' : 'link');
        if ($folder !== null) {
            $clean['category'] = $folder['category'];
            $clean['location'] = $folder['location'];
        }
        $key = service_key($clean);
        if (isset($known[$key])) {
            $skipped++;
        } else {
            category_ensure((string)$clean['category']);
            $known[$key] = service_insert($clean, $parentId);
            $added++;
        }
        return [$known[$key], $clean];
    };

    // O entra tutto o non entra niente.
    db()->beginTransaction();
    try {
        foreach (is_array($data['categories'] ?? null) ? $data['categories'] : [] as $name) {
            category_ensure(is_string($name) ? $name : '');
        }
        foreach ($data['items'] as $item) {
            if (!is_array($item)) {
                throw new InvalidService('Il file contiene un elemento non valido');
            }
            [$id, $clean] = $add($item, null, null);
            if ($clean['kind'] !== 'folder') {
                continue;
            }
            foreach (is_array($item['children'] ?? null) ? $item['children'] : [] as $kid) {
                if (!is_array($kid)) {
                    throw new InvalidService('Il file contiene un elemento non valido');
                }
                $add($kid, $id, $clean);
            }
        }
        db()->commit();
    } catch (InvalidService $e) {
        db()->rollBack();
        json_out(['error' => 'Importazione annullata. ' . $e->getMessage() . '.'], 422);
    }
    json_out(['ok' => true, 'added' => $added, 'skipped' => $skipped]);
}

json_out(['error' => 'Metodo non supportato'], 405);
