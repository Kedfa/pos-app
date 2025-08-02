<?php
// pos-app/pages/cart.php
require_once __DIR__ . '/../config/db.php';

// —————————————————————————————————————————————————————————————————————
// 1) Tangkap “category” & “sort” dari URL (sama seperti sebelumnya)
// —————————————————————————————————————————————————————————————————————
if (isset($_GET['category']) && is_numeric($_GET['category']) && intval($_GET['category']) > 0) {
    $selectedCat = intval($_GET['category']);
} else {
    $selectedCat = 0;
}
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name_asc';

// 2) Ambil semua kategori untuk dropdown
$catsRes = $conn->query("SELECT id, name FROM categories ORDER BY name");
$allCategories = [];
while ($c = $catsRes->fetch_assoc()) {
    $allCategories[] = $c;
}

// 3) Bangun query produk sesuai filter & urutan
$sql = "
  SELECT
    p.id,
    p.name,
    p.stock,
    p.price,
    p.image,
    c.name AS category_name
  FROM products p
  JOIN categories c ON p.category_id = c.id
";
$params = [];
$types  = "";
if ($selectedCat > 0) {
    $sql .= " WHERE p.category_id = ?";
    $types = "i";
    $params[] = $selectedCat;
}
switch ($sort) {
    case 'name_desc':
        $sql .= " ORDER BY p.name DESC";
        break;
    case 'price_asc':
        $sql .= " ORDER BY p.price ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY p.price DESC";
        break;
    default:
        $sql .= " ORDER BY p.name ASC";
        break;
}
$stmt = $conn->prepare($sql);
if ($types !== "") {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result();
$stmt->close();

// 4) Ambil isi keranjang & hitung total
$cart = $_SESSION['cart'] ?? [];
$total = 0;
foreach ($cart as $item) {
    $total += ($item['price'] * $item['qty']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Orderan / Cart - POS App</title>

  <!-- Bootstrap 5 CSS -->
  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet"
    crossorigin="anonymous"
  >
  <!-- Custom CSS -->
  <link rel="stylesheet" href="../assets/css/style.css">

<style>
    .product-card {
      cursor: pointer;
      transition: transform 0.1s ease, background-color 0.2s ease;
      background-color: #ffffff;  /* default putih */
    }
    .product-card:hover {
      transform: scale(1.05);
      background-color:rgba(67, 241, 227, 0.36);
      
    }

    .product-card:hover .card-body h6,
    .product-card:hover .card-body p {
      color:rgb(0, 0, 0);             /* abu-abu gelap */
    }

    .add-overlay {
      position: absolute;
      bottom: 0.5rem;
      right: 0.5rem;
      background: rgba(255, 255, 255, 0.6);
      color: #fff;
      font-size: 0.85rem;
      padding: 0.2rem 0.5rem;
      border-radius: 0.25rem;
    }

    .bg-ground {
      background:rgb(37, 52, 121);
    }
  </style>
</head>
<body>
  <div class="container-fluid mt-3">

    <!-- FLASH MESSAGES -->
    <?php if (!empty($_SESSION['error'])): ?>
      <div class="alert alert-danger alert-sm"><?= $_SESSION['error'] ?></div>
      <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['success'])): ?>
      <div class="alert alert-success alert-sm"><?= $_SESSION['success'] ?></div>
      <?php unset($_SESSION['success']); ?>
    <?php endif; ?>


    <!-- ——————————————————————————————————————————————————————————————
         FILTER: Pilih Kategori + Urutkan
         —————————————————————————————————————————————————————————————— -->
    <div class="row mb-3">
      <!-- Dropdown Kategori -->
      <div class="col-md-4">
        <form id="categoryForm" method="get">
          <input type="hidden" name="page" value="cart">
          <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
          <div class="input-group">
            <label class="input-group-text bg-ground text-white" for="categorySelect">Kategori</label>
            <select
              id="categorySelect"
              name="category"
              class="form-select"
              onchange="document.getElementById('categoryForm').submit();"
            >
              <option value="0" <?= ($selectedCat == 0 ? 'selected' : '') ?>>
                Semua Kategori
              </option>
              <?php foreach ($allCategories as $c): ?>
                <option
                  value="<?= $c['id'] ?>"
                  <?= ($c['id'] == $selectedCat ? 'selected' : '') ?>
                >
                  <?= htmlspecialchars($c['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </form>
      </div>

      <!-- Dropdown Urutkan -->
      <div class="col-md-4">
        <form id="sortForm" method="get">
          <input type="hidden" name="page" value="cart">
          <input type="hidden" name="category" value="<?= htmlspecialchars($selectedCat) ?>">
          <div class="input-group">
            <label class="input-group-text bg-ground text-white" for="sortSelect">Urutkan</label>
            <select
              id="sortSelect"
              name="sort"
              class="form-select"
              onchange="document.getElementById('sortForm').submit();"
            >
              <option value="name_asc" <?= ($sort == 'name_asc'? 'selected':'') ?>>
                Nama A → Z
              </option>
              <option value="name_desc" <?= ($sort == 'name_desc'? 'selected':'') ?>>
                Nama Z → A
              </option>
              <option value="price_asc" <?= ($sort == 'price_asc'? 'selected':'') ?>>
                Harga Rendah → Tinggi
              </option>
              <option value="price_desc" <?= ($sort == 'price_desc'? 'selected':'') ?>>
                Harga Tinggi → Rendah
              </option>
            </select>
          </div>
        </form>
      </div>
    </div>


    <!-- ——————————————————————————————————————————————————————————————
         PRODUK GRID (8 kolom) + ORDERAN ANDA (4 kolom)
         —————————————————————————————————————————————————————————————— -->
    <div class="row">
      <!-- KOLOM PRODUK (col-md-8) -->
      <div class="col-md-8">
        <h3>Produk</h3>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3">
          <?php while ($p = $products->fetch_assoc()): ?>
            <!--
              Wrap tiap “.card” dengan <form> sehingga klik di mana saja pada card => kirim POST
              ke actions/cart_add.php?id=...
            -->
            <form action="../actions/cart_add.php" method="post" class="col">
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <div
                class="card h-100 shadow-sm product-card position-relative"
                onclick="this.closest('form').submit();"
              >
                <img
                  src="../assets/uploads/<?= ($p['image'] ?: 'placeholder.png') ?>"
                  class="card-img-top"
                  style="height:150px; object-fit:cover;"
                  alt="<?= htmlspecialchars($p['name']) ?>"
                >
                <div class="card-body d-flex flex-column">
                  <h6 class="card-title"><?= htmlspecialchars($p['name']) ?></h6>
                  <p class="text-muted small mb-1">
                    Kategori: <?= htmlspecialchars($p['category_name']) ?>
                  </p>
                  <p class="small mb-1">Stok: <?= $p['stock'] ?></p>
                  <p class="mb-2">Rp <?= number_format($p['price'], 0, ',', '.') ?></p>
                </div>
              </div>
            </form>
          <?php endwhile; ?>
        </div>
      </div>

      <!-- KOLOM ORDERAN ANDA (col-md-4) -->
      <div class="col-md-4 border-start ps-4">
        <h3>Orderan Anda</h3>
        <?php if (empty($cart)): ?>
          <p class="text-muted">Belum ada barang ditambahkan.</p>
        <?php else: ?>
          <ul class="list-group mb-3">
            <?php foreach ($cart as $it): ?>
              <?php
                // Ambil stok terkini di DB, agar tombol + tidak melebihi stok
                $stmt2 = $conn->prepare("SELECT stock FROM products WHERE id = ?");
                $stmt2->bind_param('i', $it['id']);
                $stmt2->execute();
                $stmt2->bind_result($currStock);
                $stmt2->fetch();
                $stmt2->close();
              ?>
              <li class="list-group-item">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <div><strong><?= htmlspecialchars($it['name']) ?></strong></div>
                  <span class="fw-bold">
                    Rp <?= number_format($it['price'] * $it['qty'], 0, ',', '.') ?>
                  </span>
                </div>

                <div class="d-flex align-items-center">
                  <!-- Tombol “–” -->
                  <a
                    href="../actions/cart_update.php?id=<?= $it['id'] ?>&qty=<?= max(0, $it['qty'] - 1) ?>"
                    class="btn btn-sm btn-outline-secondary me-2"
                    title="Kurangi 1"
                  >&minus;</a>

                  <!-- Tampilkan jumlah qty -->
                  <span class="px-2"><?= $it['qty'] ?></span>

                  <!-- Tombol “+” -->
                  <a
                    href="../actions/cart_update.php?id=<?= $it['id'] ?>&qty=<?= min($it['qty'] + 1, $currStock) ?>"
                    class="btn btn-sm btn-outline-secondary ms-2"
                    title="Tambah 1"
                    <?= ($it['qty'] >= $currStock ? 'disabled' : '') ?>
                  >&plus;</a>

                  <!-- Hapus item -->
                  <form action="../actions/cart_remove.php" method="post" class="ms-auto">
                    <input type="hidden" name="id" value="<?= $it['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">&times;</button>
                  </form>
                </div>

                <!-- Detail harga per unit + total -->
                <small class="text-muted">
                  <?= $it['qty'] ?> × Rp <?= number_format($it['price'], 0, ',', '.') ?> 
                  = Rp <?= number_format($it['price'] * $it['qty'], 0, ',', '.') ?>
                </small>
              </li>
            <?php endforeach; ?>
          </ul>

          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5>Total:</h5>
            <h5>Rp <?= number_format($total, 0, ',', '.') ?></h5>
          </div>

          <div class="d-grid gap-2">
            <a href="index.php?page=checkout" class="btn btn-success">Bayar</a>
            <form action="../actions/cart_clear.php" method="post">
              <button type="submit" class="btn btn-danger">Reset Keranjang</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Bootstrap 5 JS -->
  <script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
    crossorigin="anonymous"
  ></script>
</body>
</html>
