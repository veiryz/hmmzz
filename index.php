<?php require 'inc.php'; head('Dashboard', 'index');
$u = $_SESSION['u'];
$menunggu = (int)q("SELECT COUNT(*) c FROM pesanan WHERE status='Menunggu'")->fetch()['c'];
$produk = q('SELECT * FROM produk ORDER BY nama')->fetchAll();
$bahan  = q('SELECT * FROM bahan ORDER BY nama')->fetchAll();
$aktif  = q("SELECT p.*, pr.nama produk FROM pesanan p LEFT JOIN produk pr ON pr.id=p.produk_id WHERE p.status IN ('Diproses','Dikirim') ORDER BY p.tgl")->fetchAll();
$lowP = count(array_filter($produk, fn($p) => $p['stok'] <= $p['stok_min']));
$lowB = count(array_filter($bahan, fn($b) => $b['stok'] <= $b['stok_min']));
$tot  = array_sum(array_column($produk, 'stok'));
$jam  = (int)date('G'); $sapa = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
function bar($v, $min) {
    $pct = min(100, round($v / max($min * 3, 1) * 100));
    $c = $v <= $min ? 'danger' : ($v <= $min * 1.5 ? 'warning' : 'success');
    return '<div class="progress" role="progressbar" style="height:8px"><div class="progress-bar bg-' . $c . '" style="width:' . $pct . '%"></div></div>';
}
$stat = [['Unit produk jadi', $tot, 'box-seam', 'primary'], ['Produk menipis', $lowP, 'exclamation-triangle', $lowP ? 'danger' : 'success'],
         ['Bahan menipis', $lowB, 'bricks', $lowB ? 'danger' : 'success'], ['Pesanan aktif', count($aktif), 'truck', 'warning']];
?>
<?php if ($menunggu): ?><div class="alert alert-info border-0 shadow-sm d-flex justify-content-between align-items-center"><span><i class="bi bi-bell"></i> Ada <b><?= $menunggu ?></b> pesanan online yang menunggu konfirmasi.</span><a href="pesanan.php" class="btn btn-sm btn-primary">Lihat pesanan</a></div><?php endif; ?>
<div class="hero mb-4"><div class="hero-in d-flex">
  <div><h4 class="fw-bold mb-1"><?= $sapa ?>, <?= e($u['nama'] ?: $u['username']) ?>!</h4><div class="opacity-75">Ringkasan produksi, stok, dan pesanan hari ini.</div></div>
  <div class="d-flex flex-wrap gap-2">
    <a href="produk.php" class="btn btn-light"><i class="bi bi-hammer"></i> Catat produksi</a>
    <a href="pesanan.php" class="btn btn-info"><i class="bi bi-plus-lg"></i> Pesanan baru</a>
    <a href="kalkulator.php" class="btn btn-outline-light"><i class="bi bi-calculator"></i> Buat penawaran</a>
  </div>
</div></div>

<div class="row g-3 mb-4">
<?php foreach ($stat as $s): ?>
  <div class="col-12 col-sm-6 col-xl-3"><div class="card stat stat-<?= $s[3] ?> h-100"><div class="card-body d-flex align-items-center gap-3">
    <span class="d-inline-flex rounded-circle bg-<?= $s[3] ?>-subtle text-<?= $s[3] ?>-emphasis p-3 fs-4 lh-1"><i class="bi bi-<?= $s[2] ?>"></i></span>
    <div><div class="fs-3 fw-bold lh-1"><?= e($s[1]) ?></div><small class="text-body-secondary"><?= e($s[0]) ?></small></div>
  </div></div></div>
<?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-lg-4"><div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-header bg-transparent border-0 fw-semibold pt-3"><i class="bi bi-box-seam text-primary"></i> Stok produk jadi</div><div class="card-body pt-0">
    <?php foreach ($produk as $p): ?>
      <div class="mb-3"><div class="d-flex justify-content-between mb-1"><span><?= e($p['nama']) ?> <small class="text-body-secondary"><?= e($p['ukuran']) ?></small></span><b><?= $p['stok'] ?></b></div><?= bar($p['stok'], $p['stok_min']) ?></div>
    <?php endforeach; if (!$produk) echo '<div class="text-body-secondary">Belum ada produk.</div>'; ?>
  </div></div></div>
  <div class="col-lg-4"><div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-header bg-transparent border-0 fw-semibold pt-3"><i class="bi bi-bricks text-danger"></i> Stok bahan baku</div><div class="card-body pt-0">
    <?php foreach ($bahan as $b): ?>
      <div class="mb-3"><div class="d-flex justify-content-between mb-1"><span><?= e($b['nama']) ?></span><b><?= num($b['stok']) ?> <small class="fw-normal text-body-secondary"><?= e($b['satuan']) ?></small></b></div><?= bar($b['stok'], $b['stok_min']) ?></div>
    <?php endforeach; if (!$bahan) echo '<div class="text-body-secondary">Belum ada bahan.</div>'; ?>
  </div></div></div>
  <div class="col-lg-4"><div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-header bg-transparent border-0 fw-semibold pt-3"><i class="bi bi-truck text-primary"></i> Pesanan aktif</div>
    <ul class="list-group list-group-flush rounded-bottom-4">
    <?php foreach ($aktif as $o): ?>
      <li class="list-group-item d-flex justify-content-between align-items-start"><div><div class="fw-semibold"><?= e($o['pelanggan']) ?></div><small class="text-body-secondary"><?= $o['jml'] ?> x <?= e($o['produk']) ?> | <?= e($o['kabupaten'] ?: '-') ?> | kirim <?= e($o['tgl'] ?: '-') ?></small></div>
        <span class="badge rounded-pill text-bg-<?= $o['status'] === 'Dikirim' ? 'primary' : 'warning' ?>"><?= e($o['status']) ?></span></li>
    <?php endforeach; if (!$aktif): ?><li class="list-group-item text-body-secondary">Tidak ada pesanan aktif.</li><?php endif; ?>
    </ul></div></div>
</div>
<?php foot();
