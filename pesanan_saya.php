<?php define('PAGE_PEMBELI', true); require 'inc.php';
$me = $_SESSION['u'];
if (post() && ($_POST['a'] ?? '') === 'batal') {
    $n = q("UPDATE pesanan SET status='Batal' WHERE id=? AND user_id=? AND status='Menunggu'", [(int)($_POST['id'] ?? 0), $me['id']])->rowCount();
    flash($n ? 'Pesanan dibatalkan.' : 'Pesanan tidak bisa dibatalkan karena sudah dikonfirmasi admin. Hubungi kami lewat WhatsApp.', $n ? 'success' : 'warning');
    back('pesanan_saya.php');
}
head_pembeli('Pesanan Saya', 'pesanan_saya');
$list = q('SELECT p.*, pr.nama produk, pr.ukuran, pr.harga FROM pesanan p LEFT JOIN produk pr ON pr.id=p.produk_id WHERE p.user_id=? ORDER BY p.id DESC', [$me['id']])->fetchAll();
$info = ['Menunggu' => ['warning', 25, 'Menunggu konfirmasi admin'], 'Diproses' => ['info', 50, 'Dikonfirmasi dan sedang disiapkan'], 'Dikirim' => ['primary', 75, 'Dalam pengiriman'],
         'Sampai' => ['success', 100, 'Pesanan selesai'], 'Batal' => ['secondary', 0, 'Dibatalkan'], 'Ditolak' => ['danger', 0, 'Ditolak admin. Hubungi kami untuk info lebih lanjut']];
if (!$list): ?>
  <div class="card"><div class="card-body text-center py-5"><i class="bi bi-receipt fs-1 text-body-secondary"></i><p class="text-body-secondary mt-2">Belum ada pesanan.</p><a href="toko.php" class="btn btn-primary">Lihat katalog</a></div></div>
<?php endif; ?>
<div class="row g-3">
<?php foreach ($list as $o): [$c, $pct, $ket] = $info[$o['status']] ?? ['secondary', 0, $o['status']]; ?>
  <div class="col-lg-6"><div class="card h-100">
    <div class="card-header d-flex justify-content-between align-items-center"><span>Pesanan #<?= $o['id'] ?> <small class="fw-normal text-body-secondary"><?= e($o['dibuat'] ?? '') ?></small></span><span class="badge text-bg-<?= $c ?>"><?= e($o['status']) ?></span></div>
    <div class="card-body">
      <div class="fw-semibold"><?= e($o['produk'] ?? '(produk dihapus)') ?> <small class="text-body-secondary"><?= e($o['ukuran'] ?? '') ?></small></div>
      <div class="small text-body-secondary mb-2"><?= $o['jml'] ?> unit &middot; <?= e($o['layanan'] ?: '-') ?> &middot; <?= e($o['kabupaten'] ?: '-') ?><?= $o['tgl'] ? ' &middot; kirim ' . e($o['tgl']) : '' ?></div>
      <div class="small mb-2"><i class="bi bi-geo-alt"></i> <?= e($o['catatan'] ?: '-') ?></div>
      <div class="mb-2">Estimasi barang: <b><?= rp($o['jml'] * ($o['harga'] ?? 0)) ?></b></div>
      <?php if ($pct): ?><div class="progress mb-1" role="progressbar"><div class="progress-bar bg-<?= $c ?>" style="width:<?= $pct ?>%"></div></div><?php endif; ?>
      <div class="small text-body-secondary"><?= e($ket) ?></div>
    </div>
    <?php if ($o['status'] === 'Menunggu'): ?><div class="card-footer bg-transparent border-0 pt-0"><form method="post" onsubmit="return confirm('Batalkan pesanan ini?')"><?= csrf() ?><input type="hidden" name="a" value="batal"><input type="hidden" name="id" value="<?= $o['id'] ?>"><button class="btn btn-outline-danger btn-sm">Batalkan pesanan</button></form></div><?php endif; ?>
  </div></div>
<?php endforeach; ?>
</div>
<?php foot_pembeli();
