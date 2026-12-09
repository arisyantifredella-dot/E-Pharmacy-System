<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) or strtolower($_SESSION['nama_role']) !== 'apoteker') {
    header("Location: ../auth/login.php");
    exit;
}

$pesan = '';

// Proses verifikasi resep (Disetujui / Ditolak)
if (isset($_POST['verifikasi'])) {
    $id_resep           = (int)$_POST['id_resep'];
    $id_apoteker        = (int)$_SESSION['id_user'];
    $status_verifikasi  = mysqli_real_escape_string($conn, $_POST['status_verifikasi']);$catatan_verifikasi = mysqli_real_escape_string($conn, trim($_POST['catatan_verifikasi']));

    $query = "UPDATE prescriptions 
              SET id_apoteker = $id_apoteker,
                  status_verifikasi = '$status_verifikasi',
                  catatan_verifikasi = '$catatan_verifikasi',
                  tanggal_verifikasi = NOW()
              WHERE id_resep = $id_resep";

    if (mysqli_query($conn,$query)) {
        header("Location: resep.php");
        exit;
    } else {
        $pesan = "Gagal memverifikasi resep: " . mysqli_error($conn);
    }
}

$resep = mysqli_query($conn, "SELECT prescriptions.*, users.nama_lengkap 
                              FROM prescriptions 
                              LEFT JOIN orders ON prescriptions.id_pesanan = orders.id_pesanan 
                              LEFT JOIN users ON orders.id_user = users.id_user 
                              ORDER BY prescriptions.id_resep DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Resep - E-Pharmacy Apoteker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet"></head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php">E-Pharmacy Apoteker</a>
        <div class="d-flex gap-2 align-items-center">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="stok.php" class="btn btn-outline-light btn-sm">Stok & Batch</a>
            <a href="resep.php" class="btn btn-light btn-sm fw-semibold text-success">Verifikasi Resep</a>
            <a href="pesanan.php" class="btn btn-outline-light btn-sm">Pesanan</a>
            <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container py-4">
        <h4 class="fw-bold text-success mb-4">Verifikasi Resep Dokter</h4>

        <?php if ($pesan !== ''): ?>
            <div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($pesan); ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-bordered bg-white shadow-sm align-middle">
                <thead class="table-success">
                    <tr>
                        <th>ID Resep</th>
                        <th>ID Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Tgl Upload</th>
                        <th>File Resep</th>
                        <th>Status</th>
                        <th width="300">Verifikasi Apoteker</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resep and mysqli_num_rows($resep) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($resep)): ?>
                        <tr>
                            <td>#<?php echo $row['id_resep']; ?></td>
                            <td>#<?php echo $row['id_pesanan']; ?></td>
                            <td class="fw-semibold"><?php echo htmlspecialchars($row['nama_lengkap'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($row['tanggal_upload'] ?? '-'); ?></td>
                            <td>
                                <?php if (!empty($row['file_resep'])): ?>
                                    <a href="../uploads/<?php echo htmlspecialchars($row['file_resep']); ?>" target="_blank" class="btn btn-outline-primary btn-sm">Lihat Resep</a>
                                <?php else: ?>
                                    <span class="text-muted small">Tidak ada file</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($row['status_verifikasi'] ?? 'Menunggu'); ?></span>
                                <?php if (!empty($row['catatan_verifikasi'])): ?>
                                    <div class="small text-muted mt-1"><?php echo htmlspecialchars($row['catatan_verifikasi']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" class="d-flex flex-column gap-1">
                                    <input type="hidden" name="id_resep" value="<?php echo $row['id_resep']; ?>">
                                    <input type="text" name="catatan_verifikasi" class="form-control form-control-sm" placeholder="Catatan apoteker (opsional)" value="<?php echo htmlspecialchars($row['catatan_verifikasi'] ?? ''); ?>">
                                    <div class="d-flex gap-1">
                                        <button type="submit" name="verifikasi" onclick="this.form.status_verifikasi.value='Disetujui'" class="btn btn-success btn-sm w-50">Setujui</button>
                                        <button type="submit" name="verifikasi" onclick="this.form.status_verifikasi.value='Ditolak'" class="btn btn-danger btn-sm w-50">Tolak</button>
                                        <input type="hidden" name="status_verifikasi" value="Disetujui">
                                    </div>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted small">Belum ada resep yang masuk dari pelanggan.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>