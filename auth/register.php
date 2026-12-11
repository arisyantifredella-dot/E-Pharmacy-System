<?php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: register.html");
    exit;
}

$nama     = trim($_POST['nama_lengkap'] ?? '');
$email    = trim($_POST['email'] ?? '');
$telepon  = trim($_POST['no_telepon'] ?? '');
$alamat   = trim($_POST['alamat'] ?? '');
$password = $_POST['password'] ?? '';

if ($nama === '' || $email === '' || $password === '') {
    header("Location: register.html?error=" . urlencode("Nama, email, dan password wajib diisi."));
    exit;
}

if (strlen($password) < 6) {
    header("Location: register.html?error=" . urlencode("Password minimal 6 karakter."));
    exit;
}

$email_esc = mysqli_real_escape_string($conn, $email);
$cek = mysqli_query($conn, "SELECT id_user FROM users WHERE email = '$email_esc' LIMIT 1");
if ($cek && mysqli_num_rows($cek) > 0) {
    header("Location: register.html?error=" . urlencode("Email sudah terdaftar. Silakan langsung masuk."));
    exit;
}

// Ambil id_role Pelanggan secara otomatis
$id_role = 3;
$role_res = mysqli_query($conn, "SELECT id_role FROM roles WHERE LOWER(nama_role) = 'pelanggan' LIMIT 1");
if ($role_res && mysqli_num_rows($role_res) === 1) {
    $r = mysqli_fetch_assoc($role_res);
    $id_role = (int)$r['id_role'];
}

// Deteksi kolom yang tersedia di tabel users supaya tidak error
$user_cols = [];
$col_res = mysqli_query($conn, "SHOW COLUMNS FROM users");
while ($c = mysqli_fetch_assoc($col_res)) {
    $user_cols[$c['Field']] = true;
}

$nama_esc = mysqli_real_escape_string($conn, $nama);
$hash_esc = mysqli_real_escape_string($conn, password_hash($password, PASSWORD_DEFAULT));

$fields = ['id_role', 'nama_lengkap', 'email', 'password'];
$values = [$id_role, "'$nama_esc'", "'$email_esc'", "'$hash_esc'"];

foreach (['no_telepon', 'telepon', 'no_hp'] as $tel_col) {
    if (isset($user_cols[$tel_col])) {
        $fields[] = $tel_col;
        $values[] = "'" . mysqli_real_escape_string($conn, $telepon) . "'";
        break;
    }
}

if (isset($user_cols['alamat'])) {
    $fields[] = 'alamat';
    $values[] = "'" . mysqli_real_escape_string($conn, $alamat) . "'";
}

$sql = "INSERT INTO users (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")";

if (mysqli_query($conn, $sql)) {
    header("Location: login.html?success=" . urlencode("Pendaftaran berhasil! Silakan masuk dengan akun baru Anda."));
    exit;
} else {
    header("Location: register.html?error=" . urlencode("Gagal mendaftar: " . mysqli_error($conn)));
    exit;
}