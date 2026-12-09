<?php
session_start();

if (isset($_SESSION['id_user']) && isset($_SESSION['nama_role'])) {
    $role = strtolower($_SESSION['nama_role']);
    if ($role === 'admin') {
        header("Location: admin/dashboard.php");
        exit;
    } elseif ($role === 'apoteker') {
        header("Location: apoteker/dashboard.php");
        exit;
    } elseif ($role === 'pelanggan') {
        header("Location: pelanggan/index.php");
        exit;
    }
}

$punya_register = file_exists(__DIR__ . '/auth/register.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Pharmacy — Apotek Online & Verifikasi Resep Terpercaya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
                <i class="bi bi-capsule-pill"></i> E-Pharmacy
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMenu">
                <ul class="navbar-nav ms-auto me-3 gap-lg-2">
                    <li class="nav-item"><a class="nav-link text-white" href="#layanan">Layanan</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="#cara-pesan">Cara Pesan</a></li>
                </ul>
                <div class="d-flex gap-2 mt-2 mt-lg-0">
                    <a href="auth/login.php" class="btn btn-light text-success btn-sm px-3">Masuk</a>
                    <?php if ($punya_register): ?>
                        <a href="auth/register.php" class="btn btn-outline-light btn-sm px-3">Daftar</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="hero-section">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <span class="hero-badge mb-3"><i class="bi bi-shield-check me-1"></i> Apotek Digital Terintegrasi</span>
                    <h1 class="display-5 fw-bold mb-3">Solusi Tebus Obat &amp; Resep Dokter Lebih Cepat dan Aman</h1>
                    <p class="lead opacity-75 mb-4">
                        Pesan obat bebas maupun obat wajib resep dari rumah. Setiap resep diverifikasi langsung oleh Apoteker berlisensi dengan pemantauan stok batch yang akurat.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="auth/login.php" class="btn btn-light text-success btn-lg px-4">
                            Mulai Belanja Sekarang <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                        <a href="#cara-pesan" class="btn btn-outline-light btn-lg px-4">Lihat Alur Pemesanan</a>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="hero-glass-card">
                        <h5 class="fw-bold mb-3"><i class="bi bi-activity me-2"></i>Jaminan Layanan Kami</h5>
                        <div class="d-flex align-items-start gap-3 mb-3">
                            <i class="bi bi-check-circle-fill fs-5 text-warning"></i>
                            <div>
                                <div class="fw-semibold">Kontrol Tanggal Kedaluwarsa</div>
                                <small class="opacity-75">Stok dicatat per nomor batch untuk memastikan obat selalu aman dikonsumsi.</small>
                            </div>
                        </div>
                        <div class="d-flex align-items-start gap-3 mb-3">
                            <i class="bi bi-check-circle-fill fs-5 text-warning"></i>
                            <div>
                                <div class="fw-semibold">Verifikasi Resep Cepat</div>
                                <small class="opacity-75">Unggah foto resep dokter dan dapatkan validasi langsung dari Apoteker.</small>
                            </div>
                        </div>
                        <div class="d-flex align-items-start gap-3">
                            <i class="bi bi-check-circle-fill fs-5 text-warning"></i>
                            <div>
                                <div class="fw-semibold">Status Pesanan Transparan</div>
                                <small class="opacity-75">Pantau proses dari verifikasi hingga pengiriman dalam satu akun.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Layanan Unggulan -->
    <section id="layanan" class="py-5">
        <div class="container py-3">
            <div class="text-center mb-5">
                <h2 class="fw-bold text-success">Kenapa Memilih E-Pharmacy?</h2>
                <p class="text-muted">Sistem pelayanan farmasi terpadu untuk Admin, Apoteker, dan Pelanggan.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card border-0 h-100 p-4">
                        <div class="icon-box mb-3"><i class="bi bi-bag-plus"></i></div>
                        <h5 class="fw-bold">Katalog Obat Lengkap</h5>
                        <p class="text-muted small mb-0">Tersedia berbagai kategori obat dan vitamin dengan informasi harga, satuan, dan keterangan resep yang jelas.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 h-100 p-4">
                        <div class="icon-box mb-3"><i class="bi bi-file-earmark-medical"></i></div>
                        <h5 class="fw-bold">Upload Resep Praktis</h5>
                        <p class="text-muted small mb-0">Cukup unggah foto atau PDF resep dokter saat checkout untuk pembelian obat keras dan antibiotik.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 h-100 p-4">
                        <div class="icon-box mb-3"><i class="bi bi-truck"></i></div>
                        <h5 class="fw-bold">Pelacakan Real-Time</h5>
                        <p class="text-muted small mb-0">Status persetujuan resep dan pengiriman pesanan langsung diperbarui begitu diproses oleh Apoteker.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Cara Pemesanan -->
    <section id="cara-pesan" class="py-5 bg-white border-top">
        <div class="container py-3">
            <div class="text-center mb-5">
                <h2 class="fw-bold text-success">Alur Pemesanan Obat</h2>
                <p class="text-muted">4 langkah mudah mendapatkan obat kebutuhan Anda.</p>
            </div>
            <div class="row g-4 text-center">
                <div class="col-md-3">
                    <div class="p-3">
                        <div class="step-circle">1</div>
                        <h6 class="fw-bold">Pilih Obat</h6>
                        <p class="text-muted small mb-0">Cari obat di katalog dan masukkan jumlah yang dibutuhkan ke keranjang.</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3">
                        <div class="step-circle">2</div>
                        <h6 class="fw-bold">Checkout &amp; Resep</h6>
                        <p class="text-muted small mb-0">Isi alamat pengiriman dan unggah resep dokter bila memesan obat wajib resep.</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3">
                        <div class="step-circle">3</div>
                        <h6 class="fw-bold">Verifikasi Apoteker</h6>
                        <p class="text-muted small mb-0">Apoteker memeriksa kesesuaian resep dan menyiapkan stok batch obat.</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3">
                        <div class="step-circle">4</div>
                        <h6 class="fw-bold">Pesanan Dikirim</h6>
                        <p class="text-muted small mb-0">Pesanan dikirim ke alamat tujuan dan status dapat dipantau di menu Pesanan.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer-pharmacy py-4">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <div class="fw-semibold text-white"><i class="bi bi-capsule-pill text-success me-1"></i> E-Pharmacy System</div>
            <small>&copy; <?php echo date('Y'); ?> E-Pharmacy. Sistem Informasi Apotek Online.</small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>