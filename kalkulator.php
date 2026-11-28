<?php require 'inc.php'; head('Kalkulator Penawaran', 'kalkulator');
$prod = q('SELECT * FROM produk ORDER BY nama')->fetchAll();
$iU = 0; foreach ($prod as $i => $p) if (stripos($p['nama'], 'ditch') !== false) { $iU = $i; break; }
function opts($prod, $sel) { foreach ($prod as $i => $p) echo '<option data-h="' . (int)$p['harga'] . '"' . ($i === $sel ? ' selected' : '') . '>' . e($p['nama'] . ' ' . $p['ukuran']) . '</option>'; }
function f($id, $label, $val, $step = '1', $col = 'col-6 col-md-4 keep2') { echo '<div class="' . $col . '"><label class="form-label small text-body-secondary">' . $label . '</label><input id="' . $id . '" type="number" min="0" step="' . $step . '" value="' . $val . '" class="form-control"></div>'; }
?>
<div class="row g-3"><div class="col-xl-6">
<ul class="nav nav-pills mb-3" id="mode">
  <li class="nav-item"><button class="nav-link active" data-m="pagar"><i class="bi bi-border-all"></i> Pagar panel beton</button></li>
  <li class="nav-item"><button class="nav-link" data-m="parit"><i class="bi bi-layout-sidebar-inset"></i> Parit beton (U-ditch)</button></li>
</ul>
<div class="card border-0 shadow-sm rounded-4 mb-3"><div class="card-header">Kebutuhan proyek</div><div class="card-body"><div class="row g-2">
  <div class="col-12"><label class="form-label small text-body-secondary">Pelanggan / proyek</label><input id="cust" class="form-control" placeholder="Bpk. Andi / Perumahan Griya"></div>
  <div id="g-pagar" class="col-12"><div class="row g-2">
    <?php f('pjg', 'Panjang pagar (m)', 50); f('lbr', 'Lebar 1 panel (m)', 2, '0.1'); f('susun', 'Susunan panel ke atas', 4); ?>
    <div class="col-md-6"><label class="form-label small text-body-secondary">Produk panel</label><select id="selP" class="form-select"><?php opts($prod, 0); ?></select></div>
    <div class="col-md-6"><label class="form-label small text-body-secondary">Produk tiang</label><select id="selT" class="form-select"><?php opts($prod, min(1, count($prod) - 1)); ?></select></div>
    <?php f('hP', 'Harga panel (Rp)', 0); f('hT', 'Harga tiang (Rp)', 0); ?>
  </div></div>
  <div id="g-parit" class="col-12 d-none"><div class="row g-2">
    <?php f('ppj', 'Panjang parit (m)', 100); f('plu', 'Panjang 1 unit (m)', 1, '0.1'); ?>
    <div class="col-md-6"><label class="form-label small text-body-secondary">Produk U-ditch</label><select id="selU" class="form-select"><?php opts($prod, $iU); ?></select></div>
    <?php f('hU', 'Harga / unit (Rp)', 0); ?>
  </div></div>
  <?php f('waste', 'Cadangan pecah (%)', 3); f('kap', 'Muatan truk (unit)', 80); f('ongkir', 'Ongkos / trip (Rp)', 600000); f('pasang', 'Jasa pasang / m (Rp)', 0); f('disc', 'Diskon (%)', 0); f('ppn', 'PPN (%)', 0); ?>
</div></div></div></div>
<div class="col-xl-6">
<div class="card border-0 shadow-sm rounded-4 mb-3"><div class="card-header">Rincian</div><div class="card-body p-0"><table class="table mb-0" id="rinci"></table></div></div>
<div class="card border-0 shadow-sm rounded-4"><div class="card-header">Teks penawaran</div><div class="card-body"><textarea id="teks" class="form-control font-monospace" rows="12" readonly></textarea>
  <div class="d-flex flex-wrap gap-2 mt-2">
    <button class="btn btn-primary" onclick="document.getElementById('teks').select();document.execCommand('copy')"><i class="bi bi-clipboard"></i> Salin teks</button>
    <a id="wa" class="btn btn-success" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> Kirim lewat WhatsApp</a>
  </div></div></div>
