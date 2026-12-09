<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user']) or strtolower($_SESSION['nama_role']) !== 'pelanggan') {
    header("Location: ../auth/login.php");
    exit;
}

if (empty($_SESSION['keranjang'])) {
    header("Location: keranjang.php");
    exit;
}

$id_user = (int)$_SESSION['id_user'];
$pesan = '';

// Ambil data obat di keranjang
$items = [];
$grand_total = 0;
$ada_obat_resep = false;

$ids = implode(',', array_map('intval', array_keys($_SESSION['keranjang'])));
$query_obat = mysqli_query($conn, "SELECT * FROM medicines WHERE id_obat IN ($ids)");
while ($row = mysqli_fetch_assoc($query_obat)) {
    $qty = (int)$_SESSION['keranjang'][$row['id_obat']];
    $subtotal = $row['harga'] * $qty;
    $grand_total += $subtotal;
    if (!empty($row['perlu_resep'])) {
        $ada_obat_resep = true;
    }
    $row['qty'] = $qty;
    $row['subtotal'] = $subtotal;
    $items[] = $row;
}

if (empty($items)) {
    header("Location: keranjang.php");
    exit;
}

// Proses Checkout
if (isset($_POST['buat_pesanan'])) {
    $alamat_pengiriman = mysqli_real_escape_string($conn, trim($_POST['alamat_pengiriman']));
    $catatan_pesanan   = mysqli_real_escape_string($conn, trim($_POST['catatan_pesanan']));
    $nama_file_resep   = '';

    if ($alamat_pengiriman === '') {
        $pesan = "Alamat pengiriman wajib diisi.";
    } elseif ($ada_obat_resep and (!isset($_FILES['file_resep']) or $_FILES['file_resep']['error'] !== UPLOAD_ERR_OK)) {
        $pesan = "Pesanan mengandung obat wajib resep. Silakan upload foto/file resep dokter.";
    } else {
        // Proses upload file resep jika ada
        if (isset($_FILES['file_resep']) and $_FILES['file_resep']['error'] === UPLOAD_ERR_OK) {
            $folder_upload = '../uploads/';
            if (!is_dir($folder_upload)) {
                mkdir($folder_upload, 0777, true);
            }

            $ext = strtolower(pathinfo($_FILES['file_resep']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'pdf'];

            if (!in_array($ext, $allowed)) {
                $pesan = "Format file resep harus JPG, JPEG, PNG, atau PDF.";
            } else {
                $nama_file_resep = 'resep_' . $id_user . '_' . time() . '.' . $ext;
                if (!move_uploaded_file($_FILES['file_resep']['tmp_name'], $folder_upload . $nama_file_resep)) {
                    $pesan = "Gagal menyimpan file resep ke folder uploads.";
                }
            }
        }

        if ($pesan === '') {
            try {
                // Sesuaikan nilai status_pesanan jika kolom bertipe ENUM atau VARCHAR
                $status_pesanan = $ada_obat_resep ? 'Menunggu Verifikasi' : 'Menunggu';
                $col_st = mysqli_fetch_assoc(mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'status_pesanan'"));
                if ($col_st and stripos($col_st['Type'], 'enum(') === 0) {
                    preg_match_all("/'([^']+)'/", $col_st['Type'], $m);
                    $enum_vals = $m[1] ?? [];
                    if (!empty($enum_vals)) {
                        $status_pesanan = $enum_vals[0];
                        foreach ($enum_vals as $ev) {
                            if ($ada_obat_resep and stripos($ev, 'verif') !== false) {
                                $status_pesanan = $ev;
                                break;
                            }
                            if (!$ada_obat_resep and (stripos($ev, 'menunggu') !== false or stripos($ev, 'pending') !== false)) {
                                $status_pesanan = $ev;
                                break;
                            }
                        }
                    }
                }
                $status_pesanan_esc = mysqli_real_escape_string($conn, $status_pesanan);

                // 1. Simpan ke tabel orders
                $sql_order = "INSERT INTO orders (id_user, tanggal_pesanan, total_harga, alamat_pengiriman, catatan_pesanan, status_pesanan)
                              VALUES ($id_user, NOW(), $grand_total, '$alamat_pengiriman', '$catatan_pesanan', '$status_pesanan_esc')";
                mysqli_query($conn, $sql_order);
                $id_pesanan = mysqli_insert_id($conn);

                // 2. Simpan detail item ke tabel order_details (otomatis menyesuaikan nama kolom tabel)
                $od_cols = [];
                $od_res = mysqli_query($conn, "SHOW COLUMNS FROM order_details");
                while ($c = mysqli_fetch_assoc($od_res)) {
                    $od_cols[$c['Field']] = $c;
                }

                foreach ($items as $item) {
                    $fields = [];
                    $values = [];
                    foreach ($od_cols as $col => $meta) {
                        if (strpos($meta['Extra'], 'auto_increment') !== false) {
                            continue;
                        }
                        if ($col === 'id_pesanan' or $col === 'id_order') {
                            $fields[] = $col;
                            $values[] = (int)$id_pesanan;
                        } elseif ($col === 'id_obat') {
                            $fields[] = $col;
                            $values[] = (int)$item['id_obat'];
                        } elseif ($col === 'id_batch' and $meta['Null'] === 'NO') {
                            $b_res = mysqli_query($conn, "SELECT id_batch FROM medicine_batches WHERE id_obat = " . (int)$item['id_obat'] . " LIMIT 1");
                            $b_row = mysqli_fetch_assoc($b_res);
                            if (!$b_row) {
                                $b_res2 = mysqli_query($conn, "SELECT id_batch FROM medicine_batches LIMIT 1");
                                $b_row = mysqli_fetch_assoc($b_res2);
                            }
                            if ($b_row) {
                                $fields[] = $col;
                                $values[] = (int)$b_row['id_batch'];
                            }
                        } elseif (in_array($col, ['jumlah', 'qty', 'kuantitas', 'jumlah_beli'])) {
                            $fields[] = $col;
                            $values[] = (int)$item['qty'];
                        } elseif (in_array($col, ['harga_satuan', 'harga', 'harga_obat', 'harga_jual'])) {
                            $fields[] = $col;
                            $values[] = (int)$item['harga'];
                        } elseif (in_array($col, ['subtotal', 'sub_total', 'total_harga', 'total'])) {
                            $fields[] = $col;
                            $values[] = (int)$item['subtotal'];
                        }
                    }

                    if (!empty($fields)) {
                        $sql_detail = "INSERT INTO order_details (" . implode(',', $fields) . ") VALUES (" . implode(',', $values) . ")";
                        mysqli_query($conn, $sql_detail);
                    }
                }

                // 3. Simpan resep dokter ke tabel prescriptions jika ada file yang diupload
                if ($nama_file_resep !== '') {
                    $status_verif = 'Menunggu';
                    $col_sv = mysqli_fetch_assoc(mysqli_query($conn, "SHOW COLUMNS FROM prescriptions LIKE 'status_verifikasi'"));
                    if ($col_sv and stripos($col_sv['Type'], 'enum(') === 0) {
                        preg_match_all("/'([^']+)'/", $col_sv['Type'], $m);
                        $enum_vals = $m[1] ?? [];
                        if (!empty($enum_vals)) {
                            $status_verif = $enum_vals[0];
                        }
                    }
                    $status_verif_esc = mysqli_real_escape_string($conn, $status_verif);
                    $file_esc = mysqli_real_escape_string($conn, $nama_file_resep);

                    $sql_resep = "INSERT INTO prescriptions (id_pesanan, file_resep, tanggal_upload, status_verifikasi)
                                  VALUES ($id_pesanan, '$file_esc', NOW(), '$status_verif_esc')";
                    mysqli_query($conn, $sql_resep);
                }

                // Kosongkan keranjang dan arahkan ke halaman Riwayat Pesanan
                $_SESSION['keranjang'] = [];
                header("Location: pesanan.php");
                exit;
            } catch (mysqli_sql_exception $e) {
                $pesan = "Gagal memproses pesanan: " . $e->getMessage();
            }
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success px-4">
        <a class="navbar-brand fw-bold" href="index.php">E-Pharmacy</a>
        <div class="d-flex gap-2 align-items-center">
            <a href="index.php" class="btn btn-outline-light btn-sm">Katalog</a>
            <a href="keranjang.php" class="btn btn-outline-light btn-sm">Keranjang</a>
            <a href="pesanan.php" class="btn btn-outline-light btn-sm">Pesanan Saya</a>
            <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container py-4">
        <h4 class="fw-bold text-success mb-4">Checkout Pesanan</h4>

        <?php if ($pesan !== ''): ?>
            <div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($pesan); ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-md-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h6 class="fw-bold text-success mb-3">Data Pengiriman & Resep</h6>
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Alamat Pengiriman</label>
                                <textarea name="alamat_pengiriman" class="form-control" rows="3" placeholder="Masukkan alamat lengkap pengiriman..." required></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Catatan Pesanan (Opsional)</label>
                                <textarea name="catatan_pesanan" class="form-control" rows="2" placeholder="Contoh: Rumah pagar hijau, tolong kirim sore"></textarea>
                            </div>

                            <?php if ($ada_obat_resep): ?>
                                <div class="alert alert-warning py-2 small mb-2">
                                    Keranjang Anda berisi <strong>Obat Wajib Resep</strong>. Anda wajib mengunggah foto/scan resep dokter.
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Upload Resep Dokter (JPG, PNG, PDF)</label>
                                    <input type="file" name="file_resep" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                                </div>
                            <?php else: ?>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Upload Resep Dokter (Opsional)</label>
                                    <input type="file" name="file_resep" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                                </div>
                            <?php endif; ?>

                            <div class="d-flex justify-content-between mt-4">
                                <a href="keranjang.php" class="btn btn-outline-secondary btn-sm">← Kembali ke Keranjang</a>
                                <button type="submit" name="buat_pesanan" class="btn btn-success fw-semibold">Buat Pesanan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h6 class="fw-bold text-success mb-3">Ringkasan Belanja</h6>
                        <ul class="list-group list-group-flush mb-3">
                            <?php foreach ($items as $item): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-start px-0">
                                    <div>
                                        <div class="fw-semibold">
                                            <?php echo htmlspecialchars($item['nama_obat']); ?>
                                            <?php if (!empty($item['perlu_resep'])): ?>
                                                <span class="badge bg-danger ms-1">Resep</span>
                                            <?php endif; ?>
                                        </div>
                                        <small class="text-muted"><?php echo $item['qty']; ?> x Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?></small>
                                    </div>
                                    <span class="fw-semibold">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="d-flex justify-content-between border-top pt-3">
                            <span class="fw-bold">Total Pembayaran</span>
                            <span class="fw-bold text-success fs-5">Rp <?php echo number_format($grand_total, 0, ',', '.'); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>