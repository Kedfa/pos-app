<?php
// pos-app/pages/category_form.php
// Diasumsikan session_start(), db.php & header sudah di-include

$id   = $_GET['id'] ?? null;
$name = '';

// Jika edit, ambil data lama
if ($id) {
  $stmt = $conn->prepare("SELECT name FROM categories WHERE id = ?");
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $stmt->bind_result($name);
  $stmt->fetch();
  $stmt->close();
}
?>

<div class="container">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="card shadow-sm">
        <div class="card-header">
          <h4 class="mb-0"><?= $id ? 'Edit' : 'Tambah' ?> Kategori</h4>
        </div>
        <div class="card-body">
          <form action="../actions/category_save.php" method="post">
            <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>">

            <div class="mb-3">
              <label for="name" class="form-label">Nama Kategori</label>
              <input
                type="text"
                id="name"
                name="name"
                class="form-control"
                value="<?= htmlspecialchars($name) ?>"
                placeholder="Masukkan nama kategori"
                required
              >
            </div>

            <div class="d-flex justify-content-between">
              <a href="index.php?page=category_list" class="btn btn-secondary">
                <i class="bi bi-arrow-left-circle"></i> Batal
              </a>
              <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> <?= $id ? 'Update' : 'Simpan' ?>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
