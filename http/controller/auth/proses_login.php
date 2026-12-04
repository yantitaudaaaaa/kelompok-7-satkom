<?php
ob_start();
session_start();
header('Content-Type: application/json; charset=utf-8');

function balasJson(array $data, int $httpCode = 200): void
{
    http_response_code($httpCode);
    if (ob_get_length()) {
        ob_clean();
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    balasJson(['status' => 'error', 'pesan' => 'Metode request harus POST'], 405);
}

$koneksiFile = __DIR__ . '/../../config/koneksi.php';
if (!file_exists($koneksiFile)) {
    balasJson(['status' => 'error', 'pesan' => 'File config/koneksi.php tidak ditemukan']);
}

require_once $koneksiFile;

if (!isset($conn) || !($conn instanceof mysqli) || $conn->connect_errno) {
    $errDb = isset($conn) && ($conn instanceof mysqli) ? $conn->connect_error : 'Objek $conn tidak ada';
    balasJson(['status' => 'error', 'pesan' => 'Koneksi MySQL gagal: ' . $errDb]);
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    balasJson(['status' => 'error', 'pesan' => 'Username dan kata sandi wajib diisi']);
}

$stmt = $conn->prepare("SELECT id_user, nama_lengkap, username, password, peran FROM users WHERE username = ? LIMIT 1");
if (!$stmt) {
    balasJson(['status' => 'error', 'pesan' => 'Query prepare gagal: ' . $conn->error]);
}

$stmt->bind_param("s", $username);
if (!$stmt->execute()) {
    $errExec = $stmt->error;
    $stmt->close();
    balasJson(['status' => 'error', 'pesan' => 'Query execute gagal: ' . $errExec]);
}

$result = $stmt->get_result();
$user = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$user || !password_verify($password, $user['password'])) {
    balasJson(['status' => 'error', 'pesan' => 'Username atau kata sandi salah']);
}

$tujuanPages = [
    'admin'    => '../admin/dashboard.php',
    'operator' => '../operator/dashboard.php',
    'pimpinan' => '../pimpinan/dashboard.php'
];

if (!isset($tujuanPages[$user['peran']])) {
    balasJson(['status' => 'error', 'pesan' => 'Peran pengguna tidak dikenali']);
}

// ===== Session tunggal: rebut akun hanya kalau masih bebas =====
$idUser    = (int) $user['id_user'];
$tokenBaru = bin2hex(random_bytes(32));

$stmtKunci = $conn->prepare(
    "UPDATE users
     SET session_token = ?, last_activity = NOW()
     WHERE id_user = ?
       AND (session_token IS NULL
            OR session_token = ''
            OR last_activity IS NULL
            OR last_activity < (NOW() - INTERVAL 15 MINUTE))"
);
if (!$stmtKunci) {
    balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan kunci sesi: ' . $conn->error]);
}

$stmtKunci->bind_param('si', $tokenBaru, $idUser);
$stmtKunci->execute();
$berhasilKunci = $stmtKunci->affected_rows > 0;
$stmtKunci->close();

if (!$berhasilKunci) {
    balasJson([
        'status' => 'error',
        'pesan'  => 'Akun ini sedang digunakan di perangkat lain. Silakan keluar dari perangkat tersebut terlebih dahulu.'
    ]);
}

session_regenerate_id(true);
$_SESSION['login']         = true;
$_SESSION['id_user']       = $idUser;
$_SESSION['nama_lengkap']  = $user['nama_lengkap'];
$_SESSION['username']      = $user['username'];
$_SESSION['peran']         = $user['peran'];
$_SESSION['session_token'] = $tokenBaru;

balasJson([
    'status'   => 'sukses',
    'redirect' => $tujuanPages[$user['peran']],
    'pengguna' => [
        'username' => $user['username'],
        'peran'    => $user['peran']
    ]
]);