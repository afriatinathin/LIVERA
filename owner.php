<?php
session_start();

/* ===================== AUTH GUARD ===================== */
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'owner') {
  header("Location: index.php");
  exit;
}

/* ===================== LOGOUT ===================== */
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
  session_unset();
  session_destroy();
  header("Location: index.php");
  exit;
}

/* ===================== OWNER INFO ===================== */
$ownerUsername = $_SESSION['user']['username'] ?? 'owner';
$ownerName = ucwords($ownerUsername); // Avryn / Ulya

// Foto profil dummy (boleh diganti file sendiri)
$avatarUrl = "https://ui-avatars.com/api/?name=" . urlencode($ownerName) . "&background=c27a3a&color=fff&size=128";

/* ===================== DUMMY DATA ===================== */
// Ringkasan utama (bisa kamu sambungkan dari DB nanti)
$summary = [
  'total_sales' => 4350000,
  'sales_change_pct' => 8,
  'new_orders' => 17,
  'orders_change' => 3,
  'orders_shipped' => 12,
  'shipped_change' => 2,
  'customers' => 238,
  'customers_change_pct' => -1.2
];

// Data grafik (7 hari default)
$sales7 = [
  ['day'=>'Mon', 'value'=>220000],
  ['day'=>'Tue', 'value'=>360000],
  ['day'=>'Wed', 'value'=>440000],
  ['day'=>'Thu', 'value'=>610000],
  ['day'=>'Fri', 'value'=>730000],
  ['day'=>'Sat', 'value'=>710000],
  ['day'=>'Sun', 'value'=>865000],
];

$sales30 = [];
for($i=1;$i<=30;$i++){
  $sales30[] = ['day'=>sprintf('%02d',$i), 'value'=>rand(120000, 980000)];
}

$deliveryStatus = [
  'Out for Delivery' => 6,
  'On Hold' => 4,
  'Delivered' => 8
];

$orders = [
  ['id'=>'LIV-0012','customer'=>'Andi Wibowo','total'=>950000,'status'=>'Pending','date'=>'2025-12-29'],
  ['id'=>'LIV-0011','customer'=>'Nadia Putri','total'=>1250000,'status'=>'Diproses','date'=>'2025-12-29'],
  ['id'=>'LIV-0010','customer'=>'Rina Aulia','total'=>780000,'status'=>'Dikirim','date'=>'2025-12-28'],
  ['id'=>'LIV-0009','customer'=>'Budi Santosa','total'=>3200000,'status'=>'Selesai','date'=>'2025-12-28'],
  ['id'=>'LIV-0008','customer'=>'Salsa Nirmala','total'=>640000,'status'=>'Pending','date'=>'2025-12-27'],
];

$customers = [
  ['name'=>'Ulya Rahman','tag'=>'Owner','spent'=>950000,'last_seen'=>'5 hours ago'],
  ['name'=>'Andi Wibowo','tag'=>'Verified','spent'=>920000,'last_seen'=>'5 hours ago'],
  ['name'=>'Rina Aulia','tag'=>'Active','spent'=>1800000,'last_seen'=>'1 day ago'],
  ['name'=>'Budi Santosa','tag'=>'Active','spent'=>3200000,'last_seen'=>'2 days ago'],
];

$products = [
  ['sku'=>'SOF-001','name'=>'Sofa Aurora','stock'=>3,'sold'=>44,'price'=>2800000,'status'=>'Low Stock'],
  ['sku'=>'TBL-004','name'=>'Meja Laras','stock'=>12,'sold'=>18,'price'=>2400000,'status'=>'OK'],
  ['sku'=>'CHR-002','name'=>'Kursi Eluna','stock'=>6,'sold'=>29,'price'=>920000,'status'=>'OK'],
  ['sku'=>'CRP-010','name'=>'Karpet Arka','stock'=>2,'sold'=>34,'price'=>880000,'status'=>'Low Stock'],
];

$alerts = [
  ['type'=>'warning','title'=>'Stok Hampir Habis','msg'=>'Karpet Arka dan Sofa Aurora tinggal sedikit. Segera restock.'],
  ['type'=>'danger','title'=>'Pesanan Belum Diproses','msg'=>'Ada 3 pesanan status Pending lebih dari 24 jam.'],
  ['type'=>'info','title'=>'Pembayaran Tertunda','msg'=>'2 order menunggu konfirmasi pembayaran.'],
];

