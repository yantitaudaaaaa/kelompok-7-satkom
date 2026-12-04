<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'pesan' => 'Akses ditolak. Silakan login sebagai admin.']);
    exit;
}

require_once '../../http/config/koneksi.php';
require_once __DIR__ . '/../../config/knn.php';

function balasJson(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$aksi = $_REQUEST['aksi'] ?? 'list';

if ($aksi === 'list') {
    $bulanSingkatMap = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];

    $sql = "
        SELECT p.id_pemakaian, p.bulan, p.tahun, p.pemakaian_kwh, r.nama_ruangan
        FROM data_tagihan p
        JOIN ruangan r ON r.id_ruangan = p.id_ruangan
        ORDER BY p.tahun DESC, p.bulan DESC, p.id_pemakaian DESC
    ";
    $res = $conn->query($sql);
    if (!$res) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal mengambil data tagihan.'], 500);
    }

    $data = [];
    while ($row = $res->fetch_assoc()) {
        $b = (int) $row['bulan'];
        $t = (int) $row['tahun'];
        $data[] = [
            'id'      => (int) $row['id_pemakaian'],
            'bulan'   => ($bulanSingkatMap[$b] ?? (string) $b) . '-' . $t,
            'ruangan' => $row['nama_ruangan'],
            'kwh'     => (int) $row['pemakaian_kwh']
        ];
    }

    balasJson(['status' => 'sukses', 'data' => $data]);
}
if ($aksi === 'tambah') {
    $namaRuangan = trim($_POST['ruangan'] ?? '');
    $bulan = (int) ($_POST['bulan'] ?? 0);
    $tahun = (int) ($_POST['tahun'] ?? date('Y'));
    $kwhRaw = trim($_POST['kwh'] ?? '');

    if ($namaRuangan === '') {
        balasJson(['status' => 'error', 'pesan' => 'Ruangan wajib dipilih.']);
    }
    if ($bulan < 1 || $bulan > 12) {
        balasJson(['status' => 'error', 'pesan' => 'Bulan tidak valid.']);
    }
    if ($tahun < 2000 || $tahun > 2100) {
        balasJson(['status' => 'error', 'pesan' => 'Tahun tidak valid.']);
    }
    if ($kwhRaw === '' || !preg_match('/^[0-9]+$/', $kwhRaw)) {
        balasJson(['status' => 'error', 'pesan' => 'Pemakaian harus berupa angka bulat, minimal 0.']);
    }
    $kwh = (int) $kwhRaw;

    // Cari ruangan
    $stmt = $conn->prepare("SELECT id_ruangan FROM ruangan WHERE nama_ruangan = ? LIMIT 1");
    if (!$stmt) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal memeriksa ruangan.'], 500);
    }
    $stmt->bind_param('s', $namaRuangan);
    $stmt->execute();
    $resRuang = $stmt->get_result();
    $rowRuang = $resRuang ? $resRuang->fetch_assoc() : null;
    $stmt->close();

    if (!$rowRuang) {
        balasJson(['status' => 'error', 'pesan' => 'Ruangan tidak ditemukan.']);
    }
    $idRuangan = (int) $rowRuang['id_ruangan'];

    // Cegah tagihan ganda untuk ruangan, bulan, dan tahun yang sama
    $stmt = $conn->prepare("SELECT id_pemakaian FROM data_tagihan WHERE id_ruangan = ? AND bulan = ? AND tahun = ? LIMIT 1");
    if (!$stmt) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal memeriksa data tagihan.'], 500);
    }
    $stmt->bind_param('iii', $idRuangan, $bulan, $tahun);
    $stmt->execute();
    $resCek = $stmt->get_result();
    $sudahAda = $resCek && $resCek->num_rows > 0;
    $stmt->close();

    if ($sudahAda) {
        balasJson(['status' => 'error', 'pesan' => 'Tagihan ruangan ini untuk bulan tersebut sudah ada.']);
    }

    // Status ditentukan KNN
    [$acR, $lampuR, $perangkatR] = ambilFiturRuangan($conn, $idRuangan);
    $statusKnn = klasifikasiKnn($conn, (float) $kwh, $acR, $lampuR, $perangkatR);

    $tanggalInput = date('Y-m-d');
    $idPetugas = (int) ($_SESSION['id_user'] ?? 0);

    $stmt = $conn->prepare("INSERT INTO data_tagihan (id_ruangan, bulan, tahun, pemakaian_kwh, tanggal_input, status, input_oleh) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan query simpan tagihan.'], 500);
    }
    $stmt->bind_param('iiiissi', $idRuangan, $bulan, $tahun, $kwh, $tanggalInput, $statusKnn, $idPetugas);
    if (!$stmt->execute()) {
        $stmt->close();
        balasJson(['status' => 'error', 'pesan' => 'Gagal menyimpan data tagihan.'], 500);
    }
    $stmt->close();

    balasJson([
        'status' => 'sukses',
        'pesan'  => 'Data tagihan berhasil disimpan.',
        'item'   => ['status' => $statusKnn]
    ]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    balasJson(['status' => 'error', 'pesan' => 'Metode permintaan tidak valid.'], 405);
}

if ($aksi === 'simpan_analisis') {
    $ruangan = trim($_POST['ruangan'] ?? '');
    $bulan = trim($_POST['bulan'] ?? '');
    $pemakaian = trim($_POST['pemakaian'] ?? '');
    $jumlahData = isset($_POST['jumlah_data']) ? max(0, (int) $_POST['jumlah_data']) : 0;
    $totalKwh = isset($_POST['total_kwh']) ? max(0, (int) $_POST['total_kwh']) : 0;
    $idUser = isset($_SESSION['id_user']) ? (int) $_SESSION['id_user'] : null;

    $stmt = $conn->prepare(
        "INSERT INTO analisis_tagihan (id_user, filter_ruangan, filter_bulan, filter_pemakaian, jumlah_data, total_kwh)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    if (!$stmt) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan query analisis tagihan.'], 500);
    }

    $stmt->bind_param('isssii', $idUser, $ruangan, $bulan, $pemakaian, $jumlahData, $totalKwh);
    if (!$stmt->execute()) {
        $stmt->close();
        balasJson(['status' => 'error', 'pesan' => 'Gagal menyimpan hasil analisis.'], 500);
    }
    $stmt->close();

    balasJson(['status' => 'sukses', 'pesan' => 'Hasil analisis berhasil disimpan.']);
}

balasJson(['status' => 'error', 'pesan' => 'Aksi tidak dikenali.']);