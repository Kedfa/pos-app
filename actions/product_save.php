<?php
// pos-app/actions/product_save.php
session_start();
require_once __DIR__ . '/../config/db.php';

$id          = $_POST['id'] ?? null;
$name        = trim($_POST['name']);
$category_id = (int) $_POST['category_id'];
$stock       = (int) $_POST['stock'];
$price       = (float) $_POST['price'];

// Handle image upload
$imageName = '';
if (!empty($_FILES['image']['name'])) {
  $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
  $imageName = uniqid('img_').'.'.$ext;
  move_uploaded_file($_FILES['image']['tmp_name'], __DIR__.'/../assets/uploads/'.$imageName);

  // Jika update, hapus gambar lama
  if ($id && !empty($_POST['existing_image'])) {
    @unlink(__DIR__.'/../assets/uploads/'.$_POST['existing_image']);
  }
} else if (!empty($_POST['existing_image'])) {
  // Tidak upload baru, gunakan nama lama
  $imageName = $_POST['existing_image'];
}

if ($id) {
  // Update
  $stmt = $conn->prepare("
    UPDATE products 
    SET name=?, category_id=?, stock=?, price=?, image=?
    WHERE id=?
  ");
  // s  i  i  d  s  i
  $stmt->bind_param('siidsi', 
    $name, 
    $category_id, 
    $stock, 
    $price, 
    $imageName, 
    $id
  );
} else {
  // Insert baru
  $stmt = $conn->prepare("
    INSERT INTO products (name, category_id, stock, price, image) 
    VALUES (?, ?, ?, ?, ?)
  ");
  // s  i  i  d  s
  $stmt->bind_param('siids', 
    $name, 
    $category_id, 
    $stock, 
    $price, 
    $imageName
  );
}
$stmt->execute();
$stmt->close();

header('Location: ../public/index.php?page=product_list');
exit;
