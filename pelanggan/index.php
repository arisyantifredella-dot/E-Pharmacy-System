<?php
require_once 'guest_session.php';
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || strtolower($_SESSION['nama_role']) !== 'pelanggan') {
    header("Location: ../auth/login.php");
    exit;
}

// Deteksi kolom foreign key kategori dan kolom foto di tabel medicines secara otomatis
$med_cols = [];
$col_res = mysqli_query($conn, "SHOW COLUMNS FROM medicines");
while ($c = mysqli_fetch_assoc($col_res)) {
    $med_cols[$c['Field']] = $c;
}

$kat_fk = isset($med_cols['id_kategori']) ? 'id_kategori' : (isset($med_cols['category_id']) ? 'category_id' : '');
$punya_deskripsi = isset($med_cols['deskripsi']);
$foto_col = isset($med_cols['gambar']) ? 'gambar' : (isset($med_cols['foto']) ? 'foto' : (isset($med_cols['gambar_obat']) ? 'gambar_obat' : ''));

// Ambil daftar kategori
$categories = [];
$cat_pk = 'id_kategori';
$cat_name = 'nama_kategori';
$cat_res = mysqli_query($conn, "SELECT * FROM categories ORDER BY 2 ASC");
if ($cat_res) {
    while ($cat = mysqli_fetch_assoc($cat_res)) {
        $keys = array_keys($cat);
        $cat_pk = $keys[0];
        $cat_name = $keys[1] ?? $keys[0];
        $categories[] = $cat;
    }
}

// Ambil total stok tersedia dari tabel medicine_batches
$stok_map = [];
$stok_res = mysqli_query($conn, "SELECT id_obat, COALESCE(SUM(jumlah_stok), 0) AS total_stok FROM medicine_batches GROUP BY id_obat");
if ($stok_res) {
    while ($s = mysqli_fetch_assoc($stok_res)) {
        $stok_map[(int)$s['id_obat']] = (int)$s['total_stok'];
    }
}

// Filter pencarian, kategori, dan jenis obat
$cari     = trim($_GET['cari'] ?? '');
$kategori = (int)($_GET['kategori'] ?? 0);
$jenis    = trim($_GET['jenis'] ?? '');

$where = [];
if ($cari !== '') {
    $cari_esc = mysqli_real_escape_string($conn, $cari);
    $where[] = "(medicines.nama_obat LIKE '%$cari_esc%' OR medicines.kode_obat LIKE '%$cari_esc%')";
}
if ($kategori > 0 && $kat_fk !== '') {
    $where[] = "medicines.`$kat_fk` = $kategori";
}
if ($jenis === 'resep') {
    $where[] = "medicines.perlu_resep = 1";
} elseif ($jenis === 'bebas') {
    $where[] = "(medicines.perlu_resep = 0 OR medicines.perlu_resep IS NULL)";
}

$where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

if ($kat_fk !== '') {
    $sql_obat = "SELECT medicines.*, categories.`$cat_name` AS nama_kategori 
                 FROM medicines 
                 LEFT JOIN categories ON medicines.`$kat_fk` = categories.`$cat_pk` 
                 $where_sql 
                 ORDER BY medicines.nama_obat ASC";
} else {
    $sql_obat = "SELECT medicines.* FROM medicines $where_sql ORDER BY medicines.nama_obat ASC";
}

