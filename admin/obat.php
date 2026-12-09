<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || strtolower($_SESSION['nama_role']) !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$pesan = '';

// Tambah Obat Baru
if (isset($_POST['simpan'])) {
    $kode_obat   = mysqli_real_escape_string($conn, trim($_POST['kode_obat']));
    $nama_obat   = mysqli_real_escape_string($conn, trim($_POST['nama_obat']));
    $id_kategori = (int)$_POST['id_kategori'];
    $bentuk_obat = mysqli_real_escape_string($conn, trim($_POST['bentuk_obat']));
    $dosis       = mysqli_real_escape_string($conn, trim($_POST['dosis']));
    $harga       = (int)$_POST['harga'];
    $satuan      = mysqli_real_escape_string($conn, trim($_POST['satuan']));
    $deskripsi   = mysqli_real_escape_string($conn, trim($_POST['deskripsi']));
    $perlu_resep = isset($_POST['perlu_resep']) ? 1 : 0;

    $query = "INSERT INTO medicines (id_kategori, kode_obat, nama_obat, deskripsi, bentuk_obat, dosis, harga, satuan, perlu_resep) 
              VALUES ($id_kategori, '$kode_obat', '$nama_obat', '$deskripsi', '$bentuk_obat', '$dosis', $harga, '$satuan', $perlu_resep)";

    if (mysqli_query($conn, $query)) {
        header("Location: obat.php");
        exit;
    } else {
        $pesan = "Gagal menyimpan obat: " . mysqli_error($conn);
    }
}

// Hapus Obat
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM medicines WHERE id_obat = $id");
    header("Location: obat.php");
    exit;
}

$kategori = mysqli_query($conn, "SELECT * FROM categories ORDER BY nama_kategori ASC");
$obat = mysqli_query($conn, "SELECT medicines.*, categories.nama_kategori 
                             FROM medicines 
                             LEFT JOIN categories ON medicines.id_kategori = categories.id_kategori 
                             ORDER BY medicines.id_obat DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Obat - E-Pharmacy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet"></head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php">E-Pharmacy Admin</a>
        <div class="d-flex gap-2">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container py-4">
        <?php if ($pesan !== ''): ?>
            <div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($pesan); ?></div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h5 class="fw-bold text-success mb-3">Tambah Obat Baru</h5>
                <form method="POST" class="row g-2">
                    <div class="col-md-2">
                        <input type="text" name="kode_obat" class="form-control form-control-sm" placeholder="Kode (OBT004)" required>
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="nama_obat" class="form-control form-control-sm" placeholder="Nama Obat" required>
                    </div>
                    <div class="col-md-3">
                        <select name="id_kategori" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php while ($k = mysqli_fetch_assoc($kategori)): ?>
                                <option value="<?php echo $k['id_kategori']; ?>"><?php echo htmlspecialchars($k['nama_kategori']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="bentuk_obat" class="form-control form-control-sm" placeholder="Bentuk (Tablet/Sirup)" required>
                    </div>
                    <div class="col-md-2">
                        <input type="text" name="dosis" class="form-control form-control-sm" placeholder="Dosis (500mg)" required>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="harga" class="form-control form-control-sm" placeholder="Harga" required>
                    </div>
                    <div class="col-md-2">
                        <input type="text" name="satuan" class="form-control form-control-sm" placeholder="Satuan (Strip/Botol)" required>
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="deskripsi" class="form-control form-control-sm" placeholder="Deskripsi singkat obat">
                    </div>
                    <div class="col-md-2 d-flex align-items-center justify-content-between">
                        <div class="form-check">
                            <input type="checkbox" name="perlu_resep" id="resep" class="form-check-input">
                            <label for="resep" class="form-check-label small">Resep</label>
                        </div>
                        <button type="submit" name="simpan" class="btn btn-success btn-sm fw-semibold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered bg-white shadow-sm align-middle">
                <thead class="table-success">
                    <tr>
                        <th>Kode</th>
                        <th>Nama Obat</th>
                        <th>Kategori</th>
                        <th>Bentuk & Dosis</th>
                        <th>Harga</th>
                        <th>Resep</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($obat)): ?>
                    <tr>
                        <td><code><?php echo htmlspecialchars($row['kode_obat']); ?></code></td>
                        <td class="fw-semibold"><?php echo htmlspecialchars($row['nama_obat']); ?></td>
                        <td><?php echo htmlspecialchars($row['nama_kategori'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($row['bentuk_obat'] . ' - ' . $row['dosis']); ?></td>
                        <td>Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?> / <?php echo htmlspecialchars($row['satuan']); ?></td>
                        <td>
                            <?php if (!empty($row['perlu_resep'])): ?>
                                <span class="badge bg-danger">Ya</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Tidak</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="?hapus=<?php echo $row['id_obat']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus obat ini?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>