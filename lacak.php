<?php define('PUBLIC_PAGE', true); require 'inc.php';
// Lacak pesanan tanpa login: cukup kode pesanan + nomor WhatsApp yang dipakai saat memesan.
$o = null; $err = ''; $kode = strtoupper(trim($_POST['kode'] ?? ($_SESSION['last_kode'] ?? ''))); $tel = trim($_POST['telepon'] ?? '');
if (post()) {
    if (($_SESSION['lacak_lock'] ?? 0) > time()) $err = 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.';
    else {
        $o = q('SELECT p.*, pr.nama produk, pr.ukuran, pr.harga FROM pesanan p LEFT JOIN produk pr ON pr.id=p.produk_id WHERE p.kode=? AND p.telepon=?', [$kode, wa_nomor($tel)])->fetch();
        if (!$o) {
            $_SESSION['lacak_gagal'] = ($_SESSION['lacak_gagal'] ?? 0) + 1;
            if ($_SESSION['lacak_gagal'] >= 8) { $_SESSION['lacak_lock'] = time() + 300; $_SESSION['lacak_gagal'] = 0; }
            $err = 'Pesanan tidak ditemukan. Periksa kode dan nomor WhatsApp yang dipakai saat memesan.';
        }
    }
}
head_pembeli('Lacak Pesanan', 'lacak');
$info = ['Menunggu' => ['warning', 25, 'Menunggu konfirmasi admin'], 'Diproses' => ['info', 50, 'Dikonfirmasi dan sedang disiapkan'], 'Dikirim' => ['primary', 75, 'Dalam pengiriman'],
         'Sampai' => ['success', 100, 'Pesanan selesai'], 'Batal' => ['secondary', 0, 'Dibatalkan'], 'Ditolak' => ['danger', 0, 'Ditolak admin. Hubungi kami untuk info lebih lanjut']];
?>
<div class="row justify-content-center"><div class="col-lg-6">
<div class="card mb-3"><div class="card-body">
  <?php if ($err): ?><div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle"></i> <?= e($err) ?></div><?php endif; ?>
  <form method="post" class="row g-2"><?= csrf() ?>
    <div class="col-sm-5"><label class="form-label small text-muted">Kode pesanan</label><input name="kode" class="form-control text-uppercase" value="<?= e($kode) ?>" maxlength="8" placeholder="ABCD2345" required></div>
    <div class="col-sm-7"><label class="form-label small text-muted">No. WhatsApp saat memesan</label><input name="telepon" type="tel" class="form-control" value="<?= e($tel) ?>" placeholder="0812xxxxxxx" required></div>
    <div class="col-12"><button class="btn btn-primary w-100"><i class="bi bi-search"></i> Cek status</button></div>
  </form>
</div></div>
<?php if ($o): [$c, $pct, $ket] = $info[$o['status']] ?? ['secondary', 0, $o['status']]; ?>
<div class="card"><div class="card-header d-flex justify-content-between align-items-center"><span>Pesanan <?= e($o['kode']) ?> <small class="fw-normal text-body-secondary"><?= e($o['dibuat'] ?? '') ?></small></span><span class="badge text-bg-<?= $c ?>"><?= e($o['status']) ?></span></div>
  <div class="card-body">
    <div class="fw-semibold"><?= e($o['produk'] ?? '(produk dihapus)') ?> <small class="text-body-secondary"><?= e($o['ukuran'] ?? '') ?></small></div>
    <div class="small text-body-secondary mb-2"><?= (int)$o['jml'] ?> unit &middot; <?= e($o['layanan'] ?: '-') ?> &middot; <?= e($o['kabupaten'] ?: '-') ?><?= $o['tgl'] ? ' &middot; kirim ' . e($o['tgl']) : '' ?></div>
    <div class="small mb-2"><i class="bi bi-geo-alt"></i> <?= e($o['catatan'] ?: '-') ?></div>
    <div class="mb-2">Estimasi barang: <b><?= rp($o['jml'] * ($o['harga'] ?? 0)) ?></b></div>
    <?php if ($pct): ?><div class="progress mb-1" role="progressbar"><div class="progress-bar bg-<?= $c ?>" style="width:<?= $pct ?>%"></div></div><?php endif; ?>
    <div class="small text-body-secondary"><?= e($ket) ?></div>
  </div>
  <div class="card-footer bg-transparent border-0 pt-0"><a class="btn btn-outline-success btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link('Halo ' . PT_NAMA . ', saya ingin menanyakan pesanan kode ' . $o['kode'] . '.')) ?>"><i class="bi bi-whatsapp"></i> Tanya admin</a></div>
</div>
<?php endif; ?>
</div></div>
<?php foot_pembeli();
