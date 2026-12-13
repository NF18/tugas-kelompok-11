<?php
require_once __DIR__.'/config.php';
$page=$_GET['page']??'home';
$u=user();

if(isset($_GET['logout'])) { session_destroy(); header('Location: index.php'); exit; }

if($_SERVER['REQUEST_METHOD']==='POST'){
 $action=$_POST['action']??'';
 try {
  if($action==='register'){
   $name=trim($_POST['name']??''); $npm=trim($_POST['npm']??''); $class=trim($_POST['class_name']??'');
   $inst=trim($_POST['institution']??''); $pass=$_POST['password']??'';
   if(!$name||!$npm||!$class||!$inst||strlen($pass)<6) throw new Exception('Lengkapi semua data. Password minimal 6 karakter.');
   $token=bin2hex(random_bytes(16));
   $q=db()->prepare("INSERT INTO users(name,npm,class_name,institution,password_hash,role,barcode_token) VALUES(?,?,?,?,?,'peserta',?)");
   $q->execute([$name,$npm,$class,$inst,password_hash($pass,PASSWORD_DEFAULT),$token]);
   flash('Registrasi berhasil. Silakan login menggunakan NPM dan password.'); go('login');
  }
  if($action==='login'){
   $npm=trim($_POST['npm']??''); $pass=$_POST['password']??'';
   $q=db()->prepare('SELECT * FROM users WHERE npm=?'); $q->execute([$npm]); $found=$q->fetch();
   if(!$found || !password_verify($pass,$found['password_hash'])) throw new Exception('NPM/ID atau password tidak sesuai.');
   $_SESSION['user']=['id'=>$found['id'],'name'=>$found['name'],'npm'=>$found['npm'],'role'=>$found['role']];
   go('dashboard');
  }
  if($action==='scan'){
   require_login('panitia');
   $token=trim($_POST['barcode_token']??'');
   $q=db()->prepare("SELECT * FROM users WHERE barcode_token=? AND role='peserta'"); $q->execute([$token]); $person=$q->fetch();
   if(!$person) throw new Exception('Barcode tidak valid atau peserta tidak ditemukan.');
   $q=db()->prepare('SELECT id FROM attendance WHERE user_id=?'); $q->execute([$person['id']]);
   if($q->fetch()) throw new Exception('Peserta ini sudah tercatat hadir sebelumnya.');
   $ins=db()->prepare('INSERT INTO attendance(user_id,scanned_by,attended_at) VALUES(?,?,CURRENT_TIMESTAMP)');
   $ins->execute([$person['id'],$u['id']]);
   $_SESSION['scan_result']=['ok'=>true,'name'=>$person['name'],'npm'=>$person['npm'],'time'=>date('d/m/Y H:i:s')];
   go('scan');
  }
  if($action==='add_staff'){
   require_login('admin');
   $name=trim($_POST['name']??''); $npm=trim($_POST['npm']??''); $pass=$_POST['password']??'';
   if(!$name||!$npm||strlen($pass)<6) throw new Exception('Lengkapi data panitia. Password minimal 6 karakter.');
   $q=db()->prepare("INSERT INTO users(name,npm,password_hash,role) VALUES(?,?,?,'panitia')");
   $q->execute([$name,$npm,password_hash($pass,PASSWORD_DEFAULT)]);
   flash('Akun panitia berhasil ditambahkan.'); go('staff');
  }
  if($action==='update_event'){
   require_login('admin');
   foreach(['event_name','event_subtitle','event_description'] as $key){
    $q=db()->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON CONFLICT (setting_key) DO UPDATE SET setting_value=EXCLUDED.setting_value');
    $q->execute([$key,trim($_POST[$key]??'')]);
   }
   flash('Informasi event berhasil diperbarui.'); go('settings');
  }
  if($action==='delete_staff'){
   require_login('admin'); $id=(int)($_POST['id']??0);
   $q=db()->prepare("DELETE FROM users WHERE id=? AND role='panitia'"); $q->execute([$id]);
   flash('Akun panitia dihapus.'); go('staff');
  }
 } catch(Throwable $ex) { flash($ex instanceof PDOException && ($ex->getCode()==='23505' || str_contains($ex->getMessage(),'duplicate key')) ? 'NPM sudah terdaftar.' : $ex->getMessage(),'error'); go($page); }
}

