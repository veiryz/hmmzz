<?php define('PUBLIC_PAGE', true); require 'inc.php';
$u = $_SESSION['u'] ?? null;
$pembeli = $u && $u['role'] === 'pembeli';
$pesanUrl = $pembeli ? 'toko.php' : ($u ? 'index.php' : 'daftar.php');
$prod = q('SELECT * FROM produk ORDER BY nama')->fetchAll();
?><!DOCTYPE html><html lang="id" data-bs-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(PT_NAMA) ?> - Pagar Panel Beton dan Parit Beton Precast Pekanbaru</title>
<meta name="description" content="<?= e(PT_BIDANG) ?>. Pengiriman ke seluruh Riau.">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="icon" href="assets/logo.png"><link rel="stylesheet" href="assets/style.css?v=<?= @filemtime(__DIR__ . '/assets/style.css') ?>">
<style>html{scroll-behavior:smooth}section[id]{scroll-margin-top:72px}</style>
</head><body class="ljb">
<nav class="navbar navbar-expand-md ljb-top sticky-top" data-bs-theme="dark"><div class="container">
  <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="beranda.php"><img src="assets/logo.png" width="34" height="34" class="rounded-2 bg-white p-1" alt=""> Lestari Jaya Beton</a>
  <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nv"><span class="navbar-toggler-icon"></span></button>
  <div class="collapse navbar-collapse" id="nv">
    <ul class="navbar-nav me-auto"><li class="nav-item"><a class="nav-link" href="#produk">Produk</a></li><li class="nav-item"><a class="nav-link" href="#cara">Cara pesan</a></li><li class="nav-item"><a class="nav-link" href="#kontak">Kontak</a></li></ul>
    <div class="d-flex gap-2">
    <?php if ($u): ?><a href="<?= $pembeli ? 'toko.php' : 'index.php' ?>" class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-in-right"></i> Buka <?= $pembeli ? 'portal pembeli' : 'panel admin' ?></a>
    <?php else: ?><a href="login.php" class="btn btn-outline-light btn-sm">Masuk</a><a href="daftar.php" class="btn btn-primary btn-sm">Daftar</a><?php endif; ?>
    </div>
  </div></div></nav>

<header class="hero rounded-0"><div class="container py-5"><div class="row align-items-center g-4 py-lg-4">
  <div class="col-lg-7">
    <div class="eyebrow mb-2">Beton precast Pekanbaru</div>
    <h1 class="text-white display-5 mb-3">Pagar panel dan parit beton, langsung dari pabrik.</h1>
    <p class="lead mb-4" style="opacity:.8"><?= e(PT_BIDANG) ?>. Cek katalog dan harga, ajukan pesanan lewat akun, lalu pantau statusnya sampai barang tiba.</p>
    <div class="d-flex flex-wrap gap-2 mb-4"><a href="#produk" class="btn btn-light btn-lg">Lihat produk</a><a href="<?= $pesanUrl ?>" class="btn btn-primary btn-lg"><?= $u ? 'Buka portal' : 'Daftar dan pesan' ?></a></div>
    <span class="chip"><i class="bi bi-truck"></i> Kirim se-Riau</span><span class="chip"><i class="bi bi-tools"></i> Jasa pemasangan</span><span class="chip"><i class="bi bi-award"></i> Pengalaman 10+ tahun</span><span class="chip"><i class="bi bi-whatsapp"></i> Konsultasi via WhatsApp</span>
  </div>
  <div class="col-lg-5 d-none d-lg-flex justify-content-center"><div class="bg-white rounded-5 p-4 shadow-lg"><img src="assets/logo.png" alt="Logo Lestari Jaya Beton" width="240" height="240"></div></div>
</div></div></header>

<section id="produk" class="container py-5">
  <div class="eyebrow">Katalog</div><h2 class="mb-4">Produk kami</h2>
  <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
  <?php foreach ($prod as $p): $s = (int)$p['stok'];
      [$lbl, $cls] = $s <= 0 ? ['Pesan dulu (diproduksi)', 'secondary'] : ($s <= $p['stok_min'] ? ['Stok terbatas', 'warning'] : ['Tersedia', 'success']); ?>
    <div class="col"><div class="card produk-card h-100"><div class="card-body d-flex flex-column">
      <div class="d-flex justify-content-between align-items-start mb-3"><span class="produk-ikon"><i class="bi bi-box-seam"></i></span><span class="badge text-bg-<?= $cls ?>"><?= $lbl ?></span></div>
      <h5 class="mb-0"><?= e($p['nama']) ?></h5><div class="text-body-secondary small mb-3">Ukuran <?= e($p['ukuran'] ?: '-') ?></div>
      <div class="fs-4 fw-bold text-primary mt-auto"><?= rp($p['harga']) ?> <small class="fs-6 fw-normal text-body-secondary">/ unit</small></div>
      <a href="<?= $pesanUrl ?>" class="btn btn-primary w-100 mt-3"><i class="bi bi-cart-plus"></i> Pesan</a>
    </div></div></div>
  <?php endforeach; if (!$prod): ?><div class="col-12 text-body-secondary">Katalog belum tersedia.</div><?php endif; ?>
  </div>
  <p class="small text-body-secondary mt-3 mb-0">Harga belum termasuk ongkos kirim dan jasa pemasangan. Harga akhir dikonfirmasi admin.</p>
</section>

<section id="cara" class="py-5" style="background:rgba(100,116,139,.08)"><div class="container">
  <div class="eyebrow">Mudah</div><h2 class="mb-4">Cara memesan</h2>
  <div class="row g-3">
  <?php foreach ([['Daftar akun', 'Buat akun pembeli dengan nama dan nomor WhatsApp.', 'person-plus'], ['Pilih dan pesan', 'Pilih produk, jumlah, tujuan, dan layanan antar atau antar + pasang.', 'cart-check'],
                  ['Dikonfirmasi admin', 'Admin mengecek stok dan menghubungi Anda lewat WhatsApp.', 'chat-dots'], ['Barang dikirim', 'Pantau status pesanan sampai barang tiba di lokasi.', 'truck']] as $i => $st): ?>
    <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body"><span class="produk-ikon mb-3"><i class="bi bi-<?= $st[2] ?>"></i></span><h6 class="mb-1"><?= $i + 1 ?>. <?= $st[0] ?></h6><p class="small text-body-secondary mb-0"><?= $st[1] ?></p></div></div></div>
  <?php endforeach; ?>
  </div>
</div></section>

<section id="kontak" class="container py-5">
  <div class="row g-4 align-items-center"><div class="col-lg-7">
    <div class="eyebrow">Hubungi kami</div><h2 class="mb-3">Butuh konsultasi atau penawaran?</h2>
    <p class="text-body-secondary mb-1"><i class="bi bi-geo-alt"></i> <?= e(PT_ALAMAT) ?></p>
    <p class="text-body-secondary"><i class="bi bi-whatsapp"></i> <?= e(PT_WA) ?></p>
    <a href="<?= wa_link('Halo ' . PT_NAMA . ', saya ingin meminta penawaran.') ?>" target="_blank" rel="noopener" class="btn btn-primary btn-lg"><i class="bi bi-whatsapp"></i> Chat WhatsApp</a>
  </div></div>
</section>
<footer class="py-4 text-center small text-white" style="background:var(--ink)">&copy; <?= date('Y') ?> <?= e(PT_NAMA) ?> &middot; Pekanbaru, Riau <span class="mx-2">|</span> <a class="link-light" href="login.php">Masuk</a></footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
