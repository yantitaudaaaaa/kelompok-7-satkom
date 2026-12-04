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

$aksi = $_REQUEST['aksi'] ?? 'list';

if ($aksi === 'list') {
    $result = $conn->query("SELECT id_ruangan, nama_ruangan, jumlah_ac, jumlah_lampu, jumlah_smart_tv, jumlah_komputer, jumlah_laptop, jumlah_proyektor FROM ruangan ORDER BY id_ruangan ASC");
    if (!$result) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal mengambil data ruangan.'], 500);
    }

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = [
            'id'        => (int) $row['id_ruangan'],
            'name'      => $row['nama_ruangan'],
            'ac'        => (int) $row['jumlah_ac'],
            'lamps'     => (int) $row['jumlah_lampu'],
            'smart_tv'  => (int) $row['jumlah_smart_tv'],
            'komputer'  => (int) $row['jumlah_komputer'],
            'laptop'    => (int) $row['jumlah_laptop'],
            'proyektor' => (int) $row['jumlah_proyektor']
        ];
    }

    balasJson(['status' => 'sukses', 'data' => $data]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    balasJson(['status' => 'error', 'pesan' => 'Metode permintaan tidak valid.'], 405);
}

if ($aksi === 'create' || $aksi === 'update') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $nama = trim($_POST['nama_ruangan'] ?? '');
    $acRaw = trim($_POST['jumlah_ac'] ?? '');
    $lampuRaw = trim($_POST['jumlah_lampu'] ?? '');

    if ($nama === '') {
        balasJson(['status' => 'error', 'pesan' => 'Nama ruangan wajib diisi', 'field' => 'nama']);
    }

    if ($acRaw === '') {
        balasJson(['status' => 'error', 'pesan' => 'Jumlah AC wajib diisi', 'field' => 'ac']);
    }
    if (!preg_match('/^[0-9]+$/', $acRaw)) {
        balasJson(['status' => 'error', 'pesan' => 'Jumlah AC harus berupa angka bulat, minimal 0', 'field' => 'ac']);
    }

    if ($lampuRaw === '') {
        balasJson(['status' => 'error', 'pesan' => 'Jumlah lampu wajib diisi', 'field' => 'lampu']);
    }
    if (!preg_match('/^[0-9]+$/', $lampuRaw)) {
        balasJson(['status' => 'error', 'pesan' => 'Jumlah lampu harus berupa angka bulat, minimal 0', 'field' => 'lampu']);
    }

    $jumlahAc = (int) $acRaw;
    $jumlahLampu = (int) $lampuRaw;
    $jumlahTv = max(0, (int) ($_POST['jumlah_smart_tv'] ?? 0));
    $jumlahKomputer = max(0, (int) ($_POST['jumlah_komputer'] ?? 0));
    $jumlahLaptop = max(0, (int) ($_POST['jumlah_laptop'] ?? 0));
    $jumlahProyektor = max(0, (int) ($_POST['jumlah_proyektor'] ?? 0));

    // Cek duplikasi nama ruangan (case-insensitive)
    if ($aksi === 'create') {
        $stmtCek = $conn->prepare("SELECT id_ruangan FROM ruangan WHERE LOWER(nama_ruangan) = LOWER(?) LIMIT 1");
        $stmtCek->bind_param('s', $nama);
    } else {
        if ($id <= 0) {
            balasJson(['status' => 'error', 'pesan' => 'ID ruangan tidak valid.']);
        }
        $stmtCek = $conn->prepare("SELECT id_ruangan FROM ruangan WHERE LOWER(nama_ruangan) = LOWER(?) AND id_ruangan != ? LIMIT 1");
        $stmtCek->bind_param('si', $nama, $id);
    }

    if (!$stmtCek) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal memeriksa nama ruangan.'], 500);
    }

    $stmtCek->execute();
    $resCek = $stmtCek->get_result();
    $duplikat = $resCek && $resCek->num_rows > 0;
    $stmtCek->close();

    if ($duplikat) {
        balasJson(['status' => 'error', 'pesan' => 'Nama ruangan sudah ada', 'field' => 'nama']);
    }

    if ($aksi === 'create') {
        $stmtSimpan = $conn->prepare("INSERT INTO ruangan (nama_ruangan, jumlah_ac, jumlah_lampu, jumlah_smart_tv, jumlah_komputer, jumlah_laptop, jumlah_proyektor) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if (!$stmtSimpan) {
            balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan query tambah ruangan.'], 500);
        }
        $stmtSimpan->bind_param('siiiiii', $nama, $jumlahAc, $jumlahLampu, $jumlahTv, $jumlahKomputer, $jumlahLaptop, $jumlahProyektor);
        if (!$stmtSimpan->execute()) {
            $stmtSimpan->close();
            balasJson(['status' => 'error', 'pesan' => 'Gagal menambahkan ruangan.'], 500);
        }
        $newId = (int) $stmtSimpan->insert_id;
        $stmtSimpan->close();

        balasJson([
            'status' => 'sukses',
            'pesan'  => 'Ruangan berhasil ditambahkan.',
            'data'   => [
                'id'        => $newId,
                'name'      => $nama,
                'ac'        => $jumlahAc,
                'lamps'     => $jumlahLampu,
                'smart_tv'  => $jumlahTv,
                'komputer'  => $jumlahKomputer,
                'laptop'    => $jumlahLaptop,
                'proyektor' => $jumlahProyektor
            ]
        ]);
    } else {
        $stmtUpdate = $conn->prepare("UPDATE ruangan SET nama_ruangan = ?, jumlah_ac = ?, jumlah_lampu = ?, jumlah_smart_tv = ?, jumlah_komputer = ?, jumlah_laptop = ?, jumlah_proyektor = ? WHERE id_ruangan = ?");
        if (!$stmtUpdate) {
            balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan query update ruangan.'], 500);
        }
        $stmtUpdate->bind_param('siiiiiii', $nama, $jumlahAc, $jumlahLampu, $jumlahTv, $jumlahKomputer, $jumlahLaptop, $jumlahProyektor, $id);
        if (!$stmtUpdate->execute()) {
            $stmtUpdate->close();
            balasJson(['status' => 'error', 'pesan' => 'Gagal memperbarui data ruangan.'], 500);
        }
        $stmtUpdate->close();

        balasJson([
            'status' => 'sukses',
            'pesan'  => 'Data ruangan berhasil diperbarui.',
            'data'   => [
                'id'        => $id,
                'name'      => $nama,
                'ac'        => $jumlahAc,
                'lamps'     => $jumlahLampu,
                'smart_tv'  => $jumlahTv,
                'komputer'  => $jumlahKomputer,
                'laptop'    => $jumlahLaptop,
                'proyektor' => $jumlahProyektor
            ]
        ]);
    }
}

if ($aksi === 'delete') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    if ($id <= 0) {
        balasJson(['status' => 'error', 'pesan' => 'ID ruangan tidak valid.']);
    }

    $stmtHapus = $conn->prepare("DELETE FROM ruangan WHERE id_ruangan = ?");
    if (!$stmtHapus) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan query hapus ruangan.'], 500);
    }

    $stmtHapus->bind_param('i', $id);
    if (!$stmtHapus->execute()) {
        $stmtHapus->close();
        balasJson(['status' => 'error', 'pesan' => 'Gagal menghapus ruangan.'], 500);
    }
    $stmtHapus->close();

    balasJson(['status' => 'sukses', 'pesan' => 'Ruangan berhasil dihapus.']);
}

balasJson(['status' => 'error', 'pesan' => 'Aksi tidak dikenali.']);