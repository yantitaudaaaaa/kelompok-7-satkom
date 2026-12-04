<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'pesan' => 'Akses ditolak. Silakan login sebagai admin.']);
    exit;
}

require_once __DIR__ . '/../../config/koneksi.php';

function balasJson(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function labelPeran(?string $peran): string {
    $p = strtolower(trim((string) $peran));
    if ($p === 'admin') return 'Administrator';
    if ($p === 'operator') return 'Operator';
    if ($p === 'pimpinan') return 'Pimpinan';
    return $p !== '' ? ucfirst($p) : 'Administrator';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    balasJson(['status' => 'error', 'pesan' => 'Metode permintaan tidak valid.'], 405);
}

$sessionId = isset($_SESSION['id_user']) ? (int) $_SESSION['id_user'] : 0;
$inputId = isset($_POST['id_user']) && ctype_digit((string) $_POST['id_user']) ? (int) $_POST['id_user'] : 0;
$idTarget = $inputId > 0 ? $inputId : $sessionId;

if ($idTarget <= 0) {
    balasJson(['status' => 'error', 'pesan' => 'ID pengguna tidak valid.']);
}

$stmtCek = $conn->prepare("SELECT id_user, peran FROM users WHERE id_user = ? LIMIT 1");
if (!$stmtCek) {
    balasJson(['status' => 'error', 'pesan' => 'Gagal memeriksa data pengguna di database.'], 500);
}
$stmtCek->bind_param('i', $idTarget);
$stmtCek->execute();
$resCek = $stmtCek->get_result();
$targetRow = $resCek ? $resCek->fetch_assoc() : null;
$stmtCek->close();

if (!$targetRow) {
    balasJson(['status' => 'error', 'pesan' => 'Data pengguna tidak ditemukan di database.'], 404);
}

$peranTarget = strtolower(trim((string) ($targetRow['peran'] ?? '')));
$peranDiizinkan = ['admin', 'operator', 'pimpinan'];
if (!in_array($peranTarget, $peranDiizinkan, true)) {
    balasJson(['status' => 'error', 'pesan' => 'Peran pengguna tidak valid untuk diedit.'], 400);
}

$namaLengkap = trim($_POST['nama_lengkap'] ?? '');
$email = trim($_POST['email'] ?? '');
$noTeleponRaw = trim($_POST['no_telepon'] ?? '');
$noTelepon = preg_replace('/[\s-]/', '', $noTeleponRaw);
$passwordBaru = $_POST['kata_sandi_baru'] ?? '';
$konfirmasiPassword = $_POST['konfirmasi_password'] ?? '';

if ($namaLengkap === '') {
    balasJson(['status' => 'error', 'pesan' => 'Nama lengkap wajib diisi.', 'field' => 'nama']);
}

if ($email === '') {
    balasJson(['status' => 'error', 'pesan' => 'Email wajib diisi.', 'field' => 'email']);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    balasJson(['status' => 'error', 'pesan' => 'Format email tidak valid.', 'field' => 'email']);
}

if ($noTelepon === '') {
    balasJson(['status' => 'error', 'pesan' => 'Nomor telepon wajib diisi.', 'field' => 'telp']);
}
if (!preg_match('/^\+?[0-9]{8,15}$/', $noTelepon)) {
    balasJson(['status' => 'error', 'pesan' => 'Nomor telepon harus berupa angka, 8–15 digit.', 'field' => 'telp']);
}

$updatePassword = false;
if ($passwordBaru !== '' || $konfirmasiPassword !== '') {
    if ($passwordBaru === '') {
        balasJson(['status' => 'error', 'pesan' => 'Kata sandi baru wajib diisi.', 'field' => 'password']);
    }
    if (strlen($passwordBaru) < 8) {
        balasJson(['status' => 'error', 'pesan' => 'Kata sandi baru minimal 8 karakter.', 'field' => 'password']);
    }
    if ($konfirmasiPassword === '') {
        balasJson(['status' => 'error', 'pesan' => 'Konfirmasi kata sandi wajib diisi.', 'field' => 'konfirmasi']);
    }
    if ($passwordBaru !== $konfirmasiPassword) {
        balasJson(['status' => 'error', 'pesan' => 'Konfirmasi kata sandi tidak cocok.', 'field' => 'konfirmasi']);
    }
    $updatePassword = true;
}

$namaFileFoto = null;
if (isset($_FILES['foto']) && is_array($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal mengunggah file foto.']);
    }

    $ukuranFoto = (int) ($_FILES['foto']['size'] ?? 0);
    if ($ukuranFoto > 2 * 1024 * 1024) {
        balasJson(['status' => 'error', 'pesan' => 'Ukuran foto terlalu besar! Maksimal 2 MB.']);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES['foto']['tmp_name']);
    $ekstensiMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png'
    ];

    if (!isset($ekstensiMap[$mime])) {
        balasJson(['status' => 'error', 'pesan' => 'Format foto harus JPG atau PNG!']);
    }

    $folderUpload = __DIR__ . '/../../assets/uploads/profil';
    if (!is_dir($folderUpload)) {
        mkdir($folderUpload, 0775, true);
    }

    $namaFileFoto = 'user_' . $idTarget . '_' . bin2hex(random_bytes(6)) . '.' . $ekstensiMap[$mime];
    $tujuanFile = $folderUpload . '/' . $namaFileFoto;

    if (!move_uploaded_file($_FILES['foto']['tmp_name'], $tujuanFile)) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal menyimpan file foto ke server.'], 500);
    }
}

