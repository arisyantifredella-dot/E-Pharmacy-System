<?php
session_start();
require_once '../config/koneksi.php'; // Sesuaikan path file koneksi database kamu

// Pastikan pelanggan sudah login (sesuaikan nama key session jika berbeda)
$id_pelanggan = $_SESSION['id_user'] ?? $_SESSION['id_pelanggan'] ?? null;
if (!$id_pelanggan) {
    header('Location: ../login.php');
    exit;
}

// Ambil keranjang belanja dari session
// Struktur umum yang diasumsikan: $_SESSION['cart'][$id_obat] = ['nama' => ..., 'harga' => ..., 'qty' => ...]
$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    echo "<script>alert('Keranjang belanja masih kosong.'); window.location='katalog.php';</script>";
    exit;
}

$error_msg = '';
$total_bayar = 0;

foreach ($cart as $item) {
    $harga = (float) ($item['harga'] ?? 0);
    $qty   = (int) ($item['qty'] ?? 0);
    $total_bayar += ($harga * $qty);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $alamat_pengiriman = trim($_POST['alamat_pengiriman'] ?? '');
    $metode_pembayaran = trim($_POST['metode_pembayaran'] ?? 'Transfer');
    $catatan           = trim($_POST['catatan'] ?? '');

    if ($alamat_pengiriman === '') {
        $error_msg = 'Alamat pengiriman wajib diisi.';
    } else {
        $conn->begin_transaction();

        try {
            // 1. Insert ke tabel orders / pesanan (sesuaikan nama tabel & kolom jika berbeda)
            $status_pesanan = 'Menunggu Konfirmasi';
            $tanggal_pesan  = date('Y-m-d H:i:s');

            $stmt_order = $conn->prepare("
                INSERT INTO orders (id_pelanggan, tanggal_pesan, total_harga, metode_pembayaran, alamat_pengiriman, catatan, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt_order->bind_param(
                "isdssss",
                $id_pelanggan,
                $tanggal_pesan,
                $total_bayar,
                $metode_pembayaran,
                $alamat_pengiriman,
                $catatan,
                $status_pesanan
            );
            $stmt_order->execute();
            $id_pesanan = $conn->insert_id;
            $stmt_order->close();

            // 2. Insert setiap item ke order_details sesuai struktur kolom hasil DESCRIBE
            $stmt_detail = $conn->prepare("
                INSERT INTO order_details (id_pesanan, id_obat, jumlah, harga_satuan, subtotal)
                VALUES (?, ?, ?, ?, ?)
            ");

            // Opsional: kurangi stok obat di tabel obat/produk
            $stmt_stok = $conn->prepare("
                UPDATE obat SET stok = stok - ? WHERE id_obat = ? AND stok >= ?
            ");

            foreach ($cart as $id_obat => $item) {
                $id_obat_int  = (int) ($item['id_obat'] ?? $id_obat);
                $jumlah       = (int) ($item['qty'] ?? 1);
                $harga_satuan = (float) ($item['harga'] ?? 0);
                $subtotal     = $jumlah * $harga_satuan;

                if ($jumlah <= 0 || $harga_satuan < 0) {
                    throw new Exception("Data item keranjang tidak valid.");
                }

                $stmt_detail->bind_param(
                    "iiidd",
                    $id_pesanan,
                    $id_obat_int,
                    $jumlah,
                    $harga_satuan,
                    $subtotal
                );
                $stmt_detail->execute();

                // Jalankan update stok jika tabel 'obat' dan kolom 'stok' tersedia
                $stmt_stok->bind_param("iii", $jumlah, $id_obat_int, $jumlah);
                $stmt_stok->execute();
            }

            $stmt_detail->close();
            $stmt_stok->close();

            $conn->commit();

            // Kosongkan keranjang setelah checkout sukses
            unset($_SESSION['cart']);

            echo "<script>alert('Checkout berhasil! ID Pesanan: #" . $id_pesanan . "'); window.location='riwayat_pesanan.php';</script>";
            exit;
        } catch (Throwable $e) {
            $conn->rollback();
            $error_msg = 'Gagal memproses pesanan: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - E-Pharmacy</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 760px; margin: 30px auto; padding: 0 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #f4f6f8; }
        .form-group { margin-bottom: 14px; }
        label { display: block; font-weight: bold; margin-bottom: 6px; }
        input[type="text"], textarea, select { width: 100%; padding: 8px; box-sizing: border-box; }
        button { padding: 10px 18px; background: #0d6efd; color: #fff; border: none; cursor: pointer; border-radius: 4px; }
        .error { background: #ffe6e6; color: #900; padding: 10px; border-radius: 4px; margin-bottom: 14px; }
    </style>
</head>
<body>
    <h2>Checkout Pesanan</h2>

    <?php if ($error_msg !== ''): ?>
        <div class="error"><?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>Obat</th>
                <th>Harga Satuan</th>
                <th>Jumlah</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($cart as $item): ?>
                <?php
                $harga = (float) ($item['harga'] ?? 0);
                $qty   = (int) ($item['qty'] ?? 0);
                $sub   = $harga * $qty;
                ?>
                <tr>
                    <td><?= htmlspecialchars($item['nama'] ?? 'Obat') ?></td>
                    <td>Rp <?= number_format($harga, 2, ',', '.') ?></td>
                    <td><?= $qty ?></td>
                    <td>Rp <?= number_format($sub, 2, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="3"><strong>Total Pembayaran</strong></td>
                <td><strong>Rp <?= number_format($total_bayar, 2, ',', '.') ?></strong></td>
            </tr>
        </tbody>
    </table>

    <form method="POST">
        <div class="form-group">
            <label for="alamat_pengiriman">Alamat Pengiriman</label>
            <textarea id="alamat_pengiriman" name="alamat_pengiriman" rows="3" required><?= htmlspecialchars($_POST['alamat_pengiriman'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label for="metode_pembayaran">Metode Pembayaran</label>
            <select id="metode_pembayaran" name="metode_pembayaran">
                <option value="Transfer Bank">Transfer Bank</option>
                <option value="E-Wallet / QRIS">E-Wallet / QRIS</option>
                <option value="COD">COD (Bayar di Tempat)</option>
            </select>
        </div>

        <div class="form-group">
            <label for="catatan">Catatan Tambahan (Opsional)</label>
            <input type="text" id="catatan" name="catatan" value="<?= htmlspecialchars($_POST['catatan'] ?? '') ?>">
        </div>

        <button type="submit">Buat Pesanan</button>
        <a href="keranjang.php" style="margin-left: 10px;">Kembali ke Keranjang</a>
    </form>
</body>
</html>