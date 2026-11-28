<?php require 'inc.php';
$me = $_SESSION['u'];
if (post()) {
    $a = $_POST['a'] ?? '';
    if ($a === 'ganti') {
        $u = q('SELECT * FROM users WHERE id=?', [$me['id']])->fetch();
        if (!password_verify($_POST['lama'] ?? '', $u['password'])) flash('Password lama salah.', 'danger');
        elseif (strlen($_POST['baru'] ?? '') < 6) flash('Password baru minimal 6 karakter.', 'danger');
        elseif ($_POST['baru'] !== $_POST['ulang']) flash('Konfirmasi password tidak sama.', 'danger');
        else { q('UPDATE users SET password=? WHERE id=?', [password_hash($_POST['baru'], PASSWORD_DEFAULT), $me['id']]); $_SESSION['u']['default'] = false; flash('Password berhasil diganti.'); }
    } elseif ($me['role'] === 'admin' && $a === 'tambah') {
        $un = strtolower(trim($_POST['username'] ?? ''));
        if (!preg_match('/^[a-z0-9_]{3,20}$/', $un)) flash('Username 3-20 karakter: huruf kecil, angka, atau garis bawah.', 'danger');
        elseif (strlen($_POST['password'] ?? '') < 6) flash('Password minimal 6 karakter.', 'danger');
        elseif (q('SELECT 1 FROM users WHERE username=?', [$un])->fetch()) flash('Username sudah dipakai.', 'danger');
        else { q('INSERT INTO users(username,nama,password,role) VALUES(?,?,?,?)', [$un, trim($_POST['nama']), password_hash($_POST['password'], PASSWORD_DEFAULT), $_POST['role'] === 'admin' ? 'admin' : 'staf']); flash('Pengguna ditambahkan.'); }
    } elseif ($a === 'hapus_saya') {
        $u = q('SELECT * FROM users WHERE id=?', [$me['id']])->fetch();
        $total  = (int)q('SELECT COUNT(*) c FROM users')->fetch()['c'];
        $admins = (int)q("SELECT COUNT(*) c FROM users WHERE role='admin'")->fetch()['c'];
        if (!password_verify($_POST['pw'] ?? '', $u['password'])) flash('Password salah, akun tidak dihapus.', 'danger');
        elseif ($total < 2) flash('Ini satu-satunya akun, tidak bisa dihapus. Tambahkan akun lain dulu.', 'danger');
        elseif ($u['role'] === 'admin' && $admins < 2) flash('Anda admin terakhir. Jadikan pengguna lain admin atau tambahkan admin baru dulu.', 'danger');
        else { q('DELETE FROM users WHERE id=?', [$me['id']]); $_SESSION = []; session_destroy(); back('login.php?hapus=1'); }
    } elseif ($me['role'] === 'admin' && $a === 'hapus' && (int)$_POST['id'] !== $me['id']) {
        q('DELETE FROM users WHERE id=?', [(int)$_POST['id']]); flash('Pengguna dihapus.');
    }
    back('akun.php');
}
head('Akun', 'akun');
?>
<div class="row g-3">
<div class="col-lg-5"><div class="card border-0 shadow-sm rounded-4"><div class="card-header">Ganti password</div><div class="card-body">
  <form method="post"><?= csrf() ?><input type="hidden" name="a" value="ganti">
    <div class="mb-2"><label class="form-label small text-muted">Password lama</label><input name="lama" type="password" class="form-control" required></div>
    <div class="mb-2"><label class="form-label small text-muted">Password baru (min. 6 karakter)</label><input name="baru" type="password" class="form-control" required></div>
    <div class="mb-3"><label class="form-label small text-muted">Ulangi password baru</label><input name="ulang" type="password" class="form-control" required></div>
    <button class="btn btn-primary">Simpan password</button>
  </form></div></div>
  <div class="card border border-danger-subtle mt-3"><div class="card-header text-danger"><i class="bi bi-exclamation-octagon"></i> Hapus akun saya</div><div class="card-body">
    <p class="small text-body-secondary">Akun ini dihapus permanen dan Anda langsung keluar. Data produksi, stok, dan pesanan tidak ikut terhapus.</p>
    <form method="post" onsubmit="return confirm('Yakin hapus akun Anda? Tindakan ini tidak bisa dibatalkan.')"><?= csrf() ?><input type="hidden" name="a" value="hapus_saya">
      <input name="pw" type="password" class="form-control mb-2" placeholder="Masukkan password untuk konfirmasi" required>
      <button class="btn btn-outline-danger"><i class="bi bi-trash"></i> Hapus akun saya</button>
    </form></div></div>
</div>
<?php if ($me['role'] === 'admin'): ?>
<div class="col-lg-7"><div class="card border-0 shadow-sm rounded-4 mb-3"><div class="card-header">Tambah pengguna</div><div class="card-body">
  <form method="post" class="row g-2"><?= csrf() ?><input type="hidden" name="a" value="tambah">
    <div class="col-md-4"><input name="username" class="form-control" placeholder="Username" required></div>
    <div class="col-md-4"><input name="nama" class="form-control" placeholder="Nama lengkap"></div>
    <div class="col-md-4"><input name="password" type="password" class="form-control" placeholder="Password" required></div>
    <div class="col-md-4"><select name="role" class="form-select"><option value="staf">Staf</option><option value="admin">Admin</option></select></div>
    <div class="col-md-3"><button class="btn btn-success w-100">Tambah</button></div>
  </form></div></div>
  <div class="card border-0 shadow-sm rounded-4"><div class="card-header">Daftar pengguna (admin, staf, dan pembeli)</div><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>Username</th><th>Nama</th><th>WhatsApp</th><th>Peran</th><th></th></tr></thead><tbody>
    <?php foreach (q('SELECT * FROM users ORDER BY id')->fetchAll() as $u): ?>
      <tr><td><?= e($u['username']) ?></td><td><?= e($u['nama']) ?></td><td><?= e($u['telepon'] ?? '-') ?></td><td><span class="badge text-bg-<?= ['admin' => 'primary', 'pembeli' => 'info'][$u['role']] ?? 'secondary' ?>"><?= e($u['role']) ?></span></td>
      <td><?php if ((int)$u['id'] !== $me['id']): ?><form method="post" onsubmit="return confirm('Hapus pengguna ini?')"><?= csrf() ?><input type="hidden" name="a" value="hapus"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn btn-outline-danger btn-sm">Hapus</button></form><?php else: ?><span class="text-muted small">Anda</span><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div></div></div>
<?php endif; ?>
</div>
<?php foot();
