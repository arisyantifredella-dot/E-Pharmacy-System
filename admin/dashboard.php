<?php
session_start();
if (!isset($_SESSION['id_user']) || strtolower($_SESSION['nama_role']) !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - E-Pharmacy System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success px-4">
        <span class="navbar-brand fw-bold">E-Pharmacy Admin</span>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white small">Halo, <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></span>
            <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container py-4">
        <div class="alert alert-success">
            <strong>Berhasil!</strong> Kamu sudah masuk sebagai <strong><?php echo htmlspecialchars($_SESSION['nama_role']); ?></strong>.
        </div>
    </div>
</body>
</html>