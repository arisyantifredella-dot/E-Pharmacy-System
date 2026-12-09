<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) || strtolower($_SESSION['nama_role']) !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$pesan = '';
$sukses = '';

// Baca struktur kolom tabel users
$user_cols = [];
$cols_res = mysqli_query($conn, "SHOW COLUMNS FROM users");
while ($col = mysqli_fetch_assoc($cols_res)) {
    $user_cols[$col['Field']] = $col;
}

// Deteksi kolom tambahan yang wajib diisi (NOT NULL tanpa default) selain kolom utama
$kolom_utama = ['id_user', 'id_role', 'nama_lengkap', 'email', 'password', 'created_at', 'updated_at'];
$kolom_tambahan = [];
foreach ($user_cols as $fname => $meta) {
    if (in_array($fname, $kolom_utama) || strpos($meta['Extra'], 'auto_increment') !== false) {
        continue;
    }
    if ($meta['Null'] === 'NO' && $meta['Default'] === null) {
        $kolom_tambahan[$fname] = $meta;
    }
}

// Tambah Pengguna Baru
if (isset($_POST['simpan'])) {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $password_raw = $_POST['password'] ?? '';
    $id_role      = (int)($_POST['id_role'] ?? 0);

    if ($nama_lengkap === '' || $email === '' || $password_raw === '' || $id_role <= 0) {
        $pesan = "Nama lengkap, email, password, dan role wajib diisi.";
    } else {
        $email_esc = mysqli_real_escape_string($conn, $email);
        $cek_email = mysqli_query($conn, "SELECT id_user FROM users WHERE email = '$email_esc' LIMIT 1");

        if ($cek_email && mysqli_num_rows($cek_email) > 0) {
            $pesan = "Email sudah terdaftar. Gunakan email lain.";
        } else {
            // Samakan format enkripsi password dengan data yang sudah ada di database
            $sample_res = mysqli_query($conn, "SELECT password FROM users LIMIT 1");
            $sample_row = $sample_res ? mysqli_fetch_assoc($sample_res) : null;
            $sample_pw  = $sample_row['password'] ?? '';

            if (preg_match('/^\$2[ayb]\$/', $sample_pw)) {
                $password_final = password_hash($password_raw, PASSWORD_DEFAULT);
            } elseif (preg_match('/^[a-f0-9]{32}$/i', $sample_pw)) {
                $password_final = md5($password_raw);
            } else {
                $password_final = $password_raw;
            }

            $fields = ['`id_role`', '`nama_lengkap`', '`email`', '`password`'];
            $values = [
                $id_role,
                "'" . mysqli_real_escape_string($conn, $nama_lengkap) . "'",
                "'$email_esc'",
                "'" . mysqli_real_escape_string($conn, $password_final) . "'"
            ];

            foreach ($kolom_tambahan as $fname => $meta) {
                $val = trim($_POST[$fname] ?? '');
                $fields[] = "`$fname`";
                $values[] = "'" . mysqli_real_escape_string($conn, $val) . "'";
            }

            $sql = "INSERT INTO users (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")";
            try {
                mysqli_query($conn, $sql);
                header("Location: pengguna.php?msg=tambah");
                exit;
            } catch (mysqli_sql_exception $e) {
                $pesan = "Gagal menambah pengguna: " . $e->getMessage();
            }
        }
    }
}

// Hapus Pengguna
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    if ($id === (int)$_SESSION['id_user']) {
        $pesan = "Anda tidak bisa menghapus akun yang sedang digunakan untuk login.";
    } else {
        try {
            mysqli_query($conn, "DELETE FROM users WHERE id_user = $id");
            header("Location: pengguna.php?msg=hapus");
            exit;
        } catch (mysqli_sql_exception $e) {
            $pesan = "Pengguna tidak bisa dihapus karena masih terhubung dengan data pesanan atau verifikasi resep.";
        }
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'tambah') $sukses = "Akun pengguna baru berhasil ditambahkan.";
    if ($_GET['msg'] === 'hapus') $sukses = "Akun pengguna berhasil dihapus.";
}

$roles = mysqli_query($conn, "SELECT * FROM roles ORDER BY id_role ASC");
$users = mysqli_query($conn, "SELECT users.*, roles.nama_role 
                              FROM users 
                              LEFT JOIN roles ON users.id_role = roles.id_role 
                              ORDER BY users.id_user DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna - E-Pharmacy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet"></head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php">E-Pharmacy Admin</a>
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="obat.php" class="btn btn-outline-light btn-sm">Obat</a>
            <a href="kategori.php" class="btn btn-outline-light btn-sm">Kategori</a>
            <a href="supplier.php" class="btn btn-outline-light btn-sm">Supplier</a>
            <a href="pengguna.php" class="btn btn-light btn-sm fw-semibold text-success">Pengguna</a>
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
                <h5 class="fw-bold text-success mb-3">Tambah Pengguna Baru</h5>
                <form method="POST" class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" class="form-control form-control-sm" placeholder="Nama lengkap" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Email</label>
                        <input type="email" name="email" class="form-control form-control-sm" placeholder="email@epharmacy.com" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Password</label>
                        <input type="password" name="password" class="form-control form-control-sm" placeholder="Minimal 6 karakter" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Role</label>
                        <select name="id_role" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Role --</option>
                            <?php if ($roles): ?>
                                <?php while ($r = mysqli_fetch_assoc($roles)): ?>
                                    <option value="<?php echo $r['id_role']; ?>">
                                        <?php echo htmlspecialchars(ucfirst($r['nama_role'])); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <?php foreach ($kolom_tambahan as $fname => $meta): ?>
                        <div class="col-md-3">
                            <label class="form-label small text-muted mb-1"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $fname))); ?></label>
                            <input type="text" name="<?php echo htmlspecialchars($fname); ?>" class="form-control form-control-sm" required>
                        </div>
                    <?php endforeach; ?>

                    <div class="col-12 mt-3">
                        <button type="submit" name="simpan" class="btn btn-success btn-sm fw-semibold px-4">Simpan Pengguna</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered bg-white shadow-sm align-middle">
                <thead class="table-success">
                    <tr>
                        <th width="70">ID</th>
                        <th>Nama Lengkap</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th width="100">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users && mysqli_num_rows($users) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($users)): ?>
                        <?php
                            $role_lower = strtolower($row['nama_role'] ?? '');
                            $badge = 'bg-secondary';
                            if ($role_lower === 'admin') $badge = 'bg-danger';
                            elseif ($role_lower === 'apoteker') $badge = 'bg-success';
                            elseif ($role_lower === 'pelanggan') $badge = 'bg-primary';
                        ?>
                        <tr>
                            <td>#<?php echo $row['id_user']; ?></td>
                            <td class="fw-semibold">
                                <?php echo htmlspecialchars($row['nama_lengkap'] ?? '-'); ?>
                                <?php if ((int)$row['id_user'] === (int)$_SESSION['id_user']): ?>
                                    <span class="badge bg-light text-dark border ms-1">Anda</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['email'] ?? '-'); ?></td>
                            <td><span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars(ucfirst($row['nama_role'] ?? '-')); ?></span></td>
                            <td>
                                <?php if ((int)$row['id_user'] !== (int)$_SESSION['id_user']): ?>
                                    <a href="?hapus=<?php echo $row['id_user']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus akun pengguna ini?')">Hapus</a>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted small">Belum ada data pengguna.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>