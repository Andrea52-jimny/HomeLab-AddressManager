<?php
declare(strict_types=1);

/* Test delle regole sugli indirizzi, senza database: php tests/run.php */

require __DIR__ . '/../src/lib/services.php';

$failed = 0;
function check(string $what, $actual, $expected): void
{
    global $failed;
    if ($actual === $expected) {
        return;
    }
    $failed++;
    echo "FAIL $what\n  atteso:   " . json_encode($expected) . "\n  ottenuto: " . json_encode($actual) . "\n";
}
function refuses(array $in, string $kind = 'link'): bool
{
    try {
        service_clean($in, $kind);
        return false;
    } catch (InvalidService $e) {
        return true;
    }
}

check('link da IP e porta', build_link(['ip' => '192.168.1.10', 'port' => 8006, 'scheme' => 'https']), 'https://192.168.1.10:8006');
check('link senza porta', build_link(['ip' => 'nas.lan', 'scheme' => 'http']), 'http://nas.lan');
check('URL ha la precedenza', build_link(['ip' => '10.0.0.1', 'url' => 'example.com']), 'http://example.com');
check('schemi pericolosi neutralizzati', build_link(['url' => 'javascript:alert(1)']), 'http://javascript:alert(1)');

check('nome obbligatorio', refuses(['name' => ' ', 'ip' => '10.0.0.1']), true);
check('indirizzo obbligatorio', refuses(['name' => 'a']), true);
check('porta fuori intervallo', refuses(['name' => 'a', 'ip' => 'b', 'port' => '70000']), true);
check('porta non numerica', refuses(['name' => 'a', 'ip' => 'b', 'port' => '80x']), true);
check('URL troppo lungo', refuses(['name' => 'a', 'url' => str_repeat('a', 513)]), true);
check('campo non testuale', refuses(['name' => ['a'], 'ip' => 'b']), true);

$folder = service_clean(['name' => 'F', 'ip' => '10.0.0.1', 'is_pinned' => 1], 'folder');
check('una cartella non ha indirizzo', [$folder['ip'], $folder['is_pinned']], [null, 0]);
$link = service_clean(['name' => 'a', 'ip' => 'b', 'is_private' => '0'], 'link');
check('valori di partenza', [$link['is_private'], $link['check_status'], $link['location']], [0, 1, 'internal']);

$rows = [
    ['id' => 1, 'kind' => 'folder', 'parent_id' => null, 'is_private' => true],
    ['id' => 2, 'kind' => 'link', 'parent_id' => 1, 'is_private' => false],
    ['id' => 3, 'kind' => 'link', 'parent_id' => null, 'is_private' => true],
    ['id' => 4, 'kind' => 'link', 'parent_id' => null, 'is_private' => false],
];
check('un ospite vede solo il pubblico', array_column(visible_services($rows, false), 'id'), [4]);
check("l'admin vede tutto", count(visible_services($rows, true)), 4);

check('200 risponde', probe_state(200, true), 'up');
check('401 risponde', probe_state(401, true), 'up');
check('502 è un errore', probe_state(502, true), 'error');
check('porta aperta senza HTTP', probe_state(0, true), 'up');
check('nessuna connessione', probe_state(0, false), 'down');

$rows = [
    ['id' => 1, 'kind' => 'folder', 'parent_id' => null, 'name' => 'F', 'category' => 'Media'],
    ['id' => 2, 'kind' => 'link', 'parent_id' => 1, 'name' => 'dentro', 'category' => 'Media', 'url' => 'https://a.it/?x=1&y=2'],
    ['id' => 3, 'kind' => 'link', 'parent_id' => 1, 'name' => 'altro', 'category' => 'Media', 'url' => 'https://b.it'],
    ['id' => 4, 'kind' => 'link', 'parent_id' => null, 'name' => '<b>', 'category' => null, 'url' => 'https://c.it'],
];
check('esporta tutto', count(export_items($rows)), 2);
$one = export_items($rows, [2 => 0]);
check('un indirizzo porta la sua cartella', [$one[0]['name'], array_column($one[0]['children'], 'name'), count($one)], ['F', ['dentro'], 1]);
$html = bookmarks_html(export_items($rows), ['Media']);
check('preferiti HTML', [
    str_contains($html, "<H3>Media</H3>\n<DL><p>\n<DT><H3>F</H3>"),
    str_contains($html, 'HREF="https://a.it/?x=1&amp;y=2"'),
    str_contains($html, '&lt;b&gt;'),
], [true, true, true]);

echo $failed ? "$failed test falliti\n" : "Tutti i test superati\n";
exit($failed ? 1 : 0);
