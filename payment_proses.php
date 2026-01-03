<?php
session_start();

function rupiah($n){ return "Rp " . number_format((int)$n,0,',','.'); }

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if (!isset($_SESSION['checkout'])) {
  header("Location: index.php");
  exit;
}
if (!isset($_SESSION['productsById'])) {
  header("Location: index.php");
  exit;
}
if (!isset($_SESSION['orders'])) $_SESSION['orders'] = [];
if (!isset($_SESSION['points_total'])) $_SESSION['points_total'] = 0;

$productsById = $_SESSION['productsById'];
$checkout = $_SESSION['checkout'];

$items = $checkout['items'] ?? [];
$shipping = (int)($checkout['shipping'] ?? 0);
$message = trim($checkout['message'] ?? '');

$address = $checkout['address'] ?? ['name'=>'','phone'=>'','address'=>''];
$pay = $checkout['payment'] ?? ['method'=>'qris','channel'=>'qris'];

// hitung total dari item
$subtotal = 0;
foreach ($items as $id => $qty) {
  if (!isset($productsById[$id])) continue;
  $subtotal += $productsById[$id]['price'] * (int)$qty;
}
$total = $subtotal + $shipping;

// points: 1 poin tiap Rp 100.000
$pointsEarned = (int) floor($total / 100000);

// buat order id
$orderId = $_SESSION['order']['id'] ?? null;
if (!$orderId || $orderId === '#LIV-2025-001') {
  $orderId = '#LIV-' . date('Ymd') . '-' . rand(100,999);
}

// status: setelah bayar -> Dikemas (2)
$status_idx = 2; // 2 = Dikemas

$order = [
  'id' => $orderId,
  'status_idx' => $status_idx,
  'estimate' => '2–3 hari',
  'created_at' => time(),
  'items' => $items,
  'subtotal' => $subtotal,
  'shipping' => $shipping,
  'total' => $total,
  'address' => $address,
  'payment' => $pay,
  'message' => $message,
  'points_earned' => $pointsEarned,
];

// simpan orders (prepend biar terbaru di atas)
array_unshift($_SESSION['orders'], $order);

// update poin user
$_SESSION['points_total'] += $pointsEarned;

// kosongkan cart & checkout (biar transaksi berikutnya fresh)
$_SESSION['cart'] = [];
unset($_SESSION['checkout']);
unset($_SESSION['qris']);

// update order global (kalau kamu masih pakai panel “Saya” di index.php)
$_SESSION['order'] = [
  'id' => $orderId,
  'status_idx' => $status_idx,
  'estimate' => '2–3 hari'
];

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Pembayaran Berhasil</title>
<style>
:root{
  --primary:#c07a3a;
  --bg:#f6f4f2;
  --card:#ffffff;
  --muted:#6f6f6f;
  --line:#ece6dd;
  --shadow:0 14px 30px rgba(15,12,8,.10);
  --radius:22px;
}
*{box-sizing:border-box}
body{
  margin:0;
  font-family:"Segoe UI",system-ui,-apple-system,sans-serif;
  background:linear-gradient(135deg,#e58a42,#ff5b4f);
  min-height:100vh;
  display:flex;align-items:center;justify-content:center;
  padding:18px;
}
.box{
  width:min(680px, 96vw);
}
.card{
  background:rgba(255,255,255,.92);
  border:1px solid rgba(255,255,255,.55);
  border-radius:28px;
  box-shadow:var(--shadow);
  padding:22px;
}
.head{
  display:flex;align-items:center;gap:14px;
}
.check{
  width:56px;height:56px;border-radius:18px;
  background:#1aa35c;
  display:grid;place-items:center;
  color:#fff;font-size:30px;font-weight:900;
}
h1{margin:0;font-size:22px}
p{margin:6px 0 0;color:#333}
.small{color:rgba(0,0,0,.6);font-size:14px;line-height:1.5;margin-top:10px}

.row{
  margin-top:14px;
  display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;
  padding:14px;
  background:#fff;
  border-radius:18px;
  border:1px solid rgba(0,0,0,.06);
}
.badge{
  display:inline-flex;align-items:center;gap:8px;
  background:#f2efe9;border:1px solid rgba(0,0,0,.06);
  padding:8px 12px;border-radius:999px;font-weight:900;font-size:13px;
}
.btns{
  margin-top:16px;
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:12px;
}
a.btn{
  text-align:center;
  padding:14px 16px;
  border-radius:999px;
  font-weight:900;
  text-decoration:none;
  border:1px solid rgba(0,0,0,.08);
  background:#fff;
  color:#111;
}
a.btn.primary{
  background:#111;color:#fff;border-color:#111;
}
@media(max-width:520px){ .btns{grid-template-columns:1fr} }
</style>
</head>
<body>
  <div class="box">
    <div class="card">
      <div class="head">
        <div class="check">✓</div>
        <div>
          <h1>Hore, pembayaranmu berhasil!</h1>
          <p>Order <b><?= htmlspecialchars($orderId) ?></b> sedang <b>Dikemas</b>.</p>
        </div>
      </div>

      <div class="row">
        <div>
          <div class="small">Total Pembayaran</div>
          <div style="font-weight:900;font-size:20px"><?= rupiah($total) ?></div>
        </div>
        <div style="text-align:right">
          <div class="small">Metode</div>
          <div style="font-weight:900">
            <?= strtoupper(htmlspecialchars($pay['method'])) ?> · <?= strtoupper(htmlspecialchars($pay['channel'])) ?>
          </div>
        </div>
      </div>

      <div style="margin-top:12px;display:flex;gap:10px;flex-wrap:wrap">
        <span class="badge">Poin didapat: <b><?= (int)$pointsEarned ?></b></span>
        <span class="badge">Total poin kamu: <b><?= (int)$_SESSION['points_total'] ?></b></span>
      </div>

      <div class="small">
        Kamu bisa cek status pesanan di menu <b>Pesanan Saya</b>.
      </div>

      <div class="btns">
        <a class="btn" href="index.php">Beranda</a>
        <a class="btn primary" href="pesanan_saya.php">Pesanan Saya</a>
      </div>
    </div>
  </div>
</body>
</html>
