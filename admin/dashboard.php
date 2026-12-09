<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || strtolower($_SESSION['nama_role']) !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$total_obat       = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM medicines"))['total'] ?? 0;
$total_kategori   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM categories"))['total'] ?? 0;
$total_supplier   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM suppliers"))['total'] ?? 0;
$total_pesanan    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders"))['total'] ?? 0;
$total_pendapatan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_harga), 0) AS total FROM orders WHERE status_pesanan != 'Dibatalkan'"))['total'] ?? 0;

$pesanan_terbaru = mysqli_query($conn, "SELECT orders.*, users.nama_lengkap 
                                        FROM orders 
                                        LEFT JOIN users ON orders.id_user = users.id_user 
                                        ORDER BY orders.id_pesanan DESC 
                                        LIMIT 5");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - E-Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet"></head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php">E-Pharmacy Admin</a>
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <span class="text-white small d-none d-md-inline me-2">Halo, <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></span>
            <a href="dashboard.php" class="btn btn-light btn-sm fw-semibold text-success">Dashboard</a>
            <a href="obat.php" class="btn btn-outline-light btn-sm">Obat</a>
            <a href="kategori.php" class="btn btn-outline-light btn-sm">Kategori</a>
            <a href="supplier.php" class="btn btn-outline-light btn-sm">Supplier</a>
            <a href="pengguna.php" class="btn btn-outline-light btn-sm">Pengguna</a>
            <a href="laporan.php" class="btn btn-outline-light btn-sm">Laporan</a>
            <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container py-4">
        <h4 class="fw-bold text-success mb-4">Dashboard Admin</h4>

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
                        <p class="text-muted small mb-1">Total Kategori</p>
                        <h3 class="fw-bold text-info mb-0"><?php echo $total_kategori; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted small mb-1">Total Supplier</p>
                        <h3 class="fw-bold text-warning mb-0"><?php echo $total_supplier; ?></h3>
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

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted small mb-1">Estimasi Total Pendapatan (Pesanan Aktif)</p>
                    <h4 class="fw-bold text-success mb-0">Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></h4>
                </div>
                <a href="laporan.php" class="btn btn-success btn-sm fw-semibold">Lihat Laporan Lengkap →</a>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="fw-bold text-success mb-3">5 Pesanan Terbaru</h6>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-success">
                            <tr>
                                <th>ID Pesanan</th>
                                <th>Tanggal</th>
                                <th>Pelanggan</th>
                                <th>Total Harga</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($pesanan_terbaru && mysqli_num_rows($pesanan_terbaru) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($pesanan_terbaru)): ?>
                                <tr>
                                    <td>#<?php echo $row['id_pesanan']; ?></td>
                                    <td><?php echo htmlspecialchars($row['tanggal_pesanan'] ?? '-'); ?></td>
                                    <td class="fw-semibold"><?php echo htmlspecialchars($row['nama_lengkap'] ?? '-'); ?></td>
                                    <td>Rp <?php echo number_format($row['total_harga'] ?? 0, 0, ',', '.'); ?></td>
                                    <td><span class="badge bg-primary"><?php echo htmlspecialchars($row['status_pesanan'] ?? 'Menunggu'); ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted small">Belum ada data pesanan.</td>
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