$flash=get_flash();
$eventName='Seminar Teknologi Kampus 2026';
try { $eventName=setting('event_name',$eventName); } catch(Throwable $e) {}
function nav_item($p,$label,$icon='•'){ global $page; return '<a class="nav-link '.($page===$p?'active':'').'" href="index.php?page='.$p.'"><span class="nav-icon">'.$icon.'</span>'.$label.'</a>'; }
function stat_card($label,$value,$hint,$icon){ echo '<div class="stat-card"><div class="stat-top"><span>'.e($label).'</span><span class="stat-icon">'.$icon.'</span></div><div class="stat-value">'.e($value).'</div><div class="stat-hint">'.e($hint).'</div></div>'; }
function participants(bool $presentOnly=false): array {
 $sql="SELECT u.*,a.attended_at,st.name AS staff_name FROM users u LEFT JOIN attendance a ON a.user_id=u.id LEFT JOIN users st ON st.id=a.scanned_by WHERE u.role='peserta'";
 if($presentOnly) $sql.=" AND a.id IS NOT NULL";
 $sql.=" ORDER BY u.created_at DESC"; return db()->query($sql)->fetchAll();
}
function layout_start(string $title, bool $public=false): void {
 global $u,$page,$flash,$eventName;
 ?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($title)?> · People Attend</title><link rel="stylesheet" href="assets/style.css"><script src="https://unpkg.com/@zxing/library@0.21.3/umd/index.min.js"></script><script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script></head><body>
 <?php if($public): ?><header class="public-nav"><a class="logo" href="index.php"><span class="brand-mark">P</span> PEOPLE ATTEND</a><nav><a href="index.php">Beranda</a><a href="index.php#cara-kerja">Cara Kerja</a></nav><div class="nav-actions"><a class="btn btn-light" href="index.php?page=login">Masuk</a><a class="btn" href="index.php?page=register">Daftar</a></div></header><?php else: ?>
 <aside class="sidebar"><a class="logo" href="index.php?page=dashboard"><span class="brand-mark">P</span><span>PEOPLE ATTEND<small>EVENT MANAGEMENT</small></span></a><div class="side-caption">MENU UTAMA</div>
 <?php if($u['role']==='admin'): ?>
 <?=nav_item('dashboard','Dashboard','▦')?><?=nav_item('overview','Dashboard Panitia','◫')?><?=nav_item('participants','Data Peserta','♙')?><?=nav_item('recap','Rekap Absensi','▤')?><?=nav_item('staff','Manajemen Panitia','♧')?><?=nav_item('settings','Pengaturan Sistem','⚙')?>
 <?php elseif($u['role']==='panitia'): ?>
 <?=nav_item('dashboard','Dashboard','▦')?><?=nav_item('scan','Scan Absensi','▣')?><?=nav_item('recap','Rekap Absensi','▤')?><?=nav_item('participants','Data Peserta','♙')?>
 <?php else: ?>
 <?=nav_item('dashboard','Dashboard Saya','▦')?><?=nav_item('mybarcode','Barcode Saya','▥')?>
 <?php endif; ?>
 <div class="side-profile"><div class="avatar"><?=e(strtoupper(substr($u['name'],0,1)))?></div><div><b><?=e($u['name'])?></b><small><?=e(ucfirst($u['role']))?></small></div></div></aside>
 <main class="app-main"><header class="topbar"><div><span class="crumb">Pages /</span> <b><?=e($title)?></b></div><div class="top-user"><span class="online-dot"></span><?=e($u['name'])?><a href="index.php?logout=1" class="logout">Keluar ↗</a></div></header>
 <?php endif;
 if($flash): ?><div class="toast <?=e($flash['type'])?>"><?=e($flash['message'])?></div><?php endif;
}
function layout_end(bool $public=false): void { if(!$public) echo '</main>'; ?><script src="assets/app.js"></script></body></html><?php }

if(!$u && !in_array($page,['home','login','register','stafflogin'],true)) go('login');
if($u && in_array($page,['login','register','stafflogin'],true)) go('dashboard');
if($u && $page==='dashboard') { /* role dashboard */ }
if($u && $page==='scan' && $u['role']!=='panitia') go('dashboard');
if($u && $page==='staff' && $u['role']!=='admin') go('dashboard');
if($u && $page==='settings' && $u['role']!=='admin') go('dashboard');
if($u && $u['role']==='peserta' && !in_array($page,['dashboard','mybarcode'],true)) go('dashboard');
if($u && $u['role']==='panitia' && !in_array($page,['dashboard','overview','scan','recap','participants'],true)) go('dashboard');
if($u && $u['role']==='admin' && !in_array($page,['dashboard','overview','participants','recap','staff','settings'],true)) go('dashboard');

