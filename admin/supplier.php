<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || strtolower($_SESSION['nama_role']) !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$pesan = '';
$sukses = '';

// Baca struktur kolom tabel suppliers secara otomatis
$pk_col = 'id_supplier';
$form_cols = [];
$cols_res = mysqli_query($conn, "SHOW COLUMNS FROM suppliers");
while ($col = mysqli_fetch_assoc($cols_res)) {
    if ($col['Key'] === 'PRI' || strpos($col['Extra'], 'auto_increment') !== false) {
        $pk_col = $col['Field'];
        continue;
    }
    if (in_array($col['Field'], ['created_at', 'updated_at'])) {
        continue;
    }
    $form_cols[] = $col;
}

// Tambah Supplier Baru
if (isset($_POST['simpan'])) {
    $fields = [];
    $values = [];

    foreach ($form_cols as $col) {
        $fname = $col['Field'];
        $val = isset($_POST[$fname]) ? trim($_POST[$fname]) : '';
        $escaped = mysqli_real_escape_string($conn, $val);
        $fields[] = "`$fname`";
        $values[] = "'$escaped'";
    }

    if (!empty($fields)) {
        $sql = "INSERT INTO suppliers (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")";
        try {
            mysqli_query($conn, $sql);
            header("Location: supplier.php?msg=tambah");
            exit;
        } catch (mysqli_sql_exception $e) {
            $pesan = "Gagal menambah supplier: " . $e->getMessage();
        }
    }
}

// Hapus Supplier
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    try {
        mysqli_query($conn, "DELETE FROM suppliers WHERE `$pk_col` = $id");
        header("Location: supplier.php?msg=hapus");
        exit;
    } catch (mysqli_sql_exception $e) {
        $pesan = "Supplier tidak bisa dihapus karena sudah dipakai pada data stok/batch obat.";
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'tambah') $sukses = "Supplier baru berhasil ditambahkan.";
    if ($_GET['msg'] === 'hapus') $sukses = "Data supplier berhasil dihapus.";
}

$suppliers = mysqli_query($conn, "SELECT * FROM suppliers ORDER BY `$pk_col` DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Supplier - E-Pharmacy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet"></head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php">E-Pharmacy Admin</a>
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="obat.php" class="btn btn-outline-light btn-sm">Obat</a>
            <a href="kategori.php" class="btn btn-outline-light btn-sm">Kategori</a>
            <a href="supplier.php" class="btn btn-light btn-sm fw-semibold text-success">Supplier</a>
            <a href="laporan.php" class="btn btn-outline-light btn-sm">Laporan</a>
            <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container py-4">
        <?php if ($pesan !== ''): ?>
            <div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($pesan); ?></div>
        <?php endif; ?>
        <?php if ($sukses !== ''): ?>
            <div class="alert alert-success py-2 small"><?php echo htmlspecialchars($sukses); ?></div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h5 class="fw-bold text-success mb-3">Tambah Supplier Obat</h5>
                <form method="POST" class="row g-2">
                    <?php foreach ($form_cols as $col): ?>
                        <?php
                            $fname = $col['Field'];
                            $label = ucwords(str_replace('_', ' ', $fname));
                            $type = 'text';
                            if (stripos($fname, 'email') !== false) {
                                $type = 'email';
                            } elseif (stripos($col['Type'], 'int') !== false) {
                                $type = 'number';
                            }
                            $required = ($col['Null'] === 'NO' && $col['Default'] === null) ? 'required' : '';
                        ?>
                        <div class="col-md-4">
                            <label class="form-label small text-muted mb-1"><?php echo htmlspecialchars($label); ?></label>
                            <input type="<?php echo $type; ?>" name="<?php echo htmlspecialchars($fname); ?>" class="form-control form-control-sm" placeholder="Masukkan <?php echo htmlspecialchars(strtolower($label)); ?>" <?php echo $required; ?>>
                        </div>
                    <?php endforeach; ?>
                    <div class="col-12 mt-3">
                        <button type="submit" name="simpan" class="btn btn-success btn-sm fw-semibold px-4">Simpan Supplier</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered bg-white shadow-sm align-middle">
                <thead class="table-success">
                    <tr>
                        <th width="70">ID</th>
                        <?php foreach ($form_cols as $col): ?>
                            <th><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $col['Field']))); ?></th>
                        <?php endforeach; ?>
                        <th width="90">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($suppliers && mysqli_num_rows($suppliers) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($suppliers)): ?>
                        <tr>
                            <td>#<?php echo htmlspecialchars((string)$row[$pk_col]); ?></td>
                            <?php foreach ($form_cols as $col): ?>
                                <td><?php echo htmlspecialchars((string)($row[$col['Field']] ?? '-')); ?></td>
                            <?php endforeach; ?>
                            <td>
                                <a href="?hapus=<?php echo $row[$pk_col]; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus supplier ini?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?php echo count($form_cols) + 2; ?>" class="text-center text-muted small">Belum ada data supplier.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>