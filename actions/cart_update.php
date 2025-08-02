<?php
// pos-app/actions/cart_update.php
session_start();
require_once __DIR__ . '/../config/db.php';

// Tangkap ID dan qty, bisa dari POST atau GET
$id  = isset($_REQUEST['id'])  ? (int) $_REQUEST['id']  : 0;
$qty = isset($_REQUEST['qty']) ? max(0, (int) $_REQUEST['qty']) : 1;

// Ambil stok dari DB
$stmt = $conn->prepare("SELECT stock, name FROM products WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->bind_result($stock, $name);
if (!$stmt->fetch()) {
    $_SESSION['error'] = 'Produk tidak ditemukan.';
    header('Location: ../public/index.php?page=cart');
    exit;
}
$stmt->close();

// Jika qty < 1, hapus dari keranjang
if ($qty < 1) {
    unset($_SESSION['cart'][$id]);
    $_SESSION['success'] = "Produk “{$name}” dihapus dari keranjang.";
} else {
    // Clamp ke stok maksimum
    $newQty = min($qty, $stock);
    if ($newQty !== $qty) {
        $_SESSION['error'] = "Hanya tersedia {$stock} unit “{$name}”.";
    }
    // Update atau tambah jika belum ada (tombol + akan memastikan item sudah ada)
    if (!isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id] = [
            'id'    => $id,
            'name'  => $name,
            'price' => 0,     // Akan di‐set via cart_add, tapi jika langsung update, 0 cukup placeholder
            'image' => '',
            'qty'   => $newQty
        ];
    } else {
        $_SESSION['cart'][$id]['qty'] = $newQty;
    }
    $_SESSION['success'] = "Kuantitas “{$name}” diperbarui menjadi {$newQty}.";
}

// Redirect kembali
header('Location: ../public/index.php?page=cart');
exit;
