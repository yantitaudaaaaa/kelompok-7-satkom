<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/koneksi.php';

function balasJson(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    balasJson(['status' => 'error', 'pesan' => 'Metode permintaan tidak valid.'], 405);
}

$token = trim($_POST['token'] ?? '');
$passwordBaru = $_POST['password_baru'] ?? '';
$konfirmasiPassword = $_POST['konfirmasi_password'] ?? '';

if ($token === '' || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    balasJson(['status' => 'error', 'pesan' => 'Token reset password tidak valid.']);
}

if ($passwordBaru === '') {
    balasJson(['status' => 'error', 'pesan' => 'Password baru wajib diisi.']);
}

if (strlen($passwordBaru) < 8) {
    balasJson(['status' => 'error', 'pesan' => 'Password baru minimal 8 karakter.']);
}

if ($passwordBaru !== $konfirmasiPassword) {
    balasJson(['status' => 'error', 'pesan' => 'Konfirmasi password tidak sesuai.']);
}

// Periksa validitas, status pemakaian, dan masa berlaku token
$stmt = $conn->prepare(
    "SELECT id, id_user, expires_at, used
     FROM password_resets
     WHERE token = ?
     LIMIT 1"
);

if (!$stmt) {
    balasJson(['status' => 'error', 'pesan' => 'Terjadi kesalahan pada query database.'], 500);
}

$stmt->bind_param('s', $token);
$stmt->execute();
$result = $stmt->get_result();
$resetData = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$resetData || (int) $resetData['used'] === 1 || strtotime($resetData['expires_at']) <= time()) {
    balasJson(['status' => 'error', 'pesan' => 'Tautan reset password tidak valid atau sudah kedaluwarsa.']);
}

$passwordHash = password_hash($passwordBaru, PASSWORD_DEFAULT);
$idUser = (int) $resetData['id_user'];
$idReset = (int) $resetData['id'];

$conn->begin_transaction();

try {
    $stmtUpdateUser = $conn->prepare("UPDATE users SET password = ? WHERE id_user = ?");
    if (!$stmtUpdateUser) {
        throw new Exception('Gagal menyiapkan query pembaruan password.');
    }
    $stmtUpdateUser->bind_param('si', $passwordHash, $idUser);
    if (!$stmtUpdateUser->execute()) {
        $stmtUpdateUser->close();
        throw new Exception('Gagal memperbarui password pengguna.');
    }
    $stmtUpdateUser->close();

    $stmtUpdateToken = $conn->prepare("UPDATE password_resets SET used = 1 WHERE id = ?");
    if (!$stmtUpdateToken) {
        throw new Exception('Gagal menyiapkan query status token.');
    }
    $stmtUpdateToken->bind_param('i', $idReset);
    if (!$stmtUpdateToken->execute()) {
        $stmtUpdateToken->close();
        throw new Exception('Gagal menonaktifkan token reset.');
    }
    $stmtUpdateToken->close();

    $conn->commit();

    balasJson([
        'status' => 'sukses',
        'pesan' => 'Password berhasil diperbarui. Silakan login dengan password baru.'
    ]);
} catch (Exception $e) {
    $conn->rollback();
    balasJson(['status' => 'error', 'pesan' => 'Terjadi kesalahan saat menyimpan password baru.'], 500);
}