document.querySelectorAll('#product-grid .card').forEach(card => {
  card.querySelector('button').addEventListener('click', e => {
    // ambil qty & id, kirim via fetch ke cart_add.php
    // lalu update ticket-panel tanpa reload penuh
  });
});
