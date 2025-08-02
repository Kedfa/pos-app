<?php
// pos-app/actions/category_save.php
session_start();
require_once __DIR__ . '/../config/db.php';

$id   = $_POST['id'] ?? null;
$name = trim($_POST['name']);

if ($id) {
  // Update
  $stmt = $conn->prepare("UPDATE categories SET name = ? WHERE id = ?");
  $stmt->bind_param('si', $name, $id);
} else {
  // Insert baru
  $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
  $stmt->bind_param('s', $name);
}
$stmt->execute();
$stmt->close();

header('Location: ../public/index.php?page=category_list');
exit;
