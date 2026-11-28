<?php define('PUBLIC_PAGE', true); require 'inc.php';
// Ringkasan setelah pesan (tanpa login). Hanya pesanan yang baru dibuat di sesi ini yang tampil.
$kode = $_SESSION['last_kode'] ?? '';
$o = $kode ? q('SELECT p.*, pr.nama produk, pr.ukuran, pr.harga FROM pesanan p LEFT JOIN produk pr ON pr.id=p.produk_id WHERE p.kode=?', [$kode])->fetch() : false;
if (!$o) back('toko.php');
head_pembeli('Pesanan Terkirim', 'toko');
$wa = "Halo " . PT_NAMA . ", saya ingin konfirmasi pesanan.\nKode: {$o['kode']}\nNama: {$o['pelanggan']}\nProduk: {$o['produk']} {$o['ukuran']}\nJumlah: {$o['jml']} unit\nTujuan: {$o['kabupaten']} ({$o['layanan']})\nAlamat: {$o['catatan']}";
?>
<div class="row justify-content-center"><div class="col-lg-7">
<div class="card"><div class="card-body text-center p-4 p-md-5">
  <i class="bi bi-check-circle-fill text-success" style="font-size:3.5rem"></i>
  <h4 class="mt-2">Pesanan terkirim!</h4>
  <p class="text-body-secondary">Admin akan menghubungi Anda lewat WhatsApp di <b><?= e($o['telepon']) ?></b> untuk konfirmasi harga akhir, ongkos kirim, dan jadwal.</p>
  <div class="border rounded-3 p-3 my-3 d-inline-block">
    <div class="small text-body-secondary">Kode pesanan</div>
    <div class="fs-2 fw-bold text-primary" style="letter-spacing:.15em"><?= e($o['kode']) ?></div>
  </div>
  <div class="text-start small border rounded-3 p-3 mb-3">
    <div><b><?= e($o['produk']) ?></b> <?= e($o['ukuran']) ?> &middot; <?= (int)$o['jml'] ?> unit</div>
    <div><?= e($o['layanan']) ?> &middot; <?= e($o['kabupaten']) ?><?= $o['tgl'] ? ' &middot; kirim ' . e($o['tgl']) : '' ?></div>
    <div><i class="bi bi-geo-alt"></i> <?= e($o['catatan']) ?></div>
    <div class="mt-1">Estimasi barang: <b><?= rp($o['jml'] * ($o['harga'] ?? 0)) ?></b> <span class="text-body-secondary">(belum termasuk ongkir/jasa pasang)</span></div>
  </div>
  <p class="small text-body-secondary">Simpan kode di atas. Dengan kode dan nomor WhatsApp, Anda bisa melacak status pesanan kapan saja di menu Lacak Pesanan.</p>
  <div class="d-flex flex-wrap gap-2 justify-content-center">
    <a href="<?= e(wa_link($wa)) ?>" target="_blank" rel="noopener" class="btn btn-success"><i class="bi bi-whatsapp"></i> Konfirmasi via WhatsApp</a>
    <a href="lacak.php" class="btn btn-outline-primary"><i class="bi bi-search"></i> Lacak pesanan</a>
    <a href="toko.php" class="btn btn-outline-secondary">Kembali ke katalog</a>
  </div>
</div></div>
</div></div>
<?php foot_pembeli();
