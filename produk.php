<?php require 'inc.php';
if (post()) {
    $a = $_POST['a'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($a === 'tambah' && trim($_POST['nama']) !== '') {
        q('INSERT INTO produk(nama,ukuran,stok,stok_min,harga,spesifikasi,grup,varian,foto) VALUES(?,?,?,?,?,?,?,?,?)', [trim($_POST['nama']), trim($_POST['ukuran']), (int)$_POST['stok'], (int)$_POST['stok_min'], (float)$_POST['harga'], trim($_POST['spesifikasi'] ?? ''), trim($_POST['grup'] ?? '') ?: null, trim($_POST['varian'] ?? '') ?: null, trim($_POST['foto'] ?? '') ?: null]);
        flash('Produk ditambahkan. Isi resepnya agar bisa diproduksi.');
    } elseif ($a === 'ubah') {
        q('UPDATE produk SET harga=?, spesifikasi=?, grup=?, varian=? WHERE id=?', [max(0, (float)$_POST['harga']), trim($_POST['spesifikasi'] ?? ''), trim($_POST['grup'] ?? '') ?: null, trim($_POST['varian'] ?? '') ?: null, $id]); 
        // Foto produk: unggah baru (jpg/png/webp), berlaku untuk semua jenis dalam produk induk yang sama
        $baru = []; $f = $_FILES['foto_file'] ?? null;
        if ($f && !empty($f['name'][0])) {
            $dir = __DIR__ . '/assets/img/produk'; if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $ok = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            foreach (array_slice($f['tmp_name'], 0, 6, true) as $i => $tmp) {
                if ($f['error'][$i] !== UPLOAD_ERR_OK || !is_uploaded_file($tmp) || $f['size'][$i] > 5 * 1024 * 1024) continue;
                $mime = @getimagesize($tmp)['mime'] ?? '';
                if (!isset($ok[$mime])) continue;
                $nm = 'p' . $id . '-' . bin2hex(random_bytes(4)) . '.' . $ok[$mime];
                if (move_uploaded_file($tmp, "$dir/$nm")) $baru[] = 'assets/img/produk/' . $nm;
            }
        }
        $hapus = !empty($_POST['hapus_foto']);
        if ($baru || $hapus) {
            $p0 = q('SELECT grup, foto FROM produk WHERE id=?', [$id])->fetch();
            $lama = $hapus ? [] : array_values(array_filter(array_map('trim', explode(',', (string)$p0['foto']))));
            $str = implode(',', array_merge($lama, $baru)) ?: null;
            if (trim((string)$p0['grup']) !== '') q('UPDATE produk SET foto=? WHERE grup=?', [$str, $p0['grup']]); else q('UPDATE produk SET foto=? WHERE id=?', [$str, $id]);
        }
        flash('Harga, spesifikasi, dan foto disimpan.');
    } elseif ($a === 'hapus') {
        q('DELETE FROM resep WHERE produk_id=?', [$id]); q('DELETE FROM produk WHERE id=?', [$id]); flash('Produk dihapus.');
    } elseif ($a === 'resep' && (int)$_POST['bahan_id'] > 0 && (float)$_POST['qty'] > 0) {
        q('REPLACE INTO resep(produk_id,bahan_id,qty) VALUES(?,?,?)', [$id, (int)$_POST['bahan_id'], (float)$_POST['qty']]); flash('Resep disimpan.');
    } elseif ($a === 'resep_hapus') {
        q('DELETE FROM resep WHERE produk_id=? AND bahan_id=?', [$id, (int)$_POST['bahan_id']]); flash('Bahan dihapus dari resep.');
    } elseif ($a === 'koreksi') {
        q('UPDATE produk SET stok = GREATEST(0, stok + ?) WHERE id=?', [(int)$_POST['jml'], $id]); flash('Stok dikoreksi.');
    } elseif ($a === 'produksi') {
        $j = (int)$_POST['jml'];
        $items = q('SELECT r.qty, b.id, b.nama, b.stok, b.satuan, b.satuan_resep, b.faktor FROM resep r JOIN bahan b ON b.id=r.bahan_id WHERE r.produk_id=?', [$id])->fetchAll();
        $kurang = [];
        foreach ($items as $i) { $sr = $i['stok'] * faktor($i); if ($sr < $i['qty'] * $j) $kurang[] = $i['nama'] . ' (kurang ' . num($i['qty'] * $j - $sr) . ' ' . sat_resep($i) . ')'; }
        if ($j < 1 || !$items) flash('Jumlah tidak valid atau resep masih kosong.', 'danger');
        elseif ($kurang) flash('Bahan tidak cukup: ' . implode(', ', $kurang), 'danger');
        else {
            $db->beginTransaction();
            foreach ($items as $i) q('UPDATE bahan SET stok = stok - ? WHERE id=?', [$i['qty'] * $j / faktor($i), $i['id']]);
            q('UPDATE produk SET stok = stok + ? WHERE id=?', [$j, $id]);
            $db->commit(); flash("Produksi $j unit dicatat. Bahan berkurang, stok produk bertambah.");
        }
    }
    back('produk.php');
}
head('Produk & Produksi', 'produk');
$bahan = q('SELECT * FROM bahan ORDER BY nama')->fetchAll();
$rs = [];
foreach (q('SELECT r.produk_id, r.bahan_id, r.qty, b.nama, b.satuan, b.satuan_resep, b.faktor, b.stok, b.harga FROM resep r JOIN bahan b ON b.id=r.bahan_id')->fetchAll() as $r) $rs[$r['produk_id']][] = $r;
?>
<div class="card border-0 shadow-sm rounded-4 mb-4"><div class="card-header">Tambah produk</div><div class="card-body">
<form method="post" class="row g-2"><?= csrf() ?><input type="hidden" name="a" value="tambah">
  <div class="col-md-3"><input name="nama" class="form-control" placeholder="Nama / tipe" required></div>
  <div class="col-md-2"><input name="ukuran" class="form-control" placeholder="Ukuran"></div>
  <div class="col-md-2"><input name="stok" type="number" min="0" class="form-control" placeholder="Stok awal" value="0"></div>
  <div class="col-md-2"><input name="stok_min" type="number" min="0" class="form-control" placeholder="Minimum" value="20"></div>
  <div class="col-md-2"><input name="harga" type="number" min="0" class="form-control" placeholder="Harga jual" value="0"></div>
  <div class="col-md-1"><button class="btn btn-primary w-100">Simpan</button></div>
  <div class="col-md-4"><input name="grup" class="form-control" placeholder="Produk induk (opsional), mis. Pagar panel beton"></div>
  <div class="col-md-4"><input name="varian" class="form-control" placeholder="Nama jenis, mis. Tinggi 120 cm"></div>
  <div class="col-md-4"><input name="foto" class="form-control" placeholder="Foto (opsional), mis. assets/img/pagar-1.jpg"></div>
  <div class="col-12"><textarea name="spesifikasi" rows="2" class="form-control" placeholder="Spesifikasi (opsional, satu poin per baris). Tampil di katalog pembeli."></textarea></div>
</form></div></div>

<?php foreach (q('SELECT * FROM produk ORDER BY nama')->fetchAll() as $p):
    $items = $rs[$p['id']] ?? []; $biaya = 0; $maks = $items ? PHP_INT_MAX : 0;
    foreach ($items as $i) { $biaya += $i['qty'] * $i['harga'] / faktor($i); $maks = min($maks, (int)floor($i['stok'] * faktor($i) / $i['qty'])); }
    $low = $p['stok'] <= $p['stok_min']; ?>
<div class="card border-0 shadow-sm rounded-4 mb-3">
  <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <span><b><?= e($p['nama']) ?></b> <small class="text-muted"><?= e($p['ukuran']) ?></small>
      <span class="badge text-bg-<?= $low ? 'danger' : 'success' ?>">Stok <?= $p['stok'] ?><?= $low ? ' (menipis)' : '' ?></span></span>
    <span class="small text-muted">Harga jual <?= rp($p['harga']) ?> | Biaya bahan/unit <?= rp($biaya) ?> | Bahan cukup untuk <?= $maks ?> unit</span>
    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#ub<?= $p['id'] ?>"><i class="bi bi-pencil"></i> Ubah harga / spesifikasi</button>
  </div>
  <div class="collapse" id="ub<?= $p['id'] ?>"><div class="card-body border-bottom"><form method="post" enctype="multipart/form-data" class="row g-2"><?= csrf() ?><input type="hidden" name="a" value="ubah"><input type="hidden" name="id" value="<?= $p['id'] ?>">
    <div class="col-md-3"><label class="form-label small text-body-secondary">Produk induk</label><input name="grup" class="form-control" value="<?= e($p['grup'] ?? '') ?>"></div>
    <div class="col-md-3"><label class="form-label small text-body-secondary">Nama jenis</label><input name="varian" class="form-control" value="<?= e($p['varian'] ?? '') ?>"></div>
    <div class="col-md-3"><label class="form-label small text-body-secondary">Harga jual (Rp)</label><input name="harga" type="number" min="0" value="<?= $p['harga'] + 0 ?>" class="form-control"><div class="form-text">Isi 0 jika harga ditanyakan lewat WhatsApp.</div></div>
    <div class="col-md-8"><label class="form-label small text-body-secondary">Spesifikasi (satu poin per baris)</label><textarea name="spesifikasi" rows="4" class="form-control"><?= e($p['spesifikasi'] ?? '') ?></textarea></div>
    <div class="col-md-8"><label class="form-label small text-body-secondary">Foto produk (jpg, png, webp)</label><input type="file" name="foto_file[]" multiple accept="image/jpeg,image/png,image/webp" class="form-control"><div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="hapus_foto" value="1" id="hf<?= $p['id'] ?>"><label class="form-check-label small" for="hf<?= $p['id'] ?>">Hapus foto lama dulu</label></div><div class="form-text">Foto berlaku untuk semua jenis dalam produk induk yang sama.</div></div>
    <div class="col-md-4 d-flex align-items-end"><button class="btn btn-primary w-100">Simpan</button></div>
  </form></div></div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-6">
        <div class="fw-semibold mb-1">Resep per 1 unit</div>
        <table class="table table-sm"><tbody>
        <?php foreach ($items as $i): ?><tr><td><?= e($i['nama']) ?></td><td><?= num($i['qty'], 3) ?> <?= e(sat_resep($i)) ?></td><td><?= rp($i['qty'] * $i['harga'] / faktor($i)) ?></td>
          <td><form method="post"><?= csrf() ?><input type="hidden" name="a" value="resep_hapus"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="bahan_id" value="<?= $i['bahan_id'] ?>"><button class="btn btn-sm btn-outline-danger py-0">x</button></form></td></tr>
        <?php endforeach; if (!$items): ?><tr><td class="text-muted">Resep belum diisi.</td></tr><?php endif; ?></tbody></table>
        <form method="post" class="d-flex gap-1"><?= csrf() ?><input type="hidden" name="a" value="resep"><input type="hidden" name="id" value="<?= $p['id'] ?>">
          <select name="bahan_id" class="form-select form-select-sm"><?php foreach ($bahan as $b): ?><option value="<?= $b['id'] ?>"><?= e($b['nama']) ?> (<?= e(sat_resep($b)) ?>)</option><?php endforeach; ?></select>
          <input name="qty" type="number" step="any" min="0" class="form-control form-control-sm" placeholder="Jumlah" required>
          <button class="btn btn-sm btn-secondary">Simpan</button></form>
      </div>
      <div class="col-md-6">
        <div class="fw-semibold mb-1">Catat produksi</div>
        <form method="post" class="d-flex gap-1 mb-3"><?= csrf() ?><input type="hidden" name="a" value="produksi"><input type="hidden" name="id" value="<?= $p['id'] ?>">
          <input name="jml" type="number" min="1" class="form-control form-control-sm" placeholder="Jumlah dicetak" required><button class="btn btn-success btn-sm text-nowrap">Produksi</button></form>
        <div class="fw-semibold mb-1">Koreksi stok (+ / -) <a href="reject.php" class="small fw-normal">Panel rusak? Catat di Reject</a></div>
        <form method="post" class="d-flex gap-1"><?= csrf() ?><input type="hidden" name="a" value="koreksi"><input type="hidden" name="id" value="<?= $p['id'] ?>">
          <input name="jml" type="number" class="form-control form-control-sm" placeholder="mis. -5 (koreksi hitung ulang)" required><button class="btn btn-outline-secondary btn-sm">Koreksi</button></form>
        <form method="post" class="mt-3" onsubmit="return confirm('Hapus produk ini?')"><?= csrf() ?><input type="hidden" name="a" value="hapus"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-outline-danger btn-sm">Hapus produk</button></form>
      </div>
    </div>
  </div>
</div>
<?php endforeach; foot();
