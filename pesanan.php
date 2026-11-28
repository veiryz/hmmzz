<?php require 'inc.php';
if (post()) {
    $a = $_POST['a'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($a === 'tambah') {
        $p = q('SELECT * FROM produk WHERE id=?', [(int)$_POST['produk_id']])->fetch(); $j = (int)$_POST['jml'];
        if (!$p || $j < 1 || trim($_POST['pelanggan']) === '') flash('Lengkapi pelanggan, produk, dan jumlah.', 'danger');
        elseif ($j > $p['stok']) flash('Stok tidak cukup. Sisa ' . $p['stok'] . ' unit.', 'danger');
        else {
            $db->beginTransaction();
            q('UPDATE produk SET stok = stok - ? WHERE id=?', [$j, $p['id']]);
            q('INSERT INTO pesanan(pelanggan,produk_id,jml,tgl,catatan,kabupaten,layanan) VALUES(?,?,?,?,?,?,?)', [trim($_POST['pelanggan']), $p['id'], $j, $_POST['tgl'], trim($_POST['catatan']), in_array($_POST['kabupaten'], KABUPATEN, true) ? $_POST['kabupaten'] : '', in_array($_POST['layanan'], LAYANAN, true) ? $_POST['layanan'] : LAYANAN[0]]);
            $db->commit(); flash('Pesanan dibuat, stok berkurang.');
        }
    } elseif ($a === 'status') {
        $o = q('SELECT * FROM pesanan WHERE id=?', [$id])->fetch(); $st = $_POST['status'];
        $potong = ['Diproses', 'Dikirim', 'Sampai'];  // status yang sudah memotong stok
        if ($o && !in_array($o['status'], ['Batal', 'Ditolak'], true) && in_array($st, ['Menunggu', 'Diproses', 'Dikirim', 'Sampai', 'Batal', 'Ditolak'], true) && $st !== $o['status']) {
            $lama = in_array($o['status'], $potong, true); $baru = in_array($st, $potong, true);
            $p = q('SELECT stok FROM produk WHERE id=?', [$o['produk_id']])->fetch();
            if (!$lama && $baru && (!$p || $p['stok'] < $o['jml'])) flash('Stok tidak cukup untuk memproses pesanan ini (sisa ' . ($p['stok'] ?? 0) . ' unit). Catat produksi dulu.', 'danger');
            else {
                if (!$lama && $baru) q('UPDATE produk SET stok = stok - ? WHERE id=?', [$o['jml'], $o['produk_id']]);
                if ($lama && !$baru) q('UPDATE produk SET stok = stok + ? WHERE id=?', [$o['jml'], $o['produk_id']]);
                q('UPDATE pesanan SET status=? WHERE id=?', [$st, $id]); flash('Status diperbarui.');
            }
        }
    } elseif ($a === 'hapus') { q('DELETE FROM pesanan WHERE id=?', [$id]); flash('Pesanan dihapus (stok tidak dikembalikan).', 'warning'); }
    back('pesanan.php');
}
head('Pesanan', 'pesanan');
$prod = q('SELECT * FROM produk ORDER BY nama')->fetchAll();
$list = q("SELECT p.*, pr.nama produk, pr.ukuran, COALESCE(NULLIF(p.telepon,''), u.telepon) telepon FROM pesanan p LEFT JOIN produk pr ON pr.id=p.produk_id LEFT JOIN users u ON u.id=p.user_id ORDER BY (p.status='Menunggu') DESC, p.id DESC")->fetchAll();
?>
<div class="card border-0 shadow-sm rounded-4 mb-4"><div class="card-header">Pesanan baru</div><div class="card-body">
<form method="post" class="row g-2"><?= csrf() ?><input type="hidden" name="a" value="tambah">
  <div class="col-md-3"><input name="pelanggan" class="form-control" placeholder="Pelanggan / proyek" required></div>
  <div class="col-md-3"><select name="produk_id" class="form-select"><?php foreach ($prod as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['nama']) ?> <?= e($p['ukuran']) ?> (sisa <?= $p['stok'] ?>)</option><?php endforeach; ?></select></div>
  <div class="col-md-2"><input name="jml" type="number" min="1" class="form-control" placeholder="Jumlah" required></div>
  <div class="col-md-2"><input name="tgl" type="date" class="form-control"></div>
  <div class="col-md-3"><select name="kabupaten" class="form-select"><?php foreach (KABUPATEN as $k): ?><option><?= e($k) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><select name="layanan" class="form-select"><?php foreach (LAYANAN as $l): ?><option><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><input name="catatan" class="form-control" placeholder="Alamat proyek / sopir (opsional)"></div>
  <div class="col-md-2"><button class="btn btn-success w-100">Buat pesanan</button></div>
</form></div></div>
<div class="card border-0 shadow-sm rounded-4"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>Tgl kirim</th><th>Pelanggan</th><th>Produk</th><th>Jml</th><th>Tujuan</th><th>Layanan</th><th>Catatan</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $o): ?>
<tr><td><?= e($o['tgl'] ?: '-') ?></td><td><?= e($o['pelanggan']) ?><?php if ($o['user_id'] || $o['kode']): ?> <span class="badge text-bg-info">Online</span><?php if ($o['kode']): ?> <small class="text-muted"><?= e($o['kode']) ?></small><?php endif; if ($o['telepon']): ?><br><a class="small" href="https://wa.me/<?= e(wa_nomor($o['telepon'])) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> <?= e($o['telepon']) ?></a><?php endif; endif; ?></td><td><?= e($o['produk']) ?> <small class="text-muted"><?= e($o['ukuran']) ?></small></td><td><?= $o['jml'] ?></td><td><?= e($o['kabupaten'] ?: '-') ?></td><td><span class="badge text-bg-<?= ($o['layanan'] ?? '') === 'Antar + pasang' ? 'info' : 'light border' ?>"><?= e($o['layanan'] ?: 'Antar saja') ?></span></td><td><?= e($o['catatan'] ?: '-') ?></td>
<td><form method="post"><?= csrf() ?><input type="hidden" name="a" value="status"><input type="hidden" name="id" value="<?= $o['id'] ?>">
  <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()" <?= in_array($o['status'], ['Batal', 'Ditolak'], true) ? 'disabled' : '' ?>>
  <?php foreach (['Menunggu', 'Diproses', 'Dikirim', 'Sampai', 'Batal', 'Ditolak'] as $s): ?><option <?= $s === $o['status'] ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></form></td>
<td><form method="post" onsubmit="return confirm('Hapus pesanan ini?')"><?= csrf() ?><input type="hidden" name="a" value="hapus"><input type="hidden" name="id" value="<?= $o['id'] ?>"><button class="btn btn-outline-danger btn-sm">Hapus</button></form></td></tr>
<?php endforeach; if (!$list): ?><tr><td colspan="9" class="text-muted">Belum ada pesanan.</td></tr><?php endif; ?></tbody></table></div></div>
<?php foot();
