<?php
// pos-app/pages/logout.php
session_unset();
session_destroy();
// Setelah logout, kirim kembali ke halaman login
header('Location: index.php?page=login');
exit;
