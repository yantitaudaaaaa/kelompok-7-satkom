<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'pimpinan') {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'pesan' => 'Akses ditolak. Silakan login sebagai pimpinan.']);
    exit;
}

require_once __DIR__ . '/../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'pesan' => 'Metode permintaan tidak valid.']);
    exit;
}

$idUser = (int) ($_SESSION['id_user'] ?? $_SESSION['id'] ?? 0);
$aksi = (string) ($_POST['aksi'] ?? '');

$stmtUser = $conn->prepare("SELECT id_user, username, password FROM users WHERE id_user = ? LIMIT 1");
if (!$stmtUser) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'pesan' => 'Gagal menyiapkan query pengguna.']);
    exit;
}
$stmtUser->bind_param('i', $idUser);
$stmtUser->execute();
$resUser = $stmtUser->get_result();
$user = $resUser->fetch_assoc();
$stmtUser->close();

if (!$user) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'pesan' => 'Akun pimpinan tidak ditemukan.']);
    exit;
}

if ($aksi === 'username') {
    $usernameBaru = trim((string) ($_POST['username_baru'] ?? ''));
    $kataSandi = (string) ($_POST['kata_sandi'] ?? '');

    if ($usernameBaru === '') {
        echo json_encode(['status' => 'error', 'kolom' => 'usernameBaru', 'pesan' => 'Username baru wajib diisi.']);
        exit;
    }
    if (!preg_match('/^[A-Za-z0-9._]{4,20}$/', $usernameBaru)) {
        echo json_encode(['status' => 'error', 'kolom' => 'usernameBaru', 'pesan' => 'Username harus 4–20 karakter: huruf, angka, titik, atau garis bawah.']);
        exit;
    }
    if (strtolower($usernameBaru) === strtolower((string) $user['username'])) {
        echo json_encode(['status' => 'error', 'kolom' => 'usernameBaru', 'pesan' => 'Username baru tidak boleh sama dengan username saat ini.']);
        exit;
    }
    if ($kataSandi === '') {
        echo json_encode(['status' => 'error', 'kolom' => 'usernamePass', 'pesan' => 'Kata sandi wajib diisi.']);
        exit;
    }

    $hashDb = (string) ($user['password'] ?? '');
    $cocok = password_verify($kataSandi, $hashDb) || hash_equals($hashDb, $kataSandi);
    if (!$cocok) {
        echo json_encode(['status' => 'error', 'kolom' => 'usernamePass', 'pesan' => 'Kata sandi konfirmasi tidak sesuai.']);
        exit;
    }

    $stmtCek = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1");
    $stmtCek->bind_param('si', $usernameBaru, $idUser);
    $stmtCek->execute();
    $adaSama = $stmtCek->get_result()->num_rows > 0;
    $stmtCek->close();

    if ($adaSama) {
        echo json_encode(['status' => 'error', 'kolom' => 'usernameBaru', 'pesan' => 'Username sudah digunakan akun lain.']);
        exit;
    }

       $stmtCek = $conn->prepare("SELECT id_user FROM users WHERE username = ? AND id_user != ? LIMIT 1");
    $stmtUpd->bind_param('si', $usernameBaru, $idUser);
    if (!$stmtUpd->execute()) {
        $stmtUpd->close();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'pesan' => 'Gagal memperbarui username di database.']);
        exit;
    }
    $stmtUpd->close();

    $_SESSION['username'] = $usernameBaru;
    echo json_encode([
        'status' => 'sukses',
        'pesan' => 'Username berhasil diganti.',
        'username' => $usernameBaru
    ]);
    exit;
}

if ($aksi === 'password') {
    $sandiLama = (string) ($_POST['sandi_lama'] ?? '');
    $sandiBaru = (string) ($_POST['sandi_baru'] ?? '');
    $konfirmasi = (string) ($_POST['konfirmasi_sandi'] ?? '');

    if ($sandiLama === '') {
        echo json_encode(['status' => 'error', 'kolom' => 'lama', 'pesan' => 'Kata sandi lama wajib diisi.']);
        exit;
    }
    if ($sandiBaru === '') {
        echo json_encode(['status' => 'error', 'kolom' => 'baru', 'pesan' => 'Kata sandi baru wajib diisi.']);
        exit;
    }
    if (strlen($sandiBaru) < 8) {
        echo json_encode(['status' => 'error', 'kolom' => 'baru', 'pesan' => 'Kata sandi baru minimal 8 karakter.']);
        exit;
    }
    if ($sandiBaru === $sandiLama) {
        echo json_encode(['status' => 'error', 'kolom' => 'baru', 'pesan' => 'Kata sandi baru tidak boleh sama dengan kata sandi lama.']);
        exit;
    }
    if ($konfirmasi === '') {
        echo json_encode(['status' => 'error', 'kolom' => 'konfirmasi', 'pesan' => 'Konfirmasi kata sandi wajib diisi.']);
        exit;
    }
    if ($sandiBaru !== $konfirmasi) {
        echo json_encode(['status' => 'error', 'kolom' => 'konfirmasi', 'pesan' => 'Konfirmasi kata sandi tidak sesuai.']);
        exit;
    }

    $hashDb = (string) ($user['password'] ?? '');
    $cocok = password_verify($sandiLama, $hashDb) || hash_equals($hashDb, $sandiLama);
    if (!$cocok) {
        echo json_encode(['status' => 'error', 'kolom' => 'lama', 'pesan' => 'Kata sandi lama tidak sesuai.']);
        exit;
    }

    $hashBaru = password_hash($sandiBaru, PASSWORD_DEFAULT);
    $stmtUpd = $conn->prepare("UPDATE users SET username = ? WHERE id_user = ?");
    $stmtUpd->bind_param('si', $hashBaru, $idUser);
    if (!$stmtUpd->execute()) {
        $stmtUpd->close();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'pesan' => 'Gagal memperbarui kata sandi di database.']);
        exit;
    }
    $stmtUpd->close();

    echo json_encode([
        'status' => 'sukses',
        'pesan' => 'Kata sandi berhasil diganti.'
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['status' => 'error', 'pesan' => 'Aksi profil tidak dikenali.']);