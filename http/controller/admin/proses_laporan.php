<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'pesan' => 'Akses ditolak. Silakan login sebagai admin.']);
    exit;
}

require_once '../../http/config/koneksi.php';

$aksi = $_GET['aksi'] ?? 'list';
if ($aksi !== 'list') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'pesan' => 'Aksi tidak dikenali.']);
    exit;
}

$sql = "
    SELECT
        r.id_ruangan,
        r.nama_ruangan,
        p.bulan,
        p.tahun,
        SUBSTRING_INDEX(GROUP_CONCAT(p.status ORDER BY p.id_pemakaian DESC), ',', 1) AS status_terbaru,
        COALESCE(SUM(p.pemakaian_kwh), 0) AS total_kwh
    FROM data_tagihan p
    JOIN ruangan r ON r.id_ruangan = p.id_ruangan
    GROUP BY r.id_ruangan, r.nama_ruangan, p.tahun, p.bulan
    ORDER BY p.tahun DESC, p.bulan DESC, r.id_ruangan ASC
";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'pesan' => 'Gagal menyiapkan query laporan.']);
    exit;
}

$stmt->execute();
$res = $stmt->get_result();

$data = [];
while ($row = $res->fetch_assoc()) {
    $data[] = [
        'id_ruangan'   => (int) $row['id_ruangan'],
        'nama_ruangan' => (string) $row['nama_ruangan'],
        'bulan'        => (int) $row['bulan'],
        'tahun'        => (int) $row['tahun'],
        'total_kwh'    => (int) $row['total_kwh'],
        'status'       => (string) ($row['status_terbaru'] ?? '')

    ];
}
$stmt->close();

echo json_encode(['status' => 'sukses', 'data' => $data]);