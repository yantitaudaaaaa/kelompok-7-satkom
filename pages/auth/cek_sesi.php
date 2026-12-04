<?php
// Penjaga sesi tunggal.
// Dipanggil di halaman setelah session_start() dan pengecekan login.

require_once __DIR__ . '/../../http/config/koneksi.php';

if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
    $idCek    = (int) ($_SESSION['id_user'] ?? 0);
    $tokenCek = (string) ($_SESSION['session_token'] ?? '');
    $sesiSah  = false;

    if ($idCek > 0 && $tokenCek !== '' && isset($conn)) {
        $stmtCek = $conn->prepare("SELECT session_token FROM users WHERE id_user = ? LIMIT 1");
        if ($stmtCek) {
            $stmtCek->bind_param('i', $idCek);
            $stmtCek->execute();
            $resCek = $stmtCek->get_result();
            $rowCek = $resCek ? $resCek->fetch_assoc() : null;
            $stmtCek->close();

            if ($rowCek && !empty($rowCek['session_token'])
                && hash_equals((string) $rowCek['session_token'], $tokenCek)) {
                $sesiSah = true;

                $stmtAktif = $conn->prepare("UPDATE users SET last_activity = NOW() WHERE id_user = ?");
                if ($stmtAktif) {
                    $stmtAktif->bind_param('i', $idCek);
                    $stmtAktif->execute();
                    $stmtAktif->close();
                }
            }
        }
    }

    if (!$sesiSah) {
        $_SESSION = [];
        session_unset();
        session_destroy();
        header('Location: ../auth/login.php');
        exit;
    }
}