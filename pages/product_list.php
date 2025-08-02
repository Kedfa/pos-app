<?php
// pos-app/pages/product_list.php
$sql = "SELECT p.id, p.name, p.stock, p.price, p.image, c.name AS category
        FROM products p
        JOIN categories c ON p.category_id = c.id
        ORDER BY p.name";

        if (!empty($_SESSION['error'])) {
    echo '<div class="alert alert-danger">'.$_SESSION['error'].'</div>';
    unset($_SESSION['error']);
}
if (!empty($_SESSION['success'])) {
    echo '<div class="alert alert-success">'.$_SESSION['success'].'</div>';
    unset($_SESSION['success']);
}
$res = $conn->query($sql);
?>

<h1>Daftar Produk</h1>
<a href="index.php?page=product_form" class="btn btn-primary mb-3">+ Tambah Produk</a>
<div class="row row-cols-4 g-3">
  <?php while($row = $res->fetch_assoc()): ?>
  <div class="col">
    <!-- Gambar produk -->
    <div class="card h-100 shadow-sm">
      <div class="ratio ratio-1x1">
  <img src="../assets/uploads/<?= $row['image']?:'placeholder.png' ?>"
       class="card-img-top object-fit-cover"
       alt="<?= htmlspecialchars($row['name']) ?>">
</div>

      <div class="card-body d-flex flex-column">
        <h6 class="card-title"><?= htmlspecialchars($row['name']) ?></h6>
        <p class="text-muted small"><?= htmlspecialchars($row['category']) ?></p>
        <p class="mb-1">Stok: <?= $row['stock'] ?></p>
        <p class="mb-4">Rp. <?= number_format($row['price'],0,',','.') ?></p>

        <div class="mt-auto">
          <a 
            href="index.php?page=product_form&id=<?= $row['id'] ?>" 
            class="btn btn-sm btn-warning me-1"
          >Edit</a>
          <a 
            href="../actions/product_delete.php?id=<?= $row['id'] ?>" 
            onclick="return confirm('Hapus produk ini?')" 
            class="btn btn-sm btn-danger"
          >Delete</a>
        </div>
      </div>
    </div>
  </div>
  <?php endwhile; ?>
</div>
