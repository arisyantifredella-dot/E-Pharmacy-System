<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) or strtolower($_SESSION['nama_role']) !== 'apoteker') {
    header("Location: ../auth/login.php");
    exit;
}

$total_obat    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM medicines"))['total'] ?? 0;
$obat_resep    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM medicines WHERE perlu_resep = 1"))['total'] ?? 0;
$total_resep   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM prescriptions"))['total'] ?? 0;
$total_pesanan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders"))['total'] ?? 0;

$daftar_resep_obat = mysqli_query($conn, "SELECT medicines.*, categories.nama_kategori 
                                          FROM medicines 
                                          LEFT JOIN categories ON medicines.id_kategori = categories.id_kategori 
                                          WHERE medicines.perlu_resep = 1 
                                          ORDER BY medicines.id_obat DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Apoteker - E-Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet"></head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php">E-Pharmacy Apoteker</a>
        <div class="d-flex gap-2 align-items-center">
            <span class="text-white small d-none d-md-inline me-2">Halo, <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></span>
            <a href="dashboard.php" class="btn btn-light btn-sm fw-semibold text-success">Dashboard</a>
            <a href="stok.php" class="btn btn-outline-light btn-sm">Stok & Batch</a>
            <a href="resep.php" class="btn btn-outline-light btn-sm">Verifikasi Resep</a>
            <a href="pesanan.php" class="btn btn-outline-light btn-sm">Pesanan</a>
            <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container py-4">
        <h4 class="fw-bold text-success mb-4">Dashboard Apoteker</h4>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted small mb-1">Total Obat</p>
                        <h3 class="fw-bold text-success mb-0"><?php echo $total_obat; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted small mb-1">Obat Wajib Resep</p>
                        <h3 class="fw-bold text-danger mb-0"><?php echo $obat_resep; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted small mb-1">Resep Masuk</p>
                        <h3 class="fw-bold text-warning mb-0"><?php echo $total_resep; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted small mb-1">Total Pesanan</p>
                        <h3 class="fw-bold text-primary mb-0"><?php echo $total_pesanan; ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="fw-bold text-success mb-3">Daftar Obat Wajib Resep Dokter</h6>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-success">
                            <tr>
                                <th>Kode</th>
                                <th>Nama Obat</th>
                                <th>Kategori</th>
                                <th>Bentuk & Dosis</th>
                                <th>Harga</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($daftar_resep_obat and mysqli_num_rows($daftar_resep_obat) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($daftar_resep_obat)): ?>
                                <tr>
                                    <td><code><?php echo htmlspecialchars($row['kode_obat']); ?></code></td>
                                    <td class="fw-semibold"><?php echo htmlspecialchars($row['nama_obat']); ?></td>
                                    <td><?php echo htmlspecialchars($row['nama_kategori'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($row['bentuk_obat'] . ' - ' . $row['dosis']); ?></td>
                                    <td>Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?> / <?php echo htmlspecialchars($row['satuan']); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted small">Belum ada data obat wajib resep.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>