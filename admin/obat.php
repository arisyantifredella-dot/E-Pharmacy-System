<?php
session_start();
require_once '../config/database.php';

// Cek sesi login Admin
$role_sess    = strtolower((string)($_SESSION['role'] ?? $_SESSION['nama_role'] ?? ''));
$id_role_sess = (int)($_SESSION['id_role'] ?? 0);
if (!isset($_SESSION['id_user']) || ($role_sess !== 'admin' && $id_role_sess !== 1)) {
    header("Location: ../auth/login.html");
    exit;
}
$nama_admin = $_SESSION['nama_lengkap'] ?? $_SESSION['nama'] ?? 'Admin E-Pharmacy';

// Deteksi otomatis struktur kolom tabel medicines agar tidak error mismatch kolom
$med_cols = [];
$res_cols = mysqli_query($conn, "SHOW COLUMNS FROM medicines");
if ($res_cols) {
    while ($c = mysqli_fetch_assoc($res_cols)) {
        $med_cols[$c['Field']] = true;
    }
}
$col_resep = isset($med_cols['perlu_resep']) ? 'perlu_resep' : (isset($med_cols['wajib_resep']) ? 'wajib_resep' : '');
$col_desk  = isset($med_cols['deskripsi']) ? 'deskripsi' : (isset($med_cols['keterangan']) ? 'keterangan' : '');

// Deteksi tabel kategori
$cat_table = '';
$cat_pk    = 'id_kategori';
$cat_name  = 'nama_kategori';
foreach (['categories', 'medicine_categories', 'kategori'] as $tbl) {
    $chk = mysqli_query($conn, "SHOW TABLES LIKE '$tbl'");
    if ($chk && mysqli_num_rows($chk) > 0) {
        $cat_table = $tbl;
        $c_res = mysqli_query($conn, "SHOW COLUMNS FROM `$tbl`");
        $c_fields = [];
        while ($cf = mysqli_fetch_assoc($c_res)) {
            $c_fields[] = $cf['Field'];
        }
        $cat_pk   = in_array('id_kategori', $c_fields) ? 'id_kategori' : ($c_fields[0] ?? 'id_kategori');
        $cat_name = in_array('nama_kategori', $c_fields) ? 'nama_kategori' : ($c_fields[1] ?? 'nama_kategori');
        break;
    }
}

// Ambil daftar kategori untuk dropdown
$daftar_kategori = [];
if ($cat_table !== '') {
    $q_cat = mysqli_query($conn, "SELECT `$cat_pk` AS id, `$cat_name` AS nama FROM `$cat_table` ORDER BY `$cat_name` ASC");
    if ($q_cat) {
        while ($row = mysqli_fetch_assoc($q_cat)) {
            $daftar_kategori[] = $row;
        }
    }
}

// PROSES HAPUS OBAT (aman dari Fatal Error foreign key)
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    try {
        $hapus = mysqli_query($conn, "DELETE FROM medicines WHERE id_obat = $id_hapus");
        if ($hapus) {
            header("Location: obat.php?status=sukses&msg=" . urlencode("Data obat berhasil dihapus."));
        } else {
            header("Location: obat.php?status=warning&msg=" . urlencode("Obat tidak bisa dihapus karena sudah memiliki riwayat pesanan atau stok batch."));
        }
    } catch (Throwable $e) {
        header("Location: obat.php?status=warning&msg=" . urlencode("Obat tidak bisa dihapus karena sudah tercatat pada riwayat pesanan atau data stok batch."));
    }
    exit;
}

// PROSES TAMBAH / EDIT OBAT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_obat     = (int)($_POST['id_obat'] ?? 0);
    $nama_obat   = trim($_POST['nama_obat'] ?? '');
    $id_kategori = (int)($_POST['id_kategori'] ?? 0);
    $harga       = (float)($_POST['harga'] ?? 0);
    $satuan      = trim($_POST['satuan'] ?? 'Strip');
    $perlu_resep = isset($_POST['perlu_resep']) ? 1 : 0;
    $deskripsi   = trim($_POST['deskripsi'] ?? '');

    if ($nama_obat === '' || $harga < 0) {
        header("Location: obat.php?status=danger&msg=" . urlencode("Nama obat dan harga wajib diisi dengan benar."));
        exit;
    }

    $fields = [];
    if (isset($med_cols['nama_obat'])) {
        $fields['nama_obat'] = "'" . mysqli_real_escape_string($conn, $nama_obat) . "'";
    }
    if (isset($med_cols['id_kategori']) && $id_kategori > 0) {
        $fields['id_kategori'] = $id_kategori;
    }
    if (isset($med_cols['harga'])) {
        $fields['harga'] = $harga;
    }
    if (isset($med_cols['satuan'])) {
        $fields['satuan'] = "'" . mysqli_real_escape_string($conn, $satuan) . "'";
    }
    if ($col_resep !== '') {
        $fields[$col_resep] = $perlu_resep;
    }
    if ($col_desk !== '') {
        $fields[$col_desk] = "'" . mysqli_real_escape_string($conn, $deskripsi) . "'";
    }

    try {
        if ($id_obat > 0) {
            $sets = [];
            foreach ($fields as $k => $v) {
                $sets[] = "`$k` = $v";
            }
            $sql = "UPDATE medicines SET " . implode(', ', $sets) . " WHERE id_obat = $id_obat";
            mysqli_query($conn, $sql);
            header("Location: obat.php?status=sukses&msg=" . urlencode("Data obat berhasil diperbarui."));
        } else {
            $cols = '`' . implode('`, `', array_keys($fields)) . '`';
            $vals = implode(', ', array_values($fields));
            $sql  = "INSERT INTO medicines ($cols) VALUES ($vals)";
            mysqli_query($conn, $sql);
            header("Location: obat.php?status=sukses&msg=" . urlencode("Obat baru berhasil ditambahkan."));
        }
    } catch (Throwable $e) {
        header("Location: obat.php?status=danger&msg=" . urlencode("Gagal menyimpan data obat: " . $e->getMessage()));
    }
    exit;
}

