<?php
session_start();
require_once '../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = $_POST['password'];

    $query  = "SELECT users.*, roles.nama_role FROM users JOIN roles ON users.id_role = roles.id_role WHERE users.email = '$email' LIMIT 1";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);
        if (password_verify($password, $user['password'])) {
            $_SESSION['id_user']      = $user['id_user'];
            $_SESSION['id_role']      = $user['id_role'];
            $_SESSION['nama_role']    = $user['nama_role'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['email']        = $user['email'];

            $role = strtolower($user['nama_role']);
            if ($role === 'admin') {
                header("Location: ../admin/dashboard.php");
            } elseif ($role === 'apoteker') {
                header("Location: ../apoteker/dashboard.php");
            } else {
                header("Location: ../pelanggan/index.php");
            }
            exit;
        } else {
            $error = "Password salah.";
        }
    } else {
        $error = "Email tidak ditemukan.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - E-Pharmacy System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h4 class="text-center text-success fw-bold mb-1">E-Pharmacy System</h4>
                        <p class="text-center text-muted small mb-4">Silakan masuk ke akun Anda</p>

                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Email</label>
                                <input type="email" name="email" class="form-control" placeholder="admin@epharmacy.com" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Password</label>
                                <input type="password" name="password" class="form-control" placeholder="password" required>
                            </div>
                            <button type="submit" class="btn btn-success w-100 fw-semibold">Masuk</button>
                        </form>

                        <div class="text-center mt-3">
                            <span class="small text-muted">Belum punya akun?</span>
                            <a href="register.php" class="small text-success fw-semibold text-decoration-none">Daftar di sini</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>