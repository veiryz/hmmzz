<?php
// Koneksi database (MySQL / MariaDB, pengaturan di config.php), login, fungsi bantu, dan layout.
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
date_default_timezone_set('Asia/Jakarta');
require __DIR__ . '/config.php';
function db_buka($nama = true) {
    return new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ($nama ? ';dbname=' . DB_NAME : '') . ';charset=utf8mb4', DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
}
try {
    try { $db = db_buka(); }
    catch (PDOException $ex) {
        if ((int)$ex->getCode() !== 1049) throw $ex;   // 1049 = database belum ada: coba dibuat otomatis
        db_buka(false)->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', DB_NAME) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $db = db_buka();
    }
    // Pertama kali dijalankan: buat tabel dan data awal dari database.sql (sama dengan yang diimport lewat phpMyAdmin)
    if (!$db->query("SHOW TABLES LIKE 'users'")->fetch()) {
        $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents(__DIR__ . '/database.sql'));
        foreach (preg_split('/;\s*[\r\n]+/', $sql) as $st) if (trim($st) !== '') $db->exec($st);
    }
    // Pembaruan sekali jalan: tambah kolom spesifikasi pada produk, lalu isi katalog pagar (120 sampai 360 cm) dan cerocok kayu.
    // Harga sengaja 0 (tampil "hubungi kami"); isi harga sendiri di menu HPP. Berlaku juga untuk database lama.
    try { (function () use ($db) {
        if (!$db->query("SHOW COLUMNS FROM produk LIKE 'spesifikasi'")->fetch()) {
            $db->exec('ALTER TABLE produk ADD COLUMN spesifikasi TEXT NULL');
            $ins = $db->prepare('INSERT INTO produk(nama,ukuran,stok,stok_min,harga,spesifikasi) VALUES(?,?,0,0,0,?)');
            foreach ([[120, 3, 200, 80], [160, 4, 240, 80], [200, 5, 280, 80], [240, 6, 320, 80], [280, 7, 380, 100], [320, 8, 420, 100], [360, 9, 460, 100]] as [$h, $n, $t, $pd])
                $ins->execute(["Pagar panel beton tinggi $h cm", "Panel $n susun", implode("\n", [
                    "Tiang kolom 18x18x$t cm, besi 8 BJKU, sengkang besi 4", 'Panel 5x40x235 cm, wiremesh besi 4',
                    "Pondasi setempat 30x30x$pd cm, dicor dari bawah", 'Daya uji tekan beton K225', 'Pemasangan pagar mengikuti kontur tanah'])]);
            $ins->execute(['Cerocok kayu', '4 batang per titik', 'Kayu campur/mahang (4 batang/titik)']);
        }
        // Tahap 2: pengelompokan jenis (seperti marketplace): satu produk induk punya beberapa pilihan jenis, plus foto.
        if (!$db->query("SHOW COLUMNS FROM produk LIKE 'grup'")->fetch()) {
            $db->exec('ALTER TABLE produk ADD COLUMN grup VARCHAR(100) NULL, ADD COLUMN varian VARCHAR(100) NULL, ADD COLUMN foto VARCHAR(255) NULL');
            $foto = 'assets/img/pagar-1.jpg,assets/img/pagar-2.jpg';
            $u = $db->prepare("UPDATE produk SET grup='Pagar panel beton', varian=?, foto=? WHERE nama=?");
            foreach ([120, 160, 200, 240, 280, 320, 360] as $h) $u->execute(["Tinggi $h cm", $foto, "Pagar panel beton tinggi $h cm"]);
            $u->execute(['Panel satuan', $foto, 'Pagar panel beton']);
            $u->execute(['Tiang satuan', $foto, 'Tiang pagar beton']);
        }
    })(); } catch (Throwable $ex) { /* tanpa izin ALTER: katalog lama tetap jalan, tambah produk manual lewat menu Produk */ }
} catch (Throwable $ex) {
    http_response_code(500);
    die('<!DOCTYPE html><meta charset="utf-8"><body style="font-family:sans-serif;max-width:640px;margin:10vh auto;padding:0 16px"><h2>Tidak dapat terhubung ke database</h2><p>Pastikan MySQL/MariaDB sudah berjalan, lalu periksa host, nama database, user, dan password di <code>config.php</code>.</p><p style="color:#a00"><small>' . htmlspecialchars($ex->getMessage()) . '</small></p></body>');
}

