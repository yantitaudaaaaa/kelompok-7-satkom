<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'operator') {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'pesan' => 'Akses ditolak. Silakan login sebagai operator.']);
    exit;
}

require_once __DIR__ . '/../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'pesan' => 'Metode permintaan tidak valid.']);
    exit;
}

$idUser = (int) ($_SESSION['id_user'] ?? $_SESSION['id'] ?? 0);
$bahasa = in_array(($_POST['bahasa'] ?? 'id'), ['id', 'en'], true) ? $_POST['bahasa'] : 'id';
$tema = in_array(($_POST['tema'] ?? 'terang'), ['terang', 'gelap'], true) ? $_POST['tema'] : 'terang';
$huruf = in_array(($_POST['huruf'] ?? 'sedang'), ['kecil', 'sedang', 'besar'], true) ? $_POST['huruf'] : 'sedang';
$sidebarOtomatis = (($_POST['sidebarOtomatis'] ?? '1') === '1' || ($_POST['sidebarOtomatis'] ?? '') === 'true') ? 1 : 0;

$conn->query("
    CREATE TABLE IF NOT EXISTS `pengaturan_pengguna` (
      `id_pengaturan` INT NOT NULL AUTO_INCREMENT,
      `id_user` INT NOT NULL DEFAULT 0,
      `peran` VARCHAR(20) NOT NULL DEFAULT 'operator',
      `bahasa` VARCHAR(10) NOT NULL DEFAULT 'id',
      `tema` VARCHAR(20) NOT NULL DEFAULT 'terang',
      `ukuran_huruf` VARCHAR(20) NOT NULL DEFAULT 'sedang',
      `sidebar_otomatis` TINYINT(1) NOT NULL DEFAULT 1,
      PRIMARY KEY (`id_pengaturan`),
      UNIQUE KEY `uniq_user_peran` (`id_user`, `peran`)
    )
");

$stmt = $conn->prepare("
    INSERT INTO pengaturan_pengguna (id_user, peran, bahasa, tema, ukuran_huruf, sidebar_otomatis)
    VALUES (?, 'operator', ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        bahasa = VALUES(bahasa),
        tema = VALUES(tema),
        ukuran_huruf = VALUES(ukuran_huruf),
        sidebar_otomatis = VALUES(sidebar_otomatis)
");

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'pesan' => 'Gagal menyiapkan query pengaturan.']);
    exit;
}

$stmt->bind_param('isssi', $idUser, $bahasa, $tema, $huruf, $sidebarOtomatis);
if (!$stmt->execute()) {
    $stmt->close();
    http_response_code(500);
    echo json_encode(['status' => 'error', 'pesan' => 'Gagal menyimpan pengaturan ke database.']);
    exit;
}
$stmt->close();

$_SESSION['bahasa'] = $bahasa;

echo json_encode([
    'status' => 'sukses',
    'pesan' => 'Pengaturan Operator berhasil disimpan.',
    'data' => [
        'bahasa' => $bahasa,
        'tema' => $tema,
        'huruf' => $huruf,
        'sidebarOtomatis' => $sidebarOtomatis === 1
    ]
]);