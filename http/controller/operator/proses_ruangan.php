<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'operator') {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'pesan' => 'Akses ditolak. Silakan login sebagai operator.']);
    exit;
}

require_once '../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'pesan' => 'Metode permintaan tidak valid.']);
    exit;
}

$aksi = (string) ($_POST['aksi'] ?? '');

if ($aksi === 'tambah') {
    $nama = trim((string) ($_POST['nama'] ?? ''));
    $ac = (int) ($_POST['ac'] ?? -1);
    $lampu = (int) ($_POST['lampu'] ?? -1);
    $tv = max(0, (int) ($_POST['smart_tv'] ?? 0));
    $komputer = max(0, (int) ($_POST['komputer'] ?? 0));
    $laptop = max(0, (int) ($_POST['laptop'] ?? 0));
    $proyektor = max(0, (int) ($_POST['proyektor'] ?? 0));
    $peralatanLain = trim((string) ($_POST['peralatan_lain'] ?? ''));

    if ($nama === '' || $ac < 0 || $lampu < 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'pesan' => 'Data ruangan tidak valid.']);
        exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO ruangan (nama_ruangan, jumlah_ac, jumlah_lampu, jumlah_smart_tv, jumlah_komputer, jumlah_laptop, jumlah_proyektor, peralatan_lain)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'pesan' => 'Gagal menyiapkan query tambah ruangan: ' . $conn->error]);
        exit;
    }

    // 8 parameter: s, i, i, i, i, i, i, s -> 'siiiiiss'
    $stmt->bind_param('siiiiiss', $nama, $ac, $lampu, $tv, $komputer, $laptop, $proyektor, $peralatanLain);
    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'pesan' => 'Gagal menyimpan data ruangan ke database: ' . $err]);
        exit;
    }

    $newId = (int) $conn->insert_id;
    $stmt->close();

    echo json_encode([
        'status' => 'sukses',
        'pesan' => 'Data ruangan berhasil ditambahkan.',
        'id' => $newId
    ]);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'pesan' => 'ID ruangan tidak valid.']);
    exit;
}

if ($aksi === 'edit') {
    $nama = trim((string) ($_POST['nama'] ?? ''));
    $ac = (int) ($_POST['ac'] ?? -1);
    $lampu = (int) ($_POST['lampu'] ?? -1);
    $tv = max(0, (int) ($_POST['smart_tv'] ?? 0));
    $komputer = max(0, (int) ($_POST['komputer'] ?? 0));
    $laptop = max(0, (int) ($_POST['laptop'] ?? 0));
    $proyektor = max(0, (int) ($_POST['proyektor'] ?? 0));
    $peralatanLain = trim((string) ($_POST['peralatan_lain'] ?? ''));

    if ($nama === '' || $ac < 0 || $lampu < 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'pesan' => 'Data ruangan tidak valid.']);
        exit;
    }

    $stmt = $conn->prepare(
        "UPDATE ruangan
         SET nama_ruangan = ?, jumlah_ac = ?, jumlah_lampu = ?, jumlah_smart_tv = ?, jumlah_komputer = ?, jumlah_laptop = ?, jumlah_proyektor = ?, peralatan_lain = ?
         WHERE id_ruangan = ?"
    );
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'pesan' => 'Gagal menyiapkan query edit ruangan: ' . $conn->error]);
        exit;
    }

    // 9 parameter: s, i, i, i, i, i, i, s, i -> 'siiiiiisi'
    $stmt->bind_param('siiiiiisi', $nama, $ac, $lampu, $tv, $komputer, $laptop, $proyektor, $peralatanLain, $id);
    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'pesan' => 'Gagal memperbarui data ruangan di database: ' . $err]);
        exit;
    }
    $stmt->close();

    echo json_encode(['status' => 'sukses', 'pesan' => 'Data ruangan berhasil diperbarui.']);
    exit;
}

if ($aksi === 'hapus') {
    $stmt = $conn->prepare("DELETE FROM ruangan WHERE id_ruangan = ?");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'pesan' => 'Gagal menyiapkan query hapus ruangan: ' . $conn->error]);
        exit;
    }

    $stmt->bind_param('i', $id);
    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'pesan' => 'Gagal menghapus data ruangan di database: ' . $err]);
        exit;
    }
    $stmt->close();

    echo json_encode(['status' => 'sukses', 'pesan' => 'Data ruangan berhasil dihapus.']);
    exit;
}

http_response_code(400);
echo json_encode(['status' => 'error', 'pesan' => 'Aksi tidak dikenali.']);