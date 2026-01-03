<?php
session_start();

/* ========= GUARD ========= */
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if (!isset($_SESSION['productsById'])) {
  // kalau user buka payment.php tanpa lewat halaman produk
  header("Location: index.php");
  exit;
}

/* ========= LOAD CHECKOUT ========= */
$productsById = $_SESSION['productsById'];

if (!isset($_SESSION['checkout'])) {
  // kalau belum checkout, coba bentuk dari cart
  if (count($_SESSION['cart']) === 0) {
    header("Location: index.php");
    exit;
  }

  // bikin checkout minimal
  $total = 0;
  foreach ($_SESSION['cart'] as $id => $qty) {
    if (!isset($productsById[$id])) continue;
    $total += $productsById[$id]['price'] * $qty;
  }

  $_SESSION['checkout'] = [
    'items' => $_SESSION['cart'],
    'total' => $total,
    'shipping' => 0,
    'message' => '',
    'address' => [
      'name' => '',
      'phone' => '',
      'address' => ''
    ],
    'payment' => [
      'method' => 'qris',   // qris|ewallet|bank
      'channel' => 'qris'   // qris|ovo|dana|gopay|bca|bni|bri|mandiri|dll
    ]
  ];
}

/* ========= HELPERS ========= */
function rupiah($n){ return "Rp " . number_format((int)$n,0,',','.'); }

$orderStatuses = ['Belum Checkout','Menunggu Pembayaran','Dikemas','Dikirim','Selesai'];

/* ========= DEFAULTS ========= */
if (!isset($_SESSION['points_total'])) $_SESSION['points_total'] = 0;

$checkout = &$_SESSION['checkout'];
$items = $checkout['items'] ?? [];
$shipping = (int)($checkout['shipping'] ?? 0);

/* ========= SUBTOTAL (real from items) ========= */
$subtotal = 0;
foreach ($items as $id => $qty) {
  if (!isset($productsById[$id])) continue;
  $subtotal += $productsById[$id]['price'] * (int)$qty;
}
$total = $subtotal + $shipping;

// points: tiap Rp 100.000 = 1 poin
$pointsEarned = (int) floor($total / 100000);

/* ========= POST HANDLERS ========= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $do = $_POST['do'] ?? '';

  if ($do === 'save_address') {
    $checkout['address']['name'] = trim($_POST['name'] ?? '');
    $checkout['address']['phone'] = trim($_POST['phone'] ?? '');
    $checkout['address']['address'] = trim($_POST['address'] ?? '');
    $checkout['message'] = trim($_POST['message'] ?? $checkout['message']);

    // simpan juga total terbaru
    $checkout['total'] = $subtotal;
    header("Location: payment.php?saved=1");
    exit;
  }

  if ($do === 'save_payment') {
    $method = $_POST['method'] ?? 'qris';
    $channel = $_POST['channel'] ?? 'qris';

    // COD dilarang
    if ($method === 'cod') $method = 'qris';

    $checkout['payment'] = [
      'method' => $method,
      'channel' => $channel
    ];
    header("Location: payment.php");
    exit;
  }
}

/* ========= QRIS DYNAMIC (20 minutes) ========= */
$regen = isset($_GET['regen']) ? 1 : 0;

if (!isset($_SESSION['qris']) || $regen === 1) {
  $_SESSION['qris'] = [
    'expires_at' => time() + (20 * 60),
    'payload' => json_encode([
      'merchant' => 'LIVERA (SIMULASI)',
      'order_id' => $_SESSION['order']['id'] ?? ('#LIV-' . date('Ymd') . '-' . rand(100,999)),
      'amount' => $total,
      'currency' => 'IDR',
      'created_at' => time(),
      'expires_at' => time() + (20 * 60),
      'note' => 'QR pembayaran simulasi. Belum terhubung payment gateway.'
    ], JSON_UNESCAPED_SLASHES)
  ];
}
$qris = $_SESSION['qris'];
$qrisUrl = "https://api.qrserver.com/v1/create-qr-code/?size=320x320&data=" . urlencode($qris['payload']);

