<?php
session_start();
require_once '../config/database.php';

if (isset($_SESSION['id_user']) && isset($_SESSION['nama_role'])) {
    $role = strtolower($_SESSION['nama_role']);
    if ($role === 'admin') {
        header("Location: ../admin/dashboard.php");
        exit;
    } elseif ($role === 'apoteker') {
        header("Location: ../apoteker/dashboard.php");
        exit;
    } elseif ($role === 'pelanggan') {
        header("Location: ../pelanggan/index.php");
        exit;
    }
}

$error = '';

if (isset($_POST['login'])) {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Email dan password wajib diisi.";
    } else {
        $email_esc = mysqli_real_escape_string($conn, $email);
        $query = mysqli_query($conn, "SELECT users.*, roles.nama_role 
                                      FROM users 
                                      LEFT JOIN roles ON users.id_role = roles.id_role 
                                      WHERE users.email = '$email_esc' 
                                      LIMIT 1");

        if ($query && mysqli_num_rows($query) === 1) {
            $user = mysqli_fetch_assoc($query);
            $db_pass = $user['password'];

            $valid = password_verify($password, $db_pass) || md5($password) === $db_pass || $password === $db_pass;

            if ($valid) {
                $_SESSION['id_user']      = $user['id_user'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['nama_role']    = $user['nama_role'];

                $role = strtolower($user['nama_role']);
                if ($role === 'admin') {
                    header("Location: ../admin/dashboard.php");
                    exit;
                } elseif ($role === 'apoteker') {
                    header("Location: ../apoteker/dashboard.php");
                    exit;
                } else {
                    header("Location: ../pelanggan/index.php");
                    exit;
                }
            } else {
                $error = "Password yang Anda masukkan salah.";
            }
        } else {
            $error = "Email tidak ditemukan dalam sistem.";
        }
    }
}

$punya_register = file_exists(__DIR__ . '/register.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - E-Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="login-wrapper">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9 col-xl-8">
                    <div class="card border-0 login-card">
                        <div class="row g-0">
                            <!-- Kolom Kiri: Branding -->
                            <div class="col-md-5 login-banner d-none d-md-flex">
                                <div>
                                    <a href="../index.php" class="text-white text-decoration-none fw-bold fs-4 d-inline-flex align-items-center gap-2 mb-4">
                                        <i class="bi bi-capsule-pill"></i> E-Pharmacy
                                    </a>
                                    <h4 class="fw-bold mb-2">Selamat Datang Kembali</h4>
                                    <p class="small opacity-75 mb-4">
                                        Akses layanan pemesanan obat, verifikasi resep dokter, dan manajemen inventaris apotek dalam satu platform.
                                    </p>
                                </div>

                                <div class="d-flex flex-column gap-2">
                                    <div class="login-feature-item">
                                        <i class="bi bi-shield-check text-warning me-2"></i>Verifikasi Resep Apoteker
                                    </div>
                                    <div class="login-feature-item">
                                        <i class="bi bi-box-seam text-warning me-2"></i>Pantau Stok &amp; Batch Obat
                                    </div>
                                    <div class="login-feature-item">
                                        <i class="bi bi-truck text-warning me-2"></i>Lacak Pesanan Real-Time
                                    </div>
                                </div>
                            </div>

                            <!-- Kolom Kanan: Form Login -->
                            <div class="col-md-7 bg-white p-4 p-lg-5">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <div>
                                        <h4 class="fw-bold text-success mb-1">Masuk ke Akun</h4>
                                        <p class="text-muted small mb-0">Silakan masukkan email dan password Anda</p>
                                    </div>
                                    <a href="../index.php" class="btn btn-outline-secondary btn-sm">
                                        <i class="bi bi-house"></i> Beranda
                                    </a>
                                </div>

                                <?php if ($error !== ''): ?>
                                    <div class="alert alert-danger py-2 small d-flex align-items-center gap-2">
                                        <i class="bi bi-exclamation-circle-fill"></i>
                                        <span><?php echo htmlspecialchars($error); ?></span>
                                    </div>
                                <?php endif; ?>

                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Alamat Email</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light"><i class="bi bi-envelope text-success"></i></span>
                                            <input type="email" name="email" class="form-control" placeholder="contoh@epharmacy.com" required autofocus>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label small fw-semibold">Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light"><i class="bi bi-lock text-success"></i></span>
                                            <input type="password" name="password" id="passwordInput" class="form-control" placeholder="Masukkan password" required>
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                                <i class="bi bi-eye" id="eyeIcon"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <button type="submit" name="login" class="btn btn-success w-100 py-2 fw-semibold">
                                        Masuk Sekarang <i class="bi bi-box-arrow-in-right ms-1"></i>
                                    </button>
                                </form>

                                <?php if ($punya_register): ?>
                                    <div class="text-center mt-4 pt-3 border-top">
                                        <span class="text-muted small">Belum punya akun pelanggan?</span>
                                        <a href="register.php" class="text-success fw-semibold small text-decoration-none ms-1">Daftar Sekarang</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('passwordInput');
            const icon = document.getElementById('eyeIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('bi-eye-slash', 'bi-eye');
            }
        }
    </script>
</body>
</html>