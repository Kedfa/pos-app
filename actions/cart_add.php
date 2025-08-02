<?php
// pos-app/actions/cart_add.php
session_start();
require_once __DIR__ . '/../config/db.php';

// Tangkap input dan validasi dasar
$id     = isset($_POST['id'])   ? (int) $_POST['id']   : 0;
$reqQty = isset($_POST['qty'])  ? max(1, (int) $_POST['qty']) : 1;

// Ambil data produk (termasuk stok, harga, nama, gambar)
$stmt = $conn->prepare("
  SELECT name, price, image, stock 
  FROM products 
  WHERE id = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->bind_result($name, $price, $image, $stock);
if (!$stmt->fetch()) {
    // Produk tidak ditemukan
    $_SESSION['error'] = 'Produk tidak ditemukan.';
    header('Location: ../public/index.php?page=cart');
    exit;
}
$stmt->close();

// Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Hitung jumlah yang sudah ada di keranjang
$inCartQty = isset($_SESSION['cart'][$id]['qty'])
    ? $_SESSION['cart'][$id]['qty']
    : 0;

// Hitung sisa stok yang bisa ditambahkan
$allowedAdd = $stock - $inCartQty;

if ($allowedAdd <= 0) {
    // Tidak ada stok tersisa
    $_SESSION['error'] = "Stok produk “{$name}” tersisa {$stock}, tidak bisa menambah lagi.";
} else {
    // Kuantitas yang benar-benar akan ditambahkan
    $addQty = min($reqQty, $allowedAdd);

    // Tambah atau buat entry baru di keranjang
    if (!isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id] = [
            'id'    => $id,
            'name'  => $name,
            'price' => $price,
            'image' => $image,
            'qty'   => $addQty,
        ];
    } else {
        $_SESSION['cart'][$id]['qty'] += $addQty;
    }

    // Set pesan sukses atau peringatan jika partial
    if ($addQty < $reqQty) {
        $_SESSION['error'] = "Hanya {$addQty} unit “{$name}” yang ditambahkan (stok terbatas).";
    } else {
        $_SESSION['success'] = "{$addQty} unit “{$name}” berhasil ditambahkan ke keranjang.";
    }
}

// Redirect kembali ke halaman cart
header('Location: ../public/index.php?page=cart');
exit;
