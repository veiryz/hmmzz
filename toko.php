<?php define('PUBLIC_PAGE', true); require 'inc.php';
// Katalog terbuka untuk umum: pembeli boleh memesan langsung tanpa login atau daftar.
$me = $_SESSION['u'] ?? null;
$akun = ($me && $me['role'] === 'pembeli') ? q('SELECT id,nama,telepon,alamat FROM users WHERE id=?', [$me['id']])->fetch() : false;  // akun pembeli (opsional)
$val = ['nama' => $akun['nama'] ?? '', 'telepon' => $akun['telepon'] ?? '', 'alamat' => $akun['alamat'] ?? '', 'jml' => 1, 'tgl' => '', 'kabupaten' => '', 'layanan' => '', 'produk_id' => 0];
$err = '';
if (post() && ($_POST['a'] ?? '') === 'pesan') {
    $p = q('SELECT * FROM produk WHERE id=?', [(int)($_POST['produk_id'] ?? 0)])->fetch();
    $val = ['nama' => trim($_POST['nama'] ?? ''), 'telepon' => trim($_POST['telepon'] ?? ''), 'alamat' => trim($_POST['alamat'] ?? ''), 'jml' => (int)($_POST['jml'] ?? 0),
            'tgl' => $_POST['tgl'] ?? '', 'kabupaten' => $_POST['kabupaten'] ?? '', 'layanan' => $_POST['layanan'] ?? '', 'produk_id' => (int)($_POST['produk_id'] ?? 0)];
    $tgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', $val['tgl']) ? $val['tgl'] : '';
    $tunggu = (int)q("SELECT COUNT(*) c FROM pesanan WHERE status='Menunggu' AND (telepon=? OR (user_id IS NOT NULL AND user_id=?))", [wa_nomor($val['telepon']), (int)($akun['id'] ?? 0)])->fetch()['c'];
    if (!empty($_POST['website'])) back('toko.php');                                   // jebakan bot (kolom tersembunyi)
    elseif (($_SESSION['last_order'] ?? 0) > time() - 15) $err = 'Mohon tunggu beberapa detik sebelum mengirim pesanan lagi.';
    elseif (!$p || $val['jml'] < 1 || $val['jml'] > 100000) $err = 'Pilih produk dan isi jumlah dengan benar.';
    elseif (mb_strlen($val['nama']) < 3) $err = 'Isi nama (minimal 3 karakter).';
    elseif (!preg_match('/^\+?[0-9\s-]{9,16}$/', $val['telepon'])) $err = 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.';
    elseif (mb_strlen($val['alamat']) < 5) $err = 'Isi alamat pengiriman atau lokasi proyek.';
    elseif (!in_array($val['kabupaten'], KABUPATEN, true)) $err = 'Pilih tujuan pengiriman.';
    elseif ($tunggu >= 10) $err = 'Terlalu banyak pesanan yang belum dikonfirmasi. Tunggu konfirmasi admin dulu.';
    else {
        $kode = kode_pesanan();
        q('INSERT INTO pesanan(pelanggan,produk_id,jml,tgl,catatan,kabupaten,layanan,status,user_id,dibuat,telepon,kode) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)',
          [mb_substr($val['nama'], 0, 80), $p['id'], $val['jml'], $tgl, mb_substr($val['alamat'], 0, 300), $val['kabupaten'], in_array($val['layanan'], LAYANAN, true) ? $val['layanan'] : LAYANAN[0], 'Menunggu',
           $akun ? $akun['id'] : null, date('Y-m-d H:i'), wa_nomor($val['telepon']), $kode]);
        $_SESSION['last_order'] = time(); $_SESSION['last_kode'] = $kode;
        back('pesanan_sukses.php');
    }
}
head_pembeli('Katalog Produk', 'toko');
$prod = q('SELECT * FROM produk ORDER BY id')->fetchAll();
?>
<div class="hero mb-4"><div class="hero-in d-flex">
  <div><h4 class="mb-1"><?= $me ? 'Halo, ' . e($me['nama'] ?: $me['username']) . '!' : 'Pesan pagar panel &amp; U-ditch tanpa ribet' ?></h4><div style="opacity:.75"><?= e(PT_BIDANG) ?>. Pengiriman ke seluruh Riau. Pilih produk, isi data, langsung pesan, tanpa daftar atau login.</div></div>
  <a href="<?= wa_link('Halo ' . PT_NAMA . ', saya ingin bertanya tentang produk.') ?>" target="_blank" rel="noopener" class="btn btn-light"><i class="bi bi-whatsapp"></i> Tanya via WhatsApp</a>
