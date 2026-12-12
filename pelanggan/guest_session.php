<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

// Otomatis aktifkan sesi Pelanggan Umum jika belum login atau sedang nyangkut di role lain (Admin/Apoteker)
if (!isset($_SESSION['id_user']) || strtolower($_SESSION['nama_role'] ?? '') !== 'pelanggan') {
    $guest = null;
    $guest_email = 'guest@epharmacy.com';

    $res = mysqli_query($conn, "SELECT users.*, roles.nama_role 
                                FROM users 
                                LEFT JOIN roles ON users.id_role = roles.id_role 
                                WHERE users.email = '$guest_email' 
                                LIMIT 1");

    if ($res && mysqli_num_rows($res) === 1) {
        $guest = mysqli_fetch_assoc($res);
    } else {
        $id_role = 3;
        $role_res = mysqli_query($conn, "SELECT id_role FROM roles WHERE LOWER(nama_role) = 'pelanggan' LIMIT 1");
        if ($role_res && mysqli_num_rows($role_res) === 1) {
            $id_role = (int)mysqli_fetch_assoc($role_res)['id_role'];
        }

        $cols = [];
        $col_res = mysqli_query($conn, "SHOW COLUMNS FROM users");
        if ($col_res) {
            while ($c = mysqli_fetch_assoc($col_res)) {
                $cols[$c['Field']] = true;
            }
        }

        $fields = ['id_role', 'nama_lengkap', 'email', 'password'];
        $values = [$id_role, "'Pelanggan Umum'", "'$guest_email'", "'" . password_hash('guest123', PASSWORD_DEFAULT) . "'"];

        if (isset($cols['username'])) {
            $fields[] = 'username';
            $values[] = "'guest_pelanggan'";
        }
        foreach (['no_telepon', 'telepon', 'no_hp'] as $tel_col) {
            if (isset($cols[$tel_col])) {
                $fields[] = $tel_col;
                $values[] = "'-'";
                break;
            }
        }
        if (isset($cols['alamat'])) {
            $fields[] = 'alamat';
            $values[] = "'-'";
        }

        @mysqli_query($conn, "INSERT INTO users (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")");
        $guest_id = mysqli_insert_id($conn);

        if ($guest_id > 0) {
            $guest = ['id_user' => $guest_id];
        } else {
            $fallback = mysqli_query($conn, "SELECT users.id_user FROM users LEFT JOIN roles ON users.id_role = roles.id_role WHERE LOWER(roles.nama_role) = 'pelanggan' LIMIT 1");
            if ($fallback && mysqli_num_rows($fallback) === 1) {
                $guest = mysqli_fetch_assoc($fallback);
            }
        }
    }

    $_SESSION['id_user']      = $guest['id_user'] ?? 1;
    $_SESSION['nama_lengkap'] = 'Pelanggan';
    $_SESSION['nama_role']    = 'Pelanggan';
    $_SESSION['is_guest']     = true;
}