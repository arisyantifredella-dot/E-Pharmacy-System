<?php
session_start();
require_once '../config/database.php';

// Jika sudah login, langsung arahkan ke dashboard masing-masing
if (isset($_SESSION['id_user']) && isset($_SESSION['nama_role'])) {
    $role = strtolower($_SESSION['nama_role']);
    if ($role === 'admin') {
        header("Location: ../admin/dashboard.php");
        exit;
    } elseif ($role === 'apoteker') {
        header("Location: ../apoteker/dashboard.php");
        exit;
    } else {
        header("Location: ../pelanggan/index.php");
        exit;
    }
}

// Jika diakses langsung lewat URL (bukan submit form), arahkan ke login.html
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.html");
    exit;
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    header("Location: login.html?error=" . urlencode("Email dan password wajib diisi."));
    exit;
}

$email_esc = mysqli_real_escape_string($conn, $email);
$query = mysqli_query($conn, "SELECT users.*, roles.nama_role 
                              FROM users 
                              LEFT JOIN roles ON users.id_role = roles.id_role 
                              WHERE users.email = '$email_esc' 
                              LIMIT 1");

if ($query && mysqli_num_rows($query) === 1) {
    $user = mysqli_fetch_assoc($query);
    $db_pass = $user['password'];

    // Mendukung password_hash, md5, maupun plain text dari data dummy
    $valid = password_verify($password, $db_pass) || md5($password) === $db_pass || $password === $db_pass;

    if ($valid) {
        $_SESSION['id_user']      = $user['id_user'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['nama_role']    = $user['nama_role'];

        $role = strtolower($user['nama_role']);
        if ($role === 'admin') {
            header("Location: ../admin/dashboard.php");
            exit;
        } elseif ($role === 'apoteker') {
            header("Location: ../apoteker/dashboard.php");
            exit;
        } else {
            header("Location: ../pelanggan/index.php");
            exit;
        }
    } else {
        header("Location: login.html?error=" . urlencode("Password yang Anda masukkan salah."));
        exit;
    }
} else {
    header("Location: login.html?error=" . urlencode("Email tidak ditemukan dalam sistem."));
    exit;
}