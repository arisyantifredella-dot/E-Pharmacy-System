<?php
session_start();

// Jika user sudah login, langsung arahkan ke dashboard sesuai rolenya
if (isset($_SESSION['id_user']) && isset($_SESSION['nama_role'])) {
    if ($_SESSION['nama_role'] === 'Admin') {
        header("Location: admin/dashboard.php");
    } elseif ($_SESSION['nama_role'] === 'Apoteker') {
        header("Location: apoteker/dashboard.php");
    } else {
        header("Location: pelanggan/index.php");
    }
    exit;
}

// Jika belum login, arahkan ke halaman login
header("Location: auth/login.php");
exit;
?>