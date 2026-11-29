# E-Pharmacy System

Aplikasi berbasis web untuk manajemen apotek dan pemesanan obat secara daring. Proyek ini dikembangkan sebagai tugas akhir mata kuliah **Pemrograman Web** Program Studi Pendidikan Teknik Informatika, Fakultas Teknik, Universitas Negeri Padang.

---

## 👥 Tim Pengembang
* **Muhammad Syauqi Habibullah**
* **Arisyanti Fredella**

---

## 🎯 Peran Pengguna & Fitur Utama

### 1. Admin
* Mengelola data pengguna (`users` & `roles`)
* Mengelola kategori obat (`categories`) dan data master obat (`medicines`)
* Mengelola data pemasok (`suppliers`) dan stok masuk per *batch* (`medicine_batches`)
* Memantau seluruh transaksi pesanan dan log aktivitas sistem (`activity_logs`)

### 2. Apoteker
* Memeriksa dan memverifikasi unggahan resep dokter dari pelanggan (`prescriptions`)
* Mencatat dan memperbarui pergerakan stok obat (`stock_movements`)
* Memproses pesanan yang telah terverifikasi

### 3. Pelanggan
* Registrasi akun dan login
* Menjelajahi katalog obat, detail obat, serta ulasan/rating (`reviews`)
* Mengelola keranjang belanja (`carts` & `cart_items`)
* Melakukan *checkout* pesanan (`orders` & `order_details`), mengunggah resep (untuk obat wajib resep), serta mengunggah bukti pembayaran (`payments`)
* Melacak status pengiriman (`shipments`) dan menerima notifikasi sistem (`notifications`)

---

## 🗄️ Struktur Database (`e_pharmacy`)
Database terdiri dari **17 tabel** relasional yang tersedia pada file `e_pharmacy.sql`:
* **Manajemen Pengguna:** `roles`, `users`, `activity_logs`, `notifications`
* **Manajemen Obat & Stok:** `categories`, `medicines`, `suppliers`, `medicine_batches`, `stock_movements`, `reviews`
* **Transaksi & Pengiriman:** `carts`, `cart_items`, `orders`, `order_details`, `prescriptions`, `payments`, `shipments`

---

## ⚙️ Cara Instalasi & Menjalankan Proyek

1. **Clone Repositori**
   ```bash
   git clone [https://github.com/arisyantifredella-dot/E-Pharmacy-System.git](https://github.com/arisyantifredella-dot/E-Pharmacy-System.git)