/* ===================== HELPERS ===================== */
function rupiah($n){ return "Rp " . number_format($n,0,',','.'); }
function esc($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>LIVERA | Owner Dashboard</title>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
:root{
  --bg:#f7f3ee;
  --panel:#fbf6f0;
  --card:#ffffff;
  --line:#e6ded3;
  --text:#3b3b3b;
  --muted:#7a6a5f;

  --primary:#c27a3a;
  --primary2:#a8642f;
  --shadow: 0 18px 40px rgba(15, 12, 8, .08);

  --radius:22px;
}

*{box-sizing:border-box}
body{
  margin:0;
  font-family:'Segoe UI',system-ui,-apple-system,sans-serif;
  background:var(--bg);
  color:var(--text);
}
a{color:inherit;text-decoration:none}
button{font-family:inherit}
.wrap{display:flex;min-height:100vh}

/* ===== TOPBAR ===== */
.topbar{
  position:sticky;top:0;z-index:50;
  height:70px;
  background:var(--panel);
  border-bottom:1px solid var(--line);
  display:flex;align-items:center;justify-content:space-between;
  padding:0 22px 0 22px;
}
.brand{
  display:flex;align-items:center;gap:12px;
  font-weight:900;letter-spacing:.8px;
  color:var(--primary);
}
.brand .mark{font-size:22px}
.brand .name{font-size:18px}

.top-actions{
  display:flex;align-items:center;gap:14px;
}
.bell{
  position:relative;
  width:42px;height:42px;border-radius:14px;
  border:1px solid var(--line);
  background:#fff;
  display:grid;place-items:center;
  cursor:pointer;
}
.badge{
  position:absolute;right:-6px;top:-6px;
  width:22px;height:22px;border-radius:50%;
  background:var(--primary);color:#fff;
  display:grid;place-items:center;
  font-size:12px;font-weight:900;
}
.profile{
  display:flex;align-items:center;gap:10px;
  padding:6px 10px;
  border-radius:18px;
  border:1px solid var(--line);
  background:#fff;
}
.profile img{width:34px;height:34px;border-radius:50%;object-fit:cover}
.profile .hi{font-weight:800}
.profile .chev{opacity:.7}

/* ===== SIDEBAR ===== */
.sidebar{
  width:260px;
  background:linear-gradient(180deg, #f4ece3, #fbf6f0);
  border-right:1px solid var(--line);
  padding:18px;
  display:flex;flex-direction:column;
}
.side-card{
  background:#ffffffc7;
  border:1px solid var(--line);
  border-radius:18px;
  padding:14px;
  box-shadow: 0 10px 26px rgba(0,0,0,.05);
}
.nav{
  margin-top:16px;
  display:flex;flex-direction:column;gap:8px;
}
.navbtn{
  width:100%;
  border:none;
  background:transparent;
  text-align:left;
  padding:12px 12px;
  border-radius:14px;
  display:flex;align-items:center;gap:10px;
  cursor:pointer;
  color:#6b5b4e;
  font-weight:700;
}
.navbtn:hover{background:#fff}
.navbtn.active{
  background:rgba(194,122,58,.22);
  color:#5a3a22;
  border:1px solid rgba(194,122,58,.28);
}
.navicon{
  width:34px;height:34px;border-radius:12px;
  display:grid;place-items:center;
  background:#fff;border:1px solid var(--line);
}

.logout{
  margin-top:auto;
  padding-top:18px;
}
.logout a{
  display:flex;align-items:center;justify-content:center;gap:10px;
  padding:12px 14px;
  border-radius:16px;
  background:rgba(194,122,58,.28);
  border:1px solid rgba(194,122,58,.35);
  font-weight:900;
}

/* ===== MAIN ===== */
.main{
  flex:1;
  display:flex;
  flex-direction:column;
}
.content{
  padding:18px 24px 32px;
}
.h1{
  font-size:34px;
  margin:14px 0 6px;
  color:#6b4b36;
  font-weight:900;
}
.sub{
  color:var(--muted);
  margin:0 0 16px;
}

/* ===== GRID ===== */
.grid-3{
  display:grid;
  grid-template-columns:repeat(3, minmax(0,1fr));
  gap:16px;
}
.grid-2{
  display:grid;
  grid-template-columns: 2fr 1.2fr;
  gap:16px;
  margin-top:16px;
}
.grid-2b{
  display:grid;
  grid-template-columns: 1.6fr 1.4fr;
  gap:16px;
  margin-top:16px;
}
.card{
  background:var(--card);
  border:1px solid var(--line);
  border-radius:22px;
  box-shadow: var(--shadow);
}
.card.pad{padding:16px}

/* ===== SUMMARY CARDS ===== */
.sum{
  display:flex;gap:12px;align-items:flex-start;
  padding:16px;
}
.sum .ic{
  width:46px;height:46px;border-radius:16px;
  display:grid;place-items:center;
  border:1px solid var(--line);
  background:#fff;
  font-size:20px;
}
.sum .t{color:var(--muted);font-weight:700}
.sum .v{font-size:26px;font-weight:900;margin-top:4px}
.sum .chg{
  margin-top:6px;
  font-weight:800;
  color:#2e7d32;
}
.sum .chg.down{color:#b71c1c}

/* ===== CARD HEAD ===== */
.cardhead{
  display:flex;align-items:center;justify-content:space-between;
  padding:14px 16px;
  border-bottom:1px solid #f1ebe3;
}
.cardhead h3{margin:0;font-size:18px;color:#6b4b36}
.controls{display:flex;gap:10px;align-items:center}
.select{
  border:1px solid var(--line);
  background:#fff;
  border-radius:12px;
  padding:8px 10px;
  font-weight:800;
  color:#6b5b4e;
}
.smallbtn{
  border:1px solid var(--line);
  background:#fff;
  border-radius:12px;
  padding:8px 10px;
  cursor:pointer;
  font-weight:900;
  color:#6b5b4e;
}
.smallbtn:hover{border-color:rgba(194,122,58,.35)}

/* ===== TABLES ===== */
.tablewrap{padding:14px 16px}
.tabletools{
  display:flex;gap:10px;align-items:center;justify-content:space-between;
  margin-bottom:10px;
}
.search{
  flex:1;
  max-width:420px;
  display:flex;gap:8px;align-items:center;
  border:1px solid var(--line);
  border-radius:999px;
  padding:8px 12px;
  background:#fff;
}
.search input{
  border:none;outline:none;flex:1;
  font-size:14px;
}
.pillbtn{
  border:none;cursor:pointer;
  background:var(--primary);
  color:#fff;
  padding:10px 14px;border-radius:999px;
  font-weight:900;
}
.pillbtn:hover{background:var(--primary2)}

table{width:100%;border-collapse:separate;border-spacing:0 10px}
th{
  text-align:left;
  font-size:12px;
  color:#8a7b70;
  padding:6px 10px;
  cursor:pointer;
  user-select:none;
}
td{
  background:#fbf7f2;
  border:1px solid #efe7dd;
  padding:10px 10px;
  font-weight:700;
}
tr td:first-child{border-radius:14px 0 0 14px}
tr td:last-child{border-radius:0 14px 14px 0}
.tag{
  display:inline-flex;align-items:center;gap:6px;
  padding:6px 10px;border-radius:999px;
  font-size:12px;font-weight:900;
  border:1px solid rgba(0,0,0,.06);
}
.tag.pending{background:rgba(255,193,7,.18);color:#7a5a00}
.tag.process{background:rgba(33,150,243,.15);color:#0d47a1}
.tag.ship{background:rgba(76,175,80,.15);color:#1b5e20}
.tag.done{background:rgba(121,85,72,.18);color:#4e342e}
.money{font-weight:900}

/* ===== ALERTS ===== */
.alerts{padding:14px 16px}
.alert{
  display:flex;gap:12px;align-items:flex-start;
  background:#fbf7f2;
  border:1px solid #efe7dd;
  border-radius:18px;
  padding:12px;
  margin-bottom:10px;
}
.al-ic{
  width:40px;height:40px;border-radius:14px;
  display:grid;place-items:center;
  background:#fff;border:1px solid var(--line);
}
.al-title{margin:0;font-weight:900;color:#6b4b36}
.al-msg{margin:6px 0 0;color:#6b5b4e;line-height:1.4}
.x{
  margin-left:auto;
  border:none;background:transparent;
  cursor:pointer;font-weight:900;color:#8a7b70;
}

/* ===== QUICK ACTIONS ===== */
.quick{
  display:flex;flex-wrap:wrap;gap:10px;
  padding:14px 16px;
}
.qact{
  border:1px solid var(--line);
  background:#fff;
  border-radius:14px;
  padding:10px 12px;
  cursor:pointer;
  font-weight:900;
}
.qact.primary{
  background:rgba(194,122,58,.22);
  border-color:rgba(194,122,58,.35);
  color:#5a3a22;
}
.qact:hover{border-color:rgba(194,122,58,.35)}

/* ===== MODAL ===== */
.modalOverlay{
  position:fixed;inset:0;
  background:rgba(0,0,0,.35);
  display:none;
  align-items:center;justify-content:center;
  z-index:100;
}
.modal{
  width:min(540px, 92vw);
  background:#fff;
  border-radius:22px;
  border:1px solid var(--line);
  box-shadow: 0 24px 60px rgba(0,0,0,.18);
  overflow:hidden;
}
.modalHead{
  padding:14px 16px;
  border-bottom:1px solid #f1ebe3;
  display:flex;align-items:center;justify-content:space-between;
}
.modalHead b{color:#6b4b36}
.modalBody{padding:16px}
.field{display:flex;flex-direction:column;gap:6px;margin-bottom:12px}
.field label{font-weight:800;color:#6b5b4e;font-size:13px}
.field input, .field select{
  padding:10px 12px;
  border-radius:14px;
  border:1px solid var(--line);
  outline:none;
}
.field input:focus, .field select:focus{
  border-color:rgba(194,122,58,.55);
  box-shadow:0 0 0 3px rgba(194,122,58,.18);
}
.modalFoot{
  padding:14px 16px;
  border-top:1px solid #f1ebe3;
  display:flex;gap:10px;justify-content:flex-end;
}
.btn{
  border:none;cursor:pointer;
  padding:10px 14px;border-radius:14px;
  font-weight:900;
}
.btn.gray{background:#efefef}
.btn.primary{background:var(--primary);color:#fff}
.btn.primary:hover{background:var(--primary2)}

/* ===== SECTIONS (SPA-LIKE) ===== */
.section{display:none}
.section.active{display:block}

/* ===== RESPONSIVE ===== */
@media (max-width: 1080px){
  .grid-3{grid-template-columns:1fr}
  .grid-2{grid-template-columns:1fr}
  .grid-2b{grid-template-columns:1fr}
  .sidebar{display:none}
}
</style>
</head>

<body>
<div class="wrap">

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="side-card">
      <div class="brand">
        <div class="mark">🏠</div>
        <div class="name">LIVERA</div>
      </div>
      <div style="margin-top:8px;color:var(--muted);font-weight:700;font-size:13px;">
        Owner Panel · Smart Living Solutions
      </div>
    </div>

    <nav class="nav" style="margin-top:16px">
      <button class="navbtn active" data-page="dash"><span class="navicon">🏡</span>Dashboard</button>
      <button class="navbtn" data-page="orders"><span class="navicon">🧾</span>Orders</button>
      <button class="navbtn" data-page="customers"><span class="navicon">👥</span>Customers</button>
      <button class="navbtn" data-page="reports"><span class="navicon">📊</span>Reports</button>
      <button class="navbtn" data-page="settings"><span class="navicon">⚙️</span>Settings</button>
    </nav>

    <div class="logout">
      <a href="?action=logout">⏻ Logout</a>
    </div>
  </aside>

  <!-- MAIN -->
  <div class="main">

    <!-- TOPBAR -->
    <header class="topbar">
      <div class="brand">
        <div class="mark">🏠</div>
        <div class="name">LIVERA</div>
      </div>

      <div class="top-actions">
        <div class="bell" id="btnNotif" title="Notifikasi">
          🔔
          <div class="badge" id="notifCount"><?= count($alerts) ?></div>
        </div>

        <div class="profile" id="profileMenu" role="button" aria-label="Profile">
          <img src="<?= esc($avatarUrl) ?>" alt="avatar"/>
          <div>
            <div class="hi">Hi, <?= esc($ownerName) ?></div>
            <div style="font-size:12px;color:var(--muted);font-weight:700">Role: Owner</div>
          </div>
          <div class="chev">▾</div>
        </div>
      </div>
    </header>

    <div class="content">

      <!-- ================= DASHBOARD ================= -->
      <section class="section active" id="page-dash">
        <div class="h1">Welcome back, <?= esc($ownerName) ?>!</div>
        <p class="sub">Good evening! Here’s a look at today’s activity.</p>

        <!-- 1) RINGKASAN UTAMA -->
        <div class="grid-3">
          <div class="card">
            <div class="sum">
              <div class="ic">💰</div>
              <div>
                <div class="t">Total Sales</div>
                <div class="v"><?= rupiah($summary['total_sales']) ?></div>
                <div class="chg <?= $summary['sales_change_pct']>=0?'':'down' ?>">
                  <?= $summary['sales_change_pct']>=0?'▲':'▼' ?> <?= abs($summary['sales_change_pct']) ?>% today
                </div>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="sum">
              <div class="ic">📦</div>
              <div>
                <div class="t">New Orders</div>
                <div class="v"><?= (int)$summary['new_orders'] ?></div>
                <div class="chg">
                  ▲ <?= (int)$summary['orders_change'] ?> today
                </div>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="sum">
              <div class="ic">🚚</div>
              <div>
                <div class="t">Orders Shipped</div>
                <div class="v"><?= (int)$summary['orders_shipped'] ?></div>
                <div class="chg">
                  ▲ <?= (int)$summary['shipped_change'] ?> today
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="grid-2b">
          <div class="card">
            <div class="sum">
              <div class="ic">👤</div>
              <div>
                <div class="t">Total Customers</div>
                <div class="v"><?= (int)$summary['customers'] ?></div>
                <div class="chg <?= $summary['customers_change_pct']>=0?'':'down' ?>">
                  <?= $summary['customers_change_pct']>=0?'▲':'▼' ?> <?= abs($summary['customers_change_pct']) ?>% this week
                </div>
              </div>
            </div>
          </div>

          <!-- QUICK ACTIONS + KARYAWAN -->
          <div class="card">
            <div class="cardhead">
              <h3>Quick Actions</h3>
              <div class="controls">
                <button class="smallbtn" id="btnAddProduct" type="button">➕ Tambah Produk</button>
              </div>
            </div>
            <div class="quick">
              <button class="qact primary" type="button" onclick="toast('Buka Laporan (simulasi)')">📊 Laporan</button>
              <button class="qact" type="button" onclick="goPage('orders')">🧾 Kelola Pesanan</button>
              <button class="qact" type="button" onclick="goPage('customers')">👥 Kelola Pelanggan</button>
              <button class="qact" type="button" onclick="goPage('settings')">⚙️ Pengaturan</button>
              <a class="qact" href="?action=logout">🚪 Logout</a>
            </div>

            <div style="padding:0 16px 16px">
              <div style="font-weight:900;color:#6b4b36;margin-bottom:8px">Jumlah Karyawan</div>
              <div style="color:var(--muted);font-weight:800;line-height:1.7">
                <b>Admin / Operasional</b>: Input produk, kelola pesanan, kelola pelanggan<br/>
                <b>Gudang / Warehouse</b>: Stok barang, packing, update status<br/>
                <b>Kurir / Pengiriman</b>: Antar barang, update status pengiriman<br/>
                <b>Customer Service</b>: Komplain, chat pelanggan, follow up pesanan<br/>
                <b>Keuangan / Finance</b>: Pembukuan, laporan, invoice & pembayaran<br/>
                <b>Marketing / Digital</b>: Promo, media sosial, campaign (opsional)
              </div>
            </div>
          </div>
        </div>

        <!-- 2) GRAFIK & STATISTIK -->
        <div class="grid-2">
          <div class="card">
            <div class="cardhead">
              <h3>Activity History</h3>
              <div class="controls">
                <select class="select" id="rangeSelect">
                  <option value="7" selected>Last 7 Days</option>
                  <option value="30">Last 30 Days</option>
                </select>
                <button class="smallbtn" type="button" onclick="toast('Export (simulasi)')">Export</button>
              </div>
            </div>
            <div class="tablewrap">
              <canvas id="salesChart" height="110"></canvas>
            </div>
          </div>

          <div class="card">
            <div class="cardhead">
              <h3>Delivery Status</h3>
              <div class="controls">
                <button class="smallbtn" type="button" onclick="goPage('orders')">View All ›</button>
              </div>
            </div>
            <div class="tablewrap">
              <canvas id="donutChart" height="190"></canvas>
              <div style="margin-top:12px;color:var(--muted);font-weight:800;line-height:1.7">
                <?php foreach($deliveryStatus as $k=>$v): ?>
                  <div>• <?= esc($k) ?> <b style="float:right;color:#6b4b36"><?= (int)$v ?></b></div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>

        <!-- 6) NOTIFIKASI & ALERT -->
        <div class="card" style="margin-top:16px">
          <div class="cardhead">
            <h3>Notifications & Alerts</h3>
            <div class="controls">
              <button class="smallbtn" type="button" id="btnClearAlerts">Clear All</button>
            </div>
          </div>
          <div class="alerts" id="alertsWrap">
            <?php foreach($alerts as $i=>$a): ?>
              <div class="alert" data-alert="1">
                <div class="al-ic">
                  <?= $a['type']==='danger'?'⛔':($a['type']==='warning'?'⚠️':'ℹ️') ?>
                </div>
                <div>
                  <p class="al-title"><?= esc($a['title']) ?></p>
                  <p class="al-msg"><?= esc($a['msg']) ?></p>
                </div>
                <button class="x" type="button" aria-label="dismiss" onclick="dismissAlert(this)">✕</button>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- 3) DATA PESANAN TERBARU + 4) PELANGGAN -->
        <div class="grid-2" style="margin-top:16px">

          <div class="card">
            <div class="cardhead">
              <h3>Data Pesanan Terbaru</h3>
              <div class="controls">
                <button class="smallbtn" type="button" onclick="goPage('orders')">Lihat Semua ›</button>
              </div>
            </div>
            <div class="tablewrap">
              <div class="tabletools">
                <div class="search">
                  🔎 <input id="orderSearchDash" placeholder="Cari order (ID / nama / status)..." autocomplete="off">
                </div>
              </div>
              <table id="ordersTableDash">
                <thead>
                  <tr>
                    <th data-sort="id">ID</th>
                    <th data-sort="customer">Pelanggan</th>
                    <th data-sort="total">Total</th>
                    <th data-sort="status">Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach($orders as $o): ?>
                    <tr>
                      <td><?= esc($o['id']) ?></td>
                      <td><?= esc($o['customer']) ?></td>
                      <td class="money"><?= rupiah($o['total']) ?></td>
                      <td>
                        <?php
                          $st = strtolower($o['status']);
                          $cls = 'pending';
                          if($st==='diproses') $cls='process';
                          if($st==='dikirim') $cls='ship';
                          if($st==='selesai') $cls='done';
                        ?>
                        <span class="tag <?= $cls ?>"><?= esc($o['status']) ?></span>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="card">
            <div class="cardhead">
              <h3>Pelanggan Terbaru / Terbaik</h3>
              <div class="controls">
                <button class="smallbtn" type="button" onclick="goPage('customers')">View All ›</button>
              </div>
            </div>
            <div class="tablewrap">
              <div class="tabletools">
                <div class="search">
                  🔎 <input id="custSearchDash" placeholder="Cari pelanggan..." autocomplete="off">
                </div>
              </div>
              <table id="custTableDash">
                <thead>
                  <tr>
                    <th data-sort="name">Nama</th>
                    <th data-sort="spent">Total Belanja</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach($customers as $c): ?>
                    <tr>
                      <td>
                        <div style="display:flex;align-items:center;gap:10px">
                          <img src="https://ui-avatars.com/api/?name=<?= urlencode($c['name']) ?>&background=efe7dd&color=6b4b36&size=64"
                               style="width:34px;height:34px;border-radius:50%;border:1px solid var(--line)"/>
                          <div>
                            <div style="font-weight:900"><?= esc($c['name']) ?></div>
                            <div style="font-size:12px;color:var(--muted);font-weight:700">
                              <?= esc($c['last_seen']) ?> ·
                              <span class="tag done" style="padding:4px 8px;font-size:11px"><?= esc($c['tag']) ?></span>
                            </div>
                          </div>
                        </div>
                      </td>
                      <td class="money"><?= rupiah($c['spent']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>

              <!-- 5) PRODUK (OPSIONAL) -->
              <div style="margin-top:14px;font-weight:900;color:#6b4b36">Produk (Ringkas)</div>
              <div style="color:var(--muted);font-weight:800;margin-top:6px">
                • Produk terlaris, stok hampir habis, dan produk baru (simulasi). Buka tab Reports untuk detail.
              </div>
            </div>
          </div>

        </div>
      </section>

      <!-- ================= ORDERS ================= -->
      <section class="section" id="page-orders">
        <div class="h1">Orders</div>
        <p class="sub">Kelola pesanan, status, dan tindakan cepat (simulasi interaktif).</p>

        <div class="card">
          <div class="cardhead">
            <h3>Daftar Pesanan</h3>
            <div class="controls">
              <button class="smallbtn" type="button" onclick="toast('Sync orders (simulasi)')">Sync</button>
              <button class="smallbtn" type="button" onclick="toast('Export CSV (simulasi)')">Export</button>
            </div>
          </div>
          <div class="tablewrap">
            <div class="tabletools">
              <div class="search">
                🔎 <input id="orderSearch" placeholder="Cari (ID / pelanggan / status)..." autocomplete="off">
              </div>
              <div style="display:flex;gap:10px">
                <select class="select" id="statusFilter">
                  <option value="">Semua Status</option>
                  <option>Pending</option>
                  <option>Diproses</option>
                  <option>Dikirim</option>
                  <option>Selesai</option>
                </select>
                <button class="pillbtn" type="button" onclick="toast('Buat order baru (simulasi)')">+ Order</button>
              </div>
            </div>

            <table id="ordersTable">
              <thead>
                <tr>
                  <th data-sort="id">ID</th>
                  <th data-sort="customer">Pelanggan</th>
                  <th data-sort="date">Tanggal</th>
                  <th data-sort="total">Total</th>
                  <th data-sort="status">Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($orders as $o): ?>
                  <tr>
                    <td><?= esc($o['id']) ?></td>
                    <td><?= esc($o['customer']) ?></td>
                    <td><?= esc($o['date']) ?></td>
                    <td class="money"><?= rupiah($o['total']) ?></td>
                    <td>
                      <?php
                        $st = strtolower($o['status']);
                        $cls = 'pending';
                        if($st==='diproses') $cls='process';
                        if($st==='dikirim') $cls='ship';
                        if($st==='selesai') $cls='done';
                      ?>
                      <span class="tag <?= $cls ?>"><?= esc($o['status']) ?></span>
                    </td>
                    <td>
                      <button class="smallbtn" type="button" onclick="toast('Detail <?= esc($o['id']) ?> (simulasi)')">Detail</button>
                      <button class="smallbtn" type="button" onclick="toast('Update status (simulasi)')">Update</button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>

          </div>
        </div>
      </section>

      <!-- ================= CUSTOMERS ================= -->
      <section class="section" id="page-customers">
        <div class="h1">Customers</div>
        <p class="sub">Pantau pelanggan aktif, terbaru, dan pembelian terbesar.</p>

        <div class="card">
          <div class="cardhead">
            <h3>Daftar Pelanggan</h3>
            <div class="controls">
              <button class="smallbtn" type="button" onclick="toast('Broadcast (simulasi)')">Broadcast</button>
              <button class="smallbtn" type="button" onclick="toast('Export (simulasi)')">Export</button>
            </div>
          </div>
          <div class="tablewrap">
            <div class="tabletools">
              <div class="search">
                🔎 <input id="custSearch" placeholder="Cari nama pelanggan..." autocomplete="off">
              </div>
              <button class="pillbtn" type="button" onclick="toast('Tambah pelanggan (simulasi)')">+ Customer</button>
            </div>

            <table id="custTable">
              <thead>
                <tr>
                  <th data-sort="name">Nama</th>
                  <th data-sort="tag">Status</th>
                  <th data-sort="spent">Total Belanja</th>
                  <th data-sort="last">Last Seen</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($customers as $c): ?>
                  <tr>
                    <td><?= esc($c['name']) ?></td>
                    <td><span class="tag done"><?= esc($c['tag']) ?></span></td>
                    <td class="money"><?= rupiah($c['spent']) ?></td>
                    <td><?= esc($c['last_seen']) ?></td>
                    <td>
                      <button class="smallbtn" type="button" onclick="toast('Lihat profil (simulasi)')">Profil</button>
                      <button class="smallbtn" type="button" onclick="toast('Chat (simulasi)')">Chat</button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>

          </div>
        </div>
      </section>

      <!-- ================= REPORTS ================= -->
      <section class="section" id="page-reports">
        <div class="h1">Reports</div>
        <p class="sub">Statistik produk terlaris, stok hampir habis, dan ringkasan penjualan (simulasi).</p>

        <div class="grid-2">
          <div class="card">
            <div class="cardhead">
              <h3>Produk Terlaris & Stok</h3>
              <div class="controls">
                <button class="smallbtn" type="button" onclick="toast('Generate report (simulasi)')">Generate</button>
              </div>
            </div>
            <div class="tablewrap">
              <div class="tabletools">
                <div class="search">
                  🔎 <input id="prodSearch" placeholder="Cari produk / SKU..." autocomplete="off">
                </div>
              </div>

              <table id="prodTable">
                <thead>
                  <tr>
                    <th data-sort="sku">SKU</th>
                    <th data-sort="name">Produk</th>
                    <th data-sort="stock">Stok</th>
                    <th data-sort="sold">Terjual</th>
                    <th data-sort="price">Harga</th>
                    <th data-sort="status">Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach($products as $p): ?>
                    <tr>
                      <td><?= esc($p['sku']) ?></td>
                      <td><?= esc($p['name']) ?></td>
                      <td><?= (int)$p['stock'] ?></td>
                      <td><?= (int)$p['sold'] ?></td>
                      <td class="money"><?= rupiah($p['price']) ?></td>
                      <td>
                        <?php if($p['status']==='Low Stock'): ?>
                          <span class="tag pending">Low Stock</span>
                        <?php else: ?>
                          <span class="tag ship">OK</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>

            </div>
          </div>

          <div class="card">
            <div class="cardhead">
              <h3>Ringkasan</h3>
            </div>
            <div class="alerts">
              <div class="alert">
                <div class="al-ic">🧮</div>
                <div>
                  <p class="al-title">Insight Cepat</p>
                  <p class="al-msg">
                    Produk stok rendah sebaiknya diprioritaskan untuk restock.
                    Gunakan grafik penjualan untuk menentukan promo mingguan.
                  </p>
                </div>
              </div>
              <div class="alert">
                <div class="al-ic">📌</div>
                <div>
                  <p class="al-title">Catatan</p>
                  <p class="al-msg">
                    Bagian ini masih simulasi (tanpa database). Nanti bisa dihubungkan ke tabel produk/pesanan.
                  </p>
                </div>
              </div>

              <button class="pillbtn" type="button" style="width:100%" onclick="toast('Unduh laporan (simulasi)')">Unduh Laporan</button>
            </div>
          </div>
        </div>
      </section>

      <!-- ================= SETTINGS ================= -->
      <section class="section" id="page-settings">
        <div class="h1">Settings</div>
        <p class="sub">Pengaturan toko & akun owner (simulasi).</p>

        <div class="grid-2">
          <div class="card pad">
            <h3 style="margin:0 0 10px;color:#6b4b36">Info Akun Owner</h3>
            <div style="display:flex;gap:14px;align-items:center">
              <img src="<?= esc($avatarUrl) ?>" style="width:64px;height:64px;border-radius:18px;border:1px solid var(--line)"/>
              <div>
                <div style="font-weight:900;font-size:18px"><?= esc($ownerName) ?></div>
                <div style="color:var(--muted);font-weight:800">Role: Owner</div>
                <div style="color:var(--muted);font-weight:800">Username: <?= esc($ownerUsername) ?></div>
              </div>
            </div>

            <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap">
              <button class="qact primary" type="button" onclick="toast('Edit Profil (simulasi)')">Edit Profil</button>
              <button class="qact" type="button" onclick="toast('Ubah Password (simulasi)')">Ubah Password</button>
              <a class="qact" href="?action=logout">Logout</a>
            </div>
          </div>

          <div class="card pad">
            <h3 style="margin:0 0 10px;color:#6b4b36">Pengaturan Toko</h3>
            <div class="field">
              <label>Nama Toko</label>
              <input value="LIVERA Home Living" readonly>
            </div>
            <div class="field">
              <label>Alamat</label>
              <input value="Jl. Contoh No. 123, Yogyakarta" readonly>
            </div>
            <div class="field">
              <label>Mode</label>
              <select>
                <option selected>Light (default)</option>
                <option>Dark (simulasi)</option>
              </select>
            </div>
            <button class="btn primary" type="button" onclick="toast('Disimpan (simulasi)')">Simpan</button>
          </div>
        </div>
      </section>

    </div>
  </div>
</div>

<!-- MODAL: ADD PRODUCT (SIMULASI) -->
<div class="modalOverlay" id="modalOverlay" aria-hidden="true">
  <div class="modal">
    <div class="modalHead">
      <b>Tambah Produk</b>
      <button class="smallbtn" type="button" onclick="closeModal()">✕</button>
    </div>
    <div class="modalBody">
      <div class="field">
        <label>Nama Produk</label>
        <input id="mName" placeholder="Contoh: Sofa Nara">
      </div>
      <div class="field">
        <label>SKU</label>
        <input id="mSku" placeholder="Contoh: SOF-099">
      </div>
      <div class="field">
        <label>Harga</label>
        <input id="mPrice" placeholder="Contoh: 2500000" inputmode="numeric">
      </div>
      <div class="field">
        <label>Stok</label>
        <input id="mStock" placeholder="Contoh: 10" inputmode="numeric">
      </div>
      <div class="field">
        <label>Status</label>
        <select id="mStatus">
          <option>OK</option>
          <option>Low Stock</option>
        </select>
      </div>
      <div style="color:var(--muted);font-weight:800;font-size:13px;line-height:1.5">
        Ini masih simulasi (tanpa database). Tombol Simpan hanya menampilkan notifikasi.
      </div>
    </div>
    <div class="modalFoot">
      <button class="btn gray" type="button" onclick="closeModal()">Batal</button>
      <button class="btn primary" type="button" onclick="saveProduct()">Simpan</button>
    </div>
  </div>
</div>

<script>
/* ===================== SMALL TOAST ===================== */
function toast(msg){
  let t = document.getElementById('toastBox');
  if(!t){
    t = document.createElement('div');
    t.id='toastBox';
    t.style.position='fixed';
    t.style.left='50%';
    t.style.top='14px';
    t.style.transform='translateX(-50%)';
    t.style.background='#111';
    t.style.color='#fff';
    t.style.padding='10px 14px';
    t.style.borderRadius='999px';
    t.style.fontWeight='900';
    t.style.fontSize='14px';
    t.style.zIndex='999';
    t.style.display='none';
    document.body.appendChild(t);
  }
  t.textContent = msg;
  t.style.display='block';
  clearTimeout(window.__t);
  window.__t=setTimeout(()=>t.style.display='none', 1600);
}

/* ===================== NAV / PAGE SWITCH (NO RELOAD) ===================== */
function goPage(key){
  document.querySelectorAll('.section').forEach(s=>s.classList.remove('active'));
  const page = document.getElementById('page-'+key);
  if(page) page.classList.add('active');

  document.querySelectorAll('.navbtn').forEach(b=>b.classList.remove('active'));
  const btn = document.querySelector('.navbtn[data-page="'+key+'"]');
  if(btn) btn.classList.add('active');

  window.scrollTo({top:0, behavior:'smooth'});
}

document.querySelectorAll('.navbtn').forEach(btn=>{
  btn.addEventListener('click', ()=> goPage(btn.dataset.page));
});

/* ===================== ALERT DISMISS ===================== */
function dismissAlert(xbtn){
  const row = xbtn.closest('.alert');
  if(row) row.remove();
  updateNotifCount();
}
function updateNotifCount(){
  const left = document.querySelectorAll('#alertsWrap .alert').length;
  const el = document.getElementById('notifCount');
  if(el) el.textContent = left;
}
document.getElementById('btnClearAlerts')?.addEventListener('click', ()=>{
  document.getElementById('alertsWrap').innerHTML = '';
  updateNotifCount();
  toast('Alerts cleared');
});
document.getElementById('btnNotif')?.addEventListener('click', ()=>{
  toast('Notifikasi ditampilkan di bagian Alerts');
  goPage('dash');
  document.getElementById('alertsWrap')?.scrollIntoView({behavior:'smooth', block:'center'});
});

/* ===================== MODAL ===================== */
const overlay = document.getElementById('modalOverlay');
document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());
document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());
document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());
document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());
document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());
document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());
document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

document.getElementById('btnAddProduct')?.addEventListener('click', ()=>openModal());

function openModal(){
  overlay.style.display='flex';
  overlay.setAttribute('aria-hidden','false');
}
function closeModal(){
  overlay.style.display='none';
  overlay.setAttribute('aria-hidden','true');
}
overlay.addEventListener('click', (e)=>{
  if(e.target === overlay) closeModal();
});
function saveProduct(){
  const name = document.getElementById('mName').value.trim();
  if(!name){
    toast('Nama produk wajib diisi');
    return;
  }
  closeModal();
  toast('Produk disimpan (simulasi): '+name);
}

/* ===================== TABLE SEARCH + SORT ===================== */
function makeSearch(inputId, tableId, extraFilterFn){
  const input = document.getElementById(inputId);
  const table = document.getElementById(tableId);
  if(!input || !table) return;

  input.addEventListener('input', ()=>{
    const q = input.value.trim().toLowerCase();
    const rows = table.querySelectorAll('tbody tr');
    rows.forEach(tr=>{
      const text = tr.innerText.toLowerCase();
      let ok = text.includes(q);
      if(extraFilterFn) ok = ok && extraFilterFn(tr);
      tr.style.display = ok ? '' : 'none';
    });
  });
}

function makeSort(tableId){
  const table = document.getElementById(tableId);
  if(!table) return;
  const ths = table.querySelectorAll('thead th[data-sort]');
  ths.forEach(th=>{
    let dir = 1;
    th.addEventListener('click', ()=>{
      const key = th.dataset.sort;
      const tbody = table.querySelector('tbody');
      const rows = Array.from(tbody.querySelectorAll('tr'));

      rows.sort((a,b)=>{
        const av = a.querySelector(`td:nth-child(${th.cellIndex+1})`)?.innerText.trim() || '';
        const bv = b.querySelector(`td:nth-child(${th.cellIndex+1})`)?.innerText.trim() || '';

        const an = av.replace(/[^\d]/g,'');
        const bn = bv.replace(/[^\d]/g,'');

        const aNum = an ? parseInt(an,10) : NaN;
        const bNum = bn ? parseInt(bn,10) : NaN;

        if(!Number.isNaN(aNum) && !Number.isNaN(bNum)){
          return (aNum - bNum) * dir;
        }
        return av.localeCompare(bv) * dir;
      });

      dir *= -1;
      rows.forEach(r=>tbody.appendChild(r));
      toast('Sorted by '+key);
    });
  });
}

makeSearch('orderSearchDash', 'ordersTableDash');
makeSearch('custSearchDash', 'custTableDash');

const statusFilter = document.getElementById('statusFilter');
makeSearch('orderSearch', 'ordersTable', (tr)=>{
  if(!statusFilter || !statusFilter.value) return true;
  return tr.innerText.includes(statusFilter.value);
});
statusFilter?.addEventListener('change', ()=> {
  document.getElementById('orderSearch')?.dispatchEvent(new Event('input'));
});

makeSearch('custSearch', 'custTable');
makeSearch('prodSearch', 'prodTable');

['ordersTableDash','custTableDash','ordersTable','custTable','prodTable'].forEach(makeSort);

/* ===================== CHARTS ===================== */
const sales7 = <?= json_encode($sales7) ?>;
const sales30 = <?= json_encode($sales30) ?>;
const delivery = <?= json_encode($deliveryStatus) ?>;

const ctx = document.getElementById('salesChart').getContext('2d');
let salesChart;

function buildSales(data){
  const labels = data.map(x=>x.day);
  const values = data.map(x=>x.value);
  if(salesChart) salesChart.destroy();

  salesChart = new Chart(ctx, {
    type:'line',
    data:{
      labels,
      datasets:[{
        label:'Sales',
        data: values,
        tension:.35,
        fill:true,
      }]
    },
    options:{
      plugins:{
        legend:{display:false},
        tooltip:{
          callbacks:{
            label:(c)=> ' ' + new Intl.NumberFormat('id-ID', {style:'currency', currency:'IDR', maximumFractionDigits:0}).format(c.parsed.y)
          }
        }
      },
      scales:{
        x:{grid:{display:false}},
        y:{
          ticks:{
            callback:(v)=> 'Rp ' + (v/1000)+'K'
          }
        }
      }
    }
  });
}
buildSales(sales7);

document.getElementById('rangeSelect')?.addEventListener('change', (e)=>{
  const v = e.target.value;
  buildSales(v==='30' ? sales30 : sales7);
  toast('Range: Last '+v+' days');
});

const dctx = document.getElementById('donutChart').getContext('2d');
new Chart(dctx, {
  type:'doughnut',
  data:{
    labels:Object.keys(delivery),
    datasets:[{
      data:Object.values(delivery),
      borderWidth:2
    }]
  },
  options:{
    plugins:{ legend:{position:'right'} },
    cutout:'62%'
  }
});

/* initial notif count */
updateNotifCount();
</script>
</body>
</html>
