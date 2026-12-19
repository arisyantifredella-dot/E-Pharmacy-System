<?php
require_once 'guest_session.php';
require_once '../config/database.php';

// Cek apakah sedang membuka halaman struk setelah checkout berhasil
$struk_data = null;
if (isset($_GET['struk']) && !empty($_SESSION['struk_terakhir'])) {
    $req_id = (int)$_GET['struk'];
    if ($req_id === (int)($_SESSION['struk_terakhir']['id_order'] ?? 0)) {
        $struk_data = $_SESSION['struk_terakhir'];
    }
}

// Jika tidak sedang melihat struk dan keranjang kosong, arahkan ke keranjang
if ($struk_data === null && empty($_SESSION['keranjang'])) {
    header("Location: keranjang.php");
    exit;
}

// Helper agar nilai status/metode selalu cocok meski kolom DB bertipe ENUM
function pilihNilaiValid($type_str, $kandidat, $fallback) {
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

// Daftar 10 Bank Indonesia dengan logo asli (lokal + fallback online)
$daftar_bank = [
    [
        'kode'     => 'BCA',
        'nama'     => 'Bank BCA',
        'norek'    => '8210-4455-8899',
        'an'       => 'PT Apotek E-Pharmacy Official',
        'logo'     => '../assets/img/payment/bca.svg',
        'fallback' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Bank_Central_Asia.svg'
    ],
    [
        'kode'     => 'BRI',
        'nama'     => 'Bank BRI',
        'norek'    => '0058-01-002345-30-8',
        'an'       => 'PT Apotek E-Pharmacy Official',
        'logo'     => '../assets/img/payment/bri.svg',
        'fallback' => 'https://commons.wikimedia.org/wiki/Special:FilePath/BRI_2020.svg'
    ],
    [
        'kode'     => 'BNI',
        'nama'     => 'Bank BNI',
        'norek'    => '0488-7766-12',
        'an'       => 'PT Apotek E-Pharmacy Official',
        'logo'     => '../assets/img/payment/bni.svg',
        'fallback' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Bank_Negara_Indonesia_logo_(2004).svg'
    ],
    [
        'kode'     => 'Mandiri',
        'nama'     => 'Bank Mandiri',
        'norek'    => '111-00-0987654-3',
        'an'       => 'PT Apotek E-Pharmacy Official',
        'logo'     => '../assets/img/payment/mandiri.svg',
        'fallback' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Bank_Mandiri_logo_2016.svg'
    ],
    [
        'kode'     => 'BSI',
        'nama'     => 'Bank Syariah Indonesia (BSI)',
        'norek'    => '7188-5544-21',
        'an'       => 'PT Apotek E-Pharmacy Official',
        'logo'     => '../assets/img/payment/bsi.svg',
        'fallback' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Bank_Syariah_Indonesia.svg'
    ],
    [
        'kode'     => 'CIMB Niaga',
        'nama'     => 'CIMB Niaga',
        'norek'    => '8001-4433-9900',
        'an'       => 'PT Apotek E-Pharmacy Official',
        'logo'     => '../assets/img/payment/cimb.svg',
        'fallback' => 'https://commons.wikimedia.org/wiki/Special:FilePath/CIMB_Niaga_logo.svg'
    ],
    [
        'kode'     => 'BTN',
        'nama'     => 'Bank BTN',
        'norek'    => '00045-01-50-012345-6',
        'an'       => 'PT Apotek E-Pharmacy Official',
        'logo'     => '../assets/img/payment/btn.svg',
        'fallback' => 'https://commons.wikimedia.org/wiki/Special:FilePath/BTN_2024.svg'
    ],
    [
        'kode'     => 'Danamon',
        'nama'     => 'Bank Danamon',
        'norek'    => '3560-8877-4411',
        'an'       => 'PT Apotek E-Pharmacy Official',
        'logo'     => '../assets/img/payment/danamon.svg',
        'fallback' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Danamon_(2024).svg'
    ],
    [
        'kode'     => 'Permata',
        'nama'     => 'Permata Bank',
        'norek'    => '4120-9900-5566',
        'an'       => 'PT Apotek E-Pharmacy Official',
        'logo'     => '../assets/img/payment/permata.svg',
        'fallback' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Permata_Bank_(2024).svg'
    ],
    [
        'kode'     => 'Bank Mega',
        'nama'     => 'Bank Mega',
        'norek'    => '01-074-00-11-22334-5',
        'an'       => 'PT Apotek E-Pharmacy Official',
        'logo'     => '../assets/img/payment/mega.svg',
        'fallback' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Bank_Mega_2013.svg'
    ]
];

$items = [];
$grand_total = 0;
$butuh_resep = false;
$error_msg = '';
$selected_metode = $_POST['metode_pembayaran'] ?? 'Transfer Bank';
$selected_bank   = $_POST['bank_tujuan'] ?? 'BCA';
$qris_img_url    = '';

// Proses keranjang & submit checkout hanya berjalan jika bukan halaman struk
if ($struk_data === null) {
    $ids = implode(',', array_map('intval', array_keys($_SESSION['keranjang'])));
    $query = mysqli_query($conn, "SELECT * FROM medicines WHERE id_obat IN ($ids)");
    if ($query) {
        while ($row = mysqli_fetch_assoc($query)) {
            $id_obat = (int)$row['id_obat'];
            $qty     = (int)($_SESSION['keranjang'][$id_obat] ?? 0);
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

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id_user           = (int)($_SESSION['id_user'] ?? 1);
        $nama_penerima     = trim($_POST['nama_penerima'] ?? 'Pelanggan');
        $no_hp             = trim($_POST['no_hp'] ?? '');
        $alamat_pengiriman = trim($_POST['alamat_pengiriman'] ?? '');
        $metode_pembayaran = trim($_POST['metode_pembayaran'] ?? 'Transfer Bank');
        $bank_tujuan       = trim($_POST['bank_tujuan'] ?? '');
        $catatan           = trim($_POST['catatan'] ?? '');

        if ($alamat_pengiriman === '') {
            $error_msg = 'Alamat pengiriman wajib diisi.';
        } elseif ($metode_pembayaran === 'Transfer Bank' && $bank_tujuan === '') {
            $error_msg = 'Silakan pilih salah satu bank tujuan transfer.';
        }

        // Gabungkan nama bank ke metode pembayaran agar tersimpan jelas di riwayat
        $metode_label = $metode_pembayaran;
        $bank_info = null;
        if ($metode_pembayaran === 'Transfer Bank' && $bank_tujuan !== '') {
            $metode_label = "Transfer Bank - $bank_tujuan";
            foreach ($daftar_bank as $b) {
                if ($b['kode'] === $bank_tujuan) {
                    $bank_info = [
                        'nama'  => $b['nama'],
                        'norek' => $b['norek'],
                        'an'    => $b['an']
                    ];
                    break;
                }
            }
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
                        $metode_simpan = pilihNilaiValid(
                            $order_cols[$col]['Type'],
                            [$metode_label, $metode_pembayaran, 'Transfer Bank', 'Transfer', 'QRIS', 'E-Wallet', 'COD'],
                            $metode_label
                        );
                        $data_order[$col] = "'" . mysqli_real_escape_string($conn, $metode_simpan) . "'";
                        break;
                    }
                }
                foreach (['catatan', 'keterangan'] as $col) {
                    if (isset($order_cols[$col])) {
                        $catatan_final = $catatan;
                        if ($metode_pembayaran === 'Transfer Bank' && $bank_tujuan !== '') {
                            $info_bank = "[Bank: $bank_tujuan]";
                            $catatan_final = $catatan_final !== '' ? "$info_bank $catatan_final" : $info_bank;
                        }
                        $data_order[$col] = "'" . mysqli_real_escape_string($conn, $catatan_final) . "'";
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
                            ? ['menunggu_verifikasi', 'menunggu verifikasi', 'menunggu verifikasi resep', 'menunggu konfirmasi', 'pending', 'menunggu', 'diproses']
                            : ['menunggu_pembayaran', 'menunggu pembayaran', 'pending', 'menunggu konfirmasi', 'diproses', 'menunggu'];
                        $status_val = pilihNilaiValid($order_cols[$col]['Type'], $kandidat, $butuh_resep ? 'Menunggu Verifikasi Resep' : 'Menunggu Pembayaran');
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
                                $rx_status = pilihNilaiValid($rx_cols[$col]['Type'], ['menunggu', 'pending', 'menunggu_verifikasi', 'menunggu verifikasi'], 'Menunggu');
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

                // Simpan data struk ke session sebelum keranjang dikosongkan
                $struk_items = [];
                foreach ($items as $it) {
                    $struk_items[] = [
                        'nama_obat'   => $it['nama_obat'],
                        'qty'         => (int)$it['qty'],
                        'harga'       => (float)$it['harga'],
                        'subtotal'    => (float)$it['subtotal'],
                        'perlu_resep' => !empty($it['perlu_resep'])
                    ];
                }

                $status_tampil = $butuh_resep
                    ? 'Menunggu Verifikasi Resep'
                    : ($metode_pembayaran === 'COD' ? 'Menunggu Konfirmasi (COD)' : 'Menunggu Pembayaran');

                $_SESSION['struk_terakhir'] = [
                    'id_order'          => (int)$id_order,
                    'kode_pesanan'      => $kode_pesanan,
                    'tanggal'           => date('d/m/Y H:i') . ' WIB',
                    'nama_penerima'     => $nama_penerima,
                    'no_hp'             => $no_hp,
                    'alamat_pengiriman' => $alamat_pengiriman,
                    'metode_label'      => $metode_label,
                    'bank_info'         => $bank_info,
                    'catatan'           => $catatan,
                    'butuh_resep'       => $butuh_resep,
                    'file_resep'        => $nama_file_resep,
                    'status'            => $status_tampil,
                    'items'             => $struk_items,
                    'grand_total'       => (float)$grand_total
                ];

                unset($_SESSION['keranjang']);

                // Simpan riwayat pesanan guest di session & cookie
                $saved_ids = [];
                if (!empty($_COOKIE['epharmacy_orders'])) {
                    $saved_ids = array_map('intval', explode(',', $_COOKIE['epharmacy_orders']));
                }
                if (!empty($_SESSION['riwayat_pesanan_saya'])) {
                    $saved_ids = array_merge($saved_ids, array_map('intval', $_SESSION['riwayat_pesanan_saya']));
                }
                $saved_ids[] = (int)$id_order;
                $saved_ids = array_values(array_unique(array_filter($saved_ids)));
                $_SESSION['riwayat_pesanan_saya'] = $saved_ids;
                setcookie('epharmacy_orders', implode(',', $saved_ids), time() + (86400 * 30), '/');

                // Arahkan ke halaman struk di file checkout.php ini juga
                header("Location: checkout.php?struk=" . $id_order);
                exit;
            } catch (Throwable $e) {
                mysqli_rollback($conn);
                $error_msg = $e->getMessage();
            }
        }
    }

    $qris_payload = rawurlencode("00020101021226580014ID.EPHARMACY.QR0118936009143000849210520459125303360540" . (int)$grand_total . "5802ID5919E-PHARMACY OFFICIAL6006PADANG6304ABCD");
    $qris_img_url = "https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=10&data=" . $qris_payload;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $struk_data ? 'Struk Pembelian - E-Pharmacy' : 'Checkout Pesanan - E-Pharmacy'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .bank-option input[type="radio"] {
            display: none;
        }
        .bank-card {
            border: 1.5px solid #dee2e6;
            border-radius: 10px;
            padding: 10px 8px;
            background: #ffffff;
            cursor: pointer;
            transition: all 0.2s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            text-align: center;
        }
        .bank-card:hover {
            border-color: #198754;
            background: #f4fbf7;
            transform: translateY(-1px);
        }
        .bank-option input[type="radio"]:checked + .bank-card {
            border-color: #198754;
            background: #e9f7ef;
            box-shadow: 0 0 0 2px rgba(25, 135, 84, 0.2);
        }
        .bank-logo {
            height: 28px;
            max-width: 92px;
            object-fit: contain;
        }
        .bank-name-label {
            font-size: 0.72rem;
            font-weight: 600;
            color: #495057;
            line-height: 1.2;
        }
        .payment-box {
            border: 1px solid #d1e7dd;
            background: #f8fdf9;
            border-radius: 12px;
            padding: 16px;
        }
        .qris-frame {
            background: #ffffff;
            border: 2px solid #e9ecef;
            border-radius: 14px;
            padding: 18px;
            max-width: 300px;
            margin: 0 auto;
        }

        /* Gaya Struk Pembelian */
        .struk-wrapper {
            max-width: 580px;
            margin: 0 auto;
        }
        .struk-card {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-top: 6px solid #198754;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }
        .struk-divider {
            border-top: 1.5px dashed #ced4da;
            margin: 14px 0;
        }

        /* Aturan cetak: hanya mencetak area struk */
        @media print {
            body {
                background: #ffffff !important;
            }
            .no-print {
                display: none !important;
            }
            .container {
                max-width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .struk-wrapper {
                max-width: 100% !important;
            }
            .struk-card {
                box-shadow: none !important;
                border: 1px solid #adb5bd !important;
                border-radius: 0 !important;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark bg-success px-4 sticky-top no-print">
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
        <?php if ($struk_data !== null): ?>
            <!-- ================= TAMPILAN STRUK PEMBELIAN ================= -->
            <div class="struk-wrapper">
                <div class="alert alert-success d-flex align-items-center gap-2 mb-3 no-print">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div>
                        <strong>Pesanan berhasil dibuat!</strong> Berikut adalah struk pembelian Anda.
                    </div>
                </div>

                <div class="struk-card p-4">
                    <!-- Header Apotek -->
                    <div class="text-center mb-3">
                        <div class="text-success fs-3 mb-1"><i class="bi bi-capsule-pill"></i></div>
                        <h5 class="fw-bold mb-0 text-success">APOTEK E-PHARMACY OFFICIAL</h5>
                        <div class="small text-muted">Struk Pembelian Obat &amp; Layanan Farmasi Online</div>
                    </div>

                    <div class="struk-divider"></div>

                    <!-- Informasi Transaksi -->
                    <div class="row g-2 small mb-2">
                        <div class="col-6">
                            <div class="text-muted">No. Pesanan</div>
                            <div class="fw-bold font-monospace text-dark"><?php echo htmlspecialchars($struk_data['kode_pesanan']); ?></div>
                        </div>
                        <div class="col-6 text-end">
                            <div class="text-muted">Tanggal Transaksi</div>
                            <div class="fw-semibold text-dark"><?php echo htmlspecialchars($struk_data['tanggal']); ?></div>
                        </div>
                        <div class="col-12 mt-2 d-flex justify-content-between align-items-center">
                            <span class="text-muted">Status Pesanan</span>
                            <span class="badge bg-warning-subtle text-dark border border-warning">
                                <?php echo htmlspecialchars($struk_data['status']); ?>
                            </span>
                        </div>
                    </div>

                    <div class="struk-divider"></div>

                    <!-- Data Penerima -->
                    <div class="small mb-2">
                        <div class="fw-bold text-dark mb-1"><i class="bi bi-person-lines-fill me-1 text-success"></i>Data Penerima</div>
                        <div><strong><?php echo htmlspecialchars($struk_data['nama_penerima']); ?></strong> (<?php echo htmlspecialchars($struk_data['no_hp']); ?>)</div>
                        <div class="text-muted"><?php echo nl2br(htmlspecialchars($struk_data['alamat_pengiriman'])); ?></div>
                        <?php if ($struk_data['catatan'] !== ''): ?>
                            <div class="text-muted mt-1">Catatan: <em><?php echo htmlspecialchars($struk_data['catatan']); ?></em></div>
                        <?php endif; ?>
                    </div>

                    <div class="struk-divider"></div>

                    <!-- Rincian Obat -->
                    <div class="small mb-2">
                        <div class="fw-bold text-dark mb-2"><i class="bi bi-receipt me-1 text-success"></i>Rincian Pembelian</div>
                        <table class="table table-sm table-borderless mb-0">
                            <thead class="border-bottom text-muted">
                                <tr>
                                    <th class="ps-0">Item Obat</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end pe-0">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($struk_data['items'] as $it): ?>
                                <tr>
                                    <td class="ps-0">
                                        <div class="fw-semibold text-dark">
                                            <?php echo htmlspecialchars($it['nama_obat']); ?>
                                            <?php if (!empty($it['perlu_resep'])): ?>
                                                <span class="badge bg-danger ms-1" style="font-size:0.65rem;">Resep</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-muted" style="font-size:0.75rem;">
                                            @ Rp <?php echo number_format($it['harga'], 0, ',', '.'); ?>
                                        </div>
                                    </td>
                                    <td class="text-center align-middle"><?php echo (int)$it['qty']; ?></td>
                                    <td class="text-end pe-0 align-middle fw-semibold">
                                        Rp <?php echo number_format($it['subtotal'], 0, ',', '.'); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="struk-divider"></div>

                    <!-- Ringkasan Pembayaran -->
                    <div class="small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Metode Pembayaran</span>
                            <span class="fw-semibold text-dark"><?php echo htmlspecialchars($struk_data['metode_label']); ?></span>
                        </div>

                        <?php if (!empty($struk_data['bank_info'])): ?>
                            <div class="bg-light border rounded p-2 my-2">
                                <div class="text-muted" style="font-size:0.75rem;">Rekening Tujuan Transfer:</div>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($struk_data['bank_info']['nama']); ?></div>
                                <div class="fw-bold text-success font-monospace"><?php echo htmlspecialchars($struk_data['bank_info']['norek']); ?></div>
                                <div class="text-muted" style="font-size:0.75rem;">a.n. <?php echo htmlspecialchars($struk_data['bank_info']['an']); ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($struk_data['file_resep'])): ?>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Lampiran Resep</span>
                                <span class="text-success fw-semibold"><i class="bi bi-file-earmark-check me-1"></i>Terlampir</span>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top">
                            <span class="fw-bold fs-6 text-dark">TOTAL BAYAR</span>
                            <span class="fw-bold fs-4 text-success">Rp <?php echo number_format($struk_data['grand_total'], 0, ',', '.'); ?></span>
                        </div>
                    </div>

                    <div class="struk-divider"></div>

                    <!-- Footer Struk -->
                    <div class="text-center text-muted" style="font-size:0.78rem;">
                        <div>Terima kasih telah berbelanja di <strong>E-Pharmacy</strong>.</div>
                        <div>Simpan struk ini sebagai bukti transaksi Anda.</div>
                    </div>
                </div>

                <!-- Tombol Aksi -->
                <div class="d-flex flex-wrap gap-2 justify-content-center mt-4 no-print">
                    <button type="button" class="btn btn-success fw-semibold" onclick="window.print()">
                        <i class="bi bi-printer me-1"></i> Cetak / Simpan PDF
                    </button>
                    <a href="pesanan.php?sukses=<?php echo (int)$struk_data['id_order']; ?>" class="btn btn-outline-success fw-semibold">
                        <i class="bi bi-clock-history me-1"></i> Lihat Pesanan Saya
                    </a>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="bi bi-shop me-1"></i> Kembali ke Katalog
                    </a>
                </div>
            </div>

        <?php else: ?>
            <!-- ================= FORM CHECKOUT PESANAN ================= -->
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
                <!-- Form Pengiriman & Pembayaran -->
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
                                <select name="metode_pembayaran" id="metodePembayaran" class="form-select">
                                    <option value="Transfer Bank" <?php echo $selected_metode === 'Transfer Bank' ? 'selected' : ''; ?>>Transfer Bank (10 Bank)</option>
                                    <option value="E-Wallet / QRIS" <?php echo $selected_metode === 'E-Wallet / QRIS' ? 'selected' : ''; ?>>E-Wallet / QRIS</option>
                                    <option value="COD" <?php echo $selected_metode === 'COD' ? 'selected' : ''; ?>>COD (Bayar di Tempat)</option>
                                </select>
                            </div>

                            <!-- PANEL 1: TRANSFER BANK (10 BANK) -->
                            <div id="panelTransferBank" class="payment-box mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small fw-bold text-success"><i class="bi bi-bank me-1"></i> Pilih Bank Tujuan Transfer</span>
                                    <span class="badge bg-success-subtle text-success">10 Bank Tersedia</span>
                                </div>

                                <div class="row g-2 mb-3">
                                    <?php foreach ($daftar_bank as $idx => $bank): ?>
                                        <?php $is_checked = ($selected_bank === $bank['kode']) ? 'checked' : ''; ?>
                                        <div class="col-6 col-sm-4 col-md-3">
                                            <label class="bank-option w-100 h-100">
                                                <input type="radio"
                                                       name="bank_tujuan"
                                                       value="<?php echo htmlspecialchars($bank['kode']); ?>"
                                                       data-nama="<?php echo htmlspecialchars($bank['nama']); ?>"
                                                       data-norek="<?php echo htmlspecialchars($bank['norek']); ?>"
                                                       data-an="<?php echo htmlspecialchars($bank['an']); ?>"
                                                       data-logo="<?php echo htmlspecialchars($bank['logo']); ?>"
                                                       data-fallback="<?php echo htmlspecialchars($bank['fallback']); ?>"
                                                       <?php echo $is_checked; ?>>
                                                <div class="bank-card">
                                                    <img src="<?php echo htmlspecialchars($bank['logo']); ?>"
                                                         alt="<?php echo htmlspecialchars($bank['nama']); ?>"
                                                         class="bank-logo"
                                                         referrerpolicy="no-referrer"
                                                         onerror="if(!this.dataset.err){this.dataset.err='1';this.src='<?php echo htmlspecialchars($bank['fallback']); ?>';}">
                                                    <span class="bank-name-label"><?php echo htmlspecialchars($bank['kode']); ?></span>
                                                </div>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Detail Rekening Terpilih -->
                                <div class="bg-white border rounded-3 p-3">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <img id="detailBankLogo" src="" alt="Logo Bank" style="height:24px; max-width:80px; object-fit:contain;" referrerpolicy="no-referrer">
                                            <span id="detailBankNama" class="fw-bold small text-dark"></span>
                                        </div>
                                        <button type="button" id="btnCopyRek" class="btn btn-outline-success btn-sm py-0 px-2" onclick="salinRekening()">
                                            <i class="bi bi-clipboard me-1"></i>Salin No. Rek
                                        </button>
                                    </div>
                                    <div class="fs-5 fw-bold text-success font-monospace" id="detailBankNorek"></div>
                                    <div class="small text-muted">
                                        Atas Nama: <strong class="text-dark" id="detailBankAn"></strong>
                                    </div>
                                    <div class="small text-muted mt-1">
                                        Nominal Transfer: <strong class="text-success">Rp <?php echo number_format($grand_total, 0, ',', '.'); ?></strong>
                                    </div>
                                </div>
                            </div>

                            <!-- PANEL 2: E-WALLET / QRIS -->
                            <div id="panelQris" class="payment-box mb-3 d-none text-center">
                                <div class="qris-frame shadow-sm">
                                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                                        <img src="../assets/img/payment/qris.svg"
                                             alt="QRIS"
                                             style="height:26px; object-fit:contain;"
                                             referrerpolicy="no-referrer"
                                             onerror="if(!this.dataset.err){this.dataset.err='1';this.src='https://commons.wikimedia.org/wiki/Special:FilePath/QRIS_Logo.svg';}">
                                        <span class="badge bg-danger-subtle text-danger">QRIS Nasional</span>
                                    </div>
                                    <div class="fw-bold text-dark small">APOTEK E-PHARMACY OFFICIAL</div>
                                    <div class="text-muted" style="font-size:0.75rem;">NMID: ID1026000849210</div>

                                    <div class="my-3">
                                        <img id="qrisBarcodeImg"
                                             src="<?php echo htmlspecialchars($qris_img_url); ?>"
                                             alt="Kode QRIS E-Pharmacy"
                                             class="img-fluid border rounded p-1 bg-white"
                                             style="width:210px; height:210px;"
                                             onerror="this.style.display='none'; document.getElementById('qrisOfflineFallback').classList.remove('d-none');">
                                        <div id="qrisOfflineFallback" class="d-none border rounded p-3 bg-white text-center">
                                            <i class="bi bi-qr-code text-dark" style="font-size:7rem; line-height:1;"></i>
                                            <div class="small text-muted mt-1">Mode Offline QRIS</div>
                                        </div>
                                    </div>

                                    <div class="bg-success-subtle text-success rounded py-2 px-3 mb-2">
                                        <small class="d-block">Total yang Harus Dibayar</small>
                                        <strong class="fs-5">Rp <?php echo number_format($grand_total, 0, ',', '.'); ?></strong>
                                    </div>

                                    <div class="d-flex flex-wrap justify-content-center gap-1 mt-2">
                                        <span class="badge bg-light text-dark border">GoPay</span>
                                        <span class="badge bg-light text-dark border">OVO</span>
                                        <span class="badge bg-light text-dark border">DANA</span>
                                        <span class="badge bg-light text-dark border">ShopeePay</span>
                                        <span class="badge bg-light text-dark border">m-Banking</span>
                                    </div>
                                </div>
                                <p class="small text-muted mt-2 mb-0">
                                    Scan kode QRIS di atas menggunakan aplikasi e-wallet atau mobile banking Anda, lalu klik <strong>Buat Pesanan Sekarang</strong>.
                                </p>
                            </div>

                            <!-- PANEL 3: COD -->
                            <div id="panelCod" class="payment-box mb-3 d-none">
                                <div class="d-flex align-items-start gap-2">
                                    <i class="bi bi-cash-stack text-success fs-4"></i>
                                    <div class="small">
                                        <strong class="d-block text-success">Bayar di Tempat (COD)</strong>
                                        Siapkan uang tunai pas sebesar <strong>Rp <?php echo number_format($grand_total, 0, ',', '.'); ?></strong> untuk dibayarkan langsung kepada kurir saat obat tiba di alamat Anda.
                                    </div>
                                </div>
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
                    <div class="card border-0 p-4 sticky-top" style="top: 80px;">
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
        <?php endif; ?>
    </div>

    <?php if ($struk_data === null): ?>
    <script>
        const selectMetode = document.getElementById('metodePembayaran');
        const panelBank    = document.getElementById('panelTransferBank');
        const panelQris    = document.getElementById('panelQris');
        const panelCod     = document.getElementById('panelCod');
        const bankRadios   = document.querySelectorAll('input[name="bank_tujuan"]');

        function toggleMetodePembayaran() {
            const val = selectMetode.value;
            panelBank.classList.toggle('d-none', val !== 'Transfer Bank');
            panelQris.classList.toggle('d-none', val !== 'E-Wallet / QRIS');
            panelCod.classList.toggle('d-none', val !== 'COD');
        }

        function updateDetailBank() {
            const checked = document.querySelector('input[name="bank_tujuan"]:checked');
            if (!checked) return;

            const logoEl = document.getElementById('detailBankLogo');
            logoEl.dataset.err = '';
            logoEl.src = checked.dataset.logo;
            logoEl.onerror = function () {
                if (!this.dataset.err) {
                    this.dataset.err = '1';
                    this.src = checked.dataset.fallback;
                }
            };

            document.getElementById('detailBankNama').textContent  = checked.dataset.nama;
            document.getElementById('detailBankNorek').textContent = checked.dataset.norek;
            document.getElementById('detailBankAn').textContent    = checked.dataset.an;
        }

        function salinRekening() {
            const norek = document.getElementById('detailBankNorek').textContent.replace(/[^0-9]/g, '');
            const btn   = document.getElementById('btnCopyRek');
            navigator.clipboard.writeText(norek).then(() => {
                btn.innerHTML = '<i class="bi bi-check2 me-1"></i>Tersalin!';
                btn.classList.replace('btn-outline-success', 'btn-success');
                setTimeout(() => {
                    btn.innerHTML = '<i class="bi bi-clipboard me-1"></i>Salin No. Rek';
                    btn.classList.replace('btn-success', 'btn-outline-success');
                }, 1800);
            });
        }

        selectMetode.addEventListener('change', toggleMetodePembayaran);
        bankRadios.forEach(r => r.addEventListener('change', updateDetailBank));

        toggleMetodePembayaran();
        updateDetailBank();
    </script>
    <?php endif; ?>
</body>
</html>