</div></div>
<?php
function status_stok($p) { $s = (int)$p['stok']; return $s <= 0 ? ['Pesan dulu (diproduksi)', 'secondary'] : ($s <= $p['stok_min'] ? ['Stok terbatas', 'warning'] : ['Tersedia', 'success']); }
function baris_spek($t) { return array_values(array_filter(array_map('trim', explode("\n", (string)$t)))); }
function harga_html($p) {
    return (float)$p['harga'] > 0 ? '<span class="fs-3 fw-bold text-primary">' . rp($p['harga']) . '</span> <small class="text-body-secondary">/ unit</small>'
        : '<span class="fs-5 fw-semibold text-body-secondary"><i class="bi bi-chat-dots"></i> Harga: hubungi kami</span>';
}

function urut_varian($vars) { usort($vars, function ($a, $b) { $k = fn($x) => (stripos((string)$x['varian'], 'tinggi') === 0 ? '1' : '2') . ($x['varian'] ?: $x['nama']); return strnatcasecmp($k($a), $k($b)); }); return $vars; }

// Semua produk memakai tampilan yang sama. Produk dengan beberapa jenis tampil dengan tombol pilihan jenis.
function panel_produk($judul, $vars) {
    $vars = urut_varian($vars);
    $banyak = count($vars) > 1 || trim((string)($vars[0]['grup'] ?? '')) !== '';
    $v0 = $vars[0]; [$l0, $c0] = status_stok($v0); $spec0 = baris_spek($v0['spesifikasi'] ?? '');
    $fotos = array_values(array_filter(array_map('trim', explode(',', (string)($v0['foto'] ?? '')))));
    $js = array_map(function ($v) use ($banyak) { [$l, $c] = status_stok($v);
        return ['id' => (int)$v['id'], 'varian' => $banyak ? ($v['varian'] ?: $v['nama']) : '', 'ukuran' => (string)$v['ukuran'], 'harga' => (float)$v['harga'], 'html' => harga_html($v), 'lbl' => $l, 'cls' => $c, 'spek' => baris_spek($v['spesifikasi'] ?? '')]; }, $vars); ?>
<div class="card mb-4 panel-produk" data-judul="<?= e($judul) ?>" data-pt="<?= e(PT_NAMA) ?>" data-wa="<?= e(wa_link()) ?>"><div class="card-body p-3 p-md-4"><div class="row g-4">
  <div class="col-12 col-md-5">
    <?php if ($fotos): ?>
    <a href="<?= e($fotos[0]) ?>" data-foto class="d-block ratio ratio-4x3 foto-utama"><img src="<?= e($fotos[0]) ?>" alt="<?= e($judul) ?>"></a>
    <?php if (count($fotos) > 1): ?><div class="d-flex flex-wrap gap-2 mt-2"><?php foreach ($fotos as $i => $f): ?><button type="button" class="thumb<?= $i ? '' : ' active' ?>" data-src="<?= e($f) ?>"><img src="<?= e($f) ?>" alt="Foto <?= $i + 1 ?>" loading="lazy"></button><?php endforeach; ?></div><?php endif; ?>
    <div class="small text-body-secondary mt-2"><i class="bi bi-camera"></i> Ketuk foto untuk memperbesar.</div>
    <?php else: ?><div class="ratio ratio-4x3 foto-kosong"><div><i class="bi bi-box-seam"></i></div></div><?php endif; ?>
  </div>
  <div class="col-12 col-md-7">
    <div class="eyebrow mb-1">Produk beton precast</div>
    <h3 class="mb-2"><?= e($judul) ?></h3>
    <div class="js-harga mb-3"><?= harga_html($v0) ?></div>
    <?php if ($banyak): ?>
    <div class="small text-body-secondary mb-2">Pilih jenis</div>
    <div class="d-flex flex-wrap gap-2 mb-3"><?php foreach ($vars as $i => $v): ?><button type="button" class="varian-btn<?= $i ? '' : ' active' ?>"><?= e($v['varian'] ?: $v['nama']) ?></button><?php endforeach; ?></div>
    <?php endif; ?>
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3"><span class="badge js-stok text-bg-<?= $c0 ?>"><?= $l0 ?></span><span class="small text-body-secondary">Ukuran: <span class="js-ukuran"><?= e($v0['ukuran'] ?: '-') ?></span></span></div>
    <div class="js-spek-wrap spek-box mb-3<?= $spec0 ? '' : ' d-none' ?>"><div class="fw-semibold small mb-1"><i class="bi bi-list-check"></i> Spesifikasi<?= $banyak ? ' jenis ini' : '' ?></div><ul class="small ps-3 mb-0 spek js-spek"><?php foreach ($spec0 as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul></div>
    <div class="d-flex flex-wrap align-items-center gap-3 mb-3"><span class="small text-body-secondary">Jumlah (unit)</span>
      <div class="input-group qty" style="max-width:150px"><button type="button" class="btn btn-outline-secondary" data-q="-1">&minus;</button><input type="number" min="1" value="1" class="form-control text-center"><button type="button" class="btn btn-outline-secondary" data-q="1">+</button></div></div>
    <div class="d-grid d-sm-flex gap-2">
      <button type="button" class="btn btn-primary btn-lg js-beli"><i class="bi bi-cart-plus"></i> <span class="js-beli-teks"><?= (float)$v0['harga'] > 0 ? 'Pesan sekarang' : 'Pesan / tanya harga' ?></span></button>
      <a class="btn btn-outline-success btn-lg js-wa" target="_blank" rel="noopener" href="<?= e(wa_link()) ?>"><i class="bi bi-whatsapp"></i> Tanya via WhatsApp</a>
    </div>
  </div>
</div></div>
<script type="application/json" class="js-data"><?= json_encode($js, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
</div>
<?php }

// Kelompokkan: produk dengan "produk induk" sama jadi satu panel (pilihan jenis), lainnya satu panel sendiri. Urutan mengikuti id.
$daftar = [];
foreach ($prod as $p) { $g = trim((string)($p['grup'] ?? '')); $kunci = $g !== '' ? 'g:' . $g : 'p:' . $p['id'];
    if (!isset($daftar[$kunci])) $daftar[$kunci] = ['judul' => $g !== '' ? $g : $p['nama'], 'vars' => []];
    $daftar[$kunci]['vars'][] = $p; }
foreach ($daftar as $k => $d) $daftar[$k]['vars'] = urut_varian($d['vars']);
?>

<!-- 1. Perkenalan perusahaan -->
<section id="tentang" class="card mb-5"><div class="card-body p-3 p-md-4">
  <div class="eyebrow mb-1">Tentang kami</div>
  <h4 class="mb-3"><?= e(PT_NAMA) ?></h4>
  <?php foreach (PT_PERKENALAN as $i => $t): ?><p class="<?= $i === count(PT_PERKENALAN) - 1 ? 'mb-0' : 'mb-3' ?>"><?= e($t) ?></p><?php endforeach; ?>
</div></section>

<!-- 2. Produk (semua produk sama rata) -->
<section id="produk" class="mb-5">
  <h4 class="mb-3"><i class="bi bi-boxes text-primary"></i> Produk kami</h4>
  <?php foreach ($daftar as $d) panel_produk($d['judul'], $d['vars']); ?>
  <?php if (!$prod): ?><div class="text-body-secondary">Katalog belum tersedia.</div><?php endif; ?>
</section>

<!-- 3. Keunggulan -->
<section id="keunggulan" class="mb-5">
  <h4 class="mb-3"><i class="bi bi-patch-check text-primary"></i> Keunggulan produk</h4>
  <div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-lg-4">
  <?php foreach (PT_KEUNGGULAN as [$ik, $jd, $is]): ?>
    <div class="col"><div class="card h-100 keunggulan"><div class="card-body"><span class="produk-ikon mb-3"><i class="bi bi-<?= e($ik) ?>"></i></span><h6 class="fw-bold mb-1"><?= e($jd) ?></h6><div class="small text-body-secondary"><?= e($is) ?></div></div></div></div>
  <?php endforeach; ?>
  </div>
</section>

<!-- 4. Pemesanan -->
<section id="pemesanan" class="mb-4">
  <h4 class="mb-1"><i class="bi bi-cart-check text-primary"></i> Pemesanan</h4>
  <p class="text-body-secondary mb-3">Pilih produk dan jenis di atas lalu tekan tombol pesan, atau isi formulir ini langsung. Tanpa daftar atau login.</p>
  <div class="row g-3 row-cols-2 row-cols-lg-4 mb-3 langkah">
    <?php foreach ([['1', 'Pilih produk', 'Tentukan jenis dan jumlah.'], ['2', 'Isi data', 'Nama, WhatsApp, dan alamat proyek.'], ['3', 'Konfirmasi', 'Admin menghubungi lewat WhatsApp.'], ['4', 'Kirim / pasang', 'Pesanan diproduksi dan dikirim.']] as [$no, $jd, $is]): ?>
    <div class="col"><div class="d-flex gap-2"><span class="no"><?= $no ?></span><div><div class="fw-semibold small"><?= $jd ?></div><div class="small text-body-secondary"><?= $is ?></div></div></div></div>
    <?php endforeach; ?>
  </div>
  <form method="post" class="card"><?= csrf() ?><input type="hidden" name="a" value="pesan">
    <div style="position:absolute;left:-9999px" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
    <div class="card-body p-3 p-md-4"><div class="row g-3">
      <?php if ($err): ?><div class="col-12"><div class="alert alert-danger py-2 mb-0 small"><i class="bi bi-exclamation-triangle"></i> <?= e($err) ?></div></div><?php endif; ?>
      <div class="col-12 col-md-8"><label class="form-label small text-muted">Produk dan jenis</label>
        <select name="produk_id" class="form-select" required>
        <?php foreach ($daftar as $d): $banyak = count($d['vars']) > 1 || trim((string)($d['vars'][0]['grup'] ?? '')) !== '';
            foreach ($d['vars'] as $v): $lb = $banyak ? $d['judul'] . ' - ' . ($v['varian'] ?: $v['nama']) : $d['judul'] . ($v['ukuran'] ? ' (' . $v['ukuran'] . ')' : ''); ?>
          <option value="<?= (int)$v['id'] ?>" data-harga="<?= (int)$v['harga'] ?>"<?= (int)$v['id'] === (int)$val['produk_id'] ? ' selected' : '' ?>><?= e($lb) ?></option>
        <?php endforeach; endforeach; ?>
        </select></div>
      <div class="col-12 col-md-4"><label class="form-label small text-muted">Jumlah (unit)</label><input name="jml" type="number" min="1" value="<?= (int)($val['jml'] ?: 1) ?>" class="form-control" required></div>
      <div class="col-12 col-md-6"><label class="form-label small text-muted">Nama</label><input name="nama" class="form-control" value="<?= e($val['nama']) ?>" autocomplete="name" required></div>
      <div class="col-12 col-md-6"><label class="form-label small text-muted">No. WhatsApp</label><input name="telepon" type="tel" class="form-control" value="<?= e($val['telepon']) ?>" placeholder="0812xxxxxxx" autocomplete="tel" required></div>
      <div class="col-12 col-md-4"><label class="form-label small text-muted">Tanggal diinginkan</label><input name="tgl" type="date" min="<?= date('Y-m-d') ?>" value="<?= e($val['tgl']) ?>" class="form-control"></div>
      <div class="col-12 col-md-4"><label class="form-label small text-muted">Tujuan</label><select name="kabupaten" class="form-select"><?php foreach (KABUPATEN as $k): ?><option<?= $k === $val['kabupaten'] ? ' selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?></select></div>
      <div class="col-12 col-md-4"><label class="form-label small text-muted">Layanan</label><select name="layanan" class="form-select"><?php foreach (LAYANAN as $l): ?><option<?= $l === $val['layanan'] ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="col-12"><label class="form-label small text-muted">Alamat pengiriman / lokasi proyek</label><textarea name="alamat" rows="2" class="form-control" required><?= e($val['alamat']) ?></textarea></div>
      <div class="col-12"><div class="alert alert-primary py-2 mb-0 small">Estimasi harga barang: <b id="est">-</b><br>Belum termasuk ongkos kirim dan jasa pasang. Harga akhir dikonfirmasi admin lewat WhatsApp.</div></div>
      <div class="col-12"><button class="btn btn-primary btn-lg w-100"><i class="bi bi-send"></i> Kirim pesanan</button></div>
    </div></div>
  </form>
</section>

<div class="modal fade" id="mFoto" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content bg-transparent border-0"><button type="button" class="btn-close btn-close-white ms-auto mb-2" data-bs-dismiss="modal"></button><img id="fotoBesar" src="" alt="" class="img-fluid rounded-3"></div></div></div>

<script>window.addEventListener('load', function () {
var fm = document.getElementById('pemesanan'), sel = fm.querySelector('[name=produk_id]'), jmlF = fm.querySelector('[name=jml]');
function est() { var o = sel.options[sel.selectedIndex], h = o ? +o.dataset.harga : 0, j = parseInt(jmlF.value) || 0;
  document.getElementById('est').textContent = h > 0 ? 'Rp ' + (j * h).toLocaleString('id-ID') : 'dikonfirmasi admin lewat WhatsApp'; }
sel.addEventListener('change', est); jmlF.addEventListener('input', est); est();
<?php if ($err): ?>fm.scrollIntoView();<?php endif; ?>

var fotoM = document.getElementById('mFoto'), fotoI = document.getElementById('fotoBesar');
document.querySelectorAll('[data-foto]').forEach(function (a) { a.addEventListener('click', function (ev) { ev.preventDefault(); fotoI.src = a.getAttribute('href'); bootstrap.Modal.getOrCreateInstance(fotoM).show(); }); });

document.querySelectorAll('.panel-produk').forEach(function (pn) {
  var data = JSON.parse(pn.querySelector('.js-data').textContent), chips = pn.querySelectorAll('.varian-btn'), idx = 0,
      qty = pn.querySelector('.qty input'), wa = pn.querySelector('.js-wa');
  function jml() { return Math.max(1, parseInt(qty.value) || 1); }
  function pilih(i) {
    idx = i; var v = data[i]; chips.forEach(function (c, k) { c.classList.toggle('active', k === i); });
    pn.querySelector('.js-harga').innerHTML = v.html;
    var st = pn.querySelector('.js-stok'); st.textContent = v.lbl; st.className = 'badge js-stok text-bg-' + v.cls;
    pn.querySelector('.js-ukuran').textContent = v.ukuran || '-';
    var ul = pn.querySelector('.js-spek'); ul.innerHTML = ''; v.spek.forEach(function (t) { var li = document.createElement('li'); li.textContent = t; ul.appendChild(li); });
    pn.querySelector('.js-spek-wrap').classList.toggle('d-none', !v.spek.length);
    pn.querySelector('.js-beli-teks').textContent = v.harga > 0 ? 'Pesan sekarang' : 'Pesan / tanya harga';
    wa.href = pn.dataset.wa + '?text=' + encodeURIComponent('Halo ' + pn.dataset.pt + ', saya ingin bertanya tentang ' + pn.dataset.judul + (v.varian ? ' (' + v.varian + ')' : '') + '.');
  }
  chips.forEach(function (c, k) { c.addEventListener('click', function () { pilih(k); }); });
  pn.querySelectorAll('[data-q]').forEach(function (b) { b.addEventListener('click', function () { qty.value = Math.max(1, jml() + (+b.dataset.q)); }); });
  pn.querySelectorAll('.thumb').forEach(function (t) { t.addEventListener('click', function () {
    var a = pn.querySelector('.foto-utama'); a.href = t.dataset.src; a.querySelector('img').src = t.dataset.src;
    pn.querySelectorAll('.thumb').forEach(function (x) { x.classList.toggle('active', x === t); }); }); });
  pn.querySelector('.js-beli').addEventListener('click', function () {
    sel.value = data[idx].id; jmlF.value = jml(); est();
    fm.scrollIntoView({ behavior: 'smooth' }); setTimeout(function () { fm.querySelector('[name=nama]').focus({ preventScroll: true }); }, 600);
  });
  pilih(0);
});
});</script>
<?php foot_pembeli();
