<?php
// pages/stock_in_list.php
$res = $conn->query("
  SELECT si.id, p.name AS product, si.qty, si.cost_price, si.sell_price, si.in_date
  FROM stock_in si
  JOIN products p ON si.product_id = p.id
  ORDER BY si.in_date DESC
");
?>
<div class="d-flex justify-content-between mb-3">
  <h1>Daftar Barang Masuk</h1>
  <a href="index.php?page=stock_in_form" class="btn btn-primary">
    <i class="fas fa-plus"></i> Barang Masuk
  </a>
</div>
<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr>
        <th>#</th><th>Produk</th><th>Qty</th>
        <th>Harga Beli</th><th>Harga Jual</th><th>Tanggal</th>
      </tr></thead>
      <tbody>
        <?php $i=1; while($r=$res->fetch_assoc()): ?>
        <tr>
          <td><?= $i++ ?></td>
          <td><?= htmlspecialchars($r['product']) ?></td>
          <td><?= $r['qty'] ?></td>
          <td>Rp <?= number_format($r['cost_price'],2,',','.') ?></td>
          <td>Rp <?= number_format($r['sell_price'],2,',','.') ?></td>
          <td><?= date('d-m-Y H:i', strtotime($r['in_date'])) ?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
