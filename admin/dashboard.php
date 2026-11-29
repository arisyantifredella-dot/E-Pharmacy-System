<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) or strtolower($_SESSION['nama_role']) !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$total_obat     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM medicines"))['total'] ?? 0;
$total_kategori = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM categories"))['total'] ?? 0;
$total_user     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users"))['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - E-Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php">E-Pharmacy Admin</a>
        <div class="d-flex gap-2 align-items-center">
            <span class="text-white small d-none d-md-inline me-2">Halo, <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></span>
            <a href="obat.php" class="btn btn-light btn-sm fw-semibold text-success">Kelola Obat</a>
            <a href="kategori.php" class="btn btn-outline-light btn-sm">Kelola Kategori</a>
            <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container py-4">
        <h4 class="fw-bold text-success mb-4">Dashboard Admin</h4>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted small mb-1">Total Data Obat</p>
                        <h3 class="fw-bold text-success mb-0"><?php echo $total_obat; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted small mb-1">Total Kategori</p>
                        <h3 class="fw-bold text-primary mb-0"><?php echo $total_kategori; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted small mb-1">Total Pengguna</p>
                        <h3 class="fw-bold text-dark mb-0"><?php echo $total_user; ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body d-flex flex-wrap gap-2 align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold mb-1">Menu Cepat</h6>
                    <p class="text-muted small mb-0">Pilih menu untuk mengelola data E-Pharmacy.</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="obat.php" class="btn btn-success btn-sm fw-semibold">Buka Kelola Obat</a>
                    <a href="kategori.php" class="btn btn-outline-success btn-sm">Buka Kelola Kategori</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>