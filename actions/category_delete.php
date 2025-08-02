<?php
// pos-app/actions/category_delete.php
session_start();
require_once __DIR__ . '/../config/db.php';

$id = $_GET['id'] ?? null;
if ($id) {
  $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $stmt->close();
}

header('Location: ../public/index.php?page=category_list');
exit;
