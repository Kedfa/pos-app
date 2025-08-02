<?php
// pages/stock_in_form.php
// Ambil daftar produk untuk dropdown
$prodRes = $conn->query("SELECT id, name FROM products ORDER BY name");
?>
<h1>Tambah Barang Masuk</h1>
<form action="../actions/stock_in_save.php" method="post">
  <div class="mb-3">
    <label class="form-label">Produk</label>
    <select name="product_id" class="form-select" required>
      <option value="">-- Pilih Produk --</option>
      <?php while($p=$prodRes->fetch_assoc()): ?>
      <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
      <?php endwhile; ?>
    </select>
  </div>
  <div class="mb-3">
    <label class="form-label">Qty</label>
    <input type="number" name="qty" class="form-control" min="1" value="1" required>
  </div>
  <div class="mb-3">
    <label class="form-label">Harga Beli (Rp)</label>
    <input type="number" name="cost_price" class="form-control" step="0.01" min="0" required>
  </div>
  <div class="mb-3">
    <label class="form-label">Harga Jual (Rp)</label>
    <input type="number" name="sell_price" class="form-control" step="0.01" min="0" required>
  </div>
  <button class="btn btn-success"><i class="fas fa-save me-1"></i>Simpan</button>
  <a href="index.php?page=stock_in_list" class="btn btn-secondary ms-2">Batal</a>
</form>
