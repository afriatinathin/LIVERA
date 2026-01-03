<?php
session_start();

function rupiah($n){ return "Rp " . number_format((int)$n,0,',','.'); }

if (!isset($_SESSION['orders'])) $_SESSION['orders'] = [];
if (!isset($_SESSION['productsById'])) $_SESSION['productsById'] = [];

$orders = &$_SESSION['orders'];
$productsById = $_SESSION['productsById'];

$statuses = [
  1 => 'Belum Bayar',
  2 => 'Dikemas',
  3 => 'Dikirim',
  4 => 'Selesai'
];

$tab = $_GET['tab'] ?? 'dikemas'; // belumbayar|dikemas|dikirim|selesai
$mapTabToStatus = [
  'belumbayar' => 1,
  'dikemas' => 2,
  'dikirim' => 3,
  'selesai' => 4,
];

$action = $_GET['action'] ?? '';
if ($action === 'next') {
  $id = $_GET['id'] ?? '';
  foreach ($orders as &$o) {
    if ($o['id'] === $id) {
      if ($o['status_idx'] < 4) $o['status_idx'] += 1;
      break;
    }
  }
  unset($o);
  header("Location: pesanan_saya.php?tab=" . urlencode($tab));
  exit;
}

$filterStatus = $mapTabToStatus[$tab] ?? 2;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Pesanan Saya - LIVERA</title>
<style>
:root{
  --primary:#ff5b4f;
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
  font-family:"Segoe UI",system-ui,-apple-system,sans-serif;
  background:var(--bg);
  color:#111;
}

.topbar{
  position:sticky;top:0;z-index:10;
  background:#fff;border-bottom:1px solid var(--line);
}
.topbar .inner{
  max-width:980px;margin:0 auto;padding:14px 16px;
  display:flex;align-items:center;gap:12px;
}
.back{
  width:42px;height:42px;border-radius:14px;
  border:1px solid var(--line);
  background:#fff;
  display:grid;place-items:center;
}
.title{font-weight:900;font-size:18px}

.wrap{max-width:980px;margin:0 auto;padding:14px 16px 50px}

.tabs{
  display:flex;gap:16px;flex-wrap:wrap;
  padding:10px 0 8px;
}
.tab{
  font-weight:900;
  color:#777;
  padding:8px 2px;
  border-bottom:3px solid transparent;
}
.tab.active{
  color:var(--primary);
  border-bottom-color:var(--primary);
}

.card{
  background:var(--card);
  border-radius:var(--radius);
  box-shadow:var(--shadow);
  padding:16px;
  margin:12px 0;
}
.orderHead{
  display:flex;justify-content:space-between;gap:10px;align-items:center;
  margin-bottom:12px;
}
.badge{
  padding:8px 12px;border-radius:999px;
  background:#f3f3f3;border:1px solid rgba(0,0,0,.06);
  font-weight:900;font-size:13px;
}
.badge.status{background:rgba(255,91,79,.08);border-color:rgba(255,91,79,.2);color:var(--primary)}
.item{
  display:grid;
  grid-template-columns:64px 1fr auto;
  gap:12px;
  align-items:center;
}
.item img{
  width:64px;height:64px;border-radius:16px;object-fit:cover;
  border:1px solid var(--line);
}
.name{font-weight:900;margin:0 0 4px}
.sub{color:var(--muted);font-size:13px}

.hr{border:none;border-top:1px solid var(--line);margin:12px 0}

.btnRow{
  display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap;
}
.btn{
  border:none;cursor:pointer;
  border-radius:999px;
  padding:10px 14px;
  font-weight:900;
}
.btn.gray{background:#efefef}
.btn.primary{background:var(--primary);color:#fff}

.empty{
  color:var(--muted);
  text-align:center;
  padding:22px 0;
}
</style>
</head>
<body>

<div class="topbar">
  <div class="inner">
    <a class="back" href="index.php">←</a>
    <div class="title">Pesanan Saya</div>
  </div>

  <div class="inner" style="padding-top:0">
    <div class="tabs">
      <a class="tab <?= $tab==='belumbayar'?'active':'' ?>" href="?tab=belumbayar">Belum Bayar</a>
      <a class="tab <?= $tab==='dikemas'?'active':'' ?>" href="?tab=dikemas">Dikemas</a>
      <a class="tab <?= $tab==='dikirim'?'active':'' ?>" href="?tab=dikirim">Dikirim</a>
      <a class="tab <?= $tab==='selesai'?'active':'' ?>" href="?tab=selesai">Selesai</a>
    </div>
  </div>
</div>

<div class="wrap">
<?php
$shown = 0;
foreach ($orders as $o):
  if ((int)$o['status_idx'] !== (int)$filterStatus) continue;
  $shown++;

  // ambil item pertama buat thumbnail seperti Shopee
  $firstId = null;
  $firstQty = 1;
  foreach(($o['items'] ?? []) as $pid => $q){
    $firstId = $pid; $firstQty = $q; break;
  }
  $p = $firstId && isset($productsById[$firstId]) ? $productsById[$firstId] : null;

  // total produk
  $totalProduk = 0;
  foreach(($o['items'] ?? []) as $q) $totalProduk += (int)$q;
?>
  <div class="card">
    <div class="orderHead">
      <div class="badge">LIVERA</div>
      <div class="badge status"><?= htmlspecialchars($statuses[(int)$o['status_idx']] ?? '—') ?></div>
    </div>

    <div class="item">
      <img src="<?= htmlspecialchars($p['img'] ?? 'https://via.placeholder.com/64') ?>" alt="produk"/>
      <div>
        <div class="name"><?= htmlspecialchars($p['name'] ?? 'Produk') ?> <span style="color:#777;font-weight:800">x<?= (int)$firstQty ?></span></div>
        <div class="sub">Total <?= (int)$totalProduk ?> produk · Order <?= htmlspecialchars($o['id']) ?></div>
      </div>
      <div style="text-align:right">
        <div style="font-weight:900"><?= rupiah($o['total'] ?? 0) ?></div>
        <div class="sub">Estimasi: <?= htmlspecialchars($o['estimate'] ?? '-') ?></div>
      </div>
    </div>

    <div class="hr"></div>

    <div class="btnRow">
      <a class="btn gray" href="index.php" style="text-decoration:none;display:inline-block">Beranda</a>

      <?php if ((int)$o['status_idx'] < 4): ?>
        <a class="btn primary" href="?tab=<?= urlencode($tab) ?>&action=next&id=<?= urlencode($o['id']) ?>" style="text-decoration:none;display:inline-block">
          Simulasi → Lanjut Status
        </a>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>

<?php if($shown === 0): ?>
  <div class="empty">Belum ada pesanan di tab ini.</div>
<?php endif; ?>
</div>

</body>
</html>
