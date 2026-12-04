<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'pesan' => 'Akses ditolak. Silakan login sebagai admin.']);
    exit;
}

require_once '../../http/config/koneksi.php';

function balasJson(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$idUser = isset($_SESSION['id_user']) ? (int) $_SESSION['id_user'] : 0;
if ($idUser <= 0) {
    balasJson(['status' => 'error', 'pesan' => 'Sesi pengguna tidak valid.']);
}

$folderUpload = __DIR__ . '/../../assets/uploads/profil';
$baseUrlFoto  = '/sistem-listrik/assets/uploads/profil/';

function ambilUserSaatIni(mysqli $conn, int $idUser): ?array {
    $stmt = $conn->prepare("SELECT id_user, username, password, foto FROM users WHERE id_user = ? LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param('i', $idUser);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ?: null;
}

function hapusFileFotoFisik(string $folderUpload, ?string $namaFile): void {
    if (!$namaFile) return;
    $bersih = basename($namaFile);
    $path = $folderUpload . '/' . $bersih;
    if (is_file($path)) {
        @unlink($path);
    }
}

$user = ambilUserSaatIni($conn, $idUser);
if (!$user) {
    balasJson(['status' => 'error', 'pesan' => 'Data akun tidak ditemukan.'], 404);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $fotoFile = !empty($user['foto']) ? basename((string) $user['foto']) : '';
    $fotoUrl  = $fotoFile !== '' ? ($baseUrlFoto . rawurlencode($fotoFile)) : '';
    $username = (string) ($user['username'] ?? 'admin');

    $_SESSION['username'] = $username;
    $_SESSION['nama_lengkap'] = $username;
    $_SESSION['foto_profil'] = $fotoFile;

    balasJson([
        'status'       => 'sukses',
        'username'     => $username,
        'nama'         => $username,
        'nama_lengkap' => $username,
        'foto_url'     => $fotoUrl,
        'hapus_foto'   => ($fotoUrl === '')
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    balasJson(['status' => 'error', 'pesan' => 'Metode permintaan tidak valid.'], 405);
}

$aksi = trim($_POST['aksi'] ?? '');

if ($aksi === 'ganti_foto') {
    if (!isset($_FILES['foto']) || !is_array($_FILES['foto']) || ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        balasJson(['status' => 'error', 'pesan' => 'Silakan pilih gambar JPG atau PNG.']);
    }

    $ukuran = (int) ($_FILES['foto']['size'] ?? 0);
    if ($ukuran > 2 * 1024 * 1024) {
        balasJson(['status' => 'error', 'pesan' => 'Ukuran foto maksimal 2 MB.']);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES['foto']['tmp_name']);
    $ekstensiMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png'
    ];
    if (!isset($ekstensiMap[$mime])) {
        balasJson(['status' => 'error', 'pesan' => 'Silakan pilih gambar JPG atau PNG.']);
    }

    if (!is_dir($folderUpload)) {
        mkdir($folderUpload, 0775, true);
    }

    $namaBaru = 'profil_' . $idUser . '_' . bin2hex(random_bytes(6)) . '.' . $ekstensiMap[$mime];
    $tujuan = $folderUpload . '/' . $namaBaru;

    if (!move_uploaded_file($_FILES['foto']['tmp_name'], $tujuan)) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal mengunggah foto profil.'], 500);
    }

    $fotoLama = $user['foto'] ?? null;

    $stmt = $conn->prepare("UPDATE users SET foto = ? WHERE id_user = ?");
    if (!$stmt) {
        hapusFileFotoFisik($folderUpload, $namaBaru);
        balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan query foto profil.'], 500);
    }
    $stmt->bind_param('si', $namaBaru, $idUser);
    if (!$stmt->execute()) {
        $stmt->close();
        hapusFileFotoFisik($folderUpload, $namaBaru);
        balasJson(['status' => 'error', 'pesan' => 'Gagal menyimpan foto profil ke database.'], 500);
    }
    $stmt->close();

    if ($fotoLama && basename($fotoLama) !== $namaBaru) {
        hapusFileFotoFisik($folderUpload, $fotoLama);
    }

    $_SESSION['foto_profil'] = $namaBaru;

    balasJson([
        'status'     => 'sukses',
        'pesan'      => 'Foto profil berhasil diganti.',
        'foto_url'   => $baseUrlFoto . rawurlencode($namaBaru),
        'hapus_foto' => false
    ]);
}

if ($aksi === 'hapus_foto') {
    $fotoLama = $user['foto'] ?? null;

    $stmt = $conn->prepare("UPDATE users SET foto = NULL WHERE id_user = ?");
    if (!$stmt) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan query hapus foto.'], 500);
    }
    $stmt->bind_param('i', $idUser);
    if (!$stmt->execute()) {
        $stmt->close();
        balasJson(['status' => 'error', 'pesan' => 'Gagal menghapus foto profil.'], 500);
    }
    $stmt->close();

    hapusFileFotoFisik($folderUpload, $fotoLama);
    $_SESSION['foto_profil'] = '';

    balasJson([
        'status'     => 'sukses',
        'pesan'      => 'Foto profil berhasil dihapus.',
        'foto_url'   => '',
        'hapus_foto' => true
    ]);
}

if ($aksi === 'ganti_username') {
    $usernameBaru = trim($_POST['username_baru'] ?? '');
    $kataSandi = $_POST['password'] ?? ($_POST['kata_sandi'] ?? '');
    $usernameSaatIni = (string) ($user['username'] ?? '');

    if ($usernameBaru === '') {
        balasJson(['status' => 'error', 'pesan' => 'Username baru wajib diisi.', 'field' => 'usernameBaru']);
    }
    if (!preg_match('/^[A-Za-z0-9._]{4,20}$/', $usernameBaru)) {
        balasJson(['status' => 'error', 'pesan' => 'Username harus 4–20 karakter: huruf, angka, titik, atau garis bawah.', 'field' => 'usernameBaru']);
    }
    if (strtolower($usernameBaru) === strtolower($usernameSaatIni)) {
        balasJson(['status' => 'error', 'pesan' => 'Username baru tidak boleh sama dengan username saat ini.', 'field' => 'usernameBaru']);
    }
    if ($kataSandi === '') {
        balasJson(['status' => 'error', 'pesan' => 'Kata sandi wajib diisi.', 'field' => 'usernamePass']);
    }

    $hashDb = (string) ($user['password'] ?? '');
    if (!password_verify($kataSandi, $hashDb)) {
        balasJson(['status' => 'error', 'pesan' => 'Kata sandi konfirmasi tidak sesuai.', 'field' => 'usernamePass']);
    }

    $stmtCek = $conn->prepare("SELECT id_user FROM users WHERE LOWER(username) = LOWER(?) AND id_user != ? LIMIT 1");
    if (!$stmtCek) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal memeriksa ketersediaan username.'], 500);
    }
    $stmtCek->bind_param('si', $usernameBaru, $idUser);
    $stmtCek->execute();
    $resCek = $stmtCek->get_result();
    $sudahDipakai = $resCek && $resCek->num_rows > 0;
    $stmtCek->close();

    if ($sudahDipakai) {
        balasJson(['status' => 'error', 'pesan' => 'Username sudah digunakan oleh akun lain.', 'field' => 'usernameBaru']);
    }

    $stmtUpdate = $conn->prepare("UPDATE users SET username = ? WHERE id_user = ?");
    if (!$stmtUpdate) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan query ganti username.'], 500);
    }
    $stmtUpdate->bind_param('si', $usernameBaru, $idUser);
    if (!$stmtUpdate->execute()) {
        $stmtUpdate->close();
        balasJson(['status' => 'error', 'pesan' => 'Gagal memperbarui username.'], 500);
    }
    $stmtUpdate->close();

    $_SESSION['username'] = $usernameBaru;
    $_SESSION['nama_lengkap'] = $usernameBaru;

    balasJson([
        'status'       => 'sukses',
        'pesan'        => 'Username berhasil diganti.',
        'username'     => $usernameBaru,
        'nama'         => $usernameBaru,
        'nama_lengkap' => $usernameBaru
    ]);
}

