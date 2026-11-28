<?php require 'inc.php';
if (post()) {
    $id = (int)$_POST['id'];
    if (q('SELECT 1 FROM produk WHERE id=?', [$id])->fetch()) {
        q('REPLACE INTO biaya(produk_id,upah,listrik,lain) VALUES(?,?,?,?)', [$id, max(0, (float)$_POST['upah']), max(0, (float)$_POST['listrik']), max(0, (float)$_POST['lain'])]);
        flash('Biaya tambahan disimpan.');
    }
    back('hpp.php');
}
head('HPP & Laba', 'hpp');
$target = isset($_GET['m']) ? min(90, max(0, (float)$_GET['m'])) : 20;
$rows = q('SELECT p.*, COALESCE(x.upah,0) upah, COALESCE(x.listrik,0) listrik, COALESCE(x.lain,0) lain,
    (SELECT COALESCE(SUM(r.qty*b.harga/COALESCE(NULLIF(b.faktor,0),1)),0) FROM resep r JOIN bahan b ON b.id=r.bahan_id WHERE r.produk_id=p.id) bahan
    FROM produk p LEFT JOIN biaya x ON x.produk_id=p.id ORDER BY p.nama')->fetchAll();
?>
<div class="alert alert-info">HPP (harga pokok produksi) per unit = <b>biaya bahan</b> (dari resep) + <b>upah</b> + <b>listrik/solar</b> + <b>biaya lain</b>.
  Isi biaya tambahan per unit di kolom yang tersedia, lalu klik Simpan.</div>
<form method="get" class="row g-2 align-items-end mb-3">
  <div class="col-auto"><label class="form-label small text-muted mb-0">Target margin (%) untuk harga saran</label><input name="m" type="number" min="0" max="90" step="any" value="<?= e($target) ?>" class="form-control"></div>
  <div class="col-auto"><button class="btn btn-outline-secondary">Hitung ulang</button></div>
</form>
<div class="card border-0 shadow-sm rounded-4"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>Produk</th><th>Bahan</th><th>Upah</th><th>Listrik/solar</th><th>Lain-lain</th><th></th><th>HPP</th><th>Harga jual</th><th>Laba/unit</th><th>Margin</th><th>Harga saran</th></tr></thead><tbody>
<?php foreach ($rows as $r):
    $hpp = $r['bahan'] + $r['upah'] + $r['listrik'] + $r['lain'];
    $laba = $r['harga'] - $hpp;
    $mar = $r['harga'] > 0 ? $laba / $r['harga'] * 100 : null;
    $kls = $mar === null ? 'secondary' : ($mar < 10 ? 'danger' : ($mar < 20 ? 'warning' : 'success'));
    $saran = $target < 100 ? $hpp / (1 - $target / 100) : 0; ?>
<tr>
<td><b><?= e($r['nama']) ?></b><br><small class="text-muted"><?= e($r['ukuran']) ?></small></td>
  <td><?= rp($r['bahan']) ?></td>
  <td><input form="f<?= $r['id'] ?>" name="upah" type="number" min="0" value="<?= $r['upah'] + 0 ?>" class="form-control form-control-sm"></td>
  <td><input form="f<?= $r['id'] ?>" name="listrik" type="number" min="0" value="<?= $r['listrik'] + 0 ?>" class="form-control form-control-sm"></td>
  <td><input form="f<?= $r['id'] ?>" name="lain" type="number" min="0" value="<?= $r['lain'] + 0 ?>" class="form-control form-control-sm"></td>
  <td><form id="f<?= $r['id'] ?>" method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-primary btn-sm">Simpan</button></form></td>
  <td><b><?= rp($hpp) ?></b></td><td><?= rp($r['harga']) ?></td>
  <td class="<?= $laba < 0 ? 'text-danger' : '' ?>"><?= rp($laba) ?></td>
  <td><span class="badge text-bg-<?= $kls ?>"><?= $mar === null ? 'harga jual 0' : number_format($mar, 1, ',', '.') . '%' ?></span></td>
  <td><?= rp(ceil($saran / 500) * 500) ?></td>
</tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="11" class="text-muted">Belum ada produk.</td></tr><?php endif; ?>
</tbody></table></div></div>
<p class="text-muted small mt-3">Margin = laba dibagi harga jual. Warna merah: di bawah 10%, kuning: 10-20%, hijau: 20% ke atas. Harga saran dibulatkan ke atas per Rp500. Biaya bahan ikut berubah otomatis saat harga bahan di menu Bahan Baku diperbarui.</p>
<?php foot();
