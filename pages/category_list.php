<?php
// pos-app/pages/category_list.php
// Diasumsikan session_start(), db.php & header sudah di-include

// Tampilkan flash message (jika ada)
if (!empty($_SESSION['success'])) {
  echo '<div class="alert alert-success">'.$_SESSION['success'].'</div>';
  unset($_SESSION['success']);
}
if (!empty($_SESSION['error'])) {
  echo '<div class="alert alert-danger">'.$_SESSION['error'].'</div>';
  unset($_SESSION['error']);
}

// Ambil semua kategori
$res = $conn->query("SELECT * FROM categories ORDER BY name");
?>

<div class="container">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3">Daftar Kategori</h1>
    <a href="index.php?page=category_form" class="btn btn-primary">
      <i class="bi bi-plus-lg"></i> Tambah Kategori
    </a>
  </div>

  <div class="card shadow-sm">
    <div class="card-body p-0">
      <table class="table table-hover mb-0">
        <thead class="table-light">
          <tr>
            <th style="width: 60px;">#</th>
            <th>Nama Kategori</th>
            <th style="width: 150px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php $i = 1; while($row = $res->fetch_assoc()): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td>
              <a 
                href="index.php?page=category_form&id=<?= $row['id'] ?>" 
                class="btn btn-sm btn-warning"
              >
                <i class="bi bi-pencil-square"></i> Edit
              </a>
              <button 
                class="btn btn-sm btn-danger"
                data-bs-toggle="modal" 
                data-bs-target="#confirmDeleteModal" 
                data-id="<?= $row['id'] ?>" 
                data-name="<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>"
              >
                <i class="bi bi-trash"></i> Hapus
              </button>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm modal-dialog-centered">
    <div class="modal-content">
      <form id="deleteForm" action="../actions/category_delete.php" method="get">
        <div class="modal-header">
          <h5 class="modal-title">Hapus Kategori</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p>Anda yakin ingin menghapus kategori <strong id="catName"></strong>?</p>
          <input type="hidden" name="id" id="catId">
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger">Hapus</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Pasang listener supaya modal terisi data yang benar
var deleteModal = document.getElementById('confirmDeleteModal');
deleteModal.addEventListener('show.bs.modal', function (e) {
  var button = e.relatedTarget;
  document.getElementById('catId').value = button.getAttribute('data-id');
  document.getElementById('catName').textContent = button.getAttribute('data-name');
});
</script>