if ($aksi === 'ganti_password') {
    $sandiLama = $_POST['password_lama'] ?? ($_POST['kata_sandi_lama'] ?? '');
    $sandiBaru = $_POST['password_baru'] ?? ($_POST['kata_sandi_baru'] ?? '');
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if ($sandiLama === '') {
        balasJson(['status' => 'error', 'pesan' => 'Kata sandi lama wajib diisi.', 'field' => 'lama']);
    }
    if ($sandiBaru === '') {
        balasJson(['status' => 'error', 'pesan' => 'Kata sandi baru wajib diisi.', 'field' => 'baru']);
    }
    if (strlen($sandiBaru) < 8) {
        balasJson(['status' => 'error', 'pesan' => 'Kata sandi baru minimal 8 karakter.', 'field' => 'baru']);
    }
    if ($sandiBaru === $sandiLama) {
        balasJson(['status' => 'error', 'pesan' => 'Kata sandi baru tidak boleh sama dengan kata sandi lama.', 'field' => 'baru']);
    }
    if ($konfirmasi === '') {
        balasJson(['status' => 'error', 'pesan' => 'Konfirmasi kata sandi wajib diisi.', 'field' => 'konfirmasi']);
    }
    if ($sandiBaru !== $konfirmasi) {
        balasJson(['status' => 'error', 'pesan' => 'Konfirmasi kata sandi tidak sesuai.', 'field' => 'konfirmasi']);
    }

    $hashDb = (string) ($user['password'] ?? '');
    if (!password_verify($sandiLama, $hashDb)) {
        balasJson(['status' => 'error', 'pesan' => 'Kata sandi lama tidak sesuai.', 'field' => 'lama']);
    }

    $hashBaru = password_hash($sandiBaru, PASSWORD_DEFAULT);
    $stmtUpdate = $conn->prepare("UPDATE users SET password = ? WHERE id_user = ?");
    if (!$stmtUpdate) {
        balasJson(['status' => 'error', 'pesan' => 'Gagal menyiapkan query ganti kata sandi.'], 500);
    }
    $stmtUpdate->bind_param('si', $hashBaru, $idUser);
    if (!$stmtUpdate->execute()) {
        $stmtUpdate->close();
        balasJson(['status' => 'error', 'pesan' => 'Gagal memperbarui kata sandi.'], 500);
    }
    $stmtUpdate->close();

    balasJson([
        'status' => 'sukses',
        'pesan'  => 'Kata sandi berhasil diganti.'
    ]);
}

balasJson(['status' => 'error', 'pesan' => 'Aksi tidak dikenali.']);