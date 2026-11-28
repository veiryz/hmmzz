<?php require 'inc.php';
function konv($s, $sr, $f) { $sr = trim((string)$sr) === '' ? '' : norm_satuan($sr); $f = (float)$f; return ($sr === '' || $sr === $s || $f <= 0) ? ['', 1.0] : [$sr, $f]; }
if (post()) {
    $a = $_POST['a'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($a === 'tambah' && trim($_POST['nama']) !== '') {
        $s = norm_satuan($_POST['satuan'] ?? ''); [$sr, $f] = konv($s, $_POST['satuan_resep'] ?? '', $_POST['faktor'] ?? 1);
        q('INSERT INTO bahan(nama,satuan,stok,stok_min,harga,satuan_resep,faktor) VALUES(?,?,?,?,?,?,?)', [trim($_POST['nama']), $s, (float)$_POST['stok'], (float)$_POST['stok_min'], (float)$_POST['harga'], $sr, $f]);
        flash('Bahan ditambahkan.');
    } elseif ($a === 'masuk' && ((float)$_POST['jml'] > 0 || (float)$_POST['harga'] > 0)) {
        q('UPDATE bahan SET stok = stok + ?, harga = CASE WHEN ? > 0 THEN ? ELSE harga END WHERE id=?', [max(0, (float)$_POST['jml']), (float)$_POST['harga'], (float)$_POST['harga'], $id]);
        flash((float)$_POST['jml'] > 0 ? 'Stok bahan bertambah.' . ((float)$_POST['harga'] > 0 ? ' Harga ikut diperbarui.' : '') : 'Harga bahan diperbarui.');
    } elseif ($a === 'ubah' && trim($_POST['nama']) !== '') {
        $s = norm_satuan($_POST['satuan'] ?? ''); [$sr, $f] = konv($s, $_POST['satuan_resep'] ?? '', $_POST['faktor'] ?? 1);
        q('UPDATE bahan SET nama=?, satuan=?, stok=?, stok_min=?, harga=?, satuan_resep=?, faktor=? WHERE id=?', [trim($_POST['nama']), $s, max(0, (float)$_POST['stok']), max(0, (float)$_POST['stok_min']), max(0, (float)$_POST['harga']), $sr, $f, $id]);
        flash('Bahan diperbarui. Cek kembali angka resep jika satuannya berubah.');
    } elseif ($a === 'hapus') {
        q('DELETE FROM resep WHERE bahan_id=?', [$id]); q('DELETE FROM bahan WHERE id=?', [$id]); flash('Bahan dihapus.');
    }
    back('bahan.php');
}
head('Bahan Baku', 'bahan');
$list = q('SELECT * FROM bahan ORDER BY nama')->fetchAll();
?>
<?php satuan_list(); ?>
<div class="alert alert-info border-0 shadow-sm"><i class="bi bi-info-circle"></i> <b>Satuan bebas per bahan:</b> kg, ton, m³ (kubik), sak, liter, batang, dan lainnya, atau ketik sendiri. Harga mengikuti satuan bahan. Kalau belinya per <b>sak</b> tapi resepnya dalam <b>kg</b>, isi <b>Satuan resep</b> = kg dan <b>1 satuan = 50</b> (misalnya 1 sak = 50 kg). Stok dan harga dihitung per sak, resep dihitung per kg, konversinya otomatis.</div>
<div class="card border-0 shadow-sm rounded-4 mb-4"><div class="card-header">Tambah bahan</div><div class="card-body">
<form method="post" class="row g-2"><?= csrf() ?><input type="hidden" name="a" value="tambah">
  <div class="col-md-3"><input name="nama" class="form-control" placeholder="Nama bahan" required></div>
  <div class="col-md-2"><input name="satuan" list="satuan" autocomplete="off" class="form-control" placeholder="Satuan (kg, ton, m³)"></div>
  <div class="col-md-2"><input name="stok" type="number" step="any" min="0" class="form-control" placeholder="Stok awal" value="0"></div>
  <div class="col-md-2"><input name="stok_min" type="number" step="any" min="0" class="form-control" placeholder="Minimum" value="0"></div>
  <div class="col-md-2"><input name="harga" type="number" step="any" min="0" class="form-control" placeholder="Harga/satuan" value="0"></div>
  <div class="col-md-3"><input name="satuan_resep" list="satuan" autocomplete="off" class="form-control" placeholder="Satuan resep (opsional, mis. kg)"></div>
  <div class="col-md-3"><input name="faktor" type="number" step="any" min="0" class="form-control" placeholder="1 satuan = ... satuan resep"></div>
  <div class="col-md-2"><button class="btn btn-primary w-100">Simpan</button></div>
</form></div></div>
<div class="card border-0 shadow-sm rounded-4"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>Bahan</th><th>Stok</th><th>Min</th><th>Harga</th><th>Status</th><th>Stok masuk / harga baru</th><th></th></tr></thead><tbody>
<?php foreach ($list as $b): $low = $b['stok'] <= $b['stok_min']; $f = faktor($b); $sr = sat_resep($b); $konv = $f != 1 || $sr !== $b['satuan']; ?>
<tr><td><?= e($b['nama']) ?><?php if ($konv): ?><br><small class="text-body-secondary">1 <?= e($b['satuan']) ?> = <?= num($f, 3) ?> <?= e($sr) ?></small><?php endif; ?></td>
<td><b><?= num($b['stok']) ?></b> <?= e($b['satuan']) ?><?php if ($konv): ?><br><small class="text-body-secondary">= <?= num($b['stok'] * $f) ?> <?= e($sr) ?></small><?php endif; ?></td><td><?= num($b['stok_min']) ?></td>
<td><?= rp($b['harga']) ?> <small class="text-body-secondary">/ <?= e($b['satuan']) ?></small><?php if ($konv): ?><br><small class="text-body-secondary">&asymp; <?= rp($b['harga'] / $f) ?> / <?= e($sr) ?></small><?php endif; ?></td>
<td><span class="badge text-bg-<?= $low ? 'danger' : 'success' ?>"><?= $low ? 'Menipis' : 'Aman' ?></span></td>
<td><form method="post" class="d-flex gap-1"><?= csrf() ?><input type="hidden" name="a" value="masuk"><input type="hidden" name="id" value="<?= $b['id'] ?>">
  <input name="jml" type="number" step="any" min="0" class="form-control form-control-sm" placeholder="Jumlah masuk">
  <input name="harga" type="number" step="any" min="0" class="form-control form-control-sm" placeholder="Harga baru">
  <button class="btn btn-success btn-sm text-nowrap"><i class="bi bi-check-lg"></i> Simpan</button></form></td>
<td class="text-nowrap"><button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#mUbah" data-id="<?= $b['id'] ?>" data-nama="<?= e($b['nama']) ?>" data-satuan="<?= e($b['satuan']) ?>" data-stok="<?= $b['stok'] + 0 ?>" data-min="<?= $b['stok_min'] + 0 ?>" data-harga="<?= $b['harga'] + 0 ?>" data-sres="<?= e($b['satuan_resep'] ?? '') ?>" data-faktor="<?= $f ?>">Ubah</button>
  <form method="post" class="d-inline" onsubmit="return confirm('Hapus bahan ini? Resep yang memakainya ikut diubah.')"><?= csrf() ?><input type="hidden" name="a" value="hapus"><input type="hidden" name="id" value="<?= $b['id'] ?>"><button class="btn btn-outline-danger btn-sm">Hapus</button></form></td></tr>
<?php endforeach; ?></tbody></table></div></div>

<div class="modal fade" id="mUbah" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content"><?= csrf() ?><input type="hidden" name="a" value="ubah"><input type="hidden" name="id">
  <div class="modal-header"><h5 class="modal-title">Ubah bahan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="row g-2">
    <div class="col-8"><label class="form-label small text-muted">Nama bahan</label><input name="nama" class="form-control" required></div>
    <div class="col-4"><label class="form-label small text-muted">Satuan</label><input name="satuan" list="satuan" autocomplete="off" class="form-control" required></div>
    <div class="col-6"><label class="form-label small text-muted">Stok sekarang</label><input name="stok" type="number" step="any" min="0" class="form-control" required></div>
    <div class="col-6"><label class="form-label small text-muted">Batas minimum</label><input name="stok_min" type="number" step="any" min="0" class="form-control" required></div>
    <div class="col-12"><label class="form-label small text-muted">Harga per satuan (Rp)</label><input name="harga" type="number" step="any" min="0" class="form-control" required></div>
    <div class="col-6"><label class="form-label small text-muted">Satuan resep (opsional)</label><input name="satuan_resep" list="satuan" autocomplete="off" class="form-control"></div>
    <div class="col-6"><label class="form-label small text-muted">1 satuan = ... satuan resep</label><input name="faktor" type="number" step="any" min="0" class="form-control"></div>
  </div><div class="small text-body-secondary mt-2">Mengubah satuan tidak mengubah angka stok, harga, dan resep otomatis. Sesuaikan angkanya sendiri.</div></div>
  <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
</form></div></div>
<script>
document.getElementById('mUbah').addEventListener('show.bs.modal', function (ev) {
  var d = ev.relatedTarget.dataset, f = this;
  [['id','id'],['nama','nama'],['satuan','satuan'],['stok','stok'],['stok_min','min'],['harga','harga'],['satuan_resep','sres'],['faktor','faktor']].forEach(function (k) { f.querySelector('[name="' + k[0] + '"]').value = d[k[1]]; });
});
</script>
<?php foot();
