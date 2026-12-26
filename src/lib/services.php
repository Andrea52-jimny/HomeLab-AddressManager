<?php
declare(strict_types=1);

/*
 * Regole comuni agli indirizzi, usate dalle API, dal backup e dai test.
 * Qui non si tocca il database.
 */

/** Dato non accettabile: il messaggio è quello mostrato alla persona */
class InvalidService extends RuntimeException
{
}

/** Costruisce il link cliccabile da ip/porta/url */
function build_link(array $s): string
{
    $url = trim((string)($s['url'] ?? ''));
    if ($url !== '') {
        // aggiunge lo schema se manca
        return preg_match('~^https?://~i', $url) ? $url : 'http://' . $url;
    }
    $ip = trim((string)($s['ip'] ?? ''));
    if ($ip === '') {
        return '#';
    }
    $link = (($s['scheme'] ?? '') === 'https' ? 'https' : 'http') . '://' . $ip;
    return empty($s['port']) ? $link : $link . ':' . $s['port'];
}

/** True per 1, "1", true; false per 0, "0", vuoto e assente */
function flag($value): int
{
    return !empty($value) && $value !== 'false' ? 1 : 0;
}

/**
 * Ripulisce e controlla i campi in arrivo dal form o da un backup.
 * parent_id non è gestito qui: chi chiama sa quali cartelle esistono.
 */
function service_clean(array $in, string $kind): array
{
    $text = static fn(string $key): string => is_scalar($in[$key] ?? '') ? trim((string)($in[$key] ?? '')) : '';
    $isFolder = $kind === 'folder';

    $name = mb_substr($text('name'), 0, 120);
    if ($name === '') {
        throw new InvalidService('Il nome è obbligatorio');
    }

    $ip   = $isFolder ? '' : $text('ip');
    $url  = $isFolder ? '' : $text('url');
    $port = $isFolder ? '' : $text('port');
    if (!$isFolder && $ip === '' && $url === '') {
        throw new InvalidService('Serve almeno un IP oppure un URL');
    }
    if (mb_strlen($ip) > 64) {
        throw new InvalidService('IP o host troppo lungo');
    }
    if (mb_strlen($url) > 512 || mb_strlen($text('icon_url')) > 512) {
        throw new InvalidService('URL troppo lungo: il massimo è 512 caratteri');
    }
    if ($port !== '' && (!ctype_digit($port) || (int)$port < 1 || (int)$port > 65535)) {
        throw new InvalidService('Porta non valida');
    }

    return [
        'kind'         => $isFolder ? 'folder' : 'link',
        'name'         => $name,
        'description'  => mb_substr($text('description'), 0, 500),
        'ip'           => $ip ?: null,
        'port'         => $port === '' ? null : (int)$port,
        'url'          => $url ?: null,
        'scheme'       => $text('scheme') === 'https' ? 'https' : 'http',
        'icon'         => mb_substr($text('icon'), 0, 4) ?: null,
        'icon_url'     => $text('icon_url') ?: null,
        'category'     => mb_substr($text('category'), 0, 80) ?: null,
        'location'     => $text('location') === 'external' ? 'external' : 'internal',
        'is_private'   => flag($in['is_private'] ?? 0),
        'is_pinned'    => $isFolder ? 0 : flag($in['is_pinned'] ?? 0),
        'check_status' => $isFolder ? 1 : flag($in['check_status'] ?? 1),
    ];
}

/** Un indirizzo è lo stesso se coincidono nome e link; una cartella, nome e posizione */
function service_key(array $s): string
{
    return mb_strtolower(trim((string)$s['name'])) . '|'
        . ($s['kind'] === 'folder' ? 'folder|' . $s['location'] : rtrim(build_link($s), '/'));
}

/**
 * Tiene solo quello che può vedere chi non ha fatto accesso.
 * Una cartella privata nasconde anche il proprio contenuto.
 */
function visible_services(array $rows, bool $admin): array
{
    if ($admin) {
        return $rows;
    }
    $hidden = [];
    foreach ($rows as $r) {
        if ($r['kind'] === 'folder' && $r['is_private']) {
            $hidden[$r['id']] = true;
        }
    }
    return array_values(array_filter(
        $rows,
        static fn(array $r): bool => !$r['is_private'] && !isset($hidden[$r['parent_id'] ?? 0])
    ));
}

/** Traduce l'esito di una richiesta in uno stato: up, error (il server risponde 5xx) o down */
function probe_state(int $httpCode, bool $connected): string
{
    if ($httpCode >= 500 && $httpCode !== 501) {
        return 'error';
    }
    return $httpCode > 0 || $connected ? 'up' : 'down';
}

/**
 * Elementi da esportare, con il contenuto dentro ogni cartella.
 * $chosen: id scelti come chiavi, oppure null per tutto. Un indirizzo scelto
 * dentro una cartella porta con sé la cartella, ma non gli altri indirizzi.
 */
function export_items(array $rows, ?array $chosen = null): array
{
    $strip = static fn(array $s): array => array_diff_key($s, array_flip(['id', 'parent_id', 'link']));
    $take  = static fn(array $s): bool => $chosen === null || isset($chosen[$s['id']]);
    $items = [];
    foreach ($rows as $s) {
        if ($s['parent_id'] !== null) {
            continue;
        }
        $kids = array_filter($rows, static fn(array $k): bool => $k['parent_id'] === $s['id'] && $take($k));
        if (!$take($s) && !$kids) {
            continue;
        }
        $item = $strip($s);
        if ($s['kind'] === 'folder') {
            $item['children'] = array_map($strip, array_values($kids));
        }
        $items[] = $item;
    }
    return $items;
}

/** File di preferiti nel formato che tutti i browser sanno importare: categoria > cartella > link */
function bookmarks_html(array $items, array $categories): string
{
    $e    = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $list = static function (array $items) use (&$list, $e): string {
        $out = '';
        foreach ($items as $i) {
            $out .= $i['kind'] === 'folder'
                ? '<DT><H3>' . $e($i['name']) . "</H3>\n<DL><p>\n" . $list($i['children']) . "</DL><p>\n"
                : '<DT><A HREF="' . $e(build_link($i)) . '">' . $e($i['name']) . "</A>\n";
        }
        return $out;
    };
    $body = '';
    foreach ($categories as $name) {
        $in = array_filter($items, static fn(array $i): bool => $i['category'] === $name);
        if ($in) {
            $body .= '<DT><H3>' . $e($name) . "</H3>\n<DL><p>\n" . $list($in) . "</DL><p>\n";
        }
    }
    $body .= $list(array_filter($items, static fn(array $i): bool => !in_array($i['category'], $categories, true)));

    return "<!DOCTYPE NETSCAPE-Bookmark-file-1>\n"
        . "<META HTTP-EQUIV=\"Content-Type\" CONTENT=\"text/html; charset=UTF-8\">\n"
        . "<TITLE>Bookmarks</TITLE>\n<H1>Bookmarks</H1>\n<DL><p>\n" . $body . "</DL><p>\n";
}
