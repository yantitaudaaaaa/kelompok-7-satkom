<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'operator') {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'pesan' => 'Akses ditolak. Silakan login sebagai operator.']);
    exit;
}

require_once '../../http/config/koneksi.php';
require_once '../../http/config/knn.php';

function balasJson(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$namaBulanId = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$petaBulan = [
    'januari' => 1, 'jan' => 1, 'january' => 1,
    'februari' => 2, 'feb' => 2, 'february' => 2,
    'maret' => 3, 'mar' => 3, 'march' => 3,
    'april' => 4, 'apr' => 4,
    'mei' => 5, 'may' => 5,
    'juni' => 6, 'jun' => 6, 'june' => 6,
    'juli' => 7, 'jul' => 7, 'july' => 7,
    'agustus' => 8, 'agu' => 8, 'agt' => 8, 'august' => 8, 'aug' => 8,
    'september' => 9, 'sep' => 9, 'sept' => 9,
    'oktober' => 10, 'okt' => 10, 'october' => 10, 'oct' => 10,
    'november' => 11, 'nov' => 11, 'nopember' => 11, 'nop' => 11,
    'desember' => 12, 'des' => 12, 'december' => 12, 'dec' => 12
];

function tentukanStatus(float $kwh): string {
    if ($kwh < 500) return 'Hemat';
    if ($kwh < 1000) return 'Normal';
    return 'Boros';
}

function uraikanBulanTahun(string $inputBulan, $inputTahun): array {
    $teks = strtolower(trim($inputBulan));
    $bulanAngka = 0;
    $tahunAngka = (int) ($inputTahun ?: date('Y'));

    if (preg_match('/\b(20\d{2})\b/', $teks, $mTahun)) {
        $tahunAngka = (int) $mTahun[1];
    }

    if (ctype_digit($teks)) {
        $n = (int) $teks;
        if ($n >= 1 && $n <= 12) $bulanAngka = $n;
    } else {
        $bersih = preg_replace('/\b(20\d{2})\b/', '', $teks);
        $bersih = trim($bersih);
        if (isset($petaBulan[$bersih])) {
            $bulanAngka = $petaBulan[$bersih];
        } else {
            foreach ($GLOBALS['petaBulan'] as $kunci => $val) {
                if ($bersih !== '' && strpos($bersih, $kunci) === 0) {
                    $bulanAngka = $val;
                    break;
                }
            }
        }
    }

    return [$bulanAngka, $tahunAngka];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['aksi'] ?? '') === 'list') {
    $sql = "
        SELECT
            p.id_pemakaian,
            r.nama_ruangan,
            p.bulan,
            p.tahun,
            p.pemakaian_kwh,
            DATE_FORMAT(COALESCE(p.tanggal_input, CURDATE()), '%d-%m-%Y') AS tanggal_tampil
        FROM data_tagihan p
        JOIN ruangan r ON r.id_ruangan = p.id_ruangan
        ORDER BY p.id_pemakaian DESC
    ";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan query riwayat.'], 500);
    }
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = [];
    while ($row = $res->fetch_assoc()) {
        $b = (int) ($row['bulan'] ?? 0);
        $t = (int) ($row['tahun'] ?? date('Y'));
        $labelBln = (isset($namaBulanId[$b]) ? $namaBulanId[$b] : (string) $b) . ' ' . $t;
        $rows[] = [
            'tanggal' => (string) ($row['tanggal_tampil'] ?? date('d-m-Y')),
            'ruangan' => (string) ($row['nama_ruangan'] ?? ''),
            'bulan'   => $labelBln,
            'kwh'     => (int) ($row['pemakaian_kwh'] ?? 0),
            'status'  => (string) ($row['status'] ?? '')
        ];
    }
    $stmt->close();

    balasJson(['status' => 'sukses', 'data' => $rows]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    balasJson(['status' => 'error', 'pesan' => 'Metode permintaan tidak valid.'], 405);
}

$namaRuangan = trim($_POST['ruangan'] ?? '');
$bulanInput = trim($_POST['bulan'] ?? '');
$kwhRaw = trim($_POST['kwh'] ?? '');
$tahunInput = $_POST['tahun'] ?? '';

if ($namaRuangan === '') {
    balasJson(['status' => 'error', 'pesan' => 'Harap lengkapi semua kolom.', 'field' => 'ruangan']);
}
if ($bulanInput === '') {
    balasJson(['status' => 'error', 'pesan' => 'Harap lengkapi semua kolom.', 'field' => 'bulan']);
}
if ($kwhRaw === '' || !is_numeric($kwhRaw)) {
    balasJson(['status' => 'error', 'pesan' => 'Harap lengkapi semua kolom.', 'field' => 'kwh']);
}

$kwhAngka = (float) $kwhRaw;
if ($kwhAngka < 0) {
    balasJson(['status' => 'error', 'pesan' => 'Pemakaian tidak boleh kurang dari 0.', 'field' => 'kwh']);
}

[$bulanAngka, $tahunAngka] = uraikanBulanTahun($bulanInput, $tahunInput);
if ($bulanAngka < 1 || $bulanAngka > 12) {
    balasJson(['status' => 'error', 'pesan' => 'Bulan tidak valid.', 'field' => 'bulan']);
}

$idRuangan = 0;
$stmtCari = $conn->prepare("SELECT id_ruangan, nama_ruangan FROM ruangan WHERE nama_ruangan = ? LIMIT 1");
if (!$stmtCari) {
    balasJson(['status' => 'error', 'pesan' => 'Gagal memeriksa data ruangan.'], 500);
}
$stmtCari->bind_param('s', $namaRuangan);
$stmtCari->execute();
$resCari = $stmtCari->get_result();
if ($rowRuang = $resCari->fetch_assoc()) {
    $idRuangan = (int) $rowRuang['id_ruangan'];
    $namaRuangan = (string) $rowRuang['nama_ruangan'];
}
$stmtCari->close();

if ($idRuangan <= 0) {
    $stmtInsRuang = $conn->prepare("INSERT INTO ruangan (nama_ruangan) VALUES (?)");
    if (!$stmtInsRuang) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal menambahkan ruangan baru.'], 500);
    }
    $stmtInsRuang->bind_param('s', $namaRuangan);
    if (!$stmtInsRuang->execute()) {
        $stmtInsRuang->close();
        balasJson(['status' => 'error', 'pesan' => 'Gagal menyimpan data ruangan.'], 500);
    }
    $idRuangan = (int) $conn->insert_id;
    $stmtInsRuang->close();
}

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

$labelBulan = ($namaBulanId[$bulanAngka] ?? (string) $bulanAngka) . ' ' . $tahunAngka;

balasJson([
    'status' => 'sukses',
    'pesan'  => 'Data pemakaian listrik berhasil disimpan!',
    'item'   => [
        'tanggal' => $tanggalTampil,
        'ruangan' => $namaRuangan,
        'bulan'   => $labelBulan,
        'kwh'     => $kwhSimpan,
        'status'  => $statusLabel
    ]
]);