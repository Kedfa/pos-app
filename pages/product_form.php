<?php
// pos-app/pages/product_form.php
$id        = $_GET['id'] ?? null;
$name      = '';
$category  = '';
$stock     = 0;
$price     = 0.00;
$image     = '';

// Ambil daftar kategori untuk dropdown
$catRes = $conn->query("SELECT id, name FROM categories ORDER BY name");

if ($id) {
  // Jika edit, ambil data produk
  $stmt = $conn->prepare("
    SELECT name, category_id, stock, price, image 
    FROM products WHERE id = ?
  ");
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $stmt->bind_result($name, $category, $stock, $price, $image);
  $stmt->fetch();
  $stmt->close();
}
?>

<h1><?= $id ? 'Edit' : 'Tambah' ?> Produk</h1>
<form 
  action="../actions/product_save.php" 
  method="post" 
  enctype="multipart/form-data"
>
  <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>">
  <?php if ($id): ?>
    <!-- kirimkan nama file lama agar bisa dipertahankan jika tidak di–upload ulang -->
    <input 
      type="hidden" 
      name="existing_image" 
      value="<?= htmlspecialchars($image) ?>"
    >
  <?php endif; ?>

  <!-- Nama Produk -->
  <div class="mb-3">
    <label class="form-label">Nama Produk</label>
    <input 
      type="text" 
      name="name" 
      class="form-control" 
      value="<?= htmlspecialchars($name) ?>" 
      required
    >
  </div>

  <!-- Kategori -->
  <div class="mb-3">
    <label class="form-label">Kategori</label>
    <select name="category_id" class="form-select" required>
      <option value="">-- Pilih Kategori --</option>
      <?php while($c = $catRes->fetch_assoc()): ?>
        <option 
          value="<?= $c['id'] ?>" 
          <?= $c['id']==$category ? 'selected' : '' ?>
        >
          <?= htmlspecialchars($c['name']) ?>
        </option>
      <?php endwhile; ?>
    </select>
  </div>

  <!-- Stok -->
  <div class="mb-3">
    <label class="form-label">Stok Awal</label>
    <input 
      type="number" 
      name="stock" 
      class="form-control" 
      value="<?= htmlspecialchars($stock) ?>" 
      min="0" 
      required
    >
  </div>

  <!-- Harga -->
  <div class="mb-3">
    <label class="form-label">Harga (Rp)</label>
    <input 
      type="number" 
      name="price" 
      class="form-control" 
      value="<?= htmlspecialchars($price) ?>" 
      min="0" 
      step="0.01" 
      required
    >
  </div>

  <!-- Gambar Produk -->
  <div class="mb-3">
    <label class="form-label">Gambar Produk</label><br>
    <?php if ($image): ?>
      <img 
        src="../assets/uploads/<?= htmlspecialchars($image) ?>" 
        alt="Preview" 
        style="max-width:150px; display:block; margin-bottom:8px;"
      >
    <?php endif; ?>
    <input 
      type="file" 
      name="image" 
      class="form-control" 
      accept="image/*"
    >
  </div>

  <button type="submit" class="btn btn-primary">
    <?= $id ? 'Update' : 'Simpan' ?>
  </button>
  <a href="index.php?page=product_list" class="btn btn-secondary ms-2">Batal</a>
</form>
