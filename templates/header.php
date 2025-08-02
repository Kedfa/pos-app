<?php
// pos-app/templates/header.php
// Tangkap current page dari konstanta, fallback ke '' jika belum didefinisikan

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>MAJAPAHIT MART</title>
  <!-- Bootstrap 5 via CDN -->
  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet"
    crossorigin="anonymous"
  >
  <!-- Font Awesome (ikon) -->
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    crossorigin="anonymous"
    referrerpolicy="no-referrer"
  />
  <!-- Custom CSS (load terakhir) -->
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <!-- Navbar Utama -->
  <nav class="navbar navbar-expand-lg navbar-top shadow-sm">
    <div class="container-fluid">
      <a class="navbar-brand d-flex align-items-center" href="index.php?page=dashboard">
        <i class="fas fa-store fa-lg me-2"></i>
        <span class="fw-bold">MAJAPAHIT MART</span>
      </a>
      <button
        class="navbar-toggler"
        type="button"
        data-bs-toggle="collapse"
        data-bs-target="#navbarMenu"
        aria-controls="navbarMenu"
        aria-expanded="false"
        aria-label="Toggle navigation"
      >
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarMenu">
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
          <?php if ($currentPage !== 'checkout'): ?>
            <li class="nav-item">
              <a class="nav-link" href="index.php?page=logout">
                <i class="fas fa-sign-out-alt me-1"></i> Logout
              </a>
            </li>
          <?php else: ?>
            <li class="nav-item">
              <a class="nav-link" href="index.php?page=cart">
                <i class="fas fa-arrow-left me-1"></i> Kembali
              </a>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>

  <?php if ($currentPage !== 'checkout'): ?>
    <div class="container-fluid">
      <div class="row vh-100">
        <!-- Sidebar -->
        <nav class="col-auto sidebar d-none d-lg-block p-3">
          <ul class="nav flex-column">
            <li class="nav-item mb-3">
              <a class="nav-link<?= $currentPage==='dashboard' ? ' active' : '' ?>" href="index.php?page=dashboard">
                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
              </a>
            </li>
            <li class="nav-item mb-3">
              <a class="nav-link<?= $currentPage==='stock_in_list' ? ' active' : '' ?>"
                href="index.php?page=stock_in_list">
                <i class="fas fa-download me-2"></i> Barang Masuk
              </a>
            </li>
            <li class="nav-item mb-3">
              <a class="nav-link<?= $currentPage==='category_list' ? ' active' : '' ?>" href="index.php?page=category_list">
                <i class="fas fa-list me-2"></i> Kategori
              </a>
            </li>
            <li class="nav-item mb-3">
              <a class="nav-link<?= $currentPage==='product_list' ? ' active' : '' ?>" href="index.php?page=product_list">
                <i class="fas fa-box-open me-2"></i> Produk
              </a>
            </li>
            <li class="nav-item mb-3">
              <a class="nav-link<?= $currentPage==='cart' ? ' active' : '' ?>" href="index.php?page=cart">
                <i class="fas fa-shopping-cart me-2"></i> Order
                <?php if (!empty($_SESSION['cart'])): ?>
                  <span class="badge bg-danger rounded-pill ms-auto"><?= count($_SESSION['cart']) ?></span>
                <?php endif; ?>
              </a>
            </li>
          </ul>
        </nav>

        <!-- Konten Utama -->
        <main class="col overflow-auto p-4">
  <?php else: ?>
    <!-- Checkout page: konten penuh tanpa sidebar -->
    <main class="container py-4">
  <?php endif; ?>