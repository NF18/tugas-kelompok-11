<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

/**
 * Neon PostgreSQL connection.
 * Set DATABASE_URL in Vercel Project Settings > Environment Variables.
 * Example format (do not commit real credentials):
 * postgresql://USER:PASSWORD@HOST/DBNAME?sslmode=require
 */
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $databaseUrl = $_SERVER['DATABASE_URL']
        ?? $_ENV['DATABASE_URL']
        ?? getenv('DATABASE_URL')
        ?: '';
    if ($databaseUrl !== '') {
        $parts = parse_url($databaseUrl);
        if (!$parts || empty($parts['host']) || empty($parts['path'])) {
            throw new RuntimeException('DATABASE_URL tidak valid. Periksa connection string Neon.');
        }
        $query = [];
        if (!empty($parts['query'])) parse_str($parts['query'], $query);
        $host = $parts['host'];
        $port = (int)($parts['port'] ?? 5432);
        $dbname = ltrim($parts['path'], '/');
        $username = rawurldecode($parts['user'] ?? '');
        $password = rawurldecode($parts['pass'] ?? '');
        $sslmode = $query['sslmode'] ?? 'require';
    } else {
        // Optional split variables for local development.
        $host = getenv('PGHOST') ?: '';
        $port = (int)(getenv('PGPORT') ?: 5432);
        $dbname = getenv('PGDATABASE') ?: '';
        $username = getenv('PGUSER') ?: '';
        $password = getenv('PGPASSWORD') ?: '';
        $sslmode = getenv('PGSSLMODE') ?: 'require';
    }

    if (!$host || !$dbname || !$username) {
        throw new RuntimeException('Konfigurasi database belum lengkap. Tambahkan DATABASE_URL dari Neon.');
    }

    $dsn = sprintf(
        'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
        $host,
        $port,
        $dbname,
        preg_replace('/[^a-zA-Z-]/', '', (string)$sslmode) ?: 'require'
    );

    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
    return $pdo;
}

// PHP's default file sessions are not shared between Vercel instances.
// This app currently uses PHP sessions; shared session storage must be configured
// before relying on multi-instance production traffic.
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
