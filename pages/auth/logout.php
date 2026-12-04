<?php
session_start();

$idUser    = (int) ($_SESSION['id_user'] ?? 0);
$tokenSesi = (string) ($_SESSION['session_token'] ?? '');

// Kosongkan token di database (hanya kalau token itu milik sesi ini)
if ($idUser > 0 && $tokenSesi !== '') {
    require_once '../../http/config/koneksi.php';

    $stmt = $conn->prepare("UPDATE users SET session_token = NULL WHERE id_user = ? AND session_token = ?");
    if ($stmt) {
        $stmt->bind_param('is', $idUser, $tokenSesi);
        $stmt->execute();
        $stmt->close();
    }
}

$_SESSION = [];
session_unset();
session_destroy();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Keluar...</title>
</head>
<body>
    <script>
        sessionStorage.removeItem('pengguna');
        sessionStorage.removeItem('pesanLogin');
        sessionStorage.setItem('pesanFlash', 'Berhasil keluar.');
        window.location.replace('login.php');
    </script>
</body>
</html>