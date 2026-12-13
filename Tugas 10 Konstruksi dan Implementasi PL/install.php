<?php
require_once __DIR__.'/config.php';
$host = new PDO('mysql:host='.DB_HOST.';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$host->exec("CREATE DATABASE IF NOT EXISTS `".DB_NAME."` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo=db();
$pdo->exec("CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, npm VARCHAR(40) NOT NULL UNIQUE,
 class_name VARCHAR(80) DEFAULT '', institution VARCHAR(150) DEFAULT '', password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','panitia','peserta') NOT NULL DEFAULT 'peserta', barcode_token VARCHAR(100) UNIQUE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");
$pdo->exec("CREATE TABLE IF NOT EXISTS attendance (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL UNIQUE, scanned_by INT NULL,
 attended_at DATETIME NOT NULL, CONSTRAINT fk_att_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_att_staff FOREIGN KEY(scanned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB");
$pdo->exec("CREATE TABLE IF NOT EXISTS settings (
 setting_key VARCHAR(80) PRIMARY KEY, setting_value TEXT NOT NULL
) ENGINE=InnoDB");
$pdo->exec("INSERT IGNORE INTO settings(setting_key,setting_value) VALUES
 ('event_name','Seminar Teknologi Kampus 2026'),
 ('event_subtitle','Universitas Indraprasta PGRI'),
 ('event_description','Sistem informasi absensi event kampus menggunakan barcode untuk proses kehadiran yang cepat, tertib, dan akurat.')");
$accounts = [
 ['Administrator','admin','admin123','admin'],
 ['Panitia Utama','panitia','panitia123','panitia']
];
foreach($accounts as $a){
 $q=$pdo->prepare("SELECT id FROM users WHERE npm=?"); $q->execute([$a[1]]);
 if(!$q->fetch()){
  $ins=$pdo->prepare("INSERT INTO users(name,npm,password_hash,role) VALUES(?,?,?,?)");
  $ins->execute([$a[0],$a[1],password_hash($a[2],PASSWORD_DEFAULT),$a[3]]);
 }
}
?><!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Instalasi Absensi Event</title><link rel="stylesheet" href="assets/style.css"><body class="install"><main class="install-card">
<div class="brand-mark">P</div><h1>Instalasi berhasil!</h1><p>Database <b>absensi_event</b> dan tabel aplikasi sudah siap digunakan.</p>
<div class="notice"><b>Akun awal Admin</b><br>NPM/ID: admin<br>Password: admin123</div>
<div class="notice"><b>Akun awal Panitia</b><br>NPM/ID: panitia<br>Password: panitia123</div>
<p class="muted">Demi keamanan, ubah password akun awal setelah login dan hapus atau ubah nama file install.php setelah instalasi.</p>
<a class="btn" href="index.php">Buka Website</a></main></body></html>
