<?php
declare(strict_types=1);
session_start();
date_default_timezone_set('Asia/Jakarta');

define('DB_HOST', 'localhost');
define('DB_NAME', 'absensi_event');
define('DB_USER', 'root');
define('DB_PASS', '');

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $pdo = new PDO(
        'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]
    );
    $pdo->exec("SET time_zone = '+07:00'");
    return $pdo;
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
    $s=db()->prepare('SELECT setting_value FROM settings WHERE setting_key=?'); $s->execute([$key]);
    return (string)($s->fetchColumn() ?: $default);
}
