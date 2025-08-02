<?php
// pos-app/actions/cart_remove.php
session_start();

// Tangkap ID produk yang akan dihapus
$id = isset($_POST['id']) ? (int)$_POST['id'] : null;

if ($id !== null && isset($_SESSION['cart'][$id])) {
    // Hapus item tertentu
    unset($_SESSION['cart'][$id]);
}

// Kembalikan ke halaman Cart
header('Location: ../public/index.php?page=cart');
exit;