// Ambil data untuk mode Edit jika ada ?edit=ID
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $q_edit  = mysqli_query($conn, "SELECT * FROM medicines WHERE id_obat = $id_edit LIMIT 1");
    if ($q_edit && mysqli_num_rows($q_edit) > 0) {
        $edit_data = mysqli_fetch_assoc($q_edit);
    }
}

// Deteksi tabel stok batch untuk menampilkan total stok per obat
$join_stok   = '';
$select_stok = '0 AS total_stok';
$chk_batch   = mysqli_query($conn, "SHOW TABLES LIKE 'medicine_batches'");
if ($chk_batch && mysqli_num_rows($chk_batch) > 0) {
    $b_cols = [];
    $br = mysqli_query($conn, "SHOW COLUMNS FROM medicine_batches");
    while ($bc = mysqli_fetch_assoc($br)) {
        $b_cols[$bc['Field']] = true;
    }
    $stok_col = isset($b_cols['jumlah_stok']) ? 'jumlah_stok' : (isset($b_cols['stok']) ? 'stok' : '');
    if ($stok_col !== '') {
        $select_stok = 'COALESCE(mb.total_stok, 0) AS total_stok';
        $join_stok   = "LEFT JOIN (SELECT id_obat, SUM(`$stok_col`) AS total_stok FROM medicine_batches GROUP BY id_obat) mb ON m.id_obat = mb.id_obat";
    }
}

// Query daftar obat
$keyword    = trim($_GET['cari'] ?? '');
$where_cari = '';
if ($keyword !== '') {
    $kw = mysqli_real_escape_string($conn, $keyword);
    $where_cari = "WHERE m.nama_obat LIKE '%$kw%'";
}

$select_cat = $cat_table !== '' ? "c.`$cat_name` AS nama_kategori" : "'-' AS nama_kategori";
$join_cat   = ($cat_table !== '' && isset($med_cols['id_kategori']))
    ? "LEFT JOIN `$cat_table` c ON m.id_kategori = c.`$cat_pk`"
    : '';

$daftar_obat = [];
$sql_list = "SELECT m.*, $select_cat, $select_stok
             FROM medicines m
             $join_cat
             $join_stok
             $where_cari
             ORDER BY m.id_obat DESC";
$q_list = mysqli_query($conn, $sql_list);
if ($q_list) {
    while ($row = mysqli_fetch_assoc($q_list)) {
        $daftar_obat[] = $row;
    }
}

