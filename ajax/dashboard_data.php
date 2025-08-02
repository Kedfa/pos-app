<?php
// pos-app/ajax/dashboard_data.php
require_once __DIR__ . '/../config/db.php';

// ---------------
// 1) Tangkap parameter GET: product_id & period
// ---------------
$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 1;
// period: 'today','1_week','1_month','3_months','6_months','1_year'
$period = isset($_GET['period']) ? $_GET['period'] : '1_month';

// ---------------
// 2) Tentukan $start (tanggal mulai) dan format grouping $groupFormat
// ---------------
switch ($period) {
    case 'today':
        $start = date('Y-m-d') . ' 00:00:00';
        $groupFormat = '%H';       // group per jam: "00","01",...,"23"
        break;
    case '1_week':
        $start = date('Y-m-d', strtotime('-1 week')) . ' 00:00:00';
        $groupFormat = '%Y-%m-%d'; // group per hari
        break;
    case '1_month':
        $start = date('Y-m-d', strtotime('-1 month')) . ' 00:00:00';
        $groupFormat = '%Y-%m-%d'; // group per hari
        break;
    case '3_months':
        $start = date('Y-m-d', strtotime('-3 month')) . ' 00:00:00';
        $groupFormat = '%Y-%m';    // group per bulan
        break;
    case '6_months':
        $start = date('Y-m-d', strtotime('-6 month')) . ' 00:00:00';
        $groupFormat = '%Y-%m';    // group per bulan
        break;
    case '1_year':
    default:
        $start = date('Y-m-d', strtotime('-1 year')) . ' 00:00:00';
        $groupFormat = '%Y-%m';    // group per bulan
        break;
}

// Inisialisasi array
$dataCost   = [];
$dataSell   = [];
$dataProfit = [];

// ---------------
// 3) Query rata‐rata harga beli (stock_in) per periode
//
//    TABEL `stock_in` kolom kuncinya:
//    - product_id, qty, cost_price, sell_price, in_date
// ---------------
$stmtCost = $conn->prepare("
  SELECT 
    DATE_FORMAT(si.in_date, '$groupFormat') AS period,
    AVG(si.cost_price) AS avg_cost
  FROM stock_in si
  WHERE si.product_id = ?
    AND si.in_date >= ?
  GROUP BY period
");
$stmtCost->bind_param('is', $product_id, $start);
$stmtCost->execute();
$resCost = $stmtCost->get_result();
while ($row = $resCost->fetch_assoc()) {
    $dataCost[$row['period']] = (float)$row['avg_cost'];
}
$stmtCost->close();

// ---------------
// 4) Query rata‐rata harga jual & total profit per periode
//
//    Kita butuh menggabungkan transaction_items + transactions
//    dengan stock_in terbaru sebelum tanggal transaksi untuk menghitung profit.
//    SUB‐QUERY: kita ambil `cost_price` paling akhir untuk tiap produk,
//    di mana `in_date` <= `t.trans_date`.
//
//    profit per baris = ( (subtotal/qty) - cost_price ) * qty
// ---------------
$stmtSell = $conn->prepare("
  SELECT
    DATE_FORMAT(t.trans_date, '$groupFormat') AS period,
    AVG(ti.subtotal/ti.qty) AS avg_sell,
    SUM((ti.subtotal/ti.qty - si.cost_price) * ti.qty) AS total_profit
  FROM transaction_items ti
  JOIN transactions t ON ti.transaction_id = t.id
  JOIN (
    SELECT product_id, cost_price, in_date
    FROM stock_in
    WHERE product_id = ?
    ORDER BY in_date DESC
  ) si ON si.product_id = ti.product_id
         AND si.in_date <= t.trans_date
  WHERE ti.product_id = ?
    AND t.trans_date >= ?
  GROUP BY period
");
$stmtSell->bind_param('iis', $product_id, $product_id, $start);
$stmtSell->execute();
$resSell = $stmtSell->get_result();
while ($row = $resSell->fetch_assoc()) {
    $dataSell[$row['period']]   = (float)$row['avg_sell'];
    $dataProfit[$row['period']] = (float)$row['total_profit'];
}
$stmtSell->close();

// ---------------
// 5) Gabungkan semua key kampanye (periode) menjadi array urut
// ---------------
$allPeriods = array_keys(
    array_flip(array_merge(
        array_keys($dataCost),
        array_keys($dataSell)
    ))
);
sort($allPeriods);

// 6) Bentuk respon JSON
$response = [
    'periods'   => $allPeriods,
    'avg_cost'  => [],
    'avg_sell'  => [],
    'profit'    => []
];
foreach ($allPeriods as $p) {
    $response['avg_cost'][]  = $dataCost[$p]   ?? 0;
    $response['avg_sell'][]  = $dataSell[$p]   ?? 0;
    $response['profit'][]    = $dataProfit[$p] ?? 0;
}

header('Content-Type: application/json');
echo json_encode($response);
exit;
