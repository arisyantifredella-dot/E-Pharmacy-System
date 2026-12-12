<?php
require_once 'guest_session.php';
require_once '../config/database.php';

$id_user = (int)($_SESSION['id_user'] ?? 1);
$sukses_id = (int)($_GET['sukses'] ?? 0);

// Deteksi kolom tabel orders secara otomatis
$order_cols = [];
$pk_col = 'id_order';
$col_res = mysqli_query($conn, "SHOW COLUMNS FROM orders");
if ($col_res) {
    $first = '';
    while ($c = mysqli_fetch_assoc($col_res)) {
        $order_cols[$c['Field']] = true;
        if ($first === '') $first = $c['Field'];
        if ($c['Key'] === 'PRI') $pk_col = $c['Field'];
    }
    if (!isset($order_cols[$pk_col])) $pk_col = $first;
}

$user_col = isset($order_cols['id_user']) ? 'id_user' : (isset($order_cols['id_pelanggan']) ? 'id_pelanggan' : 'user_id');
$tgl_col  = isset($order_cols['tanggal_pesan']) ? 'tanggal_pesan' : (isset($order_cols['tanggal_pesanan']) ? 'tanggal_pesanan' : (isset($order_cols['created_at']) ? 'created_at' : ''));
$tot_col  = isset($order_cols['total_harga']) ? 'total_harga' : (isset($order_cols['total_bayar']) ? 'total_bayar' : 'total');
$stat_col = isset($order_cols['status_pesanan']) ? 'status_pesanan' : 'status';
$kode_col = isset($order_cols['kode_pesanan']) ? 'kode_pesanan' : (isset($order_cols['no_pesanan']) ? 'no_pesanan' : '');
$alm_col  = isset($order_cols['alamat_pengiriman']) ? 'alamat_pengiriman' : (isset($order_cols['alamat']) ? 'alamat' : '');
$mtd_col  = isset($order_cols['metode_pembayaran']) ? 'metode_pembayaran' : '';

// Ambil daftar pesanan milik pelanggan ini
$orders = [];
$res_ord = mysqli_query($conn, "SELECT * FROM orders WHERE `$user_col` = $id_user ORDER BY `$pk_col` DESC");
if ($res_ord) {
    while ($o = mysqli_fetch_assoc($res_ord)) {
        $orders[] = $o;
    }
}

// Deteksi tabel detail item pesanan
$detail_table = '';
foreach (['order_items', 'order_details', 'detail_pesanan', 'order_detail'] as $tbl) {
    $chk = mysqli_query($conn, "SHOW TABLES LIKE '$tbl'");
    if ($chk && mysqli_num_rows($chk) > 0) {
        $detail_table = $tbl;
        break;
    }
}

$items_by_order = [];
if ($detail_table !== '' && !empty($orders)) {
    $d_cols = [];
    $d_res = mysqli_query($conn, "SHOW COLUMNS FROM `$detail_table`");
    while ($c = mysqli_fetch_assoc($d_res)) {
        $d_cols[$c['Field']] = true;
    }
    $fk_ord = isset($d_cols['id_order']) ? 'id_order' : (isset($d_cols['id_pesanan']) ? 'id_pesanan' : 'order_id');
    $qty_col = isset($d_cols['jumlah']) ? 'jumlah' : 'qty';
    $hrg_col = isset($d_cols['harga_satuan']) ? 'harga_satuan' : 'harga';

    $order_ids = implode(',', array_map(fn($o) => (int)$o[$pk_col], $orders));
    $sql_it = "SELECT d.*, m.nama_obat 
               FROM `$detail_table` d 
               LEFT JOIN medicines m ON d.id_obat = m.id_obat 
               WHERE d.`$fk_ord` IN ($order_ids)";
    $res_it = mysqli_query($conn, $sql_it);
    if ($res_it) {
        while ($it = mysqli_fetch_assoc($res_it)) {
            $oid = (int)$it[$fk_ord];
            $items_by_order[$oid][] = [
                'nama_obat' => $it['nama_obat'] ?? 'Obat #' . $it['id_obat'],
                'qty'       => (int)($it[$qty_col] ?? 1),
                'harga'     => (float)($it[$hrg_col] ?? 0)
            ];
        }
    }
}

