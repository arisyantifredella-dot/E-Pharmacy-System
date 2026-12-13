<?php
require_once 'guest_session.php';
require_once '../config/database.php';

// Konfirmasi pesanan: bersihkan riwayat di browser ini lalu arahkan keluar ke halaman Katalog
if (isset($_GET['konfirmasi']) || isset($_GET['reset_sesi'])) {
    unset($_SESSION['riwayat_pesanan_saya']);
    setcookie('epharmacy_orders', '', time() - 3600, '/');
    header("Location: index.php");
    exit;
}

// Deteksi struktur kolom tabel orders
$order_cols = [];
$pk_order   = 'id_order';
$res_cols   = mysqli_query($conn, "SHOW COLUMNS FROM orders");
if ($res_cols) {
    while ($c = mysqli_fetch_assoc($res_cols)) {
        $order_cols[$c['Field']] = true;
        if ($c['Key'] === 'PRI') {
            $pk_order = $c['Field'];
        }
    }
}

$col_kode   = isset($order_cols['kode_pesanan']) ? 'kode_pesanan' : (isset($order_cols['no_pesanan']) ? 'no_pesanan' : '');
$col_tgl    = isset($order_cols['tanggal_pesan']) ? 'tanggal_pesan' : (isset($order_cols['tanggal_pesanan']) ? 'tanggal_pesanan' : (isset($order_cols['created_at']) ? 'created_at' : ''));
$col_total  = isset($order_cols['total_harga']) ? 'total_harga' : (isset($order_cols['total_bayar']) ? 'total_bayar' : 'total');
$col_alamat = isset($order_cols['alamat_pengiriman']) ? 'alamat_pengiriman' : (isset($order_cols['alamat']) ? 'alamat' : '');
$col_metode = isset($order_cols['metode_pembayaran']) ? 'metode_pembayaran' : (isset($order_cols['metode_bayar']) ? 'metode_bayar' : '');
$col_status = isset($order_cols['status_pesanan']) ? 'status_pesanan' : (isset($order_cols['status']) ? 'status' : '');

// Deteksi tabel detail pesanan
$detail_table = '';
$det_cols     = [];
foreach (['order_details', 'order_items', 'detail_pesanan', 'order_detail'] as $tbl) {
    $chk = mysqli_query($conn, "SHOW TABLES LIKE '$tbl'");
    if ($chk && mysqli_num_rows($chk) > 0) {
        $detail_table = $tbl;
        $d_res = mysqli_query($conn, "SHOW COLUMNS FROM `$tbl`");
        while ($dc = mysqli_fetch_assoc($d_res)) {
            $det_cols[$dc['Field']] = true;
        }
        break;
    }
}
$det_fk_order = isset($det_cols['id_order']) ? 'id_order' : (isset($det_cols['id_pesanan']) ? 'id_pesanan' : 'order_id');
$det_fk_obat  = isset($det_cols['id_obat']) ? 'id_obat' : 'medicine_id';
$det_col_qty  = isset($det_cols['jumlah']) ? 'jumlah' : (isset($det_cols['qty']) ? 'qty' : 'kuantitas');
$det_col_sub  = isset($det_cols['subtotal']) ? 'subtotal' : (isset($det_cols['sub_total']) ? 'sub_total' : '');
$det_col_hrg  = isset($det_cols['harga_satuan']) ? 'harga_satuan' : (isset($det_cols['harga']) ? 'harga' : 'price');

// Kumpulkan ID pesanan milik browser ini saja (Cookie + Session)
$my_order_ids = [];
if (!empty($_COOKIE['epharmacy_orders'])) {
    $my_order_ids = array_merge($my_order_ids, array_map('intval', explode(',', $_COOKIE['epharmacy_orders'])));
}
if (!empty($_SESSION['riwayat_pesanan_saya'])) {
    $my_order_ids = array_merge($my_order_ids, array_map('intval', $_SESSION['riwayat_pesanan_saya']));
}
$my_order_ids = array_values(array_unique(array_filter($my_order_ids)));

// Mode Lacak Pesanan (menggunakan Kode Pesanan atau No. HP lengkap)
$lacak       = trim($_GET['lacak'] ?? '');
$lacak_error = '';
$is_tracking = ($lacak !== '');
$orders      = [];