$obat_list = mysqli_query($conn, $sql_obat);
$total_keranjang = !empty($_SESSION['keranjang']) ? array_sum($_SESSION['keranjang']) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Obat - E-Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-dark bg-success px-4 sticky-top">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <i class="bi bi-capsule-pill"></i> E-Pharmacy
        </a>
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <span class="text-white small d-none d-md-inline me-2">Halo, <?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Pelanggan'); ?></span>
            <a href="index.php" class="btn btn-light btn-sm fw-semibold text-success">Katalog</a>
            <a href="keranjang.php" class="btn btn-outline-light btn-sm position-relative">
                <i class="bi bi-cart3 me-1"></i>Keranjang
                <?php if ($total_keranjang > 0): ?>
                    <span class="badge bg-warning text-dark ms-1"><?php echo $total_keranjang; ?></span>
                <?php endif; ?>
            </a>
            <a href="pesanan.php" class="btn btn-outline-light btn-sm">Pesanan Saya</a>
            <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container py-4">
        <!-- Banner Katalog -->
        <div class="catalog-banner mb-4">
            <div class="row align-items-center g-3">
                <div class="col-md-8">
                    <span class="hero-badge mb-2"><i class="bi bi-patch-check me-1"></i>Apotek Resmi &amp; Terpercaya</span>
                    <h3 class="fw-bold mb-1">Katalog Obat &amp; Kesehatan</h3>
                    <p class="small opacity-75 mb-0">
                        Pilih obat yang Anda butuhkan. Untuk produk bertanda <strong>Wajib Resep</strong>, siapkan foto/PDF resep dokter saat checkout.
                    </p>
                </div>
                <div class="col-md-4 text-md-end">
                    <a href="keranjang.php" class="btn btn-light text-success fw-semibold">
                        <i class="bi bi-cart-check me-1"></i> Lihat Keranjang (<?php echo $total_keranjang; ?>)
                    </a>
                </div>
            </div>
        </div>

        <!-- Bar Pencarian & Filter -->
        <div class="card border-0 mb-4">
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Cari Nama / Kode Obat</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white"><i class="bi bi-search text-success"></i></span>
                            <input type="text" name="cari" class="form-control" placeholder="Ketik nama obat..." value="<?php echo htmlspecialchars($cari); ?>">
                        </div>
                    </div>

                    <?php if (!empty($categories) && $kat_fk !== ''): ?>
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Kategori</label>
                        <select name="kategori" class="form-select form-select-sm">
                            <option value="0">Semua Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat[$cat_pk]; ?>" <?php echo ($kategori === (int)$cat[$cat_pk]) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat[$cat_name]); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Jenis Obat</label>
                        <select name="jenis" class="form-select form-select-sm">
                            <option value="">Semua Jenis</option>
                            <option value="bebas" <?php echo ($jenis === 'bebas') ? 'selected' : ''; ?>>Obat Bebas</option>
                            <option value="resep" <?php echo ($jenis === 'resep') ? 'selected' : ''; ?>>Wajib Resep Dokter</option>
                        </select>
                    </div>

                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-success btn-sm w-100">Filter</button>
                        <a href="index.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Grid Daftar Obat -->
        <div class="row g-4">
            <?php if ($obat_list && mysqli_num_rows($obat_list) > 0): ?>
                <?php while ($obat = mysqli_fetch_assoc($obat_list)): ?>
                <?php
                    $id_obat = (int)$obat['id_obat'];
                    $stok = $stok_map[$id_obat] ?? null;
                    $wajib_resep = !empty($obat['perlu_resep']);
                    $nama_file_foto = ($foto_col !== '' && !empty($obat[$foto_col])) ? trim($obat[$foto_col]) : '';
                    $path_foto = '';
                    if ($nama_file_foto !== '') {
                        $path_foto = (strpos($nama_file_foto, '/') !== false) ? '../' . ltrim($nama_file_foto, '/') : '../uploads/' . $nama_file_foto;
                    }
                ?>
                <div class="col-sm-6 col-md-4 col-lg-3">
                    <div class="card border-0 h-100 medicine-card d-flex flex-column">
                        <div class="medicine-thumb">
                            <?php if (!empty($obat['kode_obat'])): ?>
                                <span class="medicine-code-top"><?php echo htmlspecialchars($obat['kode_obat']); ?></span>
                            <?php endif; ?>

                            <span class="medicine-badge-top">
                                <?php if ($wajib_resep): ?>
                                    <span class="badge bg-danger"><i class="bi bi-file-medical me-1"></i>Wajib Resep</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Obat Bebas</span>
                                <?php endif; ?>
                            </span>

                            <?php if ($path_foto !== ''): ?>
                                <img src="<?php echo htmlspecialchars($path_foto); ?>" alt="<?php echo htmlspecialchars($obat['nama_obat']); ?>">
                            <?php else: ?>
                                <i class="bi <?php echo $wajib_resep ? 'bi-prescription2' : 'bi-capsule'; ?>"></i>
                            <?php endif; ?>
                        </div>

                        <div class="card-body d-flex flex-column">
                            <?php if (!empty($obat['nama_kategori'])): ?>
                                <small class="text-success fw-semibold mb-1"><?php echo htmlspecialchars($obat['nama_kategori']); ?></small>
                            <?php endif; ?>

                            <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($obat['nama_obat']); ?></h6>

                            <?php if ($punya_deskripsi && !empty($obat['deskripsi'])): ?>
                                <p class="text-muted small mb-2"><?php echo htmlspecialchars($obat['deskripsi']); ?></p>
                            <?php endif; ?>

                            <div class="mt-auto pt-2 border-top">
                                <div class="d-flex justify-content-between align-items-baseline mb-2">
                                    <div>
                                        <span class="fw-bold text-success fs-5">Rp <?php echo number_format($obat['harga'], 0, ',', '.'); ?></span>
                                        <small class="text-muted">/ <?php echo htmlspecialchars($obat['satuan'] ?? 'pcs'); ?></small>
                                    </div>
                                    <?php if ($stok !== null): ?>
                                        <small class="<?php echo $stok > 0 ? 'text-muted' : 'text-danger fw-semibold'; ?>">
                                            Stok: <?php echo $stok; ?>
                                        </small>
                                    <?php endif; ?>
                                </div>

                                <form method="POST" action="keranjang.php">
                                    <input type="hidden" name="id_obat" value="<?php echo $id_obat; ?>">
                                    <?php if ($stok !== null && $stok <= 0): ?>
                                        <button type="button" class="btn btn-secondary btn-sm w-100" disabled>Stok Habis</button>
                                    <?php else: ?>
                                        <button type="submit" class="btn btn-success btn-sm w-100">
                                            <i class="bi bi-cart-plus me-1"></i> Tambah ke Keranjang
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="card border-0 p-5 text-center">
                        <i class="bi bi-search fs-1 text-muted mb-2"></i>
                        <h6 class="fw-bold">Obat Tidak Ditemukan</h6>
                        <p class="text-muted small mb-3">Coba gunakan kata kunci lain atau reset filter pencarian.</p>
                        <div>
                            <a href="index.php" class="btn btn-success btn-sm">Tampilkan Semua Obat</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>