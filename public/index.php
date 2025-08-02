<?php
// pos-app/public/index.php
session_start();
require_once __DIR__ . '/../config/db.php';

// Jika konstanta belum didefinisikan (IDE), definisikan default dulu
if (!defined('CURRENT_PAGE')) {
    define('CURRENT_PAGE', '');
}
// Ambil current page dari konstanta
$currentPage = CURRENT_PAGE;


// Ambil page, default ke dashboard
$page = $_GET['page'] ?? 'dashboard';

// Halaman‐halaman public (bisa diakses tanpa login)
// login_process adalah skrip yang menangani POST dari login form
$public_pages = ['login', 'login_process'];

// Jika belum login dan bukan halaman public → redirect ke login
if (!isset($_SESSION['user']) && !in_array($page, $public_pages)) {
    header('Location: index.php?page=login');
    exit;
}

// ** Penanganan Checkout secara terpisah **
if ($page === 'checkout') {
    // langsung include checkout.php, tidak pakai header/footer
    include __DIR__ . '/../pages/checkout.php';
    exit;
}

// ** Penanganan Checkout secara terpisah **
if ($page === 'receipt') {
    // langsung include checkout.php, tidak pakai header/footer
    include __DIR__ . '/../pages/receipt.php';
    exit;
}

// Jika memang halaman login atau login_process → include & keluar
if (in_array($page, $public_pages)) {
    include __DIR__ . '/../pages/' . $page . '.php';
    exit;  // hentikan eksekusi lebih lanjut, jangan include header/footer
}

// Daftar page yang diizinkan setelah login
$allowed_pages = [
    'dashboard',
    'category_list',
    'category_form',
    'product_list',
    'product_form',
    'cart',
    'checkout',
    'receipt',
    'logout',
    'stock_in_list',
    'stock_in_form'

];

// Validasi page, fallback ke dashboard bila tidak dikenal
if (!in_array($page, $allowed_pages)) {
    $page = 'dashboard';
}

// Begin rendering layout penuh
include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../pages/' . $page . '.php';
include __DIR__ . '/../templates/footer.php';
