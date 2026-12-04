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

$identity = trim($_POST['identity'] ?? '');

if ($identity === '') {
    balasJson(['status' => 'error', 'pesan' => 'Harap masukkan username atau email Anda.']);
}

if (strpos($identity, '@') !== false && !filter_var($identity, FILTER_VALIDATE_EMAIL)) {
    balasJson(['status' => 'error', 'pesan' => 'Format email tidak valid.']);
}

$stmt = $conn->prepare("SELECT id_user, nama_lengkap, username, email FROM users WHERE username = ? OR email = ? LIMIT 1");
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

// Nonaktifkan token lama milik user ini
$stmtNonaktif = $conn->prepare("UPDATE password_resets SET used = 1 WHERE id_user = ? AND used = 0");
if ($stmtNonaktif) {
    $stmtNonaktif->bind_param('i', $user['id_user']);
    $stmtNonaktif->execute();
    $stmtNonaktif->close();
}

// Buat token baru yang berlaku 1 jam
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

// ===== Coba kirim lewat Gmail, hanya jika semuanya sudah siap =====
$dirConfig = __DIR__ . '/../../config';
$cfgMail = file_exists($dirConfig . '/mail.php') ? require $dirConfig . '/mail.php' : [];
$sandi = (string) ($cfgMail['password'] ?? '');
$pengirim = (string) ($cfgMail['username'] ?? '');

$phpmailerAda = file_exists($dirConfig . '/phpmailer/PHPMailer.php')
    && file_exists($dirConfig . '/phpmailer/SMTP.php')
    && file_exists($dirConfig . '/phpmailer/Exception.php')
    && file_exists($dirConfig . '/email.php');

$emailSiap = $phpmailerAda
    && $sandi !== ''
    && $sandi !== 'abcdefghijklmnop'
    && $pengirim !== ''
    && $pengirim !== 'emailpengirim@gmail.com'
    && !empty($user['email'])
    && filter_var($user['email'], FILTER_VALIDATE_EMAIL);

$terkirim = false;

if ($emailSiap) {
    require_once $dirConfig . '/email.php';

    $basisUrl = rtrim((string) ($cfgMail['base_url'] ?? ''), '/');
    if ($basisUrl === '') {
        $skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $skrip = $_SERVER['SCRIPT_NAME'];
        $posisi = strpos($skrip, '/http/controller/');
        $akarProyek = ($posisi === false) ? '' : substr($skrip, 0, $posisi);
        $basisUrl = $skema . '://' . $_SERVER['HTTP_HOST'] . $akarProyek;
    }
    $resetLinkPenuh = $basisUrl . '/pages/auth/reset-password.php?token=' . urlencode($token);

    $namaMentah = (string) (($user['nama_lengkap'] ?? '') !== '' ? $user['nama_lengkap'] : $user['username']);
    $nama = htmlspecialchars($namaMentah, ENT_QUOTES, 'UTF-8');
    $linkAman = htmlspecialchars($resetLinkPenuh, ENT_QUOTES, 'UTF-8');

    $isiHtml = '<p>Halo ' . $nama . ',</p>'
        . '<p>Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda di Sistem Konsumsi Listrik.</p>'
        . '<p><a href="' . $linkAman . '" style="display:inline-block;padding:10px 18px;background:#2563eb;color:#ffffff;text-decoration:none;border-radius:6px;">Atur Ulang Kata Sandi</a></p>'
        . '<p>Tautan berlaku selama 1 jam. Jika Anda tidak meminta ini, abaikan email ini.</p>';
    $isiTeks = "Halo $namaMentah,\n\nAtur ulang kata sandi Anda lewat tautan berikut:\n$resetLinkPenuh\n\nTautan berlaku selama 1 jam.";

    $galatKirim = null;
    $terkirim = kirimEmail($user['email'], $namaMentah, 'Atur Ulang Kata Sandi - Sistem Konsumsi Listrik', $isiHtml, $isiTeks, $galatKirim);
    if (!$terkirim) {
        error_log('Gagal kirim email reset: ' . $galatKirim);
    }
}

if ($terkirim) {
    balasJson([
        'status' => 'sukses',
        'pesan'  => 'Tautan reset password telah dikirim ke email Anda.'
    ]);
}

// Cadangan: email belum siap atau gagal, tampilkan tautan di layar (khusus server lokal)
balasJson([
    'status'     => 'sukses',
    'pesan'      => 'Tautan reset password telah dibuat.',
    'reset_link' => 'reset-password.php?token=' . urlencode($token)
]);