if ($is_tracking) {
    $where_parts = [];
    $digits_only = preg_replace('/[^0-9]/', '', $lacak);

    if (preg_match('/^ORD-0*(\d+)$/i', $lacak, $m)) {
        $id_cari = (int)$m[1];
        $where_parts[] = "`$pk_order` = $id_cari";
    }
    if ($col_kode !== '' && strlen($lacak) >= 4) {
        $esc_kode = mysqli_real_escape_string($conn, $lacak);
        $where_parts[] = "`$col_kode` = '$esc_kode'";
    }
    if ($col_alamat !== '' && strlen($digits_only) >= 9) {
        $esc_hp = mysqli_real_escape_string($conn, $digits_only);
        $where_parts[] = "`$col_alamat` LIKE '%$esc_hp%'";
    }

    if (empty($where_parts)) {
        $lacak_error = 'Masukkan Kode Pesanan yang valid (contoh: ORD-0006) atau Nomor HP lengkap (minimal 9 digit).';
    } else {
        $sql_orders = "SELECT * FROM orders WHERE " . implode(' OR ', $where_parts) . " ORDER BY `$pk_order` DESC";
        $res_orders = mysqli_query($conn, $sql_orders);
        if ($res_orders) {
            while ($row = mysqli_fetch_assoc($res_orders)) {
                $orders[] = $row;
            }
        }
    }
} elseif (!empty($my_order_ids)) {
    $in_clause  = implode(',', $my_order_ids);
    $sql_orders = "SELECT * FROM orders WHERE `$pk_order` IN ($in_clause) ORDER BY `$pk_order` DESC";
    $res_orders = mysqli_query($conn, $sql_orders);
    if ($res_orders) {
        while ($row = mysqli_fetch_assoc($res_orders)) {
            $orders[] = $row;
        }
    }
}

function badgeStatus($status) {
    $s = strtolower(trim((string)$status));
    if (strpos($s, 'selesai') !== false) return 'bg-success';
    if (strpos($s, 'kirim') !== false)   return 'bg-info text-dark';
    if (strpos($s, 'proses') !== false)  return 'bg-primary';
    if (strpos($s, 'batal') !== false || strpos($s, 'tolak') !== false) return 'bg-danger';
    return 'bg-warning text-dark';
}