function warnaBadgeStatus($status) {
    $s = strtolower($status);
    if (str_contains($s, 'selesai') || str_contains($s, 'diterima') || str_contains($s, 'disetujui')) return 'bg-success';
    if (str_contains($s, 'kirim')) return 'bg-primary';
    if (str_contains($s, 'proses')) return 'bg-info text-dark';
    if (str_contains($s, 'batal') || str_contains($s, 'tolak')) return 'bg-danger';
    return 'bg-warning text-dark';
}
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
<body>
    <nav class="navbar navbar-dark bg-success px-4 sticky-top">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <i class="bi bi-capsule-pill"></i> E-Pharmacy
        </a>
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <a href="index.php" class="btn btn-outline-light btn-sm">Katalog</a>
            <a href="keranjang.php" class="btn btn-outline-light btn-sm">Keranjang</a>
            <a href="pesanan.php" class="btn btn-light btn-sm fw-semibold text-success">Pesanan Saya</a>
            <a href="../index.html" class="btn btn-outline-light btn-sm">Beranda</a>
        </div>
    </nav>

    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold text-success mb-0"><i class="bi bi-receipt-cutoff me-2"></i>Riwayat Pesanan Saya</h4>
            <a href="index.php" class="btn btn-success btn-sm"><i class="bi bi-plus-circle me-1"></i> Belanja Lagi</a>
        </div>

        <?php if ($sukses_id > 0): ?>
            <div class="alert alert-success d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div>
                    <strong>Pesanan #<?php echo $sukses_id; ?> berhasil dibuat!</strong> Status pesanan Anda dapat dipantau langsung di halaman ini.
                </div>
            </div>
        <?php endif; ?>

        <?php if (empty($orders)): ?>
            <div class="card border-0 p-5 text-center">
                <i class="bi bi-bag-x fs-1 text-muted mb-2"></i>
                <h6 class="fw-bold">Belum Ada Pesanan</h6>
                <p class="text-muted small mb-3">Anda belum membuat pesanan obat apa pun.</p>
                <div>
                    <a href="index.php" class="btn btn-success btn-sm">Mulai Belanja di Katalog</a>
                </div>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($orders as $ord): ?>
                    <?php
                        $oid     = (int)$ord[$pk_col];
                        $kode    = ($kode_col !== '' && !empty($ord[$kode_col])) ? $ord[$kode_col] : 'ORD-' . str_pad($oid, 4, '0', STR_PAD_LEFT);
                        $status  = $ord[$stat_col] ?? 'Menunggu Konfirmasi';
                        $total   = (float)($ord[$tot_col] ?? 0);
                        $tanggal = ($tgl_col !== '' && !empty($ord[$tgl_col])) ? date('d M Y, H:i', strtotime($ord[$tgl_col])) : '-';
                        $alamat  = ($alm_col !== '' && !empty($ord[$alm_col])) ? $ord[$alm_col] : '-';
                        $metode  = ($mtd_col !== '' && !empty($ord[$mtd_col])) ? $ord[$mtd_col] : '-';
                        $det_items = $items_by_order[$oid] ?? [];
                    ?>
                    <div class="card border-0 p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-3 mb-3 gap-2">
                            <div>
                                <span class="fw-bold text-success fs-6"><?php echo htmlspecialchars($kode); ?></span>
                                <span class="text-muted small ms-2"><i class="bi bi-clock me-1"></i><?php echo htmlspecialchars($tanggal); ?></span>
                            </div>
                            <span class="badge <?php echo warnaBadgeStatus($status); ?> px-3 py-2">
                                <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $status))); ?>
                            </span>
                        </div>

                        <?php if (!empty($det_items)): ?>
                            <ul class="list-unstyled mb-3">
                                <?php foreach ($det_items as $di): ?>
                                    <li class="d-flex justify-content-between small py-1 border-bottom border-light">
                                        <span><?php echo htmlspecialchars($di['nama_obat']); ?> <span class="text-muted">&times; <?php echo $di['qty']; ?></span></span>
                                        <span class="fw-semibold">Rp <?php echo number_format($di['harga'] * $di['qty'], 0, ',', '.'); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <div class="row align-items-center g-2">
                            <div class="col-md-8 small text-muted">
                                <div><strong>Alamat:</strong> <?php echo htmlspecialchars($alamat); ?></div>
                                <?php if ($metode !== '-'): ?>
                                    <div><strong>Pembayaran:</strong> <?php echo htmlspecialchars($metode); ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <small class="text-muted d-block">Total Bayar</small>
                                <span class="fw-bold text-success fs-5">Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>