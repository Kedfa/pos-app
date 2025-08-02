<?php
// pos-app/actions/cart_clear.php
session_start();

// Hapus data keranjang
unset($_SESSION['cart']);

// Redirect kembali ke halaman cart
header('Location: ../public/index.php?page=cart');
exit;
