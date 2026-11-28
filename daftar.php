<?php define('PUBLIC_PAGE', true); require 'inc.php';
if (!empty($_SESSION['u'])) back($_SESSION['u']['role'] === 'pembeli' ? 'toko.php' : 'index.php');
$err = ''; $v = ['nama' => '', 'username' => '', 'telepon' => ''];
if (post()) {
    $v = ['nama' => trim($_POST['nama'] ?? ''), 'username' => strtolower(trim($_POST['username'] ?? '')), 'telepon' => trim($_POST['telepon'] ?? '')];
    if (mb_strlen($v['nama']) < 3) $err = 'Nama lengkap minimal 3 karakter.';
    elseif (!preg_match('/^[a-z0-9_]{3,20}$/', $v['username'])) $err = 'Username 3-20 karakter: huruf kecil, angka, atau garis bawah.';
    elseif (!preg_match('/^\+?[0-9\s-]{9,16}$/', $v['telepon'])) $err = 'Nomor WhatsApp tidak valid.';
    elseif (strlen($_POST['password'] ?? '') < 6) $err = 'Password minimal 6 karakter.';
    elseif (($_POST['password'] ?? '') !== ($_POST['ulang'] ?? '')) $err = 'Konfirmasi password tidak sama.';
    elseif (q('SELECT 1 FROM users WHERE username=?', [$v['username']])->fetch()) $err = 'Username sudah dipakai.';
    else {
        q('INSERT INTO users(username,nama,password,role,telepon) VALUES(?,?,?,?,?)', [$v['username'], $v['nama'], password_hash($_POST['password'], PASSWORD_DEFAULT), 'pembeli', $v['telepon']]);
        $id = (int)$db->lastInsertId();
        session_regenerate_id(true);
        $_SESSION['u'] = ['id' => $id, 'username' => $v['username'], 'nama' => $v['nama'], 'role' => 'pembeli', 'default' => false];
        flash('Akun berhasil dibuat. Selamat datang!'); back('toko.php');
    }
}
?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar Pembeli - <?= e(PT_NAMA) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="icon" href="assets/logo-istiqomah.png"><link rel="stylesheet" href="assets/style.css?v=<?= @filemtime(__DIR__ . '/assets/style.css') ?>">
</head><body class="ljb"><div class="row g-0 min-vh-100">
  <div class="col-lg-5 login-hero d-none d-lg-flex">
    <div class="ljb-brand"><img src="assets/logo-istiqomah.png" alt="Logo" width="46" height="46" class="rounded-3 bg-white p-1 flex-shrink-0 shadow"><span><b><?= e(PT_NAMA) ?></b><small>Beton Precast Pekanbaru</small></span></div>
    <div><div class="eyebrow mb-2">Untuk pembeli</div><h1 style="font-size:2.2rem">Pesan pagar panel dan U-ditch dari rumah.</h1>
      <p class="mt-3" style="opacity:.75">Lihat katalog dan harga, ajukan pesanan, lalu pantau statusnya sampai barang tiba.</p></div>
    <small class="opacity-50">&copy; <?= date('Y') ?> <?= e(PT_NAMA) ?></small>
  </div>
  <div class="col-lg-7 d-flex align-items-center justify-content-center p-4">
    <div class="login-box" style="max-width:440px">
      <div class="ljb-brand d-lg-none"><img src="assets/logo-istiqomah.png" alt="Logo" width="46" height="46" class="rounded-3 bg-white p-1 flex-shrink-0 shadow"><span><b><?= e(PT_NAMA) ?></b><small>Beton Precast Pekanbaru</small></span></div>
      <div class="eyebrow mb-1">Pembeli baru</div><h2 class="mb-4">Buat akun</h2>
      <?php if ($err): ?><div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle"></i> <?= e($err) ?></div><?php endif; ?>
      <form method="post"><?= csrf() ?>
        <div class="form-floating mb-2"><input name="nama" id="n" class="form-control" placeholder="Nama" value="<?= e($v['nama']) ?>" required><label for="n">Nama lengkap</label></div>
        <div class="row g-2 mb-2">
          <div class="col-sm-6"><div class="form-floating"><input name="username" id="u" class="form-control" placeholder="Username" value="<?= e($v['username']) ?>" autocomplete="username" required><label for="u">Username</label></div></div>
          <div class="col-sm-6"><div class="form-floating"><input name="telepon" id="t" type="tel" class="form-control" placeholder="WhatsApp" value="<?= e($v['telepon']) ?>" required><label for="t">No. WhatsApp</label></div></div>
        </div>
        <div class="row g-2 mb-4">
          <div class="col-sm-6"><div class="form-floating"><input name="password" id="p" type="password" class="form-control" placeholder="Password" autocomplete="new-password" required><label for="p">Password</label></div></div>
          <div class="col-sm-6"><div class="form-floating"><input name="ulang" id="p2" type="password" class="form-control" placeholder="Ulangi" autocomplete="new-password" required><label for="p2">Ulangi password</label></div></div>
        </div>
        <button class="btn btn-primary btn-lg w-100"><i class="bi bi-person-plus"></i> Daftar</button>
      </form>
      <div class="text-center small mt-4 text-body-secondary">Sudah punya akun? <a href="login.php" class="fw-semibold">Masuk</a></div>
    </div>
  </div>
</div></body></html>
