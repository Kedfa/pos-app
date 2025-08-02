<?php
// pos-app/pages/checkout.php
require_once __DIR__ . '/../config/db.php';

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
  echo '<div class="alert alert-warning">Keranjang kosong. <a href="index.php?page=product_list" class="alert-link">Belanja dulu</a></div>';
  return;
}

// Hitung total
$total = array_reduce($cart, fn($sum, $item) => $sum + ($item['price'] * $item['qty']), 0);
?>


<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>MAJAPAHIT MART</title>
  <!-- Bootstrap 5 via CDN -->
  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet"
    integrity="sha384-…"
    crossorigin="anonymous"
  >
  <!-- Custom CSS -->
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <!-- Navbar Utama -->
  <nav class="navbar navbar-expand-lg navbar-light bg-light mb-3">
    <div class="container-fluid">
      <a class="navbar-brand" href="index.php?page=dashboard">MAJAPAHIT MART</a>
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
            <a class="nav-link" href="index.php?page=logout">Logout</a>
        </li>
      </ul>
    </div>
  </nav>

      <!-- Konten Utama (8 kolom) -->
      <main class="col-md-12 overflow-auto p-2">



<div class="container">
  <h1 class="mb-4">Checkout</h1>

  <div class="card">
    <div class="card-body">
      <!-- Daftar Barang -->
      <div class="table-responsive mb-4">
        <table class="table table-hover align-middle">
          <thead class="table-light">
            <tr>
              <th>Produk</th>
              <th class="text-center">Qty</th>
              <th class="text-end">Subtotal</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($cart as $item): ?>
            <tr>
              <td><?= htmlspecialchars($item['name']) ?></td>
              <td class="text-center"><?= $item['qty'] ?></td>
              <td class="text-end">Rp <?= number_format($item['price'] * $item['qty'], 2, ',', '.') ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Total & Form Bayar -->
      <div class="row">
        <div class="col-md-6">
          <h4>Total Tagihan:</h4>
          <p class="fs-3 fw-bold">Rp <?= number_format($total, 2, ',', '.') ?></p>
        </div>
        <div class="col-md-6">
          <form action="../actions/transaction_save.php" method="post">
            <div class="mb-3">
              <label for="paid" class="form-label">Bayar (Rp)</label>
              <input 
                type="number" 
                id="paid" 
                name="paid" 
                class="form-control form-control-lg" 
                min="<?= $total ?>" 
                step="0.01" 
                placeholder="<?= number_format($total, 2, ',', '.') ?>" 
                required
              >
            </div>
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-success flex-grow-1">Bayar & Cetak Struk</button>
              <a href="index.php?page=cart" class="btn btn-outline-secondary flex-grow-1">Batal</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>



</main> <!-- tutup konten utama col-md-8 -->

  <footer class="text-center py-2 bg-light">
    &copy; <?= date('Y') ?> MAJAPAHIT MART
  </footer>

  <script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-…"
    crossorigin="anonymous"
  ></script>
  <script src="../assets/js/app.js"></script>
</body>
</html>