<?php define('PUBLIC_PAGE', true); require 'inc.php';
if (!empty($_SESSION['u'])) back($_SESSION['u']['role'] === 'pembeli' ? 'toko.php' : 'index.php');
$err = '';
if (post()) {
    if (($_SESSION['lock'] ?? 0) > time()) $err = 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.';
    else {
        $u = q('SELECT * FROM users WHERE username=?', [trim($_POST['username'] ?? '')])->fetch();
        if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
            session_regenerate_id(true);
            $_SESSION['u'] = ['id' => (int)$u['id'], 'username' => $u['username'], 'nama' => $u['nama'], 'role' => $u['role'], 'default' => password_verify('admin123', $u['password'])];
            unset($_SESSION['gagal'], $_SESSION['lock']);
            back($u['role'] === 'pembeli' ? 'toko.php' : 'index.php');
        }
        $_SESSION['gagal'] = ($_SESSION['gagal'] ?? 0) + 1;
        if ($_SESSION['gagal'] >= 5) { $_SESSION['lock'] = time() + 300; $_SESSION['gagal'] = 0; }
        $err = 'Username atau password salah.';
    }
}
?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk - <?= e(PT_NAMA) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="icon" href="assets/logo-istiqomah.png">
<link rel="stylesheet" href="assets/style.css?v=<?= @filemtime(__DIR__ . '/assets/style.css') ?>">
</head><body class="ljb"><div class="row g-0 min-vh-100">
  <div class="col-lg-7 login-hero d-none d-lg-flex">
    <div class="ljb-brand"><img src="assets/logo-istiqomah.png" alt="Logo" width="46" height="46" class="rounded-3 bg-white p-1 flex-shrink-0 shadow"><span><b><?= e(PT_NAMA) ?></b><small>Beton Precast Pekanbaru</small></span></div>
    <div>
      <div class="eyebrow mb-2">Sistem informasi</div>
      <h1>Produksi, stok, dan pesanan beton precast dalam satu tempat.</h1>
      <p class="lead mt-3 mb-4" style="max-width:520px;opacity:.75">Pantau bahan baku, catat produksi, hitung penawaran, dan atur pengiriman ke seluruh Riau.</p>
      <span class="chip"><i class="bi bi-fence"></i> Pagar panel beton</span><span class="chip"><i class="bi bi-water"></i> Parit U-Ditch</span><span class="chip"><i class="bi bi-tools"></i> Jasa pemasangan</span><span class="chip"><i class="bi bi-truck"></i> Pengiriman se-Riau</span>
    </div>
    <small class="opacity-50">&copy; <?= date('Y') ?> <?= e(PT_NAMA) ?>, Pekanbaru</small>
  </div>
  <div class="col-lg-5 d-flex align-items-center justify-content-center p-4">
    <div class="login-box">
      <div class="ljb-brand d-lg-none"><img src="assets/logo-istiqomah.png" alt="Logo" width="46" height="46" class="rounded-3 bg-white p-1 flex-shrink-0 shadow"><span><b><?= e(PT_NAMA) ?></b><small>Beton Precast Pekanbaru</small></span></div>
      <div class="eyebrow mb-1">Selamat datang</div>
      <h2 class="mb-4">Masuk ke akun</h2>
      <?php if (isset($_GET['hapus'])): ?><div class="alert alert-success py-2 small"><i class="bi bi-check-circle"></i> Akun Anda sudah dihapus.</div><?php endif; ?>
      <?php if ($err): ?><div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle"></i> <?= e($err) ?></div><?php endif; ?>
      <form method="post"><?= csrf() ?>
        <div class="form-floating mb-3"><input name="username" id="un" class="form-control" placeholder="Username" autocomplete="username" required autofocus><label for="un"><i class="bi bi-person"></i> Username</label></div>
        <div class="form-floating mb-2"><input name="password" id="pw" type="password" class="form-control" placeholder="Password" autocomplete="current-password" required><label for="pw"><i class="bi bi-lock"></i> Password</label></div>
        <div class="form-check mb-4"><input class="form-check-input" type="checkbox" id="sh" onclick="document.getElementById('pw').type=this.checked?'text':'password'"><label class="form-check-label small" for="sh">Tampilkan password</label></div>
        <button class="btn btn-primary btn-lg w-100"><i class="bi bi-box-arrow-in-right"></i> Masuk</button>
      </form>
      <div class="text-center small mt-4 text-body-secondary">Ingin memesan? <a href="toko.php" class="fw-semibold">Lihat katalog &amp; pesan tanpa login</a><br>Punya akun pembeli? Masuk di atas, atau <a href="daftar.php">daftar akun (opsional)</a>.<br>Akun administrator dibuat oleh admin.</div>
    </div>
  </div>
</div></body></html>