// Data perusahaan (dipakai di teks penawaran). Ubah sesuai kebutuhan.
const PT_NAMA   = 'CV. ISTIQOMAH BETON';
const PT_BIDANG = 'Produsen pagar panel beton dan parit beton (U-ditch) precast';
const PT_ALAMAT = 'Jl. Bunga Harum, Perumahan Villa Royal Teladan No 4, Garuda Sakti Km 2, Binawidya, Tampan, Pekanbaru';
const PT_WA     = '+62 895-8006-15020';
// Perkenalan dan keunggulan produk (tampil di katalog). Ubah teksnya di sini.
const PT_PERKENALAN = [
    'Kami hadir sebagai penyedia produk beton berkualitas yang mengutamakan kekuatan, ketahanan, dan mutu dalam setiap proses produksi. Dengan komitmen terhadap standar kualitas serta pelayanan profesional, kami siap menjadi mitra terpercaya dalam mendukung berbagai kebutuhan pembangunan, mulai dari proyek skala kecil hingga proyek konstruksi besar.',
    'Kami percaya bahwa setiap pembangunan membutuhkan fondasi yang kuat. Karena itu, kami senantiasa berupaya memberikan produk dan pelayanan terbaik untuk mewujudkan konstruksi yang kokoh, aman, dan berkelanjutan.',
];
const PT_KEUNGGULAN = [   // [ikon bootstrap-icons, judul, penjelasan]
    ['shield-check', 'Beton mutu K225', 'Daya uji tekan beton K225 untuk panel dan tiang yang kuat.'],
    ['bricks', 'Tulangan besi berlapis', 'Tiang kolom berbesi 8 dengan sengkang besi 4, panel diperkuat wiremesh besi 4.'],
    ['arrow-down-square', 'Pondasi kokoh', 'Pondasi setempat dicor dari bawah, kedalaman 80 sampai 100 cm sesuai tinggi pagar.'],
    ['rulers', 'Pilihan tinggi lengkap', 'Tersedia tinggi 120 sampai 360 cm, sesuaikan dengan kebutuhan lahan dan keamanan.'],
    ['geo-alt', 'Ikut kontur tanah', 'Pemasangan pagar mengikuti kontur tanah sehingga tetap rapi di lahan tidak rata.'],
    ['patch-check', 'Awet dan tahan cuaca', 'Beton tidak lapuk dan tidak dimakan rayap, cocok untuk cuaca panas dan hujan.'],
    ['truck', 'Antar dan pasang', 'Pengiriman ke seluruh Riau, tersedia layanan antar saja atau antar sekaligus pasang.'],
    ['headset', 'Pelayanan profesional', 'Konsultasi kebutuhan dan penawaran lewat WhatsApp, dari proyek kecil sampai besar.'],
];
const KABUPATEN = ['Kota Pekanbaru','Kampar','Siak','Pelalawan','Bengkalis','Kota Dumai','Rokan Hulu','Rokan Hilir','Kuantan Singingi','Indragiri Hulu','Indragiri Hilir','Kepulauan Meranti','Luar Riau'];
const LAYANAN   = ['Antar saja','Antar + pasang','Ambil sendiri'];

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// HPP per unit = biaya bahan (resep) + upah + listrik + lain-lain
function hpp_unit($pid) {
    return (float)q('SELECT (SELECT COALESCE(SUM(r.qty*b.harga/COALESCE(NULLIF(b.faktor,0),1)),0) FROM resep r JOIN bahan b ON b.id=r.bahan_id WHERE r.produk_id=?)
        + COALESCE((SELECT upah+listrik+lain FROM biaya WHERE produk_id=?),0) v', [$pid, $pid])->fetch()['v'];
}

// Konversi satuan bahan: stok dan harga memakai 'satuan' (mis. sak), resep memakai 'satuan_resep' (mis. kg). 1 satuan = faktor satuan_resep.
function faktor($b) { return (float)($b['faktor'] ?? 0) > 0 ? (float)$b['faktor'] : 1.0; }
function sat_resep($b) { return trim((string)($b['satuan_resep'] ?? '')) !== '' ? $b['satuan_resep'] : $b['satuan']; }

// Satuan bahan: pilih dari daftar atau ketik sendiri (m3 / kubik otomatis jadi m³)
const SATUAN = ['kg', 'ton', 'm³', 'sak', 'liter', 'batang', 'lembar', 'buah', 'meter', 'roll'];
function norm_satuan($s) {
    $s = trim((string)$s);
    $alias = ['m3' => 'm³', 'm^3' => 'm³', 'kubik' => 'm³', 'kilogram' => 'kg', 'kilo' => 'kg', 'zak' => 'sak'];
    return $s === '' ? 'kg' : ($alias[mb_strtolower($s)] ?? mb_substr($s, 0, 15));
}
function satuan_list() { echo '<datalist id="satuan">'; foreach (SATUAN as $s) echo '<option value="' . e($s) . '">'; echo '</datalist>'; }
function num($n, $d = 2) { return rtrim(rtrim(number_format((float)$n, $d, ',', '.'), '0'), ','); }
function rp($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function q($sql, $p = []) { global $db; $s = $db->prepare($sql); $s->execute($p); return $s; }
function csrf() { if (empty($_SESSION['t'])) $_SESSION['t'] = bin2hex(random_bytes(16)); return '<input type="hidden" name="t" value="' . $_SESSION['t'] . '">'; }
function post() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return false;
    if (!hash_equals($_SESSION['t'] ?? '', $_POST['t'] ?? '')) die('Token tidak valid, muat ulang halaman.');
    return true;
}
function flash($m, $t = 'success') { $_SESSION['f'] = [$m, $t]; }
function back($u) { header("Location: $u"); exit; }

// Akun awal: username admin, password admin123 (segera ganti di menu Akun)
if (!q('SELECT COUNT(*) c FROM users')->fetch()['c'])
    q("INSERT INTO users(username,nama,password,role) VALUES('admin','Administrator',?, 'admin')", [password_hash('admin123', PASSWORD_DEFAULT)]);


// Semua halaman wajib login, kecuali yang mendefinisikan PUBLIC_PAGE (toko.php, lacak.php, pesanan_sukses.php, login.php, daftar.php)
// Pemisahan akses: admin/staf hanya ke panel admin, pembeli hanya ke portal pembeli (halaman bertanda PAGE_PEMBELI)
if (!defined('PUBLIC_PAGE')) {
    if (empty($_SESSION['u']) || !q('SELECT 1 FROM users WHERE id=?', [$_SESSION['u']['id']])->fetch()) {
        $_SESSION = [];
        back(basename($_SERVER['SCRIPT_NAME']) === 'index.php' ? 'toko.php' : 'login.php');  // pengunjung umum ke katalog, admin ke login
    }
    $pembeli = $_SESSION['u']['role'] === 'pembeli';
    if ($pembeli && !defined('PAGE_PEMBELI')) back('toko.php');
    if (!$pembeli && defined('PAGE_PEMBELI')) back('index.php');
}

function head($title, $act) {
    $menu = ['index' => ['Dashboard', 'speedometer2'], 'produk' => ['Produk & Produksi', 'box-seam'], 'bahan' => ['Bahan Baku', 'bricks'],
             'pesanan' => ['Pesanan', 'truck'], 'reject' => ['Reject', 'exclamation-diamond'], 'hpp' => ['HPP & Laba', 'cash-coin'], 'kalkulator' => ['Kalkulator', 'calculator'], 'akun' => ['Akun', 'person-gear']];
    $u = $_SESSION['u'];
?><!DOCTYPE html>
<html lang="id" data-bs-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> - CV. ISTIQOMAH BETON</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="icon" href="assets/logo-istiqomah.png">
<link rel="stylesheet" href="assets/style.css?v=<?= @filemtime(__DIR__ . '/assets/style.css') ?>">
<script>try{var t=localStorage.getItem('tema');if(t)document.documentElement.setAttribute('data-bs-theme',t)}catch(e){}</script>
</head><body class="ljb">
<nav class="navbar ljb-top sticky-top d-lg-none" data-bs-theme="dark"><div class="container-fluid">
  <button class="btn btn-outline-light" data-bs-toggle="offcanvas" data-bs-target="#side"><i class="bi bi-list"></i></button>
  <span class="navbar-brand mb-0 fw-bold"><img src="assets/logo-istiqomah.png" width="30" height="30" class="rounded-2 bg-white p-1" alt=""> CV. ISTIQOMAH BETON</span><span></span>
</div></nav>
<div class="container-fluid"><div class="row">
<div class="col-lg-3 col-xl-2 p-0 ljb-side" data-bs-theme="dark">
 <div class="offcanvas-lg offcanvas-start ljb-side" tabindex="-1" id="side">
  <div class="offcanvas-header"><h5 class="offcanvas-title"><img src="assets/logo-istiqomah.png" width="30" height="30" class="rounded-2 bg-white p-1" alt=""> CV. ISTIQOMAH BETON</h5><button class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#side"></button></div>
  <div class="offcanvas-body"><div class="sticky-lg-top p-lg-3 w-100">
    <a href="index.php" class="ljb-brand d-none d-lg-flex"><img src="assets/logo-istiqomah.png" alt="Logo" width="46" height="46" class="rounded-3 bg-white p-1 flex-shrink-0 shadow"><span><b>CV. ISTIQOMAH BETON</b><small>Beton Precast Pekanbaru</small></span></a>
    <div class="ljb-user">
      <i class="bi bi-person-circle fs-2 text-info"></i>
      <div class="lh-sm"><div class="fw-semibold"><?= e($u['nama'] ?: $u['username']) ?></div><small class="text-body-secondary text-capitalize"><?= e($u['role']) ?></small></div>
    </div>
    <ul class="nav nav-pills flex-column gap-1">
    <?php foreach ($menu as $f => $m): ?>
      <li class="nav-item"><a class="nav-link d-flex align-items-center gap-2<?= $f === $act ? ' active' : '' ?>" href="<?= $f ?>.php"><i class="bi bi-<?= $m[1] ?>"></i><?= $m[0] ?></a></li>
    <?php endforeach; ?>
    </ul>
    <hr><a href="logout.php" class="btn btn-outline-light w-100"><i class="bi bi-box-arrow-right"></i> Keluar</a>
  </div></div>
 </div>
</div>
<main class="col-lg-9 col-xl-10 p-3 p-lg-4">
<div class="page-head">
  <div><div class="eyebrow">CV. ISTIQOMAH BETON</div><h3><?= e($title) ?></h3></div>
  <div class="d-flex align-items-center gap-2"><span class="badge text-bg-light border d-none d-sm-inline"><i class="bi bi-calendar3"></i> <?= date('d-m-Y') ?></span>
  <button class="btn btn-sm btn-outline-secondary" id="tema" title="Mode gelap / terang"><i class="bi bi-moon-stars"></i></button></div>
</div>
<?php
    if (!empty($u['default']) && $act !== 'akun') echo '<div class="alert alert-warning border-0 shadow-sm"><i class="bi bi-shield-exclamation"></i> Anda masih memakai password bawaan. <a href="akun.php" class="alert-link">Ganti sekarang</a>.</div>';
    if (!empty($_SESSION['f'])) {
        [$m, $t] = $_SESSION['f']; unset($_SESSION['f']);
        $ic = ['success' => 'check-circle', 'danger' => 'exclamation-triangle', 'warning' => 'exclamation-circle'][$t] ?? 'info-circle';
        echo '<div class="alert alert-' . $t . ' alert-dismissible fade show border-0 shadow-sm"><i class="bi bi-' . $ic . '"></i> ' . e($m) . '<button class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}
function foot() { ?>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>document.getElementById('tema').onclick=function(){var h=document.documentElement,t=h.getAttribute('data-bs-theme')==='dark'?'light':'dark';h.setAttribute('data-bs-theme',t);try{localStorage.setItem('tema',t)}catch(e){}}</script>
<script>(function(){document.querySelectorAll('.table-responsive>table').forEach(function(t){var h=[].map.call(t.querySelectorAll('thead th'),function(x){return x.textContent.trim()});t.querySelectorAll('tbody tr').forEach(function(tr){var c=tr.children;if(c.length===1&&c[0].colSpan>1){c[0].classList.add('cv-empty');return}[].forEach.call(c,function(td,i){td.setAttribute('data-label',h[i]||'');var w=document.createElement('div');w.className='cv';while(td.firstChild)w.appendChild(td.firstChild);td.appendChild(w);if(w.querySelector('input:not([type=hidden]),select,textarea'))td.classList.add('cv-form')})})})})();</script>
</body></html>
<?php }


// ---- Tata letak portal pembeli (navbar atas, tanpa sidebar)
function flash_html() {
    if (empty($_SESSION['f'])) return;
    [$m, $t] = $_SESSION['f']; unset($_SESSION['f']);
    $ic = ['success' => 'check-circle', 'danger' => 'exclamation-triangle', 'warning' => 'exclamation-circle'][$t] ?? 'info-circle';
    echo '<div class="alert alert-' . $t . ' alert-dismissible fade show border-0 shadow-sm"><i class="bi bi-' . $ic . '"></i> ' . e($m) . '<button class="btn-close" data-bs-dismiss="alert"></button></div>';
}
function wa_link($teks = '') { return 'https://wa.me/' . preg_replace('/\D/', '', PT_WA) . ($teks !== '' ? '?text=' . rawurlencode($teks) : ''); }
function kode_pesanan() {
    $abj = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';  // tanpa huruf/angka yang mirip (O, 0, I, 1)
    do { $k = ''; for ($i = 0; $i < 8; $i++) $k .= $abj[random_int(0, strlen($abj) - 1)]; }
    while (q('SELECT 1 FROM pesanan WHERE kode=?', [$k])->fetch());
    return $k;
}
function head_pembeli($title, $act) {
    $u = $_SESSION['u'] ?? null;
    $login = $u && $u['role'] === 'pembeli';
    $menu = ['toko' => ['Katalog', 'grid'], 'lacak' => ['Lacak Pesanan', 'search']];
    if ($login) $menu += ['pesanan_saya' => ['Pesanan Saya', 'receipt'], 'profil' => ['Profil', 'person']];
?><!DOCTYPE html>
<html lang="id" data-bs-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> - <?= e(PT_NAMA) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="icon" href="assets/logo-istiqomah.png">
<link rel="stylesheet" href="assets/style.css?v=<?= @filemtime(__DIR__ . '/assets/style.css') ?>">
</head><body class="ljb">
<nav class="navbar navbar-expand-md ljb-top sticky-top" data-bs-theme="dark"><div class="container">
  <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="toko.php"><img src="assets/logo-istiqomah.png" width="34" height="34" class="rounded-2 bg-white p-1" alt=""> CV. ISTIQOMAH BETON</a>
  <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nv"><span class="navbar-toggler-icon"></span></button>
  <div class="collapse navbar-collapse" id="nv">
    <ul class="navbar-nav me-auto">
    <?php foreach ($menu as $f => $m): ?><li class="nav-item"><a class="nav-link<?= $f === $act ? ' active fw-bold' : '' ?>" href="<?= $f ?>.php"><i class="bi bi-<?= $m[1] ?>"></i> <?= $m[0] ?></a></li><?php endforeach; ?>
    </ul>
    <?php if ($u): ?>
      <span class="navbar-text me-3 small"><i class="bi bi-person-circle"></i> <?= e($u['nama'] ?: $u['username']) ?></span>
      <?php if (!$login): ?><a href="index.php" class="btn btn-light btn-sm me-2"><i class="bi bi-speedometer2"></i> Panel admin</a><?php endif; ?>
      <a href="logout.php" class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-right"></i> Keluar</a>
    <?php else: ?>
      <a href="login.php" class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-in-right"></i> Masuk</a>
    <?php endif; ?>
  </div></div></nav>
<main class="container py-4">
<div class="page-head"><div><div class="eyebrow">Portal pembeli</div><h3><?= e($title) ?></h3></div></div>
<?php flash_html();
}
function foot_pembeli() { ?>
</main>
<footer class="container pb-4 text-center small text-body-secondary"><?= e(PT_NAMA) ?> &middot; <?= e(PT_ALAMAT) ?><br>
  <a href="<?= wa_link() ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> <?= e(PT_WA) ?></a></footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>(function(){document.querySelectorAll('.table-responsive>table').forEach(function(t){var h=[].map.call(t.querySelectorAll('thead th'),function(x){return x.textContent.trim()});t.querySelectorAll('tbody tr').forEach(function(tr){var c=tr.children;if(c.length===1&&c[0].colSpan>1){c[0].classList.add('cv-empty');return}[].forEach.call(c,function(td,i){td.setAttribute('data-label',h[i]||'');var w=document.createElement('div');w.className='cv';while(td.firstChild)w.appendChild(td.firstChild);td.appendChild(w);if(w.querySelector('input:not([type=hidden]),select,textarea'))td.classList.add('cv-form')})})})})();</script>
</body></html>
<?php }

function wa_nomor($tel) { $n = preg_replace('/\D/', '', (string)$tel); return strpos($n, '0') === 0 ? '62' . substr($n, 1) : $n; }
