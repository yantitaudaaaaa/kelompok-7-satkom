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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    balasJson(['status' => 'error', 'pesan' => 'Metode permintaan tidak valid.'], 405);
}

$idUser = isset($_SESSION['id_user']) ? (int) $_SESSION['id_user'] : 0;
if ($idUser <= 0) {
    balasJson(['status' => 'error', 'pesan' => 'Sesi pengguna tidak valid.']);
}

$bahasa = strtolower(trim($_POST['bahasa'] ?? 'id'));
$tema = strtolower(trim($_POST['tema'] ?? 'terang'));
$huruf = strtolower(trim($_POST['huruf'] ?? 'sedang'));
$sidebarRaw = $_POST['sidebar_otomatis'] ?? '1';
$sidebarOtomatis = ($sidebarRaw === '1' || $sidebarRaw === 'true' || $sidebarRaw === true || (int) $sidebarRaw === 1) ? 1 : 0;

if (!in_array($bahasa, ['id', 'en'], true)) {
    $bahasa = 'id';
}
if (!in_array($tema, ['terang', 'gelap'], true)) {
    $tema = 'terang';
}
if (!in_array($huruf, ['kecil', 'sedang', 'besar'], true)) {
    $huruf = 'sedang';
}

$peran = 'admin';

// Cari baris pengaturan admin ini di pengaturan_pengguna
$cek = $conn->prepare("SELECT id_pengaturan FROM pengaturan_pengguna WHERE id_user = ? AND peran = ? ORDER BY id_pengaturan DESC LIMIT 1");
if (!$cek) {
    balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan query pengaturan.'], 500);
}
$cek->bind_param('is', $idUser, $peran);
$cek->execute();
$hasilCek = $cek->get_result();
$barisCek = $hasilCek ? $hasilCek->fetch_assoc() : null;
$cek->close();

if ($barisCek) {
    $idPengaturan = (int) $barisCek['id_pengaturan'];
    $stmt = $conn->prepare("UPDATE pengaturan_pengguna SET bahasa = ?, tema = ?, ukuran_huruf = ?, sidebar_otomatis = ? WHERE id_pengaturan = ?");
    if ($stmt) {
        $stmt->bind_param('sssii', $bahasa, $tema, $huruf, $sidebarOtomatis, $idPengaturan);
    }
} else {
    $stmt = $conn->prepare("INSERT INTO pengaturan_pengguna (id_user, peran, bahasa, tema, ukuran_huruf, sidebar_otomatis) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param('issssi', $idUser, $peran, $bahasa, $tema, $huruf, $sidebarOtomatis);
    }
}

if (!$stmt) {
    balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan query pengaturan.'], 500);
}
if (!$stmt->execute()) {
    $stmt->close();
    balasJson(['status' => 'error', 'pesan' => 'Gagal menyimpan pengaturan ke database.'], 500);
}
$stmt->close();
balasJson([
    'status' => 'sukses',
    'pesan'  => 'Pengaturan Admin berhasil disimpan.',
    'data'   => [
        'bahasa'          => $bahasa,
        'tema'            => $tema,
        'huruf'           => $huruf,
        'sidebarOtomatis' => $sidebarOtomatis === 1
    ]
]);