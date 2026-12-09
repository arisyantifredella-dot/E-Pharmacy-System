<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) or strtolower($_SESSION['nama_role']) !== 'apoteker') {
    header("Location: ../auth/login.php");
    exit;
}

$pesan = '';

// Pastikan minimal ada 1 data di tabel suppliers agar id_supplier tidak kosong
$cek_sup = mysqli_query($conn, "SELECT * FROM suppliers");
if ($cek_sup and mysqli_num_rows($cek_sup) === 0) {
    $cols_res = mysqli_query($conn, "SHOW COLUMNS FROM suppliers");
    $fields = [];
    $values = [];
    while ($col = mysqli_fetch_assoc($cols_res)) {
        if (strpos($col['Extra'], 'auto_increment') !== false) {
            continue;
        }
        if ($col['Null'] === 'NO' and $col['Default'] === null) {
            $fields[] = $col['Field'];
            if (strpos($col['Type'], 'int') !== false) {
                $values[] = "1";
            } elseif (strpos($col['Field'], 'telp') !== false or strpos($col['Field'], 'hp') !== false) {
                $values[] = "'081234567890'";
            } elseif (strpos($col['Field'], 'email') !== false) {
                $values[] = "'supplier@epharmacy.com'";
            } else {
                $values[] = "'PT Kimia Farma Trading'";
            }
        }
    }
    if (!empty($fields)) {
        try {
            mysqli_query($conn, "INSERT INTO suppliers (" . implode(',', $fields) . ") VALUES (" . implode(',', $values) . ")");
        } catch (mysqli_sql_exception $e) {
            // Abaikan jika gagal auto-insert
        }
    }
}

// Tambah Batch / Stok Baru
if (isset($_POST['simpan'])) {
    $id_obat             = (int)$_POST['id_obat'];
    $id_supplier         = (int)$_POST['id_supplier'];
    $nomor_batch         = mysqli_real_escape_string($conn, trim($_POST['nomor_batch']));
    $jumlah_stok         = (int)$_POST['jumlah_stok'];
    $tanggal_masuk       = mysqli_real_escape_string($conn, $_POST['tanggal_masuk']);
    $tanggal_kedaluwarsa = mysqli_real_escape_string($conn, $_POST['tanggal_kedaluwarsa']);
    $harga_beli          = (int)$_POST['harga_beli'];

    if ($id_supplier <= 0) {
        $pesan = "Silakan pilih supplier terlebih dahulu.";
    } else {
        $query = "INSERT INTO medicine_batches (id_obat, id_supplier, nomor_batch, jumlah_stok, tanggal_masuk, tanggal_kedaluwarsa, harga_beli) 
                  VALUES ($id_obat, $id_supplier, '$nomor_batch', $jumlah_stok, '$tanggal_masuk', '$tanggal_kedaluwarsa', $harga_beli)";
        try {
            mysqli_query($conn, $query);
            header("Location: stok.php");
            exit;
        } catch (mysqli_sql_exception $e) {
            $pesan = "Gagal menambah stok: " . $e->getMessage();
        }
    }
}

// Hapus Batch
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM medicine_batches WHERE id_batch = $id");
    header("Location: stok.php");
    exit;
}

$obat      = mysqli_query($conn, "SELECT id_obat, kode_obat, nama_obat FROM medicines ORDER BY nama_obat ASC");
$suppliers = mysqli_query($conn, "SELECT * FROM suppliers ORDER BY id_supplier ASC");
$batches   = mysqli_query($conn, "SELECT medicine_batches.*, medicines.kode_obat, medicines.nama_obat, medicines.satuan, suppliers.nama_supplier 
                                  FROM medicine_batches 
                                  JOIN medicines ON medicine_batches.id_obat = medicines.id_obat 
                                  LEFT JOIN suppliers ON medicine_batches.id_supplier = suppliers.id_supplier 
                                  ORDER BY medicine_batches.tanggal_kedaluwarsa ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stok & Batch - E-Pharmacy Apoteker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet"></head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php">E-Pharmacy Apoteker</a>
        <div class="d-flex gap-2 align-items-center">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="stok.php" class="btn btn-light btn-sm fw-semibold text-success">Stok & Batch</a>
            <a href="resep.php" class="btn btn-outline-light btn-sm">Verifikasi Resep</a>
            <a href="pesanan.php" class="btn btn-outline-light btn-sm">Pesanan</a>
            <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container py-4">
        <?php if ($pesan !== ''): ?>
            <div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($pesan); ?></div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h5 class="fw-bold text-success mb-3">Tambah Stok / Batch Obat</h5>
                <form method="POST" class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Obat</label>
                        <select name="id_obat" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Obat --</option>
                            <?php while ($o = mysqli_fetch_assoc($obat)): ?>
                                <option value="<?php echo $o['id_obat']; ?>">
                                    <?php echo htmlspecialchars($o['kode_obat'] . ' - ' . $o['nama_obat']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Supplier</label>
                        <select name="id_supplier" class="form-select form-select-sm" required>
                            <?php if ($suppliers and mysqli_num_rows($suppliers) > 0): ?>
                                <?php while ($s = mysqli_fetch_assoc($suppliers)): ?>
                                    <option value="<?php echo $s['id_supplier']; ?>">
                                        <?php echo htmlspecialchars($s['nama_supplier'] ?? ('Supplier #' . $s['id_supplier'])); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <option value="">-- Belum ada supplier --</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small text-muted mb-1">Nomor Batch</label>
                        <input type="text" name="nomor_batch" class="form-control form-control-sm" placeholder="BTH-001" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small text-muted mb-1">Jumlah Stok</label>
                        <input type="number" name="jumlah_stok" class="form-control form-control-sm" placeholder="100" min="1" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small text-muted mb-1">Harga Beli</label>
                        <input type="number" name="harga_beli" class="form-control form-control-sm" placeholder="10000" min="0" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Tanggal Masuk</label>
                        <input type="date" name="tanggal_masuk" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Tanggal Kedaluwarsa</label>
                        <input type="date" name="tanggal_kedaluwarsa" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" name="simpan" class="btn btn-success btn-sm w-100 fw-semibold">Simpan Stok</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered bg-white shadow-sm align-middle">
                <thead class="table-success">
                    <tr>
                        <th>Kode & Nama Obat</th>
                        <th>Supplier</th>
                        <th>Nomor Batch</th>
                        <th>Jumlah Stok</th>
                        <th>Harga Beli</th>
                        <th>Tgl Masuk</th>
                        <th>Tgl Kedaluwarsa</th>
                        <th width="90">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($batches and mysqli_num_rows($batches) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($batches)): ?>
                        <tr>
                            <td>
                                <code><?php echo htmlspecialchars($row['kode_obat']); ?></code> - 
                                <span class="fw-semibold"><?php echo htmlspecialchars($row['nama_obat']); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($row['nama_supplier'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($row['nomor_batch']); ?></td>
                            <td><?php echo $row['jumlah_stok'] . ' ' . htmlspecialchars($row['satuan']); ?></td>
                            <td>Rp <?php echo number_format($row['harga_beli'], 0, ',', '.'); ?></td>
                            <td><?php echo htmlspecialchars($row['tanggal_masuk']); ?></td>
                            <td><?php echo htmlspecialchars($row['tanggal_kedaluwarsa']); ?></td>
                            <td>
                                <a href="?hapus=<?php echo $row['id_batch']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus batch ini?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted small">Belum ada data stok/batch obat.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>