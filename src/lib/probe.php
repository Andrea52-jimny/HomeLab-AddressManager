<?php
declare(strict_types=1);
require_once __DIR__ . '/services.php';

/*
 * Controllo dei servizi, fatto dal server: il browser non potrebbe leggere
 * le risposte di altri siti. Si considera attivo tutto ciò che risponde,
 * anche con una pagina di accesso o un certificato autofirmato.
 */

const PROBE_PARALLEL = 24;

/**
 * @param array<int,string> $links id => link
 * @return array<int,array{state:string,http_code:?int,ms:?int}>
 */
function probe_links(array $links): array
{
    $out = [];
    foreach (array_chunk($links, PROBE_PARALLEL, true) as $chunk) {
        $multi = curl_multi_init();
        $handles = [];
        foreach ($chunk as $id => $link) {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL            => $link,
                CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_NOPROXY        => '*',
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT        => 5,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_USERAGENT      => 'HomeLab-AddressManager',
                // Bastano le intestazioni: al primo pezzo di pagina si chiude.
                CURLOPT_WRITEFUNCTION  => static fn($ch, string $data): int => 0,
            ]);
            curl_multi_add_handle($multi, $ch);
            $handles[$id] = $ch;
        }

        do {
            $status = curl_multi_exec($multi, $running);
            if ($running) {
                curl_multi_select($multi, 0.5);
            }
        } while ($running && $status === CURLM_OK);

        foreach ($handles as $id => $ch) {
            $code      = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $connected = curl_getinfo($ch, CURLINFO_CONNECT_TIME) > 0;
            $state     = probe_state($code, $connected);
            $out[$id]  = [
                'state'     => $state,
                'http_code' => $code ?: null,
                'ms'        => $state === 'down' ? null : (int)round(curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000),
            ];
            curl_multi_remove_handle($multi, $ch);
        }
        curl_multi_close($multi);
    }
    return $out;
}
