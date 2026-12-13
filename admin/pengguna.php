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

$current_admin_id = (int)$_SESSION['id_user'];

// Deteksi struktur kolom tabel users secara otomatis
$user_cols = [];
$res_ucols = mysqli_query($conn, "SHOW COLUMNS FROM users");
if ($res_ucols) {
    while ($c = mysqli_fetch_assoc($res_ucols)) {
        $user_cols[$c['Field']] = true;
    }
}
$col_nama = isset($user_cols['nama_lengkap']) ? 'nama_lengkap' : (isset($user_cols['nama']) ? 'nama' : 'nama_lengkap');
$col_pass = isset($user_cols['password']) ? 'password' : (isset($user_cols['password_hash']) ? 'password_hash' : 'password');
$has_id_role = isset($user_cols['id_role']);
$col_role_str = isset($user_cols['role']) ? 'role' : '';

// Ambil daftar roles dari tabel roles (jika ada)
$daftar_roles = [];
$has_roles_table = false;
$chk_roles = mysqli_query($conn, "SHOW TABLES LIKE 'roles'");
if ($chk_roles && mysqli_num_rows($chk_roles) > 0) {
    $has_roles_table = true;
    $q_roles = mysqli_query($conn, "SELECT * FROM roles ORDER BY id_role ASC");
    if ($q_roles) {
        while ($r = mysqli_fetch_assoc($q_roles)) {
            $daftar_roles[] = $r;
        }
    }
}

// Helper deteksi akun sistem (guest checkout)
function isGuestSystemAccount($row) {
    $email = strtolower(trim((string)($row['email'] ?? '')));
    return ($email === 'guest@epharmacy.com');
}

// PROSES HAPUS PENGGUNA (aman dari crash foreign key & lindungi akun sendiri + akun guest)
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];

    if ($id_hapus === $current_admin_id) {
        header("Location: pengguna.php?status=warning&msg=" . urlencode("Anda tidak dapat menghapus akun yang sedang digunakan."));
        exit;
    }

    $q_cek = mysqli_query($conn, "SELECT * FROM users WHERE id_user = $id_hapus LIMIT 1");
    $target_user = ($q_cek && mysqli_num_rows($q_cek) > 0) ? mysqli_fetch_assoc($q_cek) : null;

    if (!$target_user) {
        header("Location: pengguna.php?status=warning&msg=" . urlencode("Data pengguna tidak ditemukan."));
        exit;
    }

    if (isGuestSystemAccount($target_user)) {
        header("Location: pengguna.php?status=warning&msg=" . urlencode("Akun Pelanggan Umum (guest@epharmacy.com) adalah akun sistem dan tidak boleh dihapus."));
        exit;
    }

    try {
        $hapus = mysqli_query($conn, "DELETE FROM users WHERE id_user = $id_hapus");
        if ($hapus) {
            header("Location: pengguna.php?status=sukses&msg=" . urlencode("Pengguna berhasil dihapus."));
        } else {
            header("Location: pengguna.php?status=warning&msg=" . urlencode("Pengguna tidak bisa dihapus karena masih terhubung dengan riwayat transaksi atau verifikasi."));
        }
    } catch (Throwable $e) {
        header("Location: pengguna.php?status=warning&msg=" . urlencode("Pengguna tidak bisa dihapus karena masih memiliki riwayat pesanan atau verifikasi resep di sistem."));
    }
    exit;
}

