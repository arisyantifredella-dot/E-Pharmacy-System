<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) or strtolower($_SESSION['nama_role']) !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$pesan = '';

// Tambah Kategori Baru
if (isset($_POST['simpan'])) {
    $nama_kategori = mysqli_real_escape_string($conn, trim($_POST['nama_kategori']));

    if ($nama_kategori !== '') {
        $query = "INSERT INTO categories (nama_kategori) VALUES ('$nama_kategori')";
        if (mysqli_query($conn, $query)) {
            header("Location: kategori.php");
            exit;
        } else {
            $pesan = "Gagal menyimpan kategori: " . mysqli_error($conn);
        }
    }
}

// Hapus Kategori
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    if (mysqli_query($conn, "DELETE FROM categories WHERE id_kategori = $id")) {
        header("Location: kategori.php");
        exit;
    } else {
        $pesan = "Kategori tidak bisa dihapus karena masih digunakan oleh data obat.";
    }
}

$kategori = mysqli_query($conn, "SELECT * FROM categories ORDER BY id_kategori DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori - E-Pharmacy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet"></head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php">E-Pharmacy Admin</a>
        <div class="d-flex gap-2">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="obat.php" class="btn btn-outline-light btn-sm">Kelola Obat</a>
            <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container py-4">
        <?php if ($pesan !== ''): ?>
            <div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($pesan); ?></div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h5 class="fw-bold text-success mb-3">Tambah Kategori Obat</h5>
                <form method="POST" class="row g-2">
                    <div class="col-md-10">
                        <input type="text" name="nama_kategori" class="form-control form-control-sm" placeholder="Nama Kategori (misal: Obat Bebas, Vitamin, Antibiotik)" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" name="simpan" class="btn btn-success btn-sm w-100 fw-semibold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered bg-white shadow-sm align-middle">
                <thead class="table-success">
                    <tr>
                        <th width="80">ID</th>
                        <th>Nama Kategori</th>
                        <th width="120">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($kategori)): ?>
                    <tr>
                        <td><?php echo $row['id_kategori']; ?></td>
                        <td class="fw-semibold"><?php echo htmlspecialchars($row['nama_kategori']); ?></td>
                        <td>
                            <a href="?hapus=<?php echo $row['id_kategori']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus kategori ini?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>