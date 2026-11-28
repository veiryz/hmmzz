<?php define('PAGE_PEMBELI', true); require 'inc.php';
$me = $_SESSION['u'];
if (post()) {
    $a = $_POST['a'] ?? ''; $u = q('SELECT * FROM users WHERE id=?', [$me['id']])->fetch();
    if ($a === 'data') {
        $nama = trim($_POST['nama'] ?? ''); $tel = trim($_POST['telepon'] ?? '');
        if (mb_strlen($nama) < 3) flash('Nama minimal 3 karakter.', 'danger');
        elseif (!preg_match('/^\+?[0-9\s-]{9,16}$/', $tel)) flash('Nomor WhatsApp tidak valid.', 'danger');
        else { q('UPDATE users SET nama=?, telepon=?, alamat=? WHERE id=?', [$nama, $tel, mb_substr(trim($_POST['alamat'] ?? ''), 0, 300), $me['id']]); $_SESSION['u']['nama'] = $nama; flash('Profil disimpan.'); }
    } elseif ($a === 'ganti') {
        if (!password_verify($_POST['lama'] ?? '', $u['password'])) flash('Password lama salah.', 'danger');
        elseif (strlen($_POST['baru'] ?? '') < 6) flash('Password baru minimal 6 karakter.', 'danger');
        elseif ($_POST['baru'] !== ($_POST['ulang'] ?? '')) flash('Konfirmasi password tidak sama.', 'danger');
        else { q('UPDATE users SET password=? WHERE id=?', [password_hash($_POST['baru'], PASSWORD_DEFAULT), $me['id']]); flash('Password berhasil diganti.'); }
    } elseif ($a === 'hapus') {
        if (!password_verify($_POST['pw'] ?? '', $u['password'])) flash('Password salah, akun tidak dihapus.', 'danger');
        else {
            q("UPDATE pesanan SET status='Batal' WHERE user_id=? AND status='Menunggu'", [$me['id']]);
            q('UPDATE pesanan SET user_id=NULL WHERE user_id=?', [$me['id']]);
            q("DELETE FROM users WHERE id=? AND role='pembeli'", [$me['id']]);
            $_SESSION = []; session_destroy(); back('login.php?hapus=1');
        }
    }
    back('profil.php');
}
head_pembeli('Profil Saya', 'profil');
$u = q('SELECT * FROM users WHERE id=?', [$me['id']])->fetch();
?>
<div class="row g-3">
  <div class="col-lg-6"><div class="card h-100"><div class="card-header">Data diri</div><div class="card-body">
    <form method="post" class="row g-2"><?= csrf() ?><input type="hidden" name="a" value="data">
      <div class="col-12"><label class="form-label small text-muted">Username</label><input class="form-control" value="<?= e($u['username']) ?>" disabled></div>
      <div class="col-12"><label class="form-label small text-muted">Nama lengkap</label><input name="nama" class="form-control" value="<?= e($u['nama']) ?>" required></div>
      <div class="col-12"><label class="form-label small text-muted">No. WhatsApp</label><input name="telepon" type="tel" class="form-control" value="<?= e($u['telepon']) ?>" required></div>
      <div class="col-12"><label class="form-label small text-muted">Alamat (opsional)</label><textarea name="alamat" rows="2" class="form-control"><?= e($u['alamat']) ?></textarea></div>
      <div class="col-12"><button class="btn btn-primary">Simpan profil</button></div>
    </form></div></div></div>
  <div class="col-lg-6">
    <div class="card mb-3"><div class="card-header">Ganti password</div><div class="card-body">
      <form method="post" class="row g-2"><?= csrf() ?><input type="hidden" name="a" value="ganti">
        <div class="col-12"><input name="lama" type="password" class="form-control" placeholder="Password lama" required></div>
        <div class="col-6"><input name="baru" type="password" class="form-control" placeholder="Password baru (min. 6)" required></div>
        <div class="col-6"><input name="ulang" type="password" class="form-control" placeholder="Ulangi password baru" required></div>
        <div class="col-12"><button class="btn btn-primary">Simpan password</button></div>
      </form></div></div>
    <div class="card border border-danger-subtle"><div class="card-header text-danger"><i class="bi bi-exclamation-octagon"></i> Hapus akun saya</div><div class="card-body">
      <p class="small text-body-secondary">Akun dihapus permanen. Pesanan yang masih menunggu konfirmasi akan dibatalkan.</p>
      <form method="post" onsubmit="return confirm('Yakin hapus akun Anda? Tindakan ini tidak bisa dibatalkan.')"><?= csrf() ?><input type="hidden" name="a" value="hapus">
        <input name="pw" type="password" class="form-control mb-2" placeholder="Masukkan password untuk konfirmasi" required>
        <button class="btn btn-outline-danger"><i class="bi bi-trash"></i> Hapus akun saya</button>
      </form></div></div>
  </div>
</div>
<?php foot_pembeli();