</div></div>
<script>
const PT = <?= json_encode(['nama' => PT_NAMA, 'bidang' => PT_BIDANG, 'alamat' => PT_ALAMAT, 'wa' => PT_WA], JSON_UNESCAPED_UNICODE) ?>;
const $ = i => document.getElementById(i), n = i => Math.max(0, parseFloat($(i).value) || 0);
const rp = x => 'Rp ' + Math.round(x).toLocaleString('id-ID');
let mode = 'pagar';
function isiHarga() { $('hP').value = $('selP').selectedOptions[0].dataset.h; $('hT').value = $('selT').selectedOptions[0].dataset.h; $('hU').value = $('selU').selectedOptions[0].dataset.h; hitung(); }
function hitung() {
  let rows, judul, pj;
  if (mode === 'pagar') {
    pj = n('pjg'); const lbr = n('lbr') || 1, susun = Math.max(1, n('susun'));
    const seksi = Math.ceil(pj / lbr), panel = Math.ceil(seksi * susun * (1 + n('waste') / 100)), tiang = pj > 0 ? seksi + 1 : 0;
    const trip = panel > 0 ? Math.ceil(panel / Math.max(1, n('kap'))) : 0;
    rows = [[`Panel (${panel} pcs, termasuk cadangan)`, panel * n('hP')], [`Tiang (${tiang} pcs)`, tiang * n('hT')], [`Ongkos kirim (${trip} trip)`, trip * n('ongkir')]];
    judul = `PENAWARAN PAGAR PANEL BETON\nPanjang pagar: ${pj} m (${susun} susun)`;
  } else {
    pj = n('ppj'); const lu = n('plu') || 1, unit = Math.ceil(pj / lu * (1 + n('waste') / 100));
    const trip = unit > 0 ? Math.ceil(unit / Math.max(1, n('kap'))) : 0;
    rows = [[`U-ditch (${unit} unit, termasuk cadangan)`, unit * n('hU')], [`Ongkos kirim (${trip} trip)`, trip * n('ongkir')]];
    judul = `PENAWARAN PARIT BETON (U-DITCH)\nPanjang parit: ${pj} m`;
  }
  if (n('pasang')) rows.push([`Jasa pasang (${pj} m)`, pj * n('pasang')]);
  const sub = rows.reduce((a, r) => a + r[1], 0), d = sub * n('disc') / 100, pp = (sub - d) * n('ppn') / 100, tot = sub - d + pp;
  rows.push(['Subtotal', sub]); if (d) rows.push([`Diskon ${n('disc')}%`, -d]); if (pp) rows.push([`PPN ${n('ppn')}%`, pp]);
  $('rinci').innerHTML = rows.map(r => `<tr><td>${r[0]}</td><td class="text-end">${rp(r[1])}</td></tr>`).join('') + `<tr class="table-primary fw-bold"><td>TOTAL</td><td class="text-end">${rp(tot)}</td></tr>`;
  const t = `${PT.nama.toUpperCase()}\n${PT.bidang}\n${PT.alamat}\n\n${judul}\nKepada: ${$('cust').value || '-'}\nTanggal: ${new Date().toLocaleDateString('id-ID')}\n\n` + rows.map(r => `${r[0]}: ${rp(r[1])}`).join('\n') + `\nTOTAL: ${rp(tot)}\n\nHarga dapat berubah sewaktu-waktu. Info dan pemesanan: WhatsApp ${PT.wa}. Terima kasih.`;
  $('teks').value = t; $('wa').href = 'https://wa.me/?text=' + encodeURIComponent(t);
}
document.querySelectorAll('input').forEach(i => i.addEventListener('input', hitung));
['selP', 'selT', 'selU'].forEach(i => $(i).onchange = isiHarga);
document.querySelectorAll('#mode button').forEach(b => b.onclick = () => {
  mode = b.dataset.m; document.querySelectorAll('#mode button').forEach(x => x.classList.toggle('active', x === b));
  $('g-pagar').classList.toggle('d-none', mode !== 'pagar'); $('g-parit').classList.toggle('d-none', mode !== 'parit'); hitung();
});
isiHarga();
</script>
<?php foot();
