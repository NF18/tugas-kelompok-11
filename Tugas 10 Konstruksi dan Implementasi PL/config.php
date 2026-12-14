<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

/**
 * Load optional local .env file (for XAMPP/local development).
 * On Vercel, set variables in Project Settings > Environment Variables.
 * Never commit a real .env file or database credentials.
 */
function load_local_env(): void {
    $envFile = __DIR__ . '/.env';
    if (!is_file($envFile) || !is_readable($envFile)) return;

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) return;

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (str_starts_with($line, 'export ')) $line = trim(substr($line, 7));
        $pos = strpos($line, '=');
        if ($pos === false) continue;

        $name = trim(substr($line, 0, $pos));
        $value = trim(substr($line, $pos + 1));
        if ($name === '' || !preg_match('/^[A-Z0-9_]+$/i', $name)) continue;

        // Remove matching surrounding quotes; do not evaluate shell expressions.
        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            } else {
                $commentPos = strpos($value, ' #');
                if ($commentPos !== false) $value = rtrim(substr($value, 0, $commentPos));
            }
        }

        if (getenv($name) === false && !isset($_ENV[$name]) && !isset($_SERVER[$name])) {
            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}
load_local_env();

function app_env(string $name): string {
    foreach ([$_SERVER[$name] ?? null, $_ENV[$name] ?? null, getenv($name)] as $value) {
        if (is_string($value) && trim($value) !== '') return trim($value);
    }
    return '';
}

/**
 * Neon PostgreSQL connection.
 * Vercel: set DATABASE_URL in Project Settings > Environment Variables.
 * Local: copy .env.example to .env and fill in your Neon connection string.
 */
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $databaseUrl = '';
    foreach (['DATABASE_URL', 'POSTGRES_URL', 'POSTGRES_PRISMA_URL', 'NEON_DATABASE_URL'] as $name) {
        $databaseUrl = app_env($name);
        if ($databaseUrl !== '') break;
    }

    if ($databaseUrl !== '') {
        $parts = parse_url($databaseUrl);
        if ($parts === false || empty($parts['host']) || empty($parts['path']) || empty($parts['user'])) {
            throw new RuntimeException(
                'Connection string database tidak valid. Pastikan DATABASE_URL berformat postgresql://USER:PASSWORD@HOST/DBNAME?sslmode=require.'
            );
        }

        $query = [];
        if (!empty($parts['query'])) parse_str($parts['query'], $query);

        $host = $parts['host'];
        $port = (int)($parts['port'] ?? 5432);
        $dbname = rawurldecode(ltrim($parts['path'], '/'));
        $username = rawurldecode($parts['user']);
        $password = rawurldecode($parts['pass'] ?? '');
        $sslmode = (string)($query['sslmode'] ?? 'require');
    } else {
        // Optional split variables for local development.
        $host = app_env('PGHOST');
        $port = (int)(app_env('PGPORT') ?: 5432);
        $dbname = app_env('PGDATABASE');
        $username = app_env('PGUSER');
        $password = app_env('PGPASSWORD');
        $sslmode = app_env('PGSSLMODE') ?: 'require';
    }

    if ($host === '' || $dbname === '' || $username === '') {
        $available = [];
        foreach (['DATABASE_URL', 'POSTGRES_URL', 'POSTGRES_PRISMA_URL', 'NEON_DATABASE_URL', 'PGHOST', 'PGDATABASE', 'PGUSER'] as $key) {
            if (app_env($key) !== '') $available[] = $key;
        }
        $seen = $available ? implode(', ', $available) : 'tidak ada';
        throw new RuntimeException(
            'Konfigurasi database belum terbaca oleh PHP. Variabel database yang terdeteksi: ' . $seen .
            '. Atur DATABASE_URL pada Vercel Project Settings > Environment Variables untuk Production, lalu Redeploy deployment terbaru. Pastikan variabel diatur pada project Vercel dan environment yang benar.'
        );
    }

    $safeSslMode = preg_replace('/[^a-zA-Z-]/', '', $sslmode) ?: 'require';
    $dsn = sprintf(
        'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
        $host,
        $port,
        $dbname,
        $safeSslMode
    );

    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
    return $pdo;
}

// PHP file sessions are local to a container instance; shared session storage
// is required before relying on multi-instance production traffic.
if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function go(string $page): never { header('Location: index.php?page='.$page); exit; }
function user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(?string $role=null): void {
    $u=user();
    if (!$u) go('login');
    if ($role && $u['role'] !== $role) go('dashboard');
}
function flash(string $message, string $type='success'): void { $_SESSION['flash']=['message'=>$message,'type'=>$type]; }
function get_flash(): ?array { $f=$_SESSION['flash']??null; unset($_SESSION['flash']); return $f; }
function count_rows(string $sql, array $args=[]): int { $s=db()->prepare($sql); $s->execute($args); return (int)$s->fetchColumn(); }
function setting(string $key, string $default=''): string {
    $s=db()->prepare('SELECT setting_value FROM settings WHERE setting_key=?');
    $s->execute([$key]);
    $value = $s->fetchColumn();
    return $value === false ? $default : (string)$value;
}