/* ========= UI STATE ========= */
$saved = isset($_GET['saved']) ? 1 : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Checkout - LIVERA</title>
<style>
:root{
  --primary:#c07a3a;
  --bg:#f6f4f2;
  --card:#ffffff;
  --muted:#6f6f6f;
  --line:#ece6dd;
  --shadow:0 14px 30px rgba(15,12,8,.08);
  --radius:22px;
}

*{box-sizing:border-box}
body{
  margin:0;
  font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
  background:var(--bg);
  color:#121212;
}

a{color:inherit;text-decoration:none}

.wrap{max-width:980px;margin:0 auto;padding:18px 16px 110px}

.topbar{
  position:sticky;top:0;z-index:10;
  background:rgba(246,244,242,.92);
  backdrop-filter: blur(10px);
  border-bottom:1px solid var(--line);
}
.topbar .inner{
  max-width:980px;margin:0 auto;
  padding:14px 16px;
  display:flex;align-items:center;gap:12px;
}
.back{
  width:42px;height:42px;border-radius:14px;
  border:1px solid var(--line);
  background:#fff;
  display:grid;place-items:center;
  cursor:pointer;
}
.title{
  font-size:18px;font-weight:900;
}

.card{
  background:var(--card);
  border-radius:var(--radius);
  box-shadow:var(--shadow);
  padding:18px;
  margin:14px 0;
}
.card h2{margin:0 0 12px;font-size:22px}
.muted{color:var(--muted);font-size:14px;line-height:1.45}

.grid2{
  display:grid;
  grid-template-columns: 1.2fr .8fr;
  gap:14px;
}
@media(max-width:860px){ .grid2{grid-template-columns:1fr} }

.input{
  width:100%;
  border:1px solid var(--line);
  border-radius:16px;
  padding:12px 12px;
  font-size:14px;
  outline:none;
}
textarea.input{min-height:88px;resize:vertical}

.row2{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:10px;
}
@media(max-width:520px){ .row2{grid-template-columns:1fr} }

.prod{
  display:grid;
  grid-template-columns:64px 1fr auto;
  gap:12px;
  padding:12px 0;
  border-bottom:1px solid #f2eee8;
}
.prod:last-child{border-bottom:none}
.prod img{
  width:64px;height:64px;border-radius:16px;object-fit:cover;
}
.prod .name{font-weight:900;margin:0 0 4px}
.prod .sub{color:var(--muted);font-size:13px}
.prod .qty{font-weight:900}

.payOpt{
  border:1px solid var(--line);
  border-radius:18px;
  padding:12px;
  margin:10px 0;
}
.payOptHead{
  display:flex;align-items:center;justify-content:space-between;
  gap:10px;
}
.radioRow{
  display:flex;align-items:center;gap:10px;
  font-weight:800;
}
.small{font-size:13px;color:var(--muted);margin-top:8px}

.subopts{margin-top:10px;display:none}
.subopts.active{display:block}

.subGrid{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:10px;
}
@media(max-width:520px){ .subGrid{grid-template-columns:1fr} }

.choice{
  border:1px solid var(--line);
  border-radius:16px;
  padding:12px;
  display:flex;align-items:center;justify-content:space-between;
  cursor:pointer;
  background:#fff;
}
.choice.active{
  border-color:#e6c6a6;
  background:#f6eadc;
}
.choice b{font-size:14px}
.choice span{font-size:13px;color:var(--muted)}

.qrBox{
  margin-top:12px;
  border:1px dashed #e2d2c2;
  border-radius:18px;
  padding:14px;
  display:flex;
  gap:14px;
  align-items:flex-start;
}
.qrBox img{
  width:160px;height:160px;border-radius:14px;border:1px solid var(--line);
  background:#fff;
}
.qrInfo{flex:1}
.qrInfo .big{
  font-size:16px;font-weight:900;margin:0 0 6px;
}
.steps{
  margin:10px 0 0;
  padding-left:18px;
  color:var(--muted);
  font-size:13px;
  line-height:1.5;
}

