<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || strtolower($_SESSION['nama_role']) !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$dari   = isset($_GET['dari']) ? trim($_GET['dari']) : '';
$sampai = isset($_GET['sampai']) ? trim($_GET['sampai']) : '';

$where_sql = "";
if ($dari !== '' && $sampai !== '') {
    $dari_esc   = mysqli_real_escape_string($conn, $dari);
    $sampai_esc = mysqli_real_escape_string($conn, $sampai);
    $where_sql  = "WHERE DATE(orders.tanggal_pesanan) BETWEEN '$dari_esc' AND '$sampai_esc'";
} elseif ($dari !== '') {
    $dari_esc  = mysqli_real_escape_string($conn, $dari);
    $where_sql = "WHERE DATE(orders.tanggal_pesanan) >= '$dari_esc'";
} elseif ($sampai !== '') {
    $sampai_esc = mysqli_real_escape_string($conn, $sampai);
    $where_sql  = "WHERE DATE(orders.tanggal_pesanan) <= '$sampai_esc'";
}

$orders_res = mysqli_query($conn, "SELECT orders.*, users.nama_lengkap 
                                   FROM orders 
                                   LEFT JOIN users ON orders.id_user = users.id_user 
                                   $where_sql 
                                   ORDER BY orders.id_pesanan DESC");

$orders_data = [];
$total_transaksi = 0;
$total_pendapatan = 0;

if ($orders_res) {
    while ($row = mysqli_fetch_assoc($orders_res)) {
        $orders_data[] = $row;
        $total_transaksi++;
        if (strtolower($row['status_pesanan'] ?? '') !== 'dibatalkan') {
            $total_pendapatan += (int)($row['total_harga'] ?? 0);
        }
    }
}

$stok_res = mysqli_query($conn, "SELECT medicine_batches.*, medicines.kode_obat, medicines.nama_obat, medicines.satuan 
                                 FROM medicine_batches 
                                 JOIN medicines ON medicine_batches.id_obat = medicines.id_obat 
                                 ORDER BY medicine_batches.tanggal_kedaluwarsa ASC");

$total_stok_unit = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(jumlah_stok), 0) AS total FROM medicine_batches"))['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - E-Pharmacy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .card { box-shadow: none !important; border: 1px solid #dee2e6 !important; }
        }
    </style>
<link href="../assets/css/style.css" rel="stylesheet"></head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success px-4 no-print">
        <a class="navbar-brand fw-bold" href="dashboard.php">E-Pharmacy Admin</a>
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="obat.php" class="btn btn-outline-light btn-sm">Obat</a>
            <a href="kategori.php" class="btn btn-outline-light btn-sm">Kategori</a>
            <a href="supplier.php" class="btn btn-outline-light btn-sm">Supplier</a>
            <a href="laporan.php" class="btn btn-light btn-sm fw-semibold text-success">Laporan</a>
            <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="fw-bold text-success mb-0">Laporan Transaksi & Stok Obat</h4>
                <small class="text-muted">
                    Periode: <?php echo ($dari !== '' || $sampai !== '') ? htmlspecialchars(($dari ?: 'Awal') . ' s/d ' . ($sampai ?: 'Sekarang')) : 'Semua Waktu'; ?>
                </small>
            </div>
            <button onclick="window.print()" class="btn btn-success btn-sm fw-semibold no-print">Cetak / Simpan PDF</button>
        </div>

        <div class="card border-0 shadow-sm mb-4 no-print">
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Dari Tanggal</label>
                        <input type="date" name="dari" class="form-control form-control-sm" value="<?php echo htmlspecialchars($dari); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Sampai Tanggal</label>
                        <input type="date" name="sampai" class="form-control form-control-sm" value="<?php echo htmlspecialchars($sampai); ?>">
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-success btn-sm fw-semibold w-50">Filter</button>
                        <a href="laporan.php" class="btn btn-outline-secondary btn-sm w-50">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted small mb-1">Jumlah Transaksi</p>
                        <h4 class="fw-bold text-primary mb-0"><?php echo $total_transaksi; ?> Pesanan</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted small mb-1">Total Pendapatan</p>
                        <h4 class="fw-bold text-success mb-0">Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted small mb-1">Total Stok Tersedia</p>
                        <h4 class="fw-bold text-warning mb-0"><?php echo number_format($total_stok_unit, 0, ',', '.'); ?> Unit</h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h6 class="fw-bold text-success mb-3">Rincian Transaksi Pesanan</h6>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-success">
                            <tr>
                                <th>ID</th>
                                <th>Tanggal</th>
                                <th>Pelanggan</th>
                                <th>Alamat Pengiriman</th>
                                <th>Total Harga</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($orders_data)): ?>
                                <?php foreach ($orders_data as $row): ?>
                                <tr>
                                    <td>#<?php echo $row['id_pesanan']; ?></td>
                                    <td><?php echo htmlspecialchars($row['tanggal_pesanan'] ?? '-'); ?></td>
                                    <td class="fw-semibold"><?php echo htmlspecialchars($row['nama_lengkap'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($row['alamat_pengiriman'] ?? '-'); ?></td>
                                    <td class="fw-semibold">Rp <?php echo number_format($row['total_harga'] ?? 0, 0, ',', '.'); ?></td>
                                    <td><span class="badge bg-primary"><?php echo htmlspecialchars($row['status_pesanan'] ?? 'Menunggu'); ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted small">Tidak ada transaksi pada periode ini.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="fw-bold text-success mb-3">Laporan Stok & Kedaluwarsa Batch Obat</h6>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-success">
                            <tr>
                                <th>Kode & Nama Obat</th>
                                <th>Nomor Batch</th>
                                <th>Sisa Stok</th>
                                <th>Tanggal Kedaluwarsa</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($stok_res && mysqli_num_rows($stok_res) > 0): ?>
                                <?php $hari_ini = date('Y-m-d'); ?>
                                <?php while ($s = mysqli_fetch_assoc($stok_res)): ?>
                                <?php
                                    $expired = (!empty($s['tanggal_kedaluwarsa']) && $s['tanggal_kedaluwarsa'] < $hari_ini);
                                    $menipis = ((int)$s['jumlah_stok'] <= 10);
                                ?>
                                <tr>
                                    <td>
                                        <code><?php echo htmlspecialchars($s['kode_obat']); ?></code> - 
                                        <span class="fw-semibold"><?php echo htmlspecialchars($s['nama_obat']); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($s['nomor_batch']); ?></td>
                                    <td><?php echo $s['jumlah_stok'] . ' ' . htmlspecialchars($s['satuan']); ?></td>
                                    <td><?php echo htmlspecialchars($s['tanggal_kedaluwarsa']); ?></td>
                                    <td>
                                        <?php if ($expired): ?>
                                            <span class="badge bg-danger">Kedaluwarsa</span>
                                        <?php elseif ($menipis): ?>
                                            <span class="badge bg-warning text-dark">Stok Menipis</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Aman</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted small">Belum ada data batch stok obat.</td>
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