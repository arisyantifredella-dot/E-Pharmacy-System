<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) or strtolower($_SESSION['nama_role']) !== 'apoteker') {
    header("Location: ../auth/login.php");
    exit;
}

$pesan = '';

// Update status pesanan
if (isset($_POST['update_status'])) {
    $id_pesanan     = (int)$_POST['id_pesanan'];
    $status_pesanan = mysqli_real_escape_string($conn, $_POST['status_pesanan']);

    $query = "UPDATE orders SET status_pesanan = '$status_pesanan' WHERE id_pesanan = $id_pesanan";
    if (mysqli_query($conn, $query)) {
        header("Location: pesanan.php");
        exit;
    } else {
        $pesan = "Gagal mengubah status pesanan: " . mysqli_error($conn);
    }
}

$orders = mysqli_query($conn, "SELECT orders.*, users.nama_lengkap 
                               FROM orders 
                               LEFT JOIN users ON orders.id_user = users.id_user 
                               ORDER BY orders.id_pesanan DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proses Pesanan - E-Pharmacy Apoteker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet"></head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php">E-Pharmacy Apoteker</a>
        <div class="d-flex gap-2 align-items-center">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="stok.php" class="btn btn-outline-light btn-sm">Stok & Batch</a>
            <a href="resep.php" class="btn btn-outline-light btn-sm">Verifikasi Resep</a>
            <a href="pesanan.php" class="btn btn-light btn-sm fw-semibold text-success">Pesanan</a>
            <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container py-4">
        <h4 class="fw-bold text-success mb-4">Daftar Pesanan Masuk</h4>

        <?php if ($pesan !== ''): ?>
            <div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($pesan); ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-bordered bg-white shadow-sm align-middle">
                <thead class="table-success">
                    <tr>
                        <th>ID Pesanan</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Alamat & Catatan</th>
                        <th>Total Harga</th>
                        <th>Status Saat Ini</th>
                        <th width="250">Ubah Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($orders and mysqli_num_rows($orders) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($orders)): ?>
                        <tr>
                            <td>#<?php echo $row['id_pesanan']; ?></td>
                            <td><?php echo htmlspecialchars($row['tanggal_pesanan'] ?? '-'); ?></td>
                            <td class="fw-semibold"><?php echo htmlspecialchars($row['nama_lengkap'] ?? '-'); ?></td>
                            <td>
                                <div><?php echo htmlspecialchars($row['alamat_pengiriman'] ?? '-'); ?></div>
                                <?php if (!empty($row['catatan_pesanan'])): ?>
                                    <small class="text-muted">Catatan: <?php echo htmlspecialchars($row['catatan_pesanan']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>Rp <?php echo number_format($row['total_harga'] ?? 0, 0, ',', '.'); ?></td>
                            <td>
                                <span class="badge bg-primary"><?php echo htmlspecialchars($row['status_pesanan'] ?? 'Menunggu'); ?></span>
                            </td>
                            <td>
                                <form method="POST" class="d-flex gap-1">
                                    <input type="hidden" name="id_pesanan" value="<?php echo $row['id_pesanan']; ?>">
                                    <select name="status_pesanan" class="form-select form-select-sm">
                                        <option value="Diproses" <?php echo (($row['status_pesanan'] ?? '') === 'Diproses') ? 'selected' : ''; ?>>Diproses</option>
                                        <option value="Dikirim" <?php echo (($row['status_pesanan'] ?? '') === 'Dikirim') ? 'selected' : ''; ?>>Dikirim</option>
                                        <option value="Selesai" <?php echo (($row['status_pesanan'] ?? '') === 'Selesai') ? 'selected' : ''; ?>>Selesai</option>
                                        <option value="Dibatalkan" <?php echo (($row['status_pesanan'] ?? '') === 'Dibatalkan') ? 'selected' : ''; ?>>Dibatalkan</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-success btn-sm">Simpan</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted small">Belum ada pesanan masuk.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>