.badge{
  display:inline-flex;align-items:center;gap:8px;
  background:#f2efe9;
  border:1px solid var(--line);
  padding:8px 12px;
  border-radius:999px;
  font-weight:900;
  font-size:13px;
}

.bottomBar{
  position:fixed;left:0;right:0;bottom:0;
  background:rgba(246,244,242,.92);
  border-top:1px solid var(--line);
  backdrop-filter: blur(10px);
}
.bottomBar .inner{
  max-width:980px;margin:0 auto;
  padding:14px 16px;
  display:flex;align-items:center;justify-content:space-between;gap:12px;
}
.totalBox{
  display:flex;flex-direction:column;gap:4px;
}
.totalBox .t{font-weight:900;font-size:18px}
.totalBox .s{color:var(--muted);font-size:13px}
.btn{
  border:none;cursor:pointer;
  padding:12px 16px;
  border-radius:999px;
  font-weight:900;
  font-size:14px;
}
.btn.primary{background:var(--primary);color:#fff;min-width:180px}
.btn.gray{background:#efefef}
.btn.link{background:transparent;color:#6b46ff;padding:10px 0}

.toast{
  position:fixed;left:50%;top:14px;transform:translateX(-50%);
  background:#111;color:#fff;padding:10px 14px;border-radius:999px;
  display:none;font-weight:900;font-size:13px;z-index:99;
}
</style>
</head>
<body>

<div class="topbar">
  <div class="inner">
    <a class="back" href="index.php" aria-label="Kembali">←</a>
    <div class="title">Checkout</div>
  </div>
</div>

<div id="toast" class="toast">Tersimpan</div>

<div class="wrap">
  <form method="post" action="payment.php">
    <input type="hidden" name="do" value="save_address"/>

    <div class="card">
      <h2>Alamat Pengiriman</h2>
      <div class="row2">
        <input class="input" name="name" placeholder="Nama penerima" value="<?= htmlspecialchars($checkout['address']['name'] ?? '') ?>"/>
        <input class="input" name="phone" placeholder="No. HP" value="<?= htmlspecialchars($checkout['address']['phone'] ?? '') ?>"/>
      </div>
      <div style="margin-top:10px">
        <textarea class="input" name="address" placeholder="Alamat lengkap (jalan, RT/RW, kecamatan, kabupaten, kode pos)"><?= htmlspecialchars($checkout['address']['address'] ?? '') ?></textarea>
      </div>
    </div>

    <div class="card">
      <h2>Produk Dibeli</h2>
      <?php foreach ($items as $id => $qty):
        if (!isset($productsById[$id])) continue;
        $p = $productsById[$id];
        $line = $p['price'] * (int)$qty;
      ?>
        <div class="prod">
          <img src="<?= htmlspecialchars($p['img']) ?>" alt="<?= htmlspecialchars($p['name']) ?>"/>
          <div>
            <div class="name"><?= htmlspecialchars($p['name']) ?></div>
            <div class="sub"><?= rupiah($p['price']) ?> · Subtotal: <b><?= rupiah($line) ?></b></div>
          </div>
          <div class="qty">x<?= (int)$qty ?></div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <h2>Pesan untuk Penjual</h2>
      <textarea class="input" name="message" placeholder="Contoh: Tolong packing rapi ya"><?= htmlspecialchars($checkout['message'] ?? '') ?></textarea>
      <div style="margin-top:10px">
        <button class="btn gray" type="submit">Simpan Alamat & Pesan</button>
      </div>
    </div>
  </form>

  <div class="grid2">
    <div class="card">
      <h2>Metode Pembayaran</h2>
      <div class="muted">Pilih metode pembayaran. COD sudah dihapus.</div>

      <!-- FORM PAYMENT -->
      <form method="post" action="payment.php" id="payForm" style="margin-top:12px">
        <input type="hidden" name="do" value="save_payment"/>

        <?php
          $pm = $checkout['payment']['method'] ?? 'qris';
          $ch = $checkout['payment']['channel'] ?? 'qris';
        ?>

        <!-- QRIS -->
        <div class="payOpt">
          <div class="payOptHead">
            <label class="radioRow">
              <input type="radio" name="method" value="qris" <?= $pm==='qris'?'checked':'' ?> />
              QRIS
            </label>
            <span class="badge">Rekomendasi</span>
          </div>

          <div class="subopts <?= $pm==='qris'?'active':'' ?>" data-for="qris">
            <input type="hidden" name="channel" value="qris"/>
            <div class="qrBox">
              <img src="<?= htmlspecialchars($qrisUrl) ?>" alt="QRIS"/>
              <div class="qrInfo">
                <div class="big">Scan untuk membayar</div>
                <div class="small">
                  Kode QR berlaku <b>20 menit</b>. Jika habis, buat ulang.
                </div>
                <div style="margin-top:10px;display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                  <span class="badge">Sisa waktu: <span id="timer">--:--</span></span>
                  <a class="btn gray" href="payment.php?regen=1" style="display:inline-block">Buat Kode Baru</a>
                </div>

                <ol class="steps">
                  <li>Simpan / screenshot QR ini.</li>
                  <li>Scan via m-banking / e-wallet yang mendukung QRIS.</li>
                  <li>Pastikan nominal sesuai, lalu selesaikan pembayaran.</li>
                  <li>Setelah bayar, klik tombol <b>“Saya Sudah Bayar”</b>.</li>
                </ol>
              </div>
            </div>
          </div>
        </div>

        <!-- E-WALLET -->
        <div class="payOpt">
          <div class="payOptHead">
            <label class="radioRow">
              <input type="radio" name="method" value="ewallet" <?= $pm==='ewallet'?'checked':'' ?> />
              E-Wallet
            </label>
          </div>

          <div class="subopts <?= $pm==='ewallet'?'active':'' ?>" data-for="ewallet">
            <div class="subGrid">
              <?php
                $ew = ['ovo'=>'OVO','dana'=>'DANA','gopay'=>'GoPay'];
                foreach($ew as $k=>$label):
                  $active = ($pm==='ewallet' && $ch===$k) ? 'active' : '';
              ?>
                <label class="choice <?= $active ?>">
                  <div>
                    <b><?= htmlspecialchars($label) ?></b><br/>
                    <span>Bayar via <?= htmlspecialchars($label) ?></span>
                  </div>
                  <input type="radio" name="channel" value="<?= htmlspecialchars($k) ?>" <?= ($pm==='ewallet' && $ch===$k)?'checked':'' ?> />
                </label>
              <?php endforeach; ?>
            </div>
            <div class="small">Simulasi: setelah pilih, klik <b>Konfirmasi Pembayaran</b>.</div>
          </div>
        </div>

        <!-- BANK -->
        <div class="payOpt">
          <div class="payOptHead">
            <label class="radioRow">
              <input type="radio" name="method" value="bank" <?= $pm==='bank'?'checked':'' ?> />
              Transfer Bank
            </label>
          </div>

          <div class="subopts <?= $pm==='bank'?'active':'' ?>" data-for="bank">
            <div class="subGrid">
              <?php
                $banks = [
                  'bca'=>'Bank BCA',
                  'bni'=>'Bank BNI',
                  'bri'=>'Bank BRI',
                  'mandiri'=>'Bank Mandiri',
                  'lain'=>'Bank Lainnya'
                ];
                foreach($banks as $k=>$label):
                  $active = ($pm==='bank' && $ch===$k) ? 'active' : '';
              ?>
                <label class="choice <?= $active ?>">
                  <div>
                    <b><?= htmlspecialchars($label) ?></b><br/>
                    <span>Virtual Account (simulasi)</span>
                  </div>
                  <input type="radio" name="channel" value="<?= htmlspecialchars($k) ?>" <?= ($pm==='bank' && $ch===$k)?'checked':'' ?> />
                </label>
              <?php endforeach; ?>
            </div>
            <div class="small">Simulasi: tampilkan VA / instruksi bank sesuai channel.</div>
          </div>
        </div>

        <div style="margin-top:12px;display:flex;gap:10px;flex-wrap:wrap">
          <button class="btn gray" type="submit">Simpan Metode</button>

          <?php if (($checkout['payment']['method'] ?? 'qris') === 'qris'): ?>
            <a class="btn primary" href="payment_proses.php">Saya Sudah Bayar</a>
          <?php else: ?>
            <a class="btn primary" href="payment_proses.php">Konfirmasi Pembayaran</a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <div class="card">
      <h2>Rincian Pembayaran</h2>
      <div style="display:flex;justify-content:space-between;margin:6px 0">
        <div class="muted">Subtotal</div>
        <div><?= rupiah($subtotal) ?></div>
      </div>
      <div style="display:flex;justify-content:space-between;margin:6px 0">
        <div class="muted">Ongkir</div>
        <div><b>Gratis</b></div>
      </div>
      <hr style="border:none;border-top:1px solid var(--line);margin:12px 0">
      <div style="display:flex;justify-content:space-between;align-items:flex-end">
        <div style="font-weight:900;font-size:20px">Total</div>
        <div style="font-weight:900;font-size:22px"><?= rupiah($total) ?></div>
      </div>

      <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        <span class="badge">Poin didapat: <b><?= (int)$pointsEarned ?></b></span>
        <span class="badge">Total poin kamu: <b><?= (int)$_SESSION['points_total'] ?></b></span>
      </div>

      <div class="muted" style="margin-top:12px">
        Poin dihitung: <b>1 poin tiap Rp 100.000</b> (dibulatkan ke bawah).
      </div>
    </div>
  </div>
</div>

<div class="bottomBar">
  <div class="inner">
    <div class="totalBox">
      <div class="t"><?= rupiah($total) ?></div>
      <div class="s">Poin: +<?= (int)$pointsEarned ?> · Ongkir gratis</div>
    </div>
    <a class="btn primary" href="payment_proses.php">Konfirmasi & Bayar</a>
  </div>
</div>

<script>
/* toast saved */
<?php if($saved): ?>
  const t = document.getElementById('toast');
  t.style.display = 'block';
  setTimeout(()=>t.style.display='none', 1400);
<?php endif; ?>

/* method show/hide */
const form = document.getElementById('payForm');
const methodRadios = form.querySelectorAll('input[name="method"]');
const subopts = document.querySelectorAll('.subopts');

function syncPanels(){
  const method = form.querySelector('input[name="method"]:checked')?.value || 'qris';
  subopts.forEach(s=>{
    s.classList.toggle('active', s.dataset.for === method);
  });

  // kalau qris, channel wajib qris
  if(method === 'qris'){
    let hidden = form.querySelector('input[name="channel"][type="hidden"]');
    if(!hidden){
      hidden = document.createElement('input');
      hidden.type='hidden';
      hidden.name='channel';
      form.appendChild(hidden);
    }
    hidden.value='qris';
  } else {
    const hidden = form.querySelector('input[name="channel"][type="hidden"]');
    if(hidden) hidden.remove();
  }
}
methodRadios.forEach(r=>r.addEventListener('change', syncPanels));
syncPanels();

/* QRIS countdown */
const expiresAt = <?= (int)($qris['expires_at'] ?? (time()+1200)) ?> * 1000;
const timer = document.getElementById('timer');

function pad(n){ return String(n).padStart(2,'0'); }
function tick(){
  const now = Date.now();
  const diff = Math.max(0, Math.floor((expiresAt - now)/1000));
  const m = Math.floor(diff/60);
  const s = diff%60;
  timer.textContent = `${pad(m)}:${pad(s)}`;
  if(diff === 0){
    timer.textContent = '00:00';
  }
}
tick();
setInterval(tick, 1000);
</script>
</body>
</html>