$flash_status = $_GET['status'] ?? '';
$flash_msg    = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Obat - E-Pharmacy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navbar Admin -->
    <nav class="navbar navbar-dark bg-success px-4 py-2 sticky-top shadow-sm">
        <a class="navbar-brand fw-bold" href="dashboard.php">E-Pharmacy Admin</a>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="text-white small me-2">Halo, <?php echo htmlspecialchars($nama_admin); ?></span>
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="obat.php" class="btn btn-light text-success fw-semibold btn-sm">Obat</a>
            <a href="kategori.php" class="btn btn-outline-light btn-sm">Kategori</a>
            <a href="supplier.php" class="btn btn-outline-light btn-sm">Supplier</a>
            <a href="pengguna.php" class="btn btn-outline-light btn-sm">Pengguna</a>
            <a href="laporan.php" class="btn btn-outline-light btn-sm">Laporan</a>
            <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <h4 class="fw-bold text-success mb-0"><i class="bi bi-capsule me-2"></i>Kelola Data Obat</h4>
            <form method="GET" class="d-flex gap-2">
                <input type="text" name="cari" class="form-control form-control-sm" placeholder="Cari nama obat..." value="<?php echo htmlspecialchars($keyword); ?>">
                <button type="submit" class="btn btn-success btn-sm text-nowrap"><i class="bi bi-search"></i> Cari</button>
                <?php if ($keyword !== ''): ?>
                    <a href="obat.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if ($flash_msg !== ''): ?>
            <?php
                $alert_class = 'alert-info';
                if ($flash_status === 'sukses')  $alert_class = 'alert-success';
                if ($flash_status === 'warning') $alert_class = 'alert-warning';
                if ($flash_status === 'danger')  $alert_class = 'alert-danger';
            ?>
            <div class="alert <?php echo $alert_class; ?> alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                <i class="bi <?php echo $flash_status === 'sukses' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'; ?>"></i>
                <div><?php echo htmlspecialchars($flash_msg); ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Form Tambah / Edit Obat -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-4">
                    <h6 class="fw-bold text-success mb-3">
                        <i class="bi <?php echo $edit_data ? 'bi-pencil-square' : 'bi-plus-circle'; ?> me-1"></i>
                        <?php echo $edit_data ? 'Edit Data Obat #' . (int)$edit_data['id_obat'] : 'Tambah Obat Baru'; ?>
                    </h6>

                    <form method="POST">
                        <input type="hidden" name="id_obat" value="<?php echo (int)($edit_data['id_obat'] ?? 0); ?>">

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Obat</label>
                            <input type="text" name="nama_obat" class="form-control" placeholder="Contoh: Paracetamol 500mg" value="<?php echo htmlspecialchars($edit_data['nama_obat'] ?? ''); ?>" required>
                        </div>

                        <?php if (isset($med_cols['id_kategori']) && !empty($daftar_kategori)): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Kategori</label>
                            <select name="id_kategori" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($daftar_kategori as $kat): ?>
                                    <option value="<?php echo (int)$kat['id']; ?>" <?php echo ((int)($edit_data['id_kategori'] ?? 0) === (int)$kat['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($kat['nama']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <div class="row g-2 mb-3">
                            <div class="col-7">
                                <label class="form-label small fw-semibold">Harga (Rp)</label>
                                <input type="number" name="harga" class="form-control" min="0" step="100" placeholder="10000" value="<?php echo htmlspecialchars($edit_data['harga'] ?? ''); ?>" required>
                            </div>
                            <?php if (isset($med_cols['satuan'])): ?>
                            <div class="col-5">
                                <label class="form-label small fw-semibold">Satuan</label>
                                <input type="text" name="satuan" class="form-control" placeholder="Strip / Botol" value="<?php echo htmlspecialchars($edit_data['satuan'] ?? 'Strip'); ?>" required>
                            </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($col_desk !== ''): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="2" placeholder="Indikasi singkat / aturan pakai..."><?php echo htmlspecialchars($edit_data[$col_desk] ?? ''); ?></textarea>
                        </div>
                        <?php endif; ?>

                        <?php if ($col_resep !== ''): ?>
                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input" type="checkbox" name="perlu_resep" id="perluResep" <?php echo !empty($edit_data[$col_resep]) ? 'checked' : ''; ?>>
                            <label class="form-check-label small fw-semibold" for="perluResep">Wajib Resep Dokter</label>
                        </div>
                        <?php endif; ?>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success flex-grow-1 fw-semibold">
                                <i class="bi bi-save me-1"></i> <?php echo $edit_data ? 'Simpan Perubahan' : 'Tambah Obat'; ?>
                            </button>
                            <?php if ($edit_data): ?>
                                <a href="obat.php" class="btn btn-outline-secondary">Batal</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabel Daftar Obat -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0">Daftar Katalog Obat</h6>
                        <span class="badge bg-success-subtle text-success"><?php echo count($daftar_obat); ?> Obat</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-success">
                                <tr class="small">
                                    <th>ID</th>
                                    <th>Nama Obat</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                    <th>Stok</th>
                                    <th>Resep</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($daftar_obat)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">Belum ada data obat.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($daftar_obat as $obat): ?>
                                    <tr>
                                        <td class="text-muted small">#<?php echo (int)$obat['id_obat']; ?></td>
                                        <td>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($obat['nama_obat']); ?></div>
                                            <?php if (!empty($obat['satuan'])): ?>
                                                <small class="text-muted">Satuan: <?php echo htmlspecialchars($obat['satuan']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small"><?php echo htmlspecialchars($obat['nama_kategori'] ?? '-'); ?></td>
                                        <td class="fw-semibold text-success text-nowrap">
                                            Rp <?php echo number_format((float)$obat['harga'], 0, ',', '.'); ?>
                                        </td>
                                        <td>
                                            <?php $stok = (int)$obat['total_stok']; ?>
                                            <span class="badge <?php echo $stok > 0 ? 'bg-info-subtle text-dark' : 'bg-secondary-subtle text-secondary'; ?>">
                                                <?php echo $stok; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($col_resep !== '' && !empty($obat[$col_resep])): ?>
                                                <span class="badge bg-danger">Wajib Resep</span>
                                            <?php else: ?>
                                                <span class="badge bg-success-subtle text-success">Bebas</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <a href="obat.php?edit=<?php echo (int)$obat['id_obat']; ?>" class="btn btn-outline-primary btn-sm py-0 px-2" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="obat.php?hapus=<?php echo (int)$obat['id_obat']; ?>"
                                               class="btn btn-outline-danger btn-sm py-0 px-2"
                                               title="Hapus"
                                               onclick="return confirm('Yakin ingin menghapus obat <?php echo htmlspecialchars(addslashes($obat['nama_obat'])); ?>?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>