<?php
// pos-app/pages/dashboard_report.php
require_once __DIR__ . '/../config/db.php';

$today = date('Y-m-d');

// 1) Total Produk
$resProd = $conn->query("SELECT COUNT(*) AS total_prod FROM products");
$totalProd = $resProd->fetch_assoc()['total_prod'];

// 2) Total Transaksi (Keluar) Hari Ini
$resTrans = $conn->query("
  SELECT COUNT(*) AS total_trans
  FROM transactions
  WHERE DATE(trans_date) = '$today'
");
$totalTrans = $resTrans->fetch_assoc()['total_trans'];

// 3) Total Barang Masuk Hari Ini
$resIn = $conn->query("
  SELECT COUNT(*) AS total_in
  FROM stock_in
  WHERE DATE(in_date) = '$today'
");
$totalIn = $resIn->fetch_assoc()['total_in'];

// 4) Detail Keluar (untuk laporan tabel)
$stmtOut = $conn->prepare("
  SELECT p.name, ti.qty, ti.subtotal, t.trans_date
  FROM transaction_items ti
  JOIN transactions t ON ti.transaction_id = t.id
  JOIN products p ON ti.product_id = p.id
  WHERE DATE(t.trans_date) = ?
  ORDER BY t.trans_date DESC
");
$stmtOut->bind_param('s', $today);
$stmtOut->execute();
$resOutDetails = $stmtOut->get_result();
$stmtOut->close();

// 5) Detail Masuk (koreksi: alias p.name AS product agar key 'product' tersedia)
$stmtIn = $conn->prepare("
  SELECT 
    p.name      AS product,    -- tambahkan alias 'product'
    si.qty      AS qty, 
    si.cost_price,
    si.sell_price, 
    si.in_date
  FROM stock_in si
  JOIN products p ON si.product_id = p.id
  WHERE DATE(si.in_date) = ?
  ORDER BY si.in_date DESC
");
$stmtIn->bind_param('s', $today);
$stmtIn->execute();
$resInDetails = $stmtIn->get_result();
$stmtIn->close();

// 6) Activity Terbaru (gabungan Masuk/Keluar/Upload/Edit)
$activities = [];

// a) Ambil Masuk sebagai activity
$stmtA = $conn->prepare("
  SELECT si.in_date AS act_time, p.name AS product, si.qty AS qty,
         si.cost_price AS price, 'Masuk' AS type
  FROM stock_in si
  JOIN products p ON si.product_id = p.id
  WHERE DATE(si.in_date) = ?
");
$stmtA->bind_param('s', $today);
$stmtA->execute();
$resA = $stmtA->get_result();
while ($r = $resA->fetch_assoc()) {
  $activities[] = $r;
}
$stmtA->close();

// b) Ambil Keluar
$stmtB = $conn->prepare("
  SELECT t.trans_date AS act_time, p.name AS product, ti.qty AS qty,
         ti.subtotal AS price, 'Keluar' AS type
  FROM transaction_items ti
  JOIN transactions t ON ti.transaction_id = t.id
  JOIN products p ON ti.product_id = p.id
  WHERE DATE(t.trans_date) = ?
");
$stmtB->bind_param('s', $today);
$stmtB->execute();
$resB = $stmtB->get_result();
while ($r = $resB->fetch_assoc()) {
  $activities[] = $r;
}
$stmtB->close();

// c) Edit Produk (jika kolom updated_at ada)
$resCheck = $conn->query("SHOW COLUMNS FROM products LIKE 'updated_at'");
if ($resCheck->num_rows) {
  $stmtC = $conn->prepare("
    SELECT updated_at AS act_time, name AS product, NULL AS qty,
           NULL AS price, 'Edit Produk' AS type
    FROM products
    WHERE DATE(updated_at) = ?
    ORDER BY updated_at DESC
    LIMIT 10
  ");
  $stmtC->bind_param('s', $today);
  $stmtC->execute();
  $resC = $stmtC->get_result();
  while ($r = $resC->fetch_assoc()) {
    $activities[] = $r;
  }
  $stmtC->close();
}

// d) Urutkan activities berdasar act_time desc dan ambil 10
usort($activities, function($a, $b) {
  return strtotime($b['act_time']) <=> strtotime($a['act_time']);
});
if (count($activities) > 10) {
  $activities = array_slice($activities, 0, 10);
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <style>
    /* Gaya sederhana untuk cetak PDF: font terbaca, tabel rapi */
    body { font-family: Arial, sans-serif; font-size: 12px; }
    h2 { text-align: center; margin-bottom: 1rem; }
    .summary { width: 100%; margin-bottom: 1rem; }
    .summary td { padding: 0.25rem; }
    .table-container { margin-bottom: 1.5rem; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 0.5rem; }
    th, td { border: 1px solid #444; padding: 0.3rem; text-align: left; }
    th { background-color: #eee; }
    .badge { padding: 0.2rem 0.4rem; border-radius: 3px; color: #fff; font-size: 11px; }
    .badge-masuk { background-color: #f0ad4e; }   /* oranye */
    .badge-keluar { background-color: #d9534f; }  /* merah */
    .badge-edit   { background-color: #5bc0de; }  /* biru muda */
  </style>
</head>
<body>
  <h2>Laporan Harian Majapahit Mart<br><?php echo date('d-m-Y'); ?></h2>

  <!-- Ringkasan Angka Statistik -->
  <table class="summary">
    <tr>
      <td><strong>Total Produk:</strong> <?= $totalProd ?></td>
      <td><strong>Transaksi Keluar Hari Ini:</strong> <?= $totalTrans ?></td>
      <td><strong>Barang Masuk Hari Ini:</strong> <?= $totalIn ?></td>
    </tr>
  </table>

  <!-- Tabel Detail Barang Keluar -->
  <div class="table-container">
    <h4>Detail Barang Keluar Hari Ini</h4>
    <?php if ($resOutDetails->num_rows): ?>
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Produk</th>
            <th>Qty</th>
            <th>Subtotal (Rp)</th>
            <th>Waktu &amp; Tanggal</th>
          </tr>
        </thead>
        <tbody>
          <?php $i=1; while($row = $resOutDetails->fetch_assoc()): ?>
            <tr>
              <td><?= $i++ ?></td>
              <td><?= htmlspecialchars($row['name']) ?></td>
              <td><?= $row['qty'] ?></td>
              <td><?= number_format($row['subtotal'], 2, ',', '.') ?></td>
              <td><?= date('H:i:s, d-m-Y', strtotime($row['trans_date'])) ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    <?php else: ?>
      <p>Tidak ada transaksi keluar hari ini.</p>
    <?php endif; ?>
  </div>

    <!-- Tabel Detail Barang Masuk -->
  <div class="table-container">
    <h4>Detail Barang Masuk Hari Ini</h4>
    <?php if ($resInDetails->num_rows): ?>
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Produk</th>
            <th>Qty</th>
            <th>Harga Beli (Rp)</th>
            <th>Harga Jual (Rp)</th>
            <th>Waktu &amp; Tanggal</th>
          </tr>
        </thead>
        <tbody>
          <?php $j = 1; while($row = $resInDetails->fetch_assoc()): ?>
            <tr>
              <td><?= $j++ ?></td>
              <td><?= htmlspecialchars($row['product']) ?></td>
              <td><?= $row['qty'] ?></td>
              <td><?= number_format($row['cost_price'], 2, ',', '.') ?></td>
              <td><?= number_format($row['sell_price'], 2, ',', '.') ?></td>
              <td><?= date('H:i:s, d-m-Y', strtotime($row['in_date'])) ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    <?php else: ?>
      <p>Tidak ada barang masuk hari ini.</p>
    <?php endif; ?>
  </div>


  <!-- Activity Terbaru -->
  <div class="table-container">
    <h4>Activity Terbaru (Masuk / Keluar / Edit Produk)</h4>
    <?php if (empty($activities)): ?>
      <p>Tidak ada aktivitas hari ini.</p>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Tipe</th>
            <th>Produk</th>
            <th>Qty</th>
            <th>Harga (Rp)</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($activities as $act): ?>
            <tr>
              <td><?= date('H:i:s', strtotime($act['act_time'])) ?></td>
              <td>
                <?php 
                  if ($act['type'] === 'Masuk') {
                    echo '<span class="badge badge-masuk">Masuk</span>';
                  } elseif ($act['type'] === 'Keluar') {
                    echo '<span class="badge badge-keluar">Keluar</span>';
                  } else {
                    echo '<span class="badge badge-edit">Edit</span>';
                  }
                ?>
              </td>
              <td><?= htmlspecialchars($act['product']) ?></td>
              <td><?= $act['qty'] ?? '-' ?></td>
              <td>
                <?php 
                  if ($act['price'] !== null) {
                    echo number_format($act['price'], 2, ',', '.');
                  } else {
                    echo '-';
                  }
                ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <!-- Footer Laporan -->
  <div style="text-align:center; margin-top:2rem; font-size:10px; color:#666">
    <p>-- Laporan dibuat pada: <?= date('Y-m-d H:i:s'); ?> --</p>
    <p>Majapahit Mart &copy; <?= date('Y'); ?></p>
  </div>
</body>
</html>
