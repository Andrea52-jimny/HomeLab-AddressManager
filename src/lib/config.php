<?php
declare(strict_types=1);

/*
 * Sessione + connessione DB + helper condivisi.
 * Incluso da ogni pagina/endpoint.
 */

// Versione asset: incrementa per forzare i browser a ricaricare css/js.
define('ASSET_VER', '7');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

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
    if ($version >= 3) {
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

/** True se la password admin è già stata configurata */
function is_setup_done(): bool
{
    return setting_get('admin_password') !== null;
}

/** True se l'utente corrente è autenticato come admin */
function is_admin(): bool
{
    return !empty($_SESSION['is_admin']);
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
