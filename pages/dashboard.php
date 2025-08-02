<?php
// pos-app/pages/dashboard.php
// Asumsi session_start(), db.php & header sudah di-include

// 1. Hitung Total Produk
$resProd = $conn->query("SELECT COUNT(*) AS total_prod FROM products");
$totalProd = $resProd->fetch_assoc()['total_prod'];

// 2. Hitung Total Transaksi (Barang Keluar) Hari Ini
$today = date('Y-m-d');
$resTrans = $conn->query("
  SELECT COUNT(*) AS total_trans 
  FROM transactions 
  WHERE DATE(trans_date) = '$today'
");
$totalTrans = $resTrans->fetch_assoc()['total_trans'];

// 3. Hitung Total Barang Masuk Hari Ini (opsional)
$resIn = $conn->query("
  SELECT COUNT(*) AS total_in 
  FROM stock_in 
  WHERE DATE(in_date) = '$today'
");
$totalIn = $resIn->fetch_assoc()['total_in'];

// 4. Ambil 10 Activity Terbaru (Masuk / Keluar / Edit Produk)
$activities = [];

// 4a. Barang Masuk
$inStmt = $conn->prepare("
  SELECT 
    si.in_date AS act_time,
    p.name      AS product,
    si.qty      AS qty,
    si.cost_price AS price,
    'Masuk'     AS type
  FROM stock_in si
  JOIN products p ON si.product_id = p.id
  WHERE DATE(si.in_date) = ?
");

// 4b. Barang Keluar
$outStmt = $conn->prepare("
  SELECT
    t.trans_date     AS act_time,
    p.name           AS product,
    ti.qty           AS qty,
    ti.subtotal      AS price,
    'Keluar'         AS type
  FROM transaction_items ti
  JOIN transactions t ON ti.transaction_id = t.id
  JOIN products p ON ti.product_id = p.id
  WHERE DATE(t.trans_date) = ?
");

// 4c. Produk Di‐edit (jika ada kolom updated_at)
$editStmt = null;
$hasUpdatedAt = false;
// Cek apakah kolom updated_at ada di tabel products
$resCheck = $conn->query("SHOW COLUMNS FROM products LIKE 'updated_at'");
if ($resCheck->num_rows) {
  $hasUpdatedAt = true;
  $editStmt = $conn->prepare("
    SELECT
      updated_at      AS act_time,
      name             AS product,
      NULL             AS qty,
      NULL             AS price,
      'Edit Produk'    AS type
    FROM products
    WHERE DATE(updated_at) = ?
    ORDER BY updated_at DESC
    LIMIT 10
  ");
}

// Eksekusi statement dan gabungkan hasil ke array $activities
$inStmt->bind_param('s', $today);
$inStmt->execute();
$resInDetails = $inStmt->get_result();
while ($row = $resInDetails->fetch_assoc()) {
  $activities[] = $row;
}
$inStmt->close();

$outStmt->bind_param('s', $today);
$outStmt->execute();
$resOutDetails = $outStmt->get_result();
while ($row = $resOutDetails->fetch_assoc()) {
  $activities[] = $row;
}
$outStmt->close();

if ($hasUpdatedAt) {
  $editStmt->bind_param('s', $today);
  $editStmt->execute();
  $resEditDetails = $editStmt->get_result();
  while ($row = $resEditDetails->fetch_assoc()) {
    $activities[] = $row;
  }
  $editStmt->close();
}

// 4d. Urutkan $activities berdasarkan act_time DESC dan ambil top 10
usort($activities, function($a, $b) {
  return strtotime($b['act_time']) <=> strtotime($a['act_time']);
});
if (count($activities) > 10) {
  $activities = array_slice($activities, 0, 10);
}

?>

<div class="container">
  <!-- Statistik Ringkas -->
  <div class="row mb-4">
    <div class="col-md-4 mb-3">
      <div class="card bg-success text-white shadow-sm">
        <div class="card-body">
          <h5 class="card-title">Total Produk</h5>
          <p class="display-6"><?= $totalProd ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-4 mb-3">
      <div class="card bg-info text-white shadow-sm">
        <div class="card-body">
          <h5 class="card-title">Transaksi Hari Ini</h5>
          <p class="display-6"><?= $totalTrans ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-4 mb-3">
      <div class="card bg-warning text-dark shadow-sm">
        <div class="card-body">
          <h5 class="card-title">Barang Masuk Hari Ini</h5>
          <p class="display-6"><?= $totalIn ?></p>
        </div>
      </div>
    </div>
  </div>

  <!-- Tabel Detail Barang Keluar Hari Ini (Tetap Ada) -->
  <div class="card shadow-sm mb-4">
    <div class="card-header bg-dark text-white">
      <h5 class="mb-0">Detail Barang Keluar Hari Ini</h5>
    </div>
    <div class="card-body p-0">
      <?php
      $stmt2 = $conn->prepare("
        SELECT p.name, ti.qty, ti.subtotal, t.trans_date
        FROM transaction_items ti
        JOIN transactions t ON ti.transaction_id = t.id
        JOIN products p ON ti.product_id = p.id
        WHERE DATE(t.trans_date) = ?
        ORDER BY t.trans_date DESC
        LIMIT 10
      ");
      $stmt2->bind_param('s', $today);
      $stmt2->execute();
      $resDetails = $stmt2->get_result();
      ?>
      <?php if ($resDetails->num_rows): ?>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="table-dark">
              <tr>
                <th>Produk</th>
                <th>Qty</th>
                <th>Subtotal</th>
                <th>Waktu & Tanggal</th>
              </tr>
            </thead>
            <tbody>
              <?php while($row = $resDetails->fetch_assoc()): ?>
              <tr>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= $row['qty'] ?></td>
                <td>Rp <?= number_format($row['subtotal'],2,',','.') ?></td>
                <td><?= date('H:i:s, d-m-Y', strtotime($row['trans_date'])) ?></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="p-3 text-center text-muted">Belum ada transaksi hari ini.</p>
      <?php endif; ?>
      <?php $stmt2->close(); ?>
    </div>
  </div>

  <!-- Activity Feed (Masuk / Keluar / Edit) -->
  <div class="card shadow-sm mb-4">
    <div class="card-header bg-primary text-white">
      <h5 class="mb-0">Activity Terbaru</h5>
    </div>
    <div class="card-body p-0">
      <?php if (empty($activities)): ?>
        <p class="p-3 text-center text-muted">Belum ada aktivitas hari ini.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-striped table-hover mb-0">
            <thead class="table-light">
              <tr>
                <th>Waktu</th>
                <th>Tipe</th>
                <th>Produk</th>
                <th>Qty</th>
                <th>Harga</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($activities as $act): ?>
              <tr>
                <td><?= date('H:i:s', strtotime($act['act_time'])) ?></td>
                <td>
                  <?php if ($act['type']==='Masuk'): ?>
                    <span class="badge bg-warning text-dark">Masuk</span>
                  <?php elseif ($act['type']==='Keluar'): ?>
                    <span class="badge bg-danger">Keluar</span>
                  <?php else: /* Edit Produk */ ?>
                    <span class="badge bg-info">Edit</span>
                  <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($act['product']) ?></td>
                <td><?= $act['qty'] ?? '-' ?></td>
                <td>
                  <?php
                    if ($act['price'] !== null) {
                      echo 'Rp '.number_format($act['price'],2,',','.');
                    } else {
                      echo '-';
                    }
                  ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Tunggu hingga halaman siap
document.addEventListener('DOMContentLoaded', function() {
  const priceCtx = document.getElementById('priceChart').getContext('2d');
  const profitCtx = document.getElementById('profitChart').getContext('2d');
  const periodSelect = document.getElementById('periodFilter');

  let priceChart, profitChart;

  function fetchAndRender(productId, period) {
    fetch(`../ajax/dashboard_data.php?product_id=${productId}&period=${period}`)
      .then(res => res.json())
      .then(data => {
        const labels = data.periods;
        const costData = data.avg_cost;
        const sellData = data.avg_sell;
        const profitData = data.profit;

        // Hancurkan chart lama jika ada
        if (priceChart)  priceChart.destroy();
        if (profitChart) profitChart.destroy();

        // 1) Price Chart (Avg Cost vs Avg Sell)
        priceChart = new Chart(priceCtx, {
          type: 'line',
          data: {
            labels: labels,
            datasets: [
              {
                label: 'Avg Cost Price',
                data: costData,
                borderColor: 'rgba(75, 192, 192, 1)',
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                tension: 0.3,
                fill: true
              },
              {
                label: 'Avg Sell Price',
                data: sellData,
                borderColor: 'rgba(255, 99, 132, 1)',
                backgroundColor: 'rgba(255, 99, 132, 0.2)',
                tension: 0.3,
                fill: true
              }
            ]
          },
          options: {
            responsive: true,
            scales: {
              x: {
                title: { display: true, text: (period === 'today' ? 'Jam (24-jam)' : 'Periode') }
              },
              y: {
                title: { display: true, text: 'Harga (Rp)' },
                beginAtZero: true
              }
            }
          }
        });

        // 2) Profit Chart (Bar)
        profitChart = new Chart(profitCtx, {
          type: 'bar',
          data: {
            labels: labels,
            datasets: [{
              label: 'Total Profit',
              data: profitData,
              backgroundColor: 'rgba(54, 162, 235, 0.6)',
              borderColor: 'rgba(54, 162, 235, 1)',
              borderWidth: 1
            }]
          },
          options: {
            responsive: true,
            scales: {
              x: {
                title: { display: true, text: (period === 'today' ? 'Jam (24-jam)' : 'Periode') }
              },
              y: {
                title: { display: true, text: 'Profit (Rp)' },
                beginAtZero: true
              }
            }
          }
        });
      })
      .catch(err => console.error(err));
  }

  // Inisialisasi default: product_id = 1, period = value di dropdown
  fetchAndRender(1, periodSelect.value);

  // Saat user ganti periode
  periodSelect.addEventListener('change', function() {
    fetchAndRender(1, this.value);
  });
});
</script>

  <!-- Link Cepat Tambah Produk / Kategori -->
  <div class="d-flex justify-content-end">
    <a href="index.php?page=product_form" class="btn btn-outline-primary me-2">
      <i class="fas fa-plus-circle me-1"></i> Tambah Produk Baru
    </a>
    <a href="index.php?page=category_form" class="btn btn-outline-secondary me-2">
      <i class="fas fa-plus-circle me-1"></i> Tambah Kategori Baru
    </a>
    <a href="../actions/dashboard_pdf.php" 
       target="_blank" 
       class="btn btn-outline-secondary">
      <i class="fas fa-file-pdf me-1"></i> Cetak Laporan PDF
    </a>
  </div>
</div>
