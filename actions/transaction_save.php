<?php
// actions/transaction_save.php
session_start();
require_once __DIR__ . '/../config/db.php';

$cart  = $_SESSION['cart'] ?? [];
if (empty($cart)) {
  header('Location: ../public/index.php?page=product_list');
  exit;
}

// Hitung total & bayar
$total = 0;
foreach ($cart as $item) {
  $total += $item['price'] * $item['qty'];
}
$paid = (float) $_POST['paid'];
$change = $paid - $total;

// Simpan transaksi
$stmt = $conn->prepare("INSERT INTO transactions (total_amount) VALUES (?)");
$stmt->bind_param('d', $total);
$stmt->execute();
$trans_id = $stmt->insert_id;
$stmt->close();

// Simpan tiap item & update stock
$stmtItem = $conn->prepare("
  INSERT INTO transaction_items (transaction_id, product_id, qty, subtotal)
  VALUES (?, ?, ?, ?)
");
$stmtStock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
foreach ($cart as $id => $item) {
  $sub   = $item['price'] * $item['qty'];
  $stmtItem->bind_param('iiid', $trans_id, $id, $item['qty'], $sub);
  $stmtItem->execute();

  $stmtStock->bind_param('ii', $item['qty'], $id);
  $stmtStock->execute();
}
$stmtItem->close();
$stmtStock->close();

// Bersihkan cart, simpan info ke session untuk receipt
$_SESSION['last_transaction'] = [
  'id'     => $trans_id,
  'total'  => $total,
  'paid'   => $paid,
  'change' => $change
];
unset($_SESSION['cart']);

// Redirect ke halaman struk
header("Location: ../public/index.php?page=receipt");
exit;