// PROSES TAMBAH PENGGUNA BARU
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $email        = trim($_POST['user_email'] ?? $_POST['email'] ?? '');
    $password     = trim($_POST['user_pass'] ?? $_POST['password'] ?? '');
    $role_input   = trim($_POST['role'] ?? '');

    if ($nama_lengkap === '' || $email === '' || $password === '' || $role_input === '') {
        header("Location: pengguna.php?status=danger&msg=" . urlencode("Semua kolom wajib diisi."));
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: pengguna.php?status=danger&msg=" . urlencode("Format email tidak valid."));
        exit;
    }

    if (strlen($password) < 6) {
        header("Location: pengguna.php?status=danger&msg=" . urlencode("Password minimal 6 karakter."));
        exit;
    }

    // Cek email duplikat
    $esc_email = mysqli_real_escape_string($conn, $email);
    $cek_dup   = mysqli_query($conn, "SELECT id_user FROM users WHERE LOWER(email) = LOWER('$esc_email') LIMIT 1");
    if ($cek_dup && mysqli_num_rows($cek_dup) > 0) {
        header("Location: pengguna.php?status=danger&msg=" . urlencode("Email sudah terdaftar. Gunakan email lain."));
        exit;
    }

    // Sesuaikan format enkripsi password dengan data yang sudah ada di tabel users
    $sample_pw = '';
    $q_pw = mysqli_query($conn, "SELECT `$col_pass` AS pw FROM users LIMIT 1");
    if ($q_pw && $r_pw = mysqli_fetch_assoc($q_pw)) {
        $sample_pw = (string)$r_pw['pw'];
    }
    if (strpos($sample_pw, '$2y$') === 0 || strpos($sample_pw, '$2a$') === 0 || strpos($sample_pw, '$2b$') === 0 || strpos($sample_pw, '$argon2') === 0) {
        $pass_simpan = password_hash($password, PASSWORD_DEFAULT);
    } elseif (preg_match('/^[a-f0-9]{32}$/i', $sample_pw)) {
        $pass_simpan = md5($password);
    } else {
        $pass_simpan = $password;
    }

    $fields = [
        $col_nama => "'" . mysqli_real_escape_string($conn, $nama_lengkap) . "'",
        'email'   => "'" . $esc_email . "'",
        $col_pass => "'" . mysqli_real_escape_string($conn, $pass_simpan) . "'"
    ];

    if ($has_id_role) {
        $fields['id_role'] = (int)$role_input;
    } elseif ($col_role_str !== '') {
        $fields[$col_role_str] = "'" . mysqli_real_escape_string($conn, $role_input) . "'";
    }

    try {
        $cols = '`' . implode('`, `', array_keys($fields)) . '`';
        $vals = implode(', ', array_values($fields));
        $sql  = "INSERT INTO users ($cols) VALUES ($vals)";
        mysqli_query($conn, $sql);
        header("Location: pengguna.php?status=sukses&msg=" . urlencode("Pengguna baru berhasil ditambahkan."));
    } catch (Throwable $e) {
        header("Location: pengguna.php?status=danger&msg=" . urlencode("Gagal menambah pengguna: " . $e->getMessage()));
    }
    exit;
}

// Ambil seluruh data pengguna
$daftar_users = [];
if ($has_roles_table && $has_id_role) {
    $sql_users = "SELECT u.*, r.nama_role FROM users u LEFT JOIN roles r ON u.id_role = r.id_role ORDER BY u.id_user DESC";
} else {
    $sql_users = "SELECT u.* FROM users u ORDER BY u.id_user DESC";
}
$q_users = mysqli_query($conn, $sql_users);
if ($q_users) {
    while ($row = mysqli_fetch_assoc($q_users)) {
        $daftar_users[] = $row;
    }
}

function badgeRole($role_name) {
    $r = strtolower(trim((string)$role_name));
    if ($r === 'admin')    return 'bg-danger';
    if ($r === 'apoteker') return 'bg-success';
    return 'bg-primary';
}

