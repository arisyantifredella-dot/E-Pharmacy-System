<?php
require_once 'guest_session.php';
require_once '../config/database.php';

if (empty($_SESSION['keranjang'])) {
    header("Location: keranjang.php");
    exit;
}

// Helper agar nilai status selalu cocok meski kolom DB bertipe ENUM
function pilihStatusValid($type_str, $kandidat, $fallback) {
    if (stripos($type_str, 'enum(') === 0) {
        preg_match_all("/'([^']+)'/", $type_str, $matches);
        $opsi = $matches[1] ?? [];
        foreach ($kandidat as $k) {
            foreach ($opsi as $o) {
                if (strtolower($o) === strtolower($k)) {
                    return $o;
                }
            }
        }
        return $opsi[0] ?? $fallback;
    }
    return $fallback;
}

// Ambil detail obat dari $_SESSION['keranjang']
$items = [];
$grand_total = 0;
$butuh_resep = false;

$ids = implode(',', array_map('intval', array_keys($_SESSION['keranjang'])));
$query = mysqli_query($conn, "SELECT * FROM medicines WHERE id_obat IN ($ids)");
if ($query) {
    while ($row = mysqli_fetch_assoc($query)) {
        $id_obat  = (int)$row['id_obat'];
        $qty      = (int)($_SESSION['keranjang'][$id_obat] ?? 0);
        if ($qty <= 0) continue;

        $subtotal = (float)$row['harga'] * $qty;
        $grand_total += $subtotal;
        if (!empty($row['perlu_resep'])) {
            $butuh_resep = true;
        }

        $row['qty'] = $qty;
        $row['subtotal'] = $subtotal;
        $items[] = $row;
    }
}

if (empty($items)) {
    unset($_SESSION['keranjang']);
    header("Location: keranjang.php");
    exit;
}

