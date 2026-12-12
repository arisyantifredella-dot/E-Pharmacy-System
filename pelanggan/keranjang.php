<?php
require_once 'guest_session.php';
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) or strtolower($_SESSION['nama_role']) !== 'pelanggan') {
    header("Location: ../auth/login.php");
    exit;
}

if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// Tambah obat dari katalog (mendukung form POST maupun link GET)
if (isset($_POST['id_obat'])) {
    $id_obat = (int)$_POST['id_obat'];
    if ($id_obat > 0) {
        $_SESSION['keranjang'][$id_obat] = ($_SESSION['keranjang'][$id_obat] ?? 0) + 1;
    }
    header("Location: keranjang.php");
    exit;
}

if (isset($_GET['tambah'])) {
    $id_obat = (int)$_GET['tambah'];
    if ($id_obat > 0) {
        $_SESSION['keranjang'][$id_obat] = ($_SESSION['keranjang'][$id_obat] ?? 0) + 1;
    }
    header("Location: keranjang.php");
    exit;
}

// Tambah / kurangi / hapus item di dalam keranjang
if (isset($_GET['aksi']) and isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($_GET['aksi'] === 'tambah') {
        $_SESSION['keranjang'][$id] = ($_SESSION['keranjang'][$id] ?? 0) + 1;
    } elseif ($_GET['aksi'] === 'kurang') {
        if (isset($_SESSION['keranjang'][$id])) {
            $_SESSION['keranjang'][$id] -= 1;
            if ($_SESSION['keranjang'][$id] <= 0) {
                unset($_SESSION['keranjang'][$id]);
            }
        }
    } elseif ($_GET['aksi'] === 'hapus') {
        unset($_SESSION['keranjang'][$id]);
    }
    header("Location: keranjang.php");
    exit;
}

$items = [];
$grand_total = 0;

if (!empty($_SESSION['keranjang'])) {
    $ids = implode(',', array_map('intval', array_keys($_SESSION['keranjang'])));
    $query = mysqli_query($conn, "SELECT * FROM medicines WHERE id_obat IN ($ids)");
    while ($row = mysqli_fetch_assoc($query)) {
        $qty = $_SESSION['keranjang'][$row['id_obat']];
        $subtotal = $row['harga'] * $qty;
        $grand_total += $subtotal;
        $row['qty'] = $qty;
        $row['subtotal'] = $subtotal;
        $items[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - E-Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet"></head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success px-4">
        <a class="navbar-brand fw-bold" href="index.php">E-Pharmacy</a>
        <div class="d-flex gap-2 align-items-center">
            <a href="index.php" class="btn btn-outline-light btn-sm">Katalog</a>
            <a href="keranjang.php" class="btn btn-light btn-sm fw-semibold text-success">Keranjang</a>
            <a href="pesanan.php" class="btn btn-outline-light btn-sm">Pesanan Saya</a>
            <a href="../index.html" class="btn btn-outline-light btn-sm">Beranda</a>
        </div>
    </nav>

    <div class="container py-4">
        <h4 class="fw-bold text-success mb-4">Keranjang Belanja</h4>

        <?php if (empty($items)): ?>
            <div class="alert alert-info">
                Keranjang masih kosong. <a href="index.php" class="alert-link">Pilih obat di katalog dulu</a>.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered bg-white shadow-sm align-middle">
                    <thead class="table-success">
                        <tr>
                            <th>Nama Obat</th>
                            <th>Harga</th>
                            <th width="160">Jumlah</th>
                            <th>Subtotal</th>
                            <th width="100">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <span class="fw-semibold"><?php echo htmlspecialchars($item['nama_obat']); ?></span>
                                <?php if (!empty($item['perlu_resep'])): ?>
                                    <span class="badge bg-danger ms-1">Wajib Resep</span>
                                <?php endif; ?>
                            </td>
                            <td>Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <a href="?aksi=kurang&id=<?php echo $item['id_obat']; ?>" class="btn btn-outline-secondary btn-sm">-</a>
                                    <span class="fw-bold"><?php echo $item['qty']; ?></span>
                                    <a href="?aksi=tambah&id=<?php echo $item['id_obat']; ?>" class="btn btn-outline-secondary btn-sm">+</a>
                                </div>
                            </td>
                            <td class="fw-semibold">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                            <td>
                                <a href="?aksi=hapus&id=<?php echo $item['id_obat']; ?>" class="btn btn-danger btn-sm">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">Total Belanja</th>
                            <th colspan="2" class="text-success fs-5">Rp <?php echo number_format($grand_total, 0, ',', '.'); ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="d-flex justify-content-between mt-3">
                <a href="index.php" class="btn btn-outline-secondary btn-sm">â† Lanjut Belanja</a>
                <a href="checkout.php" class="btn btn-success fw-semibold">Lanjut ke Checkout â†’</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
