<?php
declare(strict_types=1);

/*
 * Sessione + connessione DB + helper condivisi.
 * Incluso da ogni pagina/endpoint.
 */

// Versione asset: incrementa per forzare i browser a ricaricare css/js.
define('ASSET_VER', '10');

define('APP_VERSION', '1.0.0');

// Versione schema attesa dal codice (vedi ensure_schema()).
define('SCHEMA_VERSION', 5);

if (session_status() === PHP_SESSION_NONE) {
    $https = ($_SERVER['HTTPS'] ?? '') === 'on'
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_set_cookie_params([
        'httponly' => true,
        'secure'   => $https,
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
// I siti aperti dalla vista non devono sapere da quale indirizzo si arriva.
header('Referrer-Policy: same-origin');

/** Connessione PDO (singleton) */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: 'db';
    $name = getenv('DB_NAME') ?: 'homelab';
    $user = getenv('DB_USER') ?: 'homelab';
    $pass = getenv('DB_PASS') ?: 'changeme';

    $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}

/**
 * Migrazione schema idempotente: crea le tabelle se mancano e applica
 * le modifiche incrementali. Gira una sola volta per richiesta.
 * Nessun dato viene toccato: i volumi esistenti si aggiornano da soli.
 */
function ensure_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $pdo = db();

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS settings (
            name  VARCHAR(64) PRIMARY KEY,
            value TEXT
         ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $version = (int)(setting_get('schema_version') ?? 0);
    if ($version >= SCHEMA_VERSION) {
        return;
    }

    // v1 -> v2: tabella services + colonna categoria
    if ($version < 2) {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS services (
                id          INT AUTO_INCREMENT PRIMARY KEY,
                name        VARCHAR(120) NOT NULL,
                description TEXT,
                ip          VARCHAR(64)  DEFAULT NULL,
                port        INT          DEFAULT NULL,
                url         VARCHAR(512) DEFAULT NULL,
                scheme      VARCHAR(8)   NOT NULL DEFAULT "http",
                icon        VARCHAR(8)   DEFAULT NULL,
                location    ENUM("internal","external") NOT NULL DEFAULT "internal",
                sort_order  INT          NOT NULL DEFAULT 0,
                created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
                updated_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
        $pdo->exec('ALTER TABLE services ADD COLUMN IF NOT EXISTS category VARCHAR(80) DEFAULT NULL');
        setting_set('schema_version', '2');
    }

    // v2 -> v3: colonna icon_url (favicon personalizzata / auto-rilevata)
    if ($version < 3) {
        $pdo->exec('ALTER TABLE services ADD COLUMN IF NOT EXISTS icon_url VARCHAR(512) DEFAULT NULL');
        setting_set('schema_version', '3');
    }

    // v3 -> v4: categorie salvate in tabella, cartelle di indirizzi
    //           (kind + parent_id) ed elementi visibili solo da admin.
    if ($version < 4) {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS categories (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                name       VARCHAR(80) NOT NULL,
                sort_order INT         NOT NULL DEFAULT 0,
                created_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_categories_name (name)
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
        $pdo->exec('ALTER TABLE services ADD COLUMN IF NOT EXISTS kind VARCHAR(16) NOT NULL DEFAULT "link"');
        $pdo->exec('ALTER TABLE services ADD COLUMN IF NOT EXISTS parent_id INT DEFAULT NULL');
        $pdo->exec('ALTER TABLE services ADD COLUMN IF NOT EXISTS is_private TINYINT(1) NOT NULL DEFAULT 0');
        $pdo->exec('ALTER TABLE services ADD INDEX IF NOT EXISTS idx_services_parent (parent_id)');

        // Le categorie già scritte sui servizi diventano categorie salvate.
        $pdo->exec(
            'INSERT IGNORE INTO categories (name, sort_order)
             SELECT DISTINCT TRIM(category), 0
             FROM services
             WHERE category IS NOT NULL AND TRIM(category) <> ""'
        );
        // Ordine iniziale alfabetico (poi riordinabile dall'admin).
        $rows = $pdo->query('SELECT id FROM categories ORDER BY name ASC')->fetchAll();
        $upd  = $pdo->prepare('UPDATE categories SET sort_order = ? WHERE id = ?');
        $pos  = 0;
        foreach ($rows as $r) {
            $upd->execute([$pos++, (int)$r['id']]);
        }

        setting_set('schema_version', '4');
    }

    // v4 -> v5: indirizzi in evidenza, controllo dello stato e tentativi di accesso.
    if ($version < 5) {
        $pdo->exec('ALTER TABLE services ADD COLUMN IF NOT EXISTS is_pinned TINYINT(1) NOT NULL DEFAULT 0');
        $pdo->exec('ALTER TABLE services ADD COLUMN IF NOT EXISTS check_status TINYINT(1) NOT NULL DEFAULT 1');
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS service_status (
                service_id INT PRIMARY KEY,
                state      VARCHAR(8) NOT NULL,
                http_code  INT        DEFAULT NULL,
                ms         INT        DEFAULT NULL,
                checked_at TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS login_attempts (
                id   INT AUTO_INCREMENT PRIMARY KEY,
                addr VARCHAR(45) NOT NULL,
                at   TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_login_attempts (addr, at)
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
        setting_set('schema_version', '5');
    }
}

/** Legge un valore dalla tabella settings */
function setting_get(string $key): ?string
{
    $stmt = db()->prepare('SELECT value FROM settings WHERE name = ? LIMIT 1');
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['value'] : null;
}

/** Scrive/aggiorna un valore in settings */
function setting_set(string $key, string $value): void
{
    $stmt = db()->prepare(
        'INSERT INTO settings (name, value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE value = VALUES(value)'
    );
    $stmt->execute([$key, $value]);
}

/** Elenco categorie salvate, nell'ordine scelto dall'admin */
function categories_all(): array
{
    $rows = db()->query(
        'SELECT id, name, sort_order FROM categories ORDER BY sort_order ASC, name ASC'
    )->fetchAll();

    foreach ($rows as &$r) {
        $r['id']         = (int)$r['id'];
        $r['sort_order'] = (int)$r['sort_order'];
    }
    unset($r);

    return $rows;
}

/** True se esiste già una categoria con questo nome */
function category_exists(string $name): bool
{
    $stmt = db()->prepare('SELECT 1 FROM categories WHERE name = ? LIMIT 1');
    $stmt->execute([trim($name)]);
    return (bool)$stmt->fetchColumn();
}

/** Salva la categoria se non esiste già (in coda all'ordine) */
function category_ensure(string $name): void
{
    $name = mb_substr(trim($name), 0, 80);
    if ($name === '') {
        return;
    }
    $max = (int)db()->query('SELECT COALESCE(MAX(sort_order), -1) FROM categories')->fetchColumn();
    $stmt = db()->prepare('INSERT IGNORE INTO categories (name, sort_order) VALUES (?, ?)');
    $stmt->execute([$name, $max + 1]);
}

/** True se la password admin è già stata configurata */
function is_setup_done(): bool
{
    return setting_get('admin_password') !== null;
}

/** Impronta della password attuale: cambiandola, le altre sessioni decadono. */
function password_mark(): string
{
    return hash('sha256', (string)setting_get('admin_password'));
}

/** Apre la sessione admin */
function admin_login(): void
{
    session_regenerate_id(true);
    $_SESSION['is_admin'] = true;
    $_SESSION['pw_mark']  = password_mark();
}

/** True se l'utente corrente è autenticato come admin */
function is_admin(): bool
{
    static $ok = null;
    if (empty($_SESSION['is_admin'])) {
        return false;
    }
    return $ok ??= hash_equals(password_mark(), (string)($_SESSION['pw_mark'] ?? ''));
}

/** True se anche la vista richiede la password */
function view_is_private(): bool
{
    return setting_get('view_private') === '1';
}

/** True se il controllo dello stato dei servizi è attivo (lo è di partenza) */
function checks_enabled(): bool
{
    return setting_get('checks_enabled') !== '0';
}

/** Blocca le API in lettura quando la vista è riservata */
function require_view_api(): void
{
    if (view_is_private() && !is_admin()) {
        json_out(['error' => 'Non autenticato'], 401);
    }
}

/** Le pagine di gestione: senza password impostata o senza accesso si viene rimandati */
function require_admin_page(): void
{
    if (!is_setup_done()) {
        header('Location: setup.php');
        exit;
    }
    if (!is_admin()) {
        header('Location: login.php');
        exit;
    }
}

/** Token CSRF per la sessione corrente */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Verifica il token CSRF ricevuto */
function csrf_check(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}

/** Risposta JSON e stop */
function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Blocca l'accesso agli endpoint di scrittura se non admin / CSRF non valido */
function require_admin_api(): void
{
    if (!is_admin()) {
        json_out(['error' => 'Non autenticato'], 401);
    }
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? null);
    if (!csrf_check($token)) {
        json_out(['error' => 'Token CSRF non valido'], 403);
    }
}

/** Escape per output HTML */
function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// Garantisce lo schema aggiornato prima di servire qualsiasi richiesta.
ensure_schema();