$sukses_id = isset($_GET['sukses']) ? (int)$_GET['sukses'] : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - E-Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success px-4 sticky-top shadow-sm">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <i class="bi bi-capsule-pill"></i> E-Pharmacy
        </a>
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <a href="index.php" class="btn btn-outline-light btn-sm">Katalog</a>
            <a href="keranjang.php" class="btn btn-outline-light btn-sm">Keranjang</a>
            <a href="pesanan.php" class="btn btn-light text-success fw-semibold btn-sm">Pesanan Saya</a>
            <a href="../index.html" class="btn btn-outline-light btn-sm">Beranda</a>
        </div>
    </nav>

    <div class="container py-4" style="max-width: 920px;">
        <div class="card border-0 shadow-sm p-4 mb-4">
            <div class="mb-3">
                <h4 class="fw-bold text-success mb-1"><i class="bi bi-receipt-cutoff me-2"></i>Pesanan Saya</h4>
                <p class="text-muted small mb-0">
                    Demi privasi, pesanan yang sudah dikonfirmasi tidak disimpan di halaman ini. Gunakan kolom di bawah untuk melacak pesanan Anda kapan saja.
                </p>
            </div>

            <form method="GET" class="row g-2">
                <div class="col-md-9">
                    <div class="input-group">
                        <span class="input-group-text bg-white text-success"><i class="bi bi-search"></i></span>
                        <input type="text"
                               name="lacak"
                               class="form-control"
                               placeholder="Lacak dengan Kode Pesanan (contoh: ORD-0006) atau No. HP..."
                               value="<?php echo htmlspecialchars($lacak); ?>">
                    </div>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-success flex-grow-1 fw-semibold">Lacak</button>
                    <?php if ($is_tracking): ?>
                        <a href="pesanan.php" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($lacak_error !== ''): ?>
                <div class="alert alert-warning py-2 small mt-3 mb-0">
                    <i class="bi bi-exclamation-circle me-1"></i><?php echo htmlspecialchars($lacak_error); ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($sukses_id > 0): ?>
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div>
                    <strong>Pesanan berhasil dibuat!</strong> Catat Kode Pesanan
                    <strong>ORD-<?php echo str_pad($sukses_id, 4, '0', STR_PAD_LEFT); ?></strong>,
                    lalu klik <strong>Konfirmasi Pesanan</strong> di bawah untuk menyelesaikan sesi.
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (empty($orders)): ?>
            <div class="card border-0 shadow-sm p-5 text-center">
                <i class="bi bi-bag-check text-muted" style="font-size: 3rem;"></i>
                <h5 class="fw-bold mt-3">
                    <?php echo $is_tracking ? 'Pesanan Tidak Ditemukan' : 'Halaman Pesanan Bersih'; ?>
                </h5>
                <p class="text-muted small mb-4">
                    <?php if ($is_tracking): ?>
                        Pastikan Kode Pesanan (misalnya <strong>ORD-0006</strong>) atau Nomor HP yang Anda masukkan sudah sesuai dengan data saat checkout.
                    <?php else: ?>
                        Masukkan <strong>Kode Pesanan</strong> atau <strong>No. HP</strong> pada kolom pencarian di atas untuk melacak riwayat pesanan Anda, atau mulai belanja obat baru.
                    <?php endif; ?>
                </p>
                <div>
                    <a href="index.php" class="btn btn-success px-4">
                        <i class="bi bi-capsule me-1"></i> Belanja di Katalog
                    </a>
                </div>
            </div>
        <?php else: ?>
            <?php if ($is_tracking): ?>
                <div class="small text-muted mb-2">
                    Menampilkan <strong><?php echo count($orders); ?></strong> hasil pelacakan untuk "<strong><?php echo htmlspecialchars($lacak); ?></strong>":
                </div>
            <?php endif; ?>

            <?php foreach ($orders as $ord): ?>
                <?php
                    $oid         = (int)$ord[$pk_order];
                    $kode_tampil = ($col_kode !== '' && !empty($ord[$col_kode]))
                        ? $ord[$col_kode]
                        : 'ORD-' . str_pad($oid, 4, '0', STR_PAD_LEFT);
                    $tgl_raw     = ($col_tgl !== '' && !empty($ord[$col_tgl])) ? $ord[$col_tgl] : '';
                    $tgl_tampil  = $tgl_raw !== '' ? date('d M Y, H:i', strtotime($tgl_raw)) . ' WIB' : '-';
                    $status_val  = ($col_status !== '' && !empty($ord[$col_status])) ? $ord[$col_status] : 'Menunggu';
                    $total_val   = (float)($ord[$col_total] ?? 0);
                    $alamat_val  = ($col_alamat !== '' && !empty($ord[$col_alamat])) ? $ord[$col_alamat] : '-';
                    $metode_val  = ($col_metode !== '' && !empty($ord[$col_metode])) ? $ord[$col_metode] : '';

                    $det_items = [];
                    if ($detail_table !== '') {
                        $q_det = mysqli_query($conn, "SELECT d.*, m.nama_obat FROM `$detail_table` d LEFT JOIN medicines m ON d.`$det_fk_obat` = m.id_obat WHERE d.`$det_fk_order` = $oid");
                        if ($q_det) {
                            while ($di = mysqli_fetch_assoc($q_det)) {
                                $det_items[] = $di;
                            }
                        }
                    }
                ?>
                <div class="card border-0 shadow-sm p-4 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 border-bottom">
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <span class="fw-bold text-success fs-6"><?php echo htmlspecialchars($kode_tampil); ?></span>
                            <span class="text-muted small"><i class="bi bi-clock me-1"></i><?php echo htmlspecialchars($tgl_tampil); ?></span>
                        </div>
                        <span class="badge <?php echo badgeStatus($status_val); ?> px-3 py-2">
                            <?php echo htmlspecialchars($status_val); ?>
                        </span>
                    </div>

                    <div class="py-3">
                        <?php if (!empty($det_items)): ?>
                            <?php foreach ($det_items as $di): ?>
                                <?php
                                    $qty = (int)($di[$det_col_qty] ?? 1);
                                    $sub = ($det_col_sub !== '' && isset($di[$det_col_sub]))
                                        ? (float)$di[$det_col_sub]
                                        : ((float)($di[$det_col_hrg] ?? 0) * $qty);
                                ?>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span><?php echo htmlspecialchars($di['nama_obat'] ?? 'Obat'); ?> &times; <?php echo $qty; ?></span>
                                    <span class="fw-semibold">Rp <?php echo number_format($sub, 0, ',', '.'); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-muted small">Detail obat tercatat di sistem.</div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 pt-3 border-top">
                        <div class="small">
                            <div class="mb-1">
                                <span class="text-muted">Alamat:</span>
                                <strong><?php echo htmlspecialchars($alamat_val); ?></strong>
                            </div>
                            <?php if ($metode_val !== ''): ?>
                                <div>
                                    <span class="text-muted">Pembayaran:</span>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-credit-card me-1"></i><?php echo htmlspecialchars($metode_val); ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="text-end ms-auto">
                            <div class="small text-muted">Total Bayar</div>
                            <div class="fs-5 fw-bold text-success">Rp <?php echo number_format($total_val, 0, ',', '.'); ?></div>
                        </div>
                    </div>

                    <?php if (!$is_tracking): ?>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 mt-3 border-top">
                            <small class="text-muted">
                                <i class="bi bi-info-circle me-1"></i>Catat kode <strong><?php echo htmlspecialchars($kode_tampil); ?></strong> atau No. HP sebelum keluar agar bisa melacak pesanan nanti.
                            </small>
                            <a href="pesanan.php?konfirmasi=1"
                               class="btn btn-success fw-semibold px-4"
                               onclick="return confirm('Konfirmasi pesanan <?php echo htmlspecialchars(addslashes($kode_tampil)); ?>?\n\nPastikan Anda sudah mencatat Kode Pesanan atau No. HP untuk melacak status pesanan nanti.')">
                                <i class="bi bi-check2-circle me-1"></i> Konfirmasi Pesanan
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>