$flash_status = $_GET['status'] ?? '';
$flash_msg    = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna - E-Pharmacy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navbar Admin -->
    <nav class="navbar navbar-dark bg-success px-4 py-2 sticky-top shadow-sm">
        <a class="navbar-brand fw-bold" href="dashboard.php">E-Pharmacy Admin</a>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="obat.php" class="btn btn-outline-light btn-sm">Obat</a>
            <a href="kategori.php" class="btn btn-outline-light btn-sm">Kategori</a>
            <a href="supplier.php" class="btn btn-outline-light btn-sm">Supplier</a>
            <a href="pengguna.php" class="btn btn-light text-success fw-semibold btn-sm">Pengguna</a>
            <a href="laporan.php" class="btn btn-outline-light btn-sm">Laporan</a>
            <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container py-4">
        <?php if ($flash_msg !== ''): ?>
            <?php
                $alert_class = 'alert-info';
                if ($flash_status === 'sukses')  $alert_class = 'alert-success';
                if ($flash_status === 'warning') $alert_class = 'alert-warning';
                if ($flash_status === 'danger')  $alert_class = 'alert-danger';
            ?>
            <div class="alert <?php echo $alert_class; ?> alert-dismissible fade show shadow-sm" role="alert">
                <?php echo htmlspecialchars($flash_msg); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Form Tambah Pengguna Baru (anti-autofill) -->
        <div class="card border-0 shadow-sm p-4 mb-4">
            <h5 class="fw-bold text-success mb-3">Tambah Pengguna Baru</h5>
            <form method="POST" autocomplete="off">
                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text"
                               name="nama_lengkap"
                               class="form-control bg-white"
                               placeholder="Nama lengkap"
                               autocomplete="off"
                               required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email"
                               name="user_email"
                               class="form-control bg-white"
                               placeholder="email@gmail.com"
                               autocomplete="new-email"
                               readonly
                               onfocus="this.removeAttribute('readonly');"
                               required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Password</label>
                        <input type="password"
                               name="user_pass"
                               class="form-control bg-white"
                               placeholder="Minimal 6 karakter"
                               autocomplete="new-password"
                               readonly
                               onfocus="this.removeAttribute('readonly');"
                               minlength="6"
                               required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Role</label>
                        <select name="role" class="form-select" required>
                            <option value="">-- Pilih Role --</option>
                            <?php if ($has_roles_table && !empty($daftar_roles)): ?>
                                <?php foreach ($daftar_roles as $rl): ?>
                                    <option value="<?php echo (int)$rl['id_role']; ?>">
                                        <?php echo htmlspecialchars(ucfirst($rl['nama_role'])); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="admin">Admin</option>
                                <option value="apoteker">Apoteker</option>
                                <option value="pelanggan">Pelanggan</option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-success px-4 fw-semibold">Simpan Pengguna</button>
            </form>
        </div>

        <!-- Tabel Daftar Pengguna -->
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-success">
                        <tr class="small text-uppercase">
                            <th class="ps-4">ID</th>
                            <th>Nama Lengkap</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th class="pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftar_users)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Belum ada data pengguna.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftar_users as $u): ?>
                                <?php
                                    $uid        = (int)$u['id_user'];
                                    $u_nama     = $u[$col_nama] ?? $u['nama'] ?? '-';
                                    $u_email    = $u['email'] ?? '-';
                                    $u_role     = $u['nama_role'] ?? $u['role'] ?? 'Pelanggan';
                                    $is_self    = ($uid === $current_admin_id);
                                    $is_guest   = isGuestSystemAccount($u);
                                ?>
                                <tr>
                                    <td class="ps-4 text-muted">#<?php echo $uid; ?></td>
                                    <td>
                                        <span class="fw-semibold"><?php echo htmlspecialchars($u_nama); ?></span>
                                        <?php if ($is_self): ?>
                                            <span class="badge bg-light text-dark border ms-1">Anda</span>
                                        <?php elseif ($is_guest): ?>
                                            <span class="badge bg-light text-secondary border ms-1">Sistem</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($u_email); ?></td>
                                    <td>
                                        <span class="badge <?php echo badgeRole($u_role); ?>">
                                            <?php echo htmlspecialchars(ucfirst($u_role)); ?>
                                        </span>
                                    </td>
                                    <td class="pe-4">
                                        <?php if ($is_self || $is_guest): ?>
                                            <span class="text-muted">-</span>
                                        <?php else: ?>
                                            <a href="pengguna.php?hapus=<?php echo $uid; ?>"
                                               class="btn btn-danger btn-sm px-3"
                                               onclick="return confirm('Yakin ingin menghapus pengguna <?php echo htmlspecialchars(addslashes($u_nama)); ?>?')">
                                                Hapus
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>