# E-Pharmacy System

Sistem Informasi Apotek Online berbasis web menggunakan PHP Native dan MySQL untuk mengelola penjualan obat, stok batch kedaluwarsa, serta verifikasi resep dokter secara terintegrasi.

## Anggota Kelompok
- **Muhammad Syauqi Habibullah** — Modul Admin & Modul Apoteker
- **Arisyanti Fredella** — Modul Pelanggan

## Fitur Utama per Role

### 1. Admin
- **Dashboard:** Ringkasan total obat, kategori, supplier, pesanan, estimasi pendapatan, dan 5 pesanan terbaru.
- **Kelola Obat & Kategori:** Tambah, edit, dan hapus data katalog obat serta penandaan obat wajib resep.
- **Kelola Supplier:** Manajemen data pemasok obat.
- **Kelola Pengguna:** Manajemen akun Admin, Apoteker, dan Pelanggan.
- **Laporan:** Rekap transaksi berdasarkan rentang tanggal serta monitoring stok & kedaluwarsa batch obat (dilengkapi fitur cetak/simpan PDF).

### 2. Apoteker
- **Dashboard:** Ringkasan stok menipis, resep menunggu verifikasi, dan pesanan masuk.
- **Stok & Batch:** Pencatatan stok masuk per nomor batch, supplier, harga beli, dan tanggal kedaluwarsa.
- **Verifikasi Resep:** Pemeriksaan file resep dokter dari pelanggan (Setujui / Tolak beserta catatan apoteker).
- **Proses Pesanan:** Pembaruan status pesanan pelanggan (*Diproses*, *Dikirim*, *Selesai*, *Dibatalkan*).

### 3. Pelanggan
- **Katalog Obat:** Daftar obat lengkap dengan informasi harga, satuan, dan label wajib resep.
- **Keranjang Belanja:** Tambah, ubah jumlah, dan hapus item sebelum transaksi.
- **Checkout & Upload Resep:** Pengisian alamat pengiriman serta unggah bukti resep dokter (JPG/PNG/PDF) untuk pesanan yang mengandung obat wajib resep.
- **Pesanan Saya:** Pemantauan status verifikasi resep dan status pengiriman pesanan secara real-time.

## Teknologi yang Digunakan
- **Backend:** PHP Native (MySQLi)
- **Database:** MySQL / MariaDB (XAMPP)
- **Frontend:** HTML5, Bootstrap 5.3

## Cara Menjalankan di Lokal (XAMPP)
1. Clone atau ekstrak folder proyek ke dalam direktori `htdocs/E-Pharmacy-System`.
2. Jalankan service **Apache** dan **MySQL** pada XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, buat database baru bernama **`e_pharmacy`**, lalu import file **`e_pharmacy.sql`**.
4. Pastikan pengaturan host, port, username, dan password di `config/database.php` sudah sesuai dengan konfigurasi MySQL lokal.
5. Buka browser dan akses `http://localhost/E-Pharmacy-System/`.
6.