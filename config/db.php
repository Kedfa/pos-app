<?php
// pos-app/config/db.php
$host     = 'localhost';
$username = 'root';
$password = '';        // default XAMPP
$dbname   = 'db_pos';

// Buat koneksi
$conn = new mysqli($host, $username, $password, $dbname);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}
// (Optional) atur charset
$conn->set_charset("utf8");
