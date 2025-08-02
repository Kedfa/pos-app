<?php
// pos-app/actions/product_delete.php
session_start();
require_once __DIR__ . '/../config/db.php';

$id = $_GET['id'] ?? null;
if ($id) {
    // Cek apakah produk sudah pernah masuk ke transaction_items
    $stmtChk = $conn->prepare("
      SELECT COUNT(*) 
      FROM transaction_items 
      WHERE product_id = ?
    ");
    $stmtChk->bind_param('i', $id);
    $stmtChk->execute();
    $stmtChk->bind_result($count);
    $stmtChk->fetch();
    $stmtChk->close();

    if ($count > 0) {
        // Set flash message error
        $_SESSION['error'] = 'Produk tidak bisa dihapus karena sudah pernah dijual.';
    } else {
        // Baru boleh dihapus
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();

        $_SESSION['success'] = 'Produk berhasil dihapus.';
    }
}

header('Location: ../public/index.php?page=product_list');
exit;
