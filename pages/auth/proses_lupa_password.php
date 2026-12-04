<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../../http/config/koneksi.php';

function balasJson(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    balasJson(['status' => 'error', 'pesan' => 'Metode permintaan tidak valid.'], 405);
}

$identity = trim($_POST['identity'] ?? '');

if ($identity === '') {
    balasJson(['status' => 'error', 'pesan' => 'Harap masukkan username atau email Anda.']);
}

if (strpos($identity, '@') !== false && !filter_var($identity, FILTER_VALIDATE_EMAIL)) {
    balasJson(['status' => 'error', 'pesan' => 'Format email tidak valid.']);
}

// Cari pengguna berdasarkan username atau email
$stmt = $conn->prepare("SELECT id_user, username, email FROM users WHERE username = ? OR email = ? LIMIT 1");
if (!$stmt) {
    balasJson(['status' => 'error', 'pesan' => 'Terjadi kesalahan pada query database.'], 500);
}

$stmt->bind_param('ss', $identity, $identity);
$stmt->execute();
$result = $stmt->get_result();
$user = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$user) {
    balasJson(['status' => 'error', 'pesan' => 'Username atau email tidak terdaftar.']);
}

// Tandai token lama milik user ini agar tidak aktif lagi
$stmtNonaktif = $conn->prepare("UPDATE password_resets SET used = 1 WHERE id_user = ? AND used = 0");
if ($stmtNonaktif) {
    $stmtNonaktif->bind_param('i', $user['id_user']);
    $stmtNonaktif->execute();
    $stmtNonaktif->close();
}

// Buat token reset baru yang berlaku selama 1 jam
$token = bin2hex(random_bytes(32));
$expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

$stmtInsert = $conn->prepare("INSERT INTO password_resets (id_user, token, expires_at) VALUES (?, ?, ?)");
if (!$stmtInsert) {
    balasJson(['status' => 'error', 'pesan' => 'Gagal menyimpan token reset password.'], 500);
}

$stmtInsert->bind_param('iss', $user['id_user'], $token, $expiresAt);
if (!$stmtInsert->execute()) {
    $stmtInsert->close();
    balasJson(['status' => 'error', 'pesan' => 'Gagal membuat tautan reset password.'], 500);
}
$stmtInsert->close();

$resetLink = 'reset-password.php?token=' . urlencode($token);

balasJson([
    'status' => 'sukses',
    'pesan' => 'Tautan reset password berhasil dibuat.',
    'reset_link' => $resetLink
]);