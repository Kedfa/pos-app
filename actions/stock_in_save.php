<?php
// actions/stock_in_save.php
session_start();
require_once __DIR__.'/../config/db.php';

$product_id = (int)$_POST['product_id'];
$qty        = (int)$_POST['qty'];
$cost_price = (float)$_POST['cost_price'];
$sell_price = (float)$_POST['sell_price'];

// Simpan record masuk
$stmt = $conn->prepare("
  INSERT INTO stock_in (product_id, qty, cost_price, sell_price)
  VALUES (?, ?, ?, ?)
");
$stmt->bind_param('iidd', $product_id, $qty, $cost_price, $sell_price);
$stmt->execute();
$stmt->close();

// Update produk: tambah stok & update harga jual
$stmt2 = $conn->prepare("
  UPDATE products SET
    stock = stock + ?,
    price = ?
  WHERE id = ?
");
$stmt2->bind_param('idi', $qty, $sell_price, $product_id);
$stmt2->execute();
$stmt2->close();

$_SESSION['success'] = 'Barang masuk berhasil disimpan.';
header('Location: ../public/index.php?page=stock_in_list');
exit;