$titleMap=['home'=>'Beranda Event','login'=>'Login Peserta','register'=>'Buat Akun Peserta','stafflogin'=>'Login Panitia','dashboard'=>'Dashboard','overview'=>'Dashboard Panitia','participants'=>'Data Peserta','mybarcode'=>'Barcode Saya','scan'=>'Scan Absensi','recap'=>'Rekap Absensi','settings'=>'Pengaturan Sistem','staff'=>'Manajemen Panitia'];
$title=$titleMap[$page]??'Dashboard';
if($page==='home'){
 layout_start($title,true);
 ?><section class="hero-public"><div class="hero-copy"><span class="eyebrow">SISTEM ABSENSI EVENT KAMPUS</span><h1>Selamat datang di<br><em><?=e(setting('event_name','Seminar Teknologi Kampus 2026'))?></em></h1><p><?=e(setting('event_description','Sistem absensi event kampus berbasis barcode.'))?></p><div class="hero-buttons"><a class="btn" href="index.php?page=register">Daftar Sekarang ↗</a><a class="btn btn-outline" href="index.php?page=login">Masuk Peserta</a></div><div class="hero-meta"><span>✓ Registrasi mudah</span><span>✓ Barcode pribadi</span><span>✓ Absensi cepat</span></div></div><div class="hero-visual"><div class="visual-orbit"></div><div class="event-card"><div class="event-card-top"><span class="mini-mark">P</span><span>EVENT PASS</span><span class="pill">2026</span></div><div class="event-card-title">Your access.<br><b>Your moment.</b></div><svg id="heroBarcode"></svg><div class="event-card-bottom"><span>PEOPLE ATTEND</span><span>SCAN TO CHECK-IN</span></div></div><div class="float-chip chip-one">✦ Digital attendance</div><div class="float-chip chip-two">✓ Secure check-in</div></div></section>
 <section class="feature-section" id="cara-kerja"><div class="section-heading"><span class="eyebrow">MUDAH & EFISIEN</span><h2>Absensi event jadi lebih praktis</h2><p>Seluruh proses kehadiran terhubung dalam satu sistem.</p></div><div class="feature-grid"><article><div class="feature-icon">♙</div><h3>Registrasi Peserta</h3><p>Daftarkan identitas menggunakan nama, NPM, kelas, dan instansi.</p></article><article><div class="feature-icon">▥</div><h3>Barcode Personal</h3><p>Setiap peserta memperoleh barcode unik sebagai identitas digital.</p></article><article><div class="feature-icon">▣</div><h3>Scan Kehadiran</h3><p>Panitia memindai barcode dan sistem mencatat waktu kehadiran.</p></article></div></section><footer class="public-footer">© 2026 People Attend · Sistem Informasi Absensi Event Kampus</footer><?php
 layout_end(true); exit;
}
if(in_array($page,['login','register','stafflogin'],true)){
 $isReg=$page==='register'; $isStaff=$page==='stafflogin';
 layout_start($title,true);
 ?><div class="auth-wrap"><div class="auth-brand"><a class="logo" href="index.php"><span class="brand-mark">P</span> PEOPLE ATTEND</a><div class="auth-brand-content"><span class="eyebrow">EVENT SEMINAR</span><h1><?=$isReg?'Silakan Teman Teman<br>Daftar Yuk':'Selamat Datang<br>Kembali!'?></h1><p>Platform absensi event kampus yang praktis, cepat, dan terintegrasi.</p><div class="auth-decoration">✦</div></div><small>© 2026 People Attend</small></div><div class="auth-form-area"><div class="auth-form">
 <span class="eyebrow"><?= $isStaff?'PANITIA EVENT':($isReg?'REGISTRASI PESERTA':'AKSES AKUN') ?></span><h2><?=$isReg?'Buat Akun Peserta':($isStaff?'Login Panitia':'Login Peserta')?></h2><p class="muted"><?=$isReg?'Isi data berikut untuk mendapatkan barcode pribadi.':'Masukkan identitas akun untuk melanjutkan.'?></p>
 <form method="post"><?=$isReg?'<input type="hidden" name="action" value="register">':'<input type="hidden" name="action" value="login">'?>
 <?php if($isReg): ?><label>Nama Lengkap</label><input name="name" required placeholder="Masukkan nama lengkap"><label>NPM</label><input name="npm" required placeholder="Nomor Pokok Mahasiswa"><div class="form-row"><div><label>Kelas</label><input name="class_name" required placeholder="Contoh: TI-5A"></div><div><label>Instansi</label><input name="institution" required placeholder="Nama instansi"></div></div><?php else: ?><label><?=$isStaff?'ID Panitia':'NPM'?></label><input name="npm" required placeholder="<?=$isStaff?'Masukkan ID panitia':'Masukkan NPM'?>"><?php endif; ?>
 <label>Password</label><input type="password" name="password" required placeholder="Masukkan password" <?=$isReg?'minlength="6"':''?>><button class="btn btn-block" type="submit"><?=$isReg?'Daftar Sekarang':'Masuk'?> →</button></form>
 <div class="auth-switch"><?=$isReg?'Sudah memiliki akun? <a href="index.php?page=login">Masuk</a>':'Belum memiliki akun? <a href="index.php?page=register">Daftar sekarang</a>'?></div>
 <?php if(!$isReg): ?><div class="auth-switch"><a href="index.php?page=stafflogin">Login khusus panitia</a></div><?php endif; ?>
 </div></div></div><?php layout_end(true); exit;
}
require_login();
$role=$u['role'];
if($page==='dashboard') $page=$role==='peserta'?'dashboard':($role==='panitia'?'overview':'dashboard');
$title=$titleMap[$page]??'Dashboard';
layout_start($title);
$all=count_rows("SELECT COUNT(*) FROM users WHERE role='peserta'");
$present=count_rows("SELECT COUNT(*) FROM attendance");
$staffCount=count_rows("SELECT COUNT(*) FROM users WHERE role='panitia'");
$absent=$all-$present;
if($page==='dashboard' && $role==='peserta'){
 $q=db()->prepare('SELECT * FROM users WHERE id=?'); $q->execute([$u['id']]); $me=$q->fetch();
 $q=db()->prepare('SELECT attended_at FROM attendance WHERE user_id=?'); $q->execute([$u['id']]); $att=$q->fetch();
 ?><div class="page-heading"><div><span class="eyebrow">AREA PESERTA</span><h1>Dashboard Peserta</h1><p>Selamat datang kembali, <?=e($u['name'])?>!</p></div><a class="btn" href="index.php?page=mybarcode">Lihat Barcode Saya →</a></div>
 <div class="welcome-banner"><div><span class="eyebrow">EVENT KAMPUS 2026</span><h2><?=e(setting('event_name','Seminar Teknologi Kampus 2026'))?></h2><p><?=e(setting('event_subtitle','Universitas Indraprasta PGRI'))?></p></div><div class="banner-symbol">✦</div></div>
 <div class="content-grid"><section class="panel"><div class="panel-head"><h3>Informasi Akun</h3><span class="status status-purple">Peserta Terdaftar</span></div><div class="info-list"><div><small>Nama Lengkap</small><b><?=e($me['name'])?></b></div><div><small>NPM</small><b><?=e($me['npm'])?></b></div><div><small>Kelas</small><b><?=e($me['class_name'])?></b></div><div><small>Instansi</small><b><?=e($me['institution'])?></b></div></div></section><section class="panel attendance-status"><div class="panel-head"><h3>Status Kehadiran</h3></div><div class="big-status"><?=$att?'<span class="status-check">✓</span><h2>Sudah Hadir</h2><p>'.e(date('d M Y, H:i',strtotime($att['attended_at']))).'</p>':'<span class="status-pending">◷</span><h2>Belum Hadir</h2><p>Tunjukkan barcode kepada panitia saat memasuki event.</p>'?></div></section></div><?php
}elseif($page==='mybarcode' && $role==='peserta'){
 $q=db()->prepare('SELECT * FROM users WHERE id=?');$q->execute([$u['id']]);$me=$q->fetch();
 ?><div class="page-heading"><div><span class="eyebrow">IDENTITAS DIGITAL</span><h1>Barcode Saya</h1><p>Tunjukkan barcode ini kepada panitia untuk mencatat kehadiran.</p></div><button class="btn btn-light" onclick="window.print()">Cetak Barcode</button></div><section class="barcode-page panel"><div class="barcode-ticket"><span class="eyebrow">PEOPLE ATTEND · EVENT PASS</span><h2><?=e($me['name'])?></h2><p>NPM: <?=e($me['npm'])?></p><div class="barcode-box"><svg id="myBarcode" data-code="<?=e($me['barcode_token'])?>"></svg></div><small>Barcode peserta · Simpan dan jangan dibagikan</small><div class="ticket-foot"><span><?=e(setting('event_name','Seminar Teknologi Kampus 2026'))?></span><span>2026</span></div></div></section><?php
}elseif($page==='scan' && $role==='panitia'){
 $result=$_SESSION['scan_result']??null;unset($_SESSION['scan_result']);
 ?><div class="page-heading"><div><span class="eyebrow">CHECK-IN PESERTA</span><h1>Scan Absensi</h1><p>Arahkan kamera ke barcode peserta untuk memvalidasi kehadiran.</p></div><span class="status status-green">Scanner Aktif</span></div><div class="scan-layout"><section class="panel scan-panel"><div class="panel-head"><h3>Pindai Barcode</h3><span class="status status-purple">Camera scanner</span></div><div id="reader" class="reader"><div class="reader-placeholder">▣<span>Kamera akan tampil di sini</span></div></div><button class="btn btn-block" id="startScanner">Mulai Scan Kamera</button><p class="muted tiny">Pastikan browser mendapat izin kamera. Kamera membutuhkan HTTPS atau localhost.</p><div class="manual-scan"><label>Atau masukkan token barcode</label><form method="post"><input type="hidden" name="action" value="scan"><input name="barcode_token" required placeholder="Masukkan token barcode"><button class="btn">Validasi</button></form></div></section><section class="panel"><div class="panel-head"><h3>Hasil Validasi</h3></div><?php if($result): ?><div class="scan-result"><div class="result-icon">✓</div><span class="status status-green">Berhasil tercatat</span><h2><?=e($result['name'])?></h2><p>NPM: <?=e($result['npm'])?></p><small>Waktu: <?=e($result['time'])?></small></div><?php else: ?><div class="empty-state"><div class="empty-icon">▣</div><h3>Menunggu pemindaian</h3><p>Hasil validasi peserta akan muncul di area ini.</p></div><?php endif; ?></section></div><script>window.scanPage=true;</script><?php
}elseif(in_array($page,['participants','recap','overview','dashboard']) && in_array($role,['admin','panitia'])){
 $rows=participants($page==='recap');
 ?><div class="page-heading"><div><span class="eyebrow">RINGKASAN EVENT</span><h1><?=$page==='participants'?'Data Peserta':($page==='recap'?'Rekap Absensi':($page==='overview'?'Dashboard Panitia':'Dashboard Admin'))?></h1><p>Pantau informasi peserta dan kehadiran event secara langsung.</p></div><?php if($page==='recap'): ?><button class="btn" onclick="window.print()">Cetak Laporan ↗</button><?php endif; ?></div>
 <div class="stats-grid"><?php stat_card('Total Peserta',$all,'Peserta terdaftar','♙');stat_card('Sudah Hadir',$present,'Kehadiran tercatat','✓');stat_card('Belum Hadir',$absent,'Menunggu check-in','◷');stat_card('Total Panitia',$staffCount,'Akun panitia aktif','♧'); ?></div>
 <div class="dashboard-grid"><section class="panel chart-panel"><div class="panel-head"><div><h3>Statistik Kehadiran</h3><small class="muted">Perbandingan peserta hadir dan belum hadir</small></div><span class="status status-purple">Live data</span></div><div class="bar-chart"><div class="bar-group"><div class="bar bar-present" style="height:<?=max(8,$all?($present/$all*150):8)?>px"><span><?= $present ?></span></div><small>Hadir</small></div><div class="bar-group"><div class="bar bar-absent" style="height:<?=max(8,$all?($absent/$all*150):8)?>px"><span><?= $absent ?></span></div><small>Belum Hadir</small></div></div></section><section class="panel"><div class="panel-head"><h3>Ringkasan Event</h3><span class="status status-green">Berjalan</span></div><div class="event-summary"><div class="summary-symbol">✦</div><h3><?=e(setting('event_name','Seminar Teknologi Kampus 2026'))?></h3><p><?=e(setting('event_subtitle','Universitas Indraprasta PGRI'))?></p><div class="progress-line"><span style="width:<?=$all?round($present/$all*100):0?>%"></span></div><small><?=$all?round($present/$all*100):0?>% peserta telah hadir</small></div></section></div>
 <section class="panel table-panel"><div class="panel-head"><div><h3><?=$page==='recap'?'Laporan Kehadiran':($page==='participants'?'Daftar Peserta':'Aktivitas Peserta Terbaru')?></h3><small class="muted">Data peserta event</small></div><input class="table-search" data-table-search placeholder="Cari nama atau NPM..."></div><div class="table-wrap"><table><thead><tr><th>Nama Peserta</th><th>NPM</th><th>Kelas</th><th>Instansi</th><th>Status</th><th>Waktu Kehadiran</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><div class="person-cell"><span class="avatar avatar-sm"><?=e(strtoupper(substr($r['name'],0,1)))?></span><b><?=e($r['name'])?></b></div></td><td><?=e($r['npm'])?></td><td><?=e($r['class_name'])?></td><td><?=e($r['institution'])?></td><td><?=$r['attended_at']?'<span class="status status-green">Hadir</span>':'<span class="status status-orange">Belum Hadir</span>'?></td><td><?=$r['attended_at']?e(date('d/m/Y H:i',strtotime($r['attended_at']))):'—'?></td></tr><?php endforeach; ?><?php if(!$rows): ?><tr><td colspan="6" class="empty-cell">Belum ada data peserta.</td></tr><?php endif; ?></tbody></table></div></section><?php
}elseif($page==='staff' && $role==='admin'){
 $staff=db()->query("SELECT * FROM users WHERE role='panitia' ORDER BY created_at DESC")->fetchAll();
 ?><div class="page-heading"><div><span class="eyebrow">AKSES PENGELOLA</span><h1>Manajemen Panitia</h1><p>Kelola akun panitia yang memiliki hak akses pemindaian barcode.</p></div></div><div class="content-grid"><section class="panel"><div class="panel-head"><h3>Tambah Panitia</h3></div><form method="post" class="stack-form"><input type="hidden" name="action" value="add_staff"><label>Nama Panitia</label><input name="name" required placeholder="Nama lengkap"><label>ID / NPM Panitia</label><input name="npm" required placeholder="ID login panitia"><label>Password</label><input type="password" name="password" minlength="6" required placeholder="Minimal 6 karakter"><button class="btn">Tambah Panitia +</button></form></section><section class="panel"><div class="panel-head"><h3>Informasi Hak Akses</h3></div><div class="info-list"><div><small>Role</small><b>Panitia</b></div><div><small>Akses</small><b>Scan barcode & rekap absensi</b></div><div><small>Batasan</small><b>Tidak dapat mengelola akun admin</b></div></div></section></div><section class="panel table-panel"><div class="panel-head"><h3>Daftar Panitia</h3><span class="status status-purple"><?=count($staff)?> akun</span></div><div class="table-wrap"><table><thead><tr><th>Nama</th><th>ID / NPM</th><th>Tanggal Dibuat</th><th>Aksi</th></tr></thead><tbody><?php foreach($staff as $s): ?><tr><td><?=e($s['name'])?></td><td><?=e($s['npm'])?></td><td><?=e(date('d/m/Y',strtotime($s['created_at'])))?></td><td><form method="post" onsubmit="return confirm('Hapus akun panitia ini?')"><input type="hidden" name="action" value="delete_staff"><input type="hidden" name="id" value="<?=$s['id']?>"><button class="btn btn-danger btn-small">Hapus</button></form></td></tr><?php endforeach; ?></tbody></table></div></section><?php
}elseif($page==='settings' && $role==='admin'){
 ?><div class="page-heading"><div><span class="eyebrow">KONFIGURASI</span><h1>Pengaturan Sistem</h1><p>Atur informasi untuk satu event kampus yang sedang digunakan.</p></div></div><section class="panel settings-panel"><div class="panel-head"><h3>Informasi Event</h3><span class="status status-purple">Single event</span></div><form method="post" class="stack-form"><input type="hidden" name="action" value="update_event"><label>Nama Event</label><input name="event_name" value="<?=e(setting('event_name'))?>" required><label>Instansi / Penyelenggara</label><input name="event_subtitle" value="<?=e(setting('event_subtitle'))?>"><label>Deskripsi Event</label><textarea name="event_description" rows="4"><?=e(setting('event_description'))?></textarea><button class="btn">Simpan Perubahan</button></form></section><?php
}else{ ?><div class="page-heading"><h1>Halaman tidak ditemukan</h1><a class="btn" href="index.php?page=dashboard">Kembali ke Dashboard</a></div><?php }
layout_end();
