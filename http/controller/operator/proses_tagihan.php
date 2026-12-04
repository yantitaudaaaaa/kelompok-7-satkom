<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'operator') {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'pesan' => 'Akses ditolak. Silakan login sebagai operator.']);
    exit;
}

require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../config/knn.php';

function balasJson(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$singkatanBulanId = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

$petaBulan = [
    'jan' => 1, 'januari' => 1, 'january' => 1,
    'feb' => 2, 'februari' => 2, 'february' => 2,
    'mar' => 3, 'maret' => 3, 'march' => 3,
    'apr' => 4, 'april' => 4,
    'mei' => 5, 'may' => 5,
    'jun' => 6, 'juni' => 6, 'june' => 6,
    'jul' => 7, 'juli' => 7, 'july' => 7,
    'agu' => 8, 'aug' => 8, 'agustus' => 8, 'august' => 8,
    'sep' => 9, 'september' => 9,
    'okt' => 10, 'oct' => 10, 'oktober' => 10, 'october' => 10,
    'nov' => 11, 'november' => 11,
    'des' => 12, 'dec' => 12, 'desember' => 12, 'december' => 12
];

function tentukanStatus(int $kwh): string {
    if ($kwh < 500) return 'Hemat';
    if ($kwh < 1000) return 'Normal';
    return 'Boros';
}

function uraikanBulanTahunTagihan(string $teks): array {
    $bersih = strtolower(trim($teks));
    $tahun = (int) date('Y');
    if (preg_match('/\b(20\d{2})\b/', $bersih, $mThn)) {
        $tahun = (int) $mThn[1];
        $bersih = trim(preg_replace('/\b(20\d{2})\b/', '', $bersih), " \t\n\r\0\x0B-_/");
    }

    $bulan = $GLOBALS['petaBulan'][$bersih] ?? 0;
    if ($bulan === 0) {
        foreach ($GLOBALS['petaBulan'] as $k => $val) {
            if ($bersih !== '' && strpos($bersih, $k) === 0) {
                $bulan = $val;
                break;
            }
        }
    }
    return [$bulan, $tahun];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['aksi'] ?? '') === 'list') {
    $rows = [];
    $stmt = $conn->prepare("
        SELECT p.id_pemakaian, r.nama_ruangan, p.bulan, p.tahun, p.pemakaian_kwh, p.status
        FROM data_tagihan p
        JOIN ruangan r ON r.id_ruangan = p.id_ruangan
        ORDER BY p.tahun DESC, p.bulan DESC, p.id_pemakaian DESC
    ");
    if ($stmt) {
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $b = (int) ($row['bulan'] ?? 0);
            $t = (int) ($row['tahun'] ?? date('Y'));
            $kwh = (int) ($row['pemakaian_kwh'] ?? 0);
            $rows[] = [
                'id'      => (int) ($row['id_pemakaian'] ?? 0),
                'bulan'   => ($singkatanBulanId[$b] ?? (string) $b) . '-' . $t,
                'ruangan' => (string) ($row['nama_ruangan'] ?? ''),
                'kwh'     => $kwh,
                'status'  => (($row['status'] ?? '') !== '') ? $row['status'] : tentukanStatus($kwh)
            ];
        }
        $stmt->close();
    }
    balasJson(['status' => 'sukses', 'data' => $rows]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    balasJson(['status' => 'error', 'pesan' => 'Metode permintaan tidak valid.'], 405);
}

$aksi = trim($_POST['aksi'] ?? '');

if ($aksi === 'update') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $bulanTeks = trim($_POST['bulan'] ?? '');
    $namaRuangan = trim($_POST['ruangan'] ?? '');
    $kwhRaw = trim($_POST['kwh'] ?? '');

    if ($kwhRaw === '') {
        balasJson(['status' => 'error', 'pesan' => 'Pemakaian wajib diisi', 'field' => 'kwh']);
    }
    if (!preg_match('/^[0-9]+$/', $kwhRaw)) {
        balasJson(['status' => 'error', 'pesan' => 'Pemakaian harus berupa angka bulat, minimal 0', 'field' => 'kwh']);
    }

    $kwh = (int) $kwhRaw;
    [$bulanAngka, $tahunAngka] = uraikanBulanTahunTagihan($bulanTeks);
    if ($bulanAngka < 1 || $bulanAngka > 12) {
        balasJson(['status' => 'error', 'pesan' => 'Bulan tagihan tidak valid.']);
    }

    if ($namaRuangan === '') {
        balasJson(['status' => 'error', 'pesan' => 'Nama ruangan wajib diisi.']);
    }

    $idRuangan = 0;
    $stmtRuang = $conn->prepare("SELECT id_ruangan FROM ruangan WHERE nama_ruangan = ? LIMIT 1");
    if ($stmtRuang) {
        $stmtRuang->bind_param('s', $namaRuangan);
        $stmtRuang->execute();
        $resRuang = $stmtRuang->get_result();
        if ($r = $resRuang->fetch_assoc()) {
            $idRuangan = (int) $r['id_ruangan'];
        }
        $stmtRuang->close();
    }

    if ($idRuangan <= 0) {
        $stmtInsRuang = $conn->prepare("INSERT INTO ruangan (nama_ruangan) VALUES (?)");
        if ($stmtInsRuang) {
            $stmtInsRuang->bind_param('s', $namaRuangan);
            if ($stmtInsRuang->execute()) {
                $idRuangan = (int) $conn->insert_id;
            }
            $stmtInsRuang->close();
        }
    }

    if ($idRuangan <= 0) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal memproses data ruangan.'], 500);
    }

    // Status ditentukan KNN (bukan input manual)
    [$acR, $lampuR, $perangkatR] = ambilFiturRuangan($conn, $idRuangan);
    $statusFinal = klasifikasiKnn($conn, (float) $kwh, $acR, $lampuR, $perangkatR);
    $idPetugas = (int) ($_SESSION['id_user'] ?? 0);

    if ($id > 0) {
        $stmtUpd = $conn->prepare("UPDATE data_tagihan SET id_ruangan = ?, bulan = ?, tahun = ?, pemakaian_kwh = ?, status = ?, input_oleh = ? WHERE id_pemakaian = ?");
        if (!$stmtUpd) {
            balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan query pembaruan tagihan.'], 500);
        }
        $stmtUpd->bind_param('iiiisii', $idRuangan, $bulanAngka, $tahunAngka, $kwh, $statusFinal, $idPetugas, $id);
        if (!$stmtUpd->execute()) {
            $stmtUpd->close();
            balasJson(['status' => 'error', 'pesan' => 'Gagal memperbarui data tagihan.'], 500);
        }
        $stmtUpd->close();
    } else {
        $stmtIns = $conn->prepare("INSERT INTO data_tagihan (id_ruangan, bulan, tahun, pemakaian_kwh, status, input_oleh) VALUES (?, ?, ?, ?, ?, ?)");
        if (!$stmtIns) {
            balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan query simpan tagihan.'], 500);
        }
        $stmtIns->bind_param('iiiisi', $idRuangan, $bulanAngka, $tahunAngka, $kwh, $statusFinal, $idPetugas);
        if (!$stmtIns->execute()) {
            $stmtIns->close();
            balasJson(['status' => 'error', 'pesan' => 'Gagal menyimpan data tagihan.'], 500);
        }
        $id = (int) $conn->insert_id;
        $stmtIns->close();
    }

    balasJson([
        'status' => 'sukses',
        'pesan'  => 'Data tagihan berhasil diperbarui.',
        'item'   => [
            'id'      => $id,
            'bulan'   => ($singkatanBulanId[$bulanAngka] ?? (string) $bulanAngka) . '-' . $tahunAngka,
            'ruangan' => $namaRuangan,
            'kwh'     => $kwh,
            'status'  => $statusFinal
        ]
    ]);
}

if ($aksi === 'delete') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    if ($id > 0) {
        $stmtDel = $conn->prepare("DELETE FROM data_tagihan WHERE id_pemakaian = ?");
        if (!$stmtDel) {
            balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan query hapus tagihan.'], 500);
        }
        $stmtDel->bind_param('i', $id);
        if (!$stmtDel->execute()) {
            $stmtDel->close();
            balasJson(['status' => 'error', 'pesan' => 'Gagal menghapus data tagihan.'], 500);
        }
        $stmtDel->close();
    }

    balasJson([
        'status' => 'sukses',
        'pesan'  => 'Data tagihan berhasil dihapus.'
    ]);
}

balasJson(['status' => 'error', 'pesan' => 'Aksi tidak dikenali.']);