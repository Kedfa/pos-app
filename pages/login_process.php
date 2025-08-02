<?php
// pos-app/pages/login_process.php
require_once __DIR__ . '/../config/db.php';

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

$stmt = $conn->prepare("SELECT id, password, name FROM users WHERE username = ?");
$stmt->bind_param('s', $username);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    if (password_verify($password, $row['password'])) {
        // Sukses login
        $_SESSION['user'] = [
            'id'       => $row['id'],
            'username' => $username,
            'name'     => $row['name'],
        ];
        header('Location: index.php?page=dashboard');
        exit;
    }
}

// Gagal login
$_SESSION['login_error'] = 'Username atau password salah.';
header('Location: index.php?page=login');
exit;
