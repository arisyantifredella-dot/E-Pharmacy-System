<?php
date_default_timezone_set('Asia/Jakarta');
$host = "127.0.0.1";
$port = "3308";
$user = "root";
$pass = "";
$db   = "e_pharmacy";

$conn = mysqli_connect($host, $user, $pass, $db, $port);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>