<?php require 'inc.php';
const ALASAN = ['Pecah saat dibongkar dari cetakan', 'Retak', 'Ukuran tidak pas', 'Pecah saat diangkat / dikirim', 'Cacat cetakan', 'Lainnya'];
if (post()) {
    $a = $_POST['a'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($a === 'tambah') {
        $p = q('SELECT * FROM produk WHERE id=?', [(int)($_POST['produk_id'] ?? 0)])->fetch(); $j = (int)($_POST['jml'] ?? 0);
        $alasan = in_array($_POST['alasan'] ?? '', ALASAN, true) ? $_POST['alasan'] : 'Lainnya';
        $tgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['tgl'] ?? '') ? $_POST['tgl'] : date('Y-m-d');
        $kurangi = !empty($_POST['kurangi']);
        if (!$p || $j < 1) flash('Pilih produk dan isi jumlah.', 'danger');
        elseif ($kurangi && $j > $p['stok']) flash('Jumlah melebihi stok (' . $p['stok'] . '). Kurangi jumlah atau hilangkan centang pengurangan stok.', 'danger');
        else {
            $db->beginTransaction();
            q('INSERT INTO reject(produk_id,jml,alasan,tgl,catatan,biaya,kurangi) VALUES(?,?,?,?,?,?,?)', [$p['id'], $j, $alasan, $tgl, trim($_POST['catatan'] ?? ''), hpp_unit($p['id']), $kurangi ? 1 : 0]);
            if ($kurangi) q('UPDATE produk SET stok = stok - ? WHERE id=?', [$j, $p['id']]);
            $db->commit(); flash('Reject dicatat' . ($kurangi ? ' dan stok produk dikurangi.' : '.'));
        }
    } elseif ($a === 'hapus') {
        $r = q('SELECT * FROM reject WHERE id=?', [$id])->fetch();
        if ($r) {
            $db->beginTransaction();
            if ($r['kurangi']) q('UPDATE produk SET stok = stok + ? WHERE id=?', [$r['jml'], $r['produk_id']]);
            q('DELETE FROM reject WHERE id=?', [$id]); $db->commit();
            flash('Catatan dihapus' . ($r['kurangi'] ? ' dan stok dikembalikan.' : '.'), 'warning');
        }
    }
    back('reject.php');
}
head('Reject Produksi', 'reject');
$bln = date('Y-m');
$prod = q('SELECT * FROM produk ORDER BY nama')->fetchAll();
$sum  = q('SELECT COALESCE(SUM(jml),0) j, COALESCE(SUM(jml*biaya),0) k FROM reject WHERE substr(tgl,1,7)=?', [$bln])->fetch();
$per  = q('SELECT alasan, SUM(jml) j, SUM(jml*biaya) k FROM reject WHERE substr(tgl,1,7)=? GROUP BY alasan ORDER BY j DESC', [$bln])->fetchAll();
$list = q('SELECT r.*, p.nama, p.ukuran FROM reject r LEFT JOIN produk p ON p.id=r.produk_id ORDER BY r.tgl DESC, r.id DESC LIMIT 100')->fetchAll();
?>
<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="card stat stat-danger h-100"><div class="card-body"><div class="fs-3 fw-bold lh-1"><?= (int)$sum['j'] ?> unit</div><small class="text-body-secondary">Reject bulan ini</small></div></div></div>
  <div class="col-md-4"><div class="card stat stat-danger h-100"><div class="card-body"><div class="fs-3 fw-bold lh-1"><?= rp($sum['k']) ?></div><small class="text-body-secondary">Perkiraan kerugian bulan ini (sebesar HPP)</small></div></div></div>
  <div class="col-md-4"><div class="card stat h-100"><div class="card-body"><div class="fs-5 fw-bold lh-1"><?= $per ? e($per[0]['alasan']) : '-' ?></div><small class="text-body-secondary">Penyebab terbanyak bulan ini</small></div></div></div>
</div>
<div class="row g-3 mb-4">
  <div class="col-lg-5"><div class="card h-100"><div class="card-header">Catat panel rusak</div><div class="card-body">
    <form method="post" class="row g-2"><?= csrf() ?><input type="hidden" name="a" value="tambah">
      <div class="col-12"><label class="form-label small text-muted">Produk</label><select name="produk_id" class="form-select"><?php foreach ($prod as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['nama']) ?> <?= e($p['ukuran']) ?> (stok <?= $p['stok'] ?>)</option><?php endforeach; ?></select></div>
      <div class="col-5"><label class="form-label small text-muted">Jumlah rusak</label><input name="jml" type="number" min="1" class="form-control" required></div>
      <div class="col-7"><label class="form-label small text-muted">Tanggal</label><input name="tgl" type="date" value="<?= date('Y-m-d') ?>" class="form-control"></div>
      <div class="col-12"><label class="form-label small text-muted">Penyebab</label><select name="alasan" class="form-select"><?php foreach (ALASAN as $al): ?><option><?= e($al) ?></option><?php endforeach; ?></select></div>
      <div class="col-12"><input name="catatan" class="form-control" placeholder="Catatan (opsional), mis. cetakan nomor 3"></div>
      <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="kurangi" id="kg" value="1" checked><label class="form-check-label small" for="kg">Kurangi dari stok produk jadi (hilangkan centang jika panel belum masuk stok)</label></div></div>
      <div class="col-12"><button class="btn btn-danger w-100"><i class="bi bi-exclamation-diamond"></i> Catat reject</button></div>
    </form></div></div></div>
  <div class="col-lg-7"><div class="card h-100"><div class="card-header">Penyebab reject bulan ini</div><div class="card-body">
    <?php foreach ($per as $r): $pct = round($r['j'] / max(1, $sum['j']) * 100); ?>
      <div class="mb-3"><div class="d-flex justify-content-between mb-1"><span><?= e($r['alasan']) ?></span><span><b><?= (int)$r['j'] ?></b> unit <small class="text-body-secondary">(<?= rp($r['k']) ?>)</small></span></div>
      <div class="progress" role="progressbar"><div class="progress-bar bg-danger" style="width:<?= $pct ?>%"></div></div></div>
    <?php endforeach; if (!$per): ?><div class="text-body-secondary">Belum ada reject bulan ini.</div><?php endif; ?>
  </div></div></div>
</div>
<div class="card"><div class="card-header">Riwayat reject</div><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>Tanggal</th><th>Produk</th><th>Jml</th><th>Penyebab</th><th>Catatan</th><th>Kerugian</th><th></th></tr></thead><tbody>
<?php foreach ($list as $r): ?>
<tr><td><?= e($r['tgl']) ?></td><td><?= e($r['nama'] ?? '(dihapus)') ?> <small class="text-body-secondary"><?= e($r['ukuran'] ?? '') ?></small></td><td><?= $r['jml'] ?></td><td><?= e($r['alasan']) ?></td><td><?= e($r['catatan'] ?: '-') ?></td><td><?= rp($r['jml'] * $r['biaya']) ?></td>
<td><form method="post" onsubmit="return confirm('Hapus catatan ini?<?= $r['kurangi'] ? ' Stok produk akan dikembalikan.' : '' ?>')"><?= csrf() ?><input type="hidden" name="a" value="hapus"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-outline-danger btn-sm">Hapus</button></form></td></tr>
<?php endforeach; if (!$list): ?><tr><td colspan="7" class="text-body-secondary">Belum ada catatan reject.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php foot();
