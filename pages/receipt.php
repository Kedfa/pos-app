<?php
// pos-app/pages/receipt.php
// Struk untuk printer thermal 58mm

date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../config/db.php';

// Ambil data transaksi terakhir dari session
$info = $_SESSION['last_transaction'] ?? null;
if (!$info) {
    echo '<div class="container my-5">'
       . '<div class="alert alert-warning text-center">'
       . 'Tidak ada transaksi terakhir. '
       . '<a href="index.php?page=dashboard" class="alert-link">Kembali ke Dashboard</a>'
       . '</div></div>';
    return;
}

$trans_id = $info['id'];
$total    = $info['total'];
$paid     = $info['paid'];
$change   = $info['change'];

// Ambil detail item dalam transaksi
$stmt = $conn->prepare(
    "SELECT ti.qty, ti.subtotal, p.name, p.price
     FROM transaction_items ti
     JOIN products p ON ti.product_id = p.id
     WHERE ti.transaction_id = ?"
);
$stmt->bind_param('i', $trans_id);
$stmt->execute();
$res = $stmt->get_result();
$items = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Struk Transaksi #<?= $trans_id ?></title>
  <!-- Kita tetap gunakan Bootstrap untuk styling dasar, namun sebagian besar CSS di-override -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    /* Aturan default untuk layar */
    body {
      background-color: #ffffff;
      margin: 0;
      padding: 0;
      font-family: Arial, sans-serif;
      font-size: 12px;
      color: #000;
    }
    #receipt {
      width: 58mm;            /* Lebar kertas thermal 58mm */
      padding: 4mm 2mm;       /* Sedikit padding agar teks tidak terlalu mepet */
      margin: 0 auto;
    }
    #receipt .header {
      text-align: center;
      margin-bottom: 2mm;
    }
    #receipt .header h5 {
      font-size: 14px;
      margin: 0;
      padding: 0;
    }
    #receipt .header small {
      font-size: 10px;
    }
    #receipt .info {
      margin-bottom: 2mm;
      font-size: 10px;
    }
    #receipt .info div {
      line-height: 1.2;
    }
    #receipt table {
      width: 100%;
      border-collapse: collapse;
      font-size: 10px;
    }
    #receipt th, #receipt td {
      padding: 1mm 0;
    }
    #receipt th {
      border-bottom: 1px dashed #000;
    }
    #receipt .text-center {
      text-align: center;
    }
    #receipt .text-end {
      text-align: right;
    }
    #receipt .totals td {
      padding-top: 2mm;
      font-weight: bold;
      font-size: 11px;
    }
    #receipt .qr-code {
      text-align: center;
      margin-top: 3mm;
    }
    #receipt .qr-code img {
      width: 24mm;
      height: 24mm;
    }
    #receipt footer {
      text-align: center;
      margin-top: 3mm;
      font-size: 9px;
      line-height: 1.2;
    }
    .no-print {
      display: none;
    }

    /* Aturan khusus saat print ke printer thermal */
    @media print {
      body, #receipt {
        margin: 0;
        padding: 0;
      }
      /* Hilangkan semua elemen selain #receipt */
      body * {
        visibility: hidden;
      }
      #receipt, #receipt * {
        visibility: visible;
      }
      #receipt {
        position: absolute;
        top: 0;
        left: 0;
      }
    }
  </style>
</head>
<body>
  <div id="receipt">
    <div class="header">
      <h5>MAJAPAHIT MART</h5>
      <small>Jl. Sugeng No. 10, Jakarta<br>Telp: (021) 555-1234</small>
    </div>
    <div class="info">
      <div><strong>ID:</strong> <?= $trans_id ?></div>
      <div><strong>Waktu:</strong> <?= date('Y-m-d H:i:s') ?></div>
    </div>
    <table>
      <thead>
        <tr>
          <th style="width: 55%;">Item</th>
          <th style="width: 15%;" class="text-center">Qty</th>
          <th style="width: 30%;" class="text-end">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($items as $it): ?>
        <tr>
          <td><?= htmlspecialchars($it['name']) ?></td>
          <td class="text-center"><?= $it['qty'] ?></td>
          <td class="text-end">Rp <?= number_format($it['subtotal'], 2, ',', '.') ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot class="totals">
        <tr>
          <td colspan="2">Total:</td>
          <td class="text-end">Rp <?= number_format($total, 2, ',', '.') ?></td>
        </tr>
        <tr>
          <td colspan="2">Bayar:</td>
          <td class="text-end">Rp <?= number_format($paid, 2, ',', '.') ?></td>
        </tr>
        <tr>
          <td colspan="2">Kembali:</td>
          <td class="text-end">Rp <?= number_format($change, 2, ',', '.') ?></td>
        </tr>
      </tfoot>
    </table>
    <div class="qr-code">
      <!-- Sesuaikan ukuran QR code agar tidak terlalu besar di lebar 58mm -->
      <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=ID%3A<?= $trans_id ?>" alt="QR Code">
      <div><small>Scan untuk verifikasi</small></div>
    </div>
    <footer>
      Terima kasih atas kunjungan Anda!<br>
      Simpan struk ini untuk klaim garansi.
    </footer>
    <div class="text-center no-print" style="margin-top: 5mm;">
      <button class="btn btn-primary me-2" onclick="window.print()" style="font-size:10px; padding:4px 8px;">Cetak Struk</button>
      <a href="index.php?page=dashboard" class="btn btn-secondary" style="font-size:10px; padding:4px 8px;">Selesai</a>
    </div>
  </div>
</body>
</html>
