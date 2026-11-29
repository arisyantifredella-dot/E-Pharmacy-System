<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || strtolower($_SESSION['nama_role']) !== 'pelanggan') {
    header("Location: ../auth/login.php");
    exit;
}

$cari = isset($_GET['cari']) ? mysqli_real_escape_string($conn, trim($_GET['cari'])) : '';
$sql = "SELECT medicines.*, categories.nama_kategori 
        FROM medicines 
        LEFT JOIN categories ON medicines.id_kategori = categories.id_kategori";

if ($cari !== '') {
    $sql .= " WHERE medicines.nama_obat LIKE '%$cari%' OR medicines.kode_obat LIKE '%$cari%'";
}
$sql .= " ORDER BY medicines.id_obat DESC";

$obat_list = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Obat - E-Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success px-4">
        <a class="navbar-brand fw-bold" href="index.php">E-Pharmacy</a>
        <div class="d-flex gap-2 align-items-center">
            <span class="text-white small d-none d-md-inline me-2">Halo, <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></span>
            <a href="keranjang.php" class="btn btn-warning btn-sm fw-semibold">Keranjang</a>
            <a href="pesanan.php" class="btn btn-outline-light btn-sm">Pesanan Saya</a>
            <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <h4 class="fw-bold text-success mb-0">Katalog Obat</h4>
            <form method="GET" class="d-flex gap-2">
                <input type="text" name="cari" class="form-control form-control-sm" placeholder="Cari nama atau kode obat..." value="<?php echo htmlspecialchars($cari); ?>">
                <button type="submit" class="btn btn-success btn-sm">Cari</button>
            </form>
        </div>

        <div class="row g-3">
            <?php if ($obat_list && mysqli_num_rows($obat_list) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($obat_list)): ?>
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm border-0">
                        <div class="card-body d-flex flex-column">
                            <div class="mb-2">
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($row['nama_kategori'] ?? 'Umum'); ?></span>
                                <?php if (!empty($row['perlu_resep'])): ?>
                                    <span class="badge bg-danger">Wajib Resep</span>
                                <?php endif; ?>
                            </div>
                            <h5 class="card-title fw-bold mb-1"><?php echo htmlspecialchars($row['nama_obat']); ?></h5>
                            <p class="small text-muted mb-2">
                                <?php echo htmlspecialchars($row['bentuk_obat']); ?> • <?php echo htmlspecialchars($row['dosis']); ?>
                            </p>
                            <p class="card-text small text-muted flex-grow-1"><?php echo htmlspecialchars($row['deskripsi']); ?></p>
                            <div class="mt-2">
                                <h6 class="text-success fw-bold mb-3">
                                    Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?>
                                    <span class="text-muted fw-normal small">/ <?php echo htmlspecialchars($row['satuan']); ?></span>
                                </h6>
                                <form method="POST" action="keranjang.php">
                                    <input type="hidden" name="id_obat" value="<?php echo $row['id_obat']; ?>">
                                    <button type="submit" name="tambah" class="btn btn-success btn-sm w-100 fw-semibold">+ Tambah ke Keranjang</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info">Obat tidak ditemukan.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>