$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_user           = (int)($_SESSION['id_user'] ?? 1);
    $nama_penerima     = trim($_POST['nama_penerima'] ?? 'Pelanggan');
    $no_hp             = trim($_POST['no_hp'] ?? '');
    $alamat_pengiriman = trim($_POST['alamat_pengiriman'] ?? '');
    $metode_pembayaran = trim($_POST['metode_pembayaran'] ?? 'Transfer Bank');
    $catatan           = trim($_POST['catatan'] ?? '');

    if ($alamat_pengiriman === '') {
        $error_msg = 'Alamat pengiriman wajib diisi.';
    }

    // Proses upload resep jika ada obat wajib resep atau pelanggan melampirkan file
    $nama_file_resep = '';
    $ada_upload = isset($_FILES['file_resep']) && $_FILES['file_resep']['error'] === UPLOAD_ERR_OK;

    if ($error_msg === '' && $butuh_resep && !$ada_upload) {
        $error_msg = 'Pesanan Anda mengandung obat Wajib Resep. Silakan unggah foto atau PDF resep dokter terlebih dahulu.';
    }

    if ($error_msg === '' && $ada_upload) {
        $ext = strtolower(pathinfo($_FILES['file_resep']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
        if (!in_array($ext, $allowed)) {
            $error_msg = 'Format file resep harus JPG, JPEG, PNG, atau PDF.';
        } else {
            $upload_dir = __DIR__ . '/../uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $nama_file_resep = 'resep_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (!move_uploaded_file($_FILES['file_resep']['tmp_name'], $upload_dir . $nama_file_resep)) {
                $error_msg = 'Gagal mengunggah file resep ke folder uploads.';
            }
        }
    }

    if ($error_msg === '') {
        mysqli_begin_transaction($conn);
        try {
            // 1. Deteksi struktur kolom tabel orders
            $order_cols = [];
            $col_res = mysqli_query($conn, "SHOW COLUMNS FROM orders");
            while ($c = mysqli_fetch_assoc($col_res)) {
                $order_cols[$c['Field']] = $c;
            }

            $alamat_lengkap = $alamat_pengiriman;
            if ($nama_penerima !== '' || $no_hp !== '') {
                $alamat_lengkap = trim("$nama_penerima ($no_hp) - $alamat_pengiriman");
            }

            $kode_pesanan = 'ORD-' . date('YmdHis') . rand(10, 99);
            $sekarang     = date('Y-m-d H:i:s');
            $data_order   = [];

            foreach (['id_user', 'id_pelanggan', 'user_id'] as $col) {
                if (isset($order_cols[$col])) {
                    $data_order[$col] = $id_user;
                    break;
                }
            }
            foreach (['kode_pesanan', 'no_pesanan', 'nomor_pesanan', 'kode_order'] as $col) {
                if (isset($order_cols[$col])) {
                    $data_order[$col] = "'" . mysqli_real_escape_string($conn, $kode_pesanan) . "'";
                    break;
                }
            }
            foreach (['tanggal_pesan', 'tanggal_pesanan', 'tgl_pesan', 'order_date'] as $col) {
                if (isset($order_cols[$col])) {
                    $data_order[$col] = "'$sekarang'";
                    break;
                }
            }
            foreach (['total_harga', 'total_bayar', 'total_amount', 'total'] as $col) {
                if (isset($order_cols[$col])) {
                    $data_order[$col] = $grand_total;
                    break;
                }
            }
            foreach (['alamat_pengiriman', 'alamat'] as $col) {
                if (isset($order_cols[$col])) {
                    $data_order[$col] = "'" . mysqli_real_escape_string($conn, $alamat_lengkap) . "'";
                    break;
                }
            }
            foreach (['metode_pembayaran', 'metode_bayar'] as $col) {
                if (isset($order_cols[$col])) {
                    $data_order[$col] = "'" . mysqli_real_escape_string($conn, $metode_pembayaran) . "'";
                    break;
                }
            }
            foreach (['catatan', 'keterangan'] as $col) {
                if (isset($order_cols[$col])) {
                    $data_order[$col] = "'" . mysqli_real_escape_string($conn, $catatan) . "'";
                    break;
                }
            }
            foreach (['file_resep', 'foto_resep', 'gambar_resep'] as $col) {
                if (isset($order_cols[$col]) && $nama_file_resep !== '') {
                    $data_order[$col] = "'" . mysqli_real_escape_string($conn, $nama_file_resep) . "'";
                    break;
                }
            }
            foreach (['status_pesanan', 'status'] as $col) {
                if (isset($order_cols[$col])) {
                    $kandidat = $butuh_resep
                        ? ['menunggu_verifikasi', 'menunggu verifikasi', 'menunggu konfirmasi', 'pending', 'menunggu', 'diproses']
                        : ['pending', 'menunggu konfirmasi', 'menunggu_pembayaran', 'diproses', 'menunggu'];
                    $status_val = pilihStatusValid($order_cols[$col]['Type'], $kandidat, $butuh_resep ? 'Menunggu Verifikasi' : 'Menunggu Konfirmasi');
                    $data_order[$col] = "'" . mysqli_real_escape_string($conn, $status_val) . "'";
                    break;
                }
            }

            $sql_order = "INSERT INTO orders (`" . implode('`,`', array_keys($data_order)) . "`) VALUES (" . implode(',', array_values($data_order)) . ")";
            if (!mysqli_query($conn, $sql_order)) {
                throw new Exception("Gagal menyimpan pesanan: " . mysqli_error($conn));
            }
            $id_order = mysqli_insert_id($conn);

            // 2. Simpan item ke tabel order_items / order_details
            $detail_table = '';
            foreach (['order_items', 'order_details', 'detail_pesanan', 'order_detail'] as $tbl) {
                $chk = mysqli_query($conn, "SHOW TABLES LIKE '$tbl'");
                if ($chk && mysqli_num_rows($chk) > 0) {
                    $detail_table = $tbl;
                    break;
                }
            }

            if ($detail_table !== '') {
                $det_cols = [];
                $d_res = mysqli_query($conn, "SHOW COLUMNS FROM `$detail_table`");
                while ($c = mysqli_fetch_assoc($d_res)) {
                    $det_cols[$c['Field']] = $c;
                }

                foreach ($items as $item) {
                    $row_det = [];
                    foreach (['id_order', 'id_pesanan', 'order_id'] as $col) {
                        if (isset($det_cols[$col])) { $row_det[$col] = $id_order; break; }
                    }
                    foreach (['id_obat', 'medicine_id'] as $col) {
                        if (isset($det_cols[$col])) { $row_det[$col] = (int)$item['id_obat']; break; }
                    }
                    foreach (['jumlah', 'qty', 'kuantitas'] as $col) {
                        if (isset($det_cols[$col])) { $row_det[$col] = (int)$item['qty']; break; }
                    }
                    foreach (['harga_satuan', 'harga', 'price'] as $col) {
                        if (isset($det_cols[$col])) { $row_det[$col] = (float)$item['harga']; break; }
                    }
                    foreach (['subtotal', 'sub_total', 'total_harga'] as $col) {
                        if (isset($det_cols[$col])) { $row_det[$col] = (float)$item['subtotal']; break; }
                    }

                    $sql_det = "INSERT INTO `$detail_table` (`" . implode('`,`', array_keys($row_det)) . "`) VALUES (" . implode(',', array_values($row_det)) . ")";
                    if (!mysqli_query($conn, $sql_det)) {
                        throw new Exception("Gagal menyimpan detail item: " . mysqli_error($conn));
                    }
                }
            }

            // 3. Simpan data resep ke tabel prescriptions jika ada
            if ($nama_file_resep !== '') {
                $chk_rx = mysqli_query($conn, "SHOW TABLES LIKE 'prescriptions'");
                if ($chk_rx && mysqli_num_rows($chk_rx) > 0) {
                    $rx_cols = [];
                    $r_res = mysqli_query($conn, "SHOW COLUMNS FROM prescriptions");
                    while ($c = mysqli_fetch_assoc($r_res)) {
                        $rx_cols[$c['Field']] = $c;
                    }

                    $row_rx = [];
                    foreach (['id_order', 'id_pesanan', 'order_id'] as $col) {
                        if (isset($rx_cols[$col])) { $row_rx[$col] = $id_order; break; }
                    }
                    foreach (['id_user', 'id_pelanggan', 'user_id'] as $col) {
                        if (isset($rx_cols[$col])) { $row_rx[$col] = $id_user; break; }
                    }
                    foreach (['file_resep', 'foto_resep', 'gambar_resep', 'file_path', 'nama_file'] as $col) {
                        if (isset($rx_cols[$col])) {
                            $row_rx[$col] = "'" . mysqli_real_escape_string($conn, $nama_file_resep) . "'";
                            break;
                        }
                    }
                    foreach (['status_verifikasi', 'status'] as $col) {
                        if (isset($rx_cols[$col])) {
                            $rx_status = pilihStatusValid($rx_cols[$col]['Type'], ['menunggu', 'pending', 'menunggu_verifikasi', 'menunggu verifikasi'], 'Menunggu');
                            $row_rx[$col] = "'" . mysqli_real_escape_string($conn, $rx_status) . "'";
                            break;
                        }
                    }
                    foreach (['catatan', 'catatan_pelanggan'] as $col) {
                        if (isset($rx_cols[$col])) {
                            $row_rx[$col] = "'" . mysqli_real_escape_string($conn, $catatan) . "'";
                            break;
                        }
                    }

                    if (!empty($row_rx)) {
                        $sql_rx = "INSERT INTO prescriptions (`" . implode('`,`', array_keys($row_rx)) . "`) VALUES (" . implode(',', array_values($row_rx)) . ")";
                        mysqli_query($conn, $sql_rx);
                    }
                }
            }

            // 4. Kurangi stok di medicine_batches secara otomatis (FEFO)
            $chk_batch = mysqli_query($conn, "SHOW TABLES LIKE 'medicine_batches'");
            if ($chk_batch && mysqli_num_rows($chk_batch) > 0) {
                $b_cols = [];
                $b_pk = '';
                $b_res = mysqli_query($conn, "SHOW COLUMNS FROM medicine_batches");
                while ($c = mysqli_fetch_assoc($b_res)) {
                    $b_cols[$c['Field']] = true;
                    if ($b_pk === '' || $c['Key'] === 'PRI') $b_pk = $c['Field'];
                }
                $exp_col = isset($b_cols['tanggal_kadaluarsa']) ? 'tanggal_kadaluarsa' : (isset($b_cols['expired_date']) ? 'expired_date' : $b_pk);

                if (isset($b_cols['jumlah_stok'])) {
                    foreach ($items as $item) {
                        $sisa = (int)$item['qty'];
                        $id_ob = (int)$item['id_obat'];
                        $batches = mysqli_query($conn, "SELECT `$b_pk`, jumlah_stok FROM medicine_batches WHERE id_obat = $id_ob AND jumlah_stok > 0 ORDER BY `$exp_col` ASC");
                        if ($batches) {
                            while ($b = mysqli_fetch_assoc($batches)) {
                                if ($sisa <= 0) break;
                                $potong = min($sisa, (int)$b['jumlah_stok']);
                                $bid = (int)$b[$b_pk];
                                mysqli_query($conn, "UPDATE medicine_batches SET jumlah_stok = jumlah_stok - $potong WHERE `$b_pk` = $bid");
                                $sisa -= $potong;
                            }
                        }
                    }
                }
            }

            mysqli_commit($conn);
            unset($_SESSION['keranjang']);

            header("Location: pesanan.php?sukses=" . $id_order);
            exit;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $error_msg = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Pesanan - E-Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-dark bg-success px-4 sticky-top">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <i class="bi bi-capsule-pill"></i> E-Pharmacy
        </a>
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <a href="index.php" class="btn btn-outline-light btn-sm">Katalog</a>
            <a href="keranjang.php" class="btn btn-outline-light btn-sm">Keranjang</a>
            <a href="pesanan.php" class="btn btn-outline-light btn-sm">Pesanan Saya</a>
            <a href="../index.html" class="btn btn-light text-success btn-sm">Beranda</a>
        </div>
    </nav>

    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold text-success mb-0"><i class="bi bi-bag-check me-2"></i>Checkout Pesanan</h4>
            <a href="keranjang.php" class="btn btn-outline-secondary btn-sm">&larr; Kembali ke Keranjang</a>
        </div>

        <?php if ($error_msg !== ''): ?>
            <div class="alert alert-danger d-flex align-items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span><?php echo htmlspecialchars($error_msg); ?></span>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Form Pengiriman & Resep -->
            <div class="col-lg-7">
                <div class="card border-0 p-4">
                    <h5 class="fw-bold mb-3">Data Pengiriman &amp; Pembayaran</h5>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nama Penerima</label>
                                <input type="text" name="nama_penerima" class="form-control" placeholder="Nama lengkap penerima" value="<?php echo htmlspecialchars($_POST['nama_penerima'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">No. WhatsApp / HP</label>
                                <input type="tel" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" value="<?php echo htmlspecialchars($_POST['no_hp'] ?? ''); ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Alamat Pengiriman Lengkap</label>
                            <textarea name="alamat_pengiriman" class="form-control" rows="3" placeholder="Jalan, nomor rumah, kelurahan, kecamatan, patokan..." required><?php echo htmlspecialchars($_POST['alamat_pengiriman'] ?? ''); ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Metode Pembayaran</label>
                            <select name="metode_pembayaran" class="form-select">
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="E-Wallet / QRIS">E-Wallet / QRIS</option>
                                <option value="COD">COD (Bayar di Tempat)</option>
                            </select>
                        </div>

                        <?php if ($butuh_resep): ?>
                        <div class="alert alert-warning py-2 small">
                            <i class="bi bi-file-earmark-medical-fill me-1"></i>
                            <strong>Wajib Resep:</strong> Pesanan ini berisi obat keras. Unggah foto/PDF resep dokter agar bisa diverifikasi Apoteker.
                        </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">
                                Unggah Resep Dokter <?php echo $butuh_resep ? '<span class="text-danger">*</span>' : '(Opsional)'; ?>
                            </label>
                            <input type="file" name="file_resep" class="form-control" accept=".jpg,.jpeg,.png,.pdf" <?php echo $butuh_resep ? 'required' : ''; ?>>
                            <div class="form-text">Format diterima: JPG, PNG, atau PDF.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Catatan Tambahan (Opsional)</label>
                            <input type="text" name="catatan" class="form-control" placeholder="Contoh: Titip di pos satpam" value="<?php echo htmlspecialchars($_POST['catatan'] ?? ''); ?>">
                        </div>

                        <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i> Buat Pesanan Sekarang
                        </button>
                    </form>
                </div>
            </div>

            <!-- Ringkasan Pesanan -->
            <div class="col-lg-5">
                <div class="card border-0 p-4">
                    <h5 class="fw-bold mb-3">Ringkasan Belanja</h5>
                    <ul class="list-group list-group-flush mb-3">
                        <?php foreach ($items as $item): ?>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-semibold">
                                    <?php echo htmlspecialchars($item['nama_obat']); ?>
                                    <?php if (!empty($item['perlu_resep'])): ?>
                                        <span class="badge bg-danger ms-1">Resep</span>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <?php echo $item['qty']; ?> &times; Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?>
                                </small>
                            </div>
                            <span class="fw-semibold">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <span class="fw-bold">Total Pembayaran</span>
                        <span class="fw-bold text-success fs-4">Rp <?php echo number_format($grand_total, 0, ',', '.'); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>