$setParts = ['nama_lengkap = ?', 'email = ?', 'no_telepon = ?'];
$types = 'sss';
$params = [$namaLengkap, $email, $noTelepon];

if ($updatePassword) {
    $setParts[] = 'password = ?';
    $types .= 's';
    $params[] = password_hash($passwordBaru, PASSWORD_DEFAULT);
}

if ($namaFileFoto !== null) {
    $setParts[] = 'foto = ?';
    $types .= 's';
    $params[] = $namaFileFoto;
}

$types .= 'i';
$params[] = $idTarget;

$sql = "UPDATE users SET " . implode(', ', $setParts) . " WHERE id_user = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan query pembaruan akun.'], 500);
}

$stmt->bind_param($types, ...$params);
if (!$stmt->execute()) {
    $stmt->close();
    balasJson(['status' => 'error', 'pesan' => 'Gagal menyimpan perubahan akun ke database.'], 500);
}
$stmt->close();

$stmtAmbil = $conn->prepare("SELECT id_user, nama_lengkap, username, email, no_telepon, peran, foto FROM users WHERE id_user = ? LIMIT 1");
$rowTerbaru = null;
if ($stmtAmbil) {
    $stmtAmbil->bind_param('i', $idTarget);
    $stmtAmbil->execute();
    $resAmbil = $stmtAmbil->get_result();
    if ($resAmbil) {
        $rowTerbaru = $resAmbil->fetch_assoc();
    }
    $stmtAmbil->close();
}

$namaFinal = (string) ($rowTerbaru['nama_lengkap'] ?? $namaLengkap);
$emailFinal = (string) ($rowTerbaru['email'] ?? $email);
$telpFinal = (string) ($rowTerbaru['no_telepon'] ?? $noTelepon);
$peranFinal = strtolower(trim((string) ($rowTerbaru['peran'] ?? $peranTarget)));
$fotoFinal = (string) ($rowTerbaru['foto'] ?? ($namaFileFoto ?? ''));

if ($idTarget === $sessionId) {
    $_SESSION['nama_lengkap'] = $namaFinal;
}

balasJson([
    'status'       => 'sukses',
    'pesan'        => 'Perubahan akun ' . labelPeran($peranFinal) . ' berhasil disimpan!',
    'id_user'      => $idTarget,
    'peran'        => $peranFinal,
    'jabatan'      => labelPeran($peranFinal),
    'nama_lengkap' => $namaFinal,
    'foto_url'     => $fotoFinal !== '' ? '../../assets/uploads/profil/' . rawurlencode($fotoFinal) : '',
    'data'         => [
        'id_user'      => $idTarget,
        'nama_lengkap' => $namaFinal,
        'email'        => $emailFinal,
        'no_telepon'   => $telpFinal,
        'peran'        => $peranFinal,
        'jabatan'      => labelPeran($peranFinal),
        'foto'         => $fotoFinal
    ]
]);