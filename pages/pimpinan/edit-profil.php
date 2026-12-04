<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'pimpinan') {
    header("Location: ../auth/login.php");
    exit;
}

require_once '../../http/config/koneksi.php';

$idUser = (int) ($_SESSION['id_user'] ?? $_SESSION['id'] ?? $_SESSION['user_id'] ?? 0);
$usernameDb = (string) ($_SESSION['username'] ?? 'pimpinan');
$namaDb = (string) ($_SESSION['nama_lengkap'] ?? $_SESSION['nama'] ?? 'Pimpinan');
$fotoDb = (string) ($_SESSION['foto'] ?? '');

$tabelAktif = '';
$kolomIdAktif = '';
$kolomNamaAktif = '';
$kolomPassAktif = '';
$kolomFotoAktif = '';

if (isset($conn) && $conn instanceof mysqli) {
    $kandidatTabel = [
        ['users', 'id_user'],
        ['users', 'id'],
        ['pengguna', 'id_pengguna'],
        ['pengguna', 'id'],
    ];

    foreach ($kandidatTabel as [$tbl, $colId]) {
        $cekKolom = @$conn->query("SHOW COLUMNS FROM `$tbl`");
        if (!$cekKolom) {
            continue;
        }

        $daftarKolom = [];
        while ($c = $cekKolom->fetch_assoc()) {
            $daftarKolom[] = strtolower((string) ($c['Field'] ?? ''));
        }
        if (!in_array($colId, $daftarKolom, true)) {
            continue;
        }

        $tabelAktif = $tbl;
        $kolomIdAktif = $colId;

        foreach (['nama_lengkap', 'nama'] as $kn) {
            if (in_array($kn, $daftarKolom, true)) {
                $kolomNamaAktif = $kn;
                break;
            }
        }
        foreach (['password', 'kata_sandi', 'pass'] as $kp) {
            if (in_array($kp, $daftarKolom, true)) {
                $kolomPassAktif = $kp;
                break;
            }
        }
        foreach (['foto', 'foto_profil', 'avatar'] as $kf) {
            if (in_array($kf, $daftarKolom, true)) {
                $kolomFotoAktif = $kf;
                break;
            }
        }

        // Jika idUser belum terbaca di session, coba cari berdasarkan username atau peran pimpinan
        if ($idUser <= 0 && in_array('username', $daftarKolom, true)) {
            $stmtCari = @$conn->prepare("SELECT `$kolomIdAktif` AS uid FROM `$tabelAktif` WHERE username = ? LIMIT 1");
            if ($stmtCari) {
                $stmtCari->bind_param('s', $usernameDb);
                if ($stmtCari->execute()) {
                    $rCari = $stmtCari->get_result()->fetch_assoc();
                    if ($rCari && !empty($rCari['uid'])) {
                        $idUser = (int) $rCari['uid'];
                    }
                }
                $stmtCari->close();
            }
        }

        if ($idUser > 0) {
            $cols = ['username'];
            if ($kolomNamaAktif !== '') $cols[] = "`$kolomNamaAktif` AS nama_val";
            if ($kolomFotoAktif !== '') $cols[] = "`$kolomFotoAktif` AS foto_val";

            $stmt = @$conn->prepare("SELECT " . implode(', ', $cols) . " FROM `$tabelAktif` WHERE `$kolomIdAktif` = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('i', $idUser);
                if ($stmt->execute()) {
                    $row = $stmt->get_result()->fetch_assoc();
                    if ($row) {
                        if (!empty($row['username'])) {
                            $usernameDb = (string) $row['username'];
                            $_SESSION['username'] = $usernameDb;
                        }
                        if (isset($row['nama_val']) && $row['nama_val'] !== '') {
                            $namaDb = (string) $row['nama_val'];
                            $_SESSION['nama_lengkap'] = $namaDb;
                            $_SESSION['nama'] = $namaDb;
                        }
                        if (isset($row['foto_val']) && $row['foto_val'] !== '') {
                            $fotoDb = (string) $row['foto_val'];
                            $_SESSION['foto'] = $fotoDb;
                        }
                    }
                }
                $stmt->close();
            }
        }
        break;
    }
}

function cekPasswordCocok(string $input, string $dbVal): bool {
    if ($dbVal === '') return false;
    if (password_verify($input, $dbVal)) return true;
    if (hash_equals($dbVal, $input)) return true;
    if (hash_equals($dbVal, md5($input))) return true;
    if (hash_equals($dbVal, hash('sha256', $input))) return true;
    return false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_profil'])) {
    header('Content-Type: application/json; charset=utf-8');
    $aksi = (string) ($_POST['aksi_profil'] ?? '');

    if ($idUser <= 0 || $tabelAktif === '' || $kolomIdAktif === '') {
        echo json_encode(['status' => 'error', 'pesan' => 'Data akun/tabel tidak ditemukan di database.']);
        exit;
    }

    // 1. SIMPAN NAMA LENGKAP
    if ($aksi === 'ganti_nama') {
        $namaBaru = trim((string) ($_POST['nama_baru'] ?? ''));
        if ($namaBaru === '') {
            echo json_encode(['status' => 'error', 'pesan' => 'Nama lengkap tidak boleh kosong.']);
            exit;
        }
        if ($kolomNamaAktif === '') {
            echo json_encode(['status' => 'error', 'pesan' => 'Kolom nama pada tabel tidak ditemukan.']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE `$tabelAktif` SET `$kolomNamaAktif` = ? WHERE `$kolomIdAktif` = ?");
        $stmt->bind_param('si', $namaBaru, $idUser);
        if ($stmt->execute()) {
            $_SESSION['nama_lengkap'] = $namaBaru;
            $_SESSION['nama'] = $namaBaru;
            echo json_encode(['status' => 'ok', 'pesan' => 'Nama lengkap berhasil diperbarui.', 'nama' => $namaBaru]);
        } else {
            echo json_encode(['status' => 'error', 'pesan' => 'Gagal menyimpan nama: ' . $conn->error]);
        }
        $stmt->close();
        exit;
    }

    // 2. GANTI FOTO PROFIL
    if ($aksi === 'ganti_foto') {
        if (!isset($_FILES['foto']) || ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            echo json_encode(['status' => 'error', 'pesan' => 'Pilih file gambar JPG atau PNG terlebih dahulu.']);
            exit;
        }
        $file = $_FILES['foto'];
        if ($file['size'] > 2 * 1024 * 1024) {
            echo json_encode(['status' => 'error', 'pesan' => 'Ukuran file maksimal 2 MB.']);
            exit;
        }
        $info = @getimagesize($file['tmp_name']);
        $mime = $info['mime'] ?? '';
        $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        if (!isset($extMap[$mime])) {
            echo json_encode(['status' => 'error', 'pesan' => 'Hanya mendukung format JPG atau PNG.']);
            exit;
        }

        $folder = dirname(__DIR__, 2) . '/uploads/profil';
        if (!is_dir($folder)) {
            @mkdir($folder, 0777, true);
        }

        $namaFile = 'pimpinan_' . $idUser . '_' . time() . '.' . $extMap[$mime];
        $tujuan = $folder . '/' . $namaFile;
        if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
            echo json_encode(['status' => 'error', 'pesan' => 'Gagal memindahkan file ke folder uploads/profil.']);
            exit;
        }

        $urlRelatif = '../../uploads/profil/' . $namaFile;
        if ($kolomFotoAktif !== '') {
            $stmt = $conn->prepare("UPDATE `$tabelAktif` SET `$kolomFotoAktif` = ? WHERE `$kolomIdAktif` = ?");
            if ($stmt) {
                $stmt->bind_param('si', $urlRelatif, $idUser);
                $stmt->execute();
                $stmt->close();
            }
        }
        $_SESSION['foto'] = $urlRelatif;
        echo json_encode(['status' => 'ok', 'pesan' => 'Foto profil berhasil diperbarui.', 'fotoUrl' => $urlRelatif]);
        exit;
    }

    // 3. HAPUS FOTO PROFIL
    if ($aksi === 'hapus_foto') {
        if ($kolomFotoAktif !== '') {
            $stmt = $conn->prepare("UPDATE `$tabelAktif` SET `$kolomFotoAktif` = NULL WHERE `$kolomIdAktif` = ?");
            if ($stmt) {
                $stmt->bind_param('i', $idUser);
                $stmt->execute();
                $stmt->close();
            }
        }
        $_SESSION['foto'] = '';
        echo json_encode(['status' => 'ok', 'pesan' => 'Foto profil berhasil dihapus.']);
        exit;
    }

    // 4. GANTI USERNAME
    if ($aksi === 'ganti_username') {
        $usernameBaru = trim((string) ($_POST['username_baru'] ?? ''));
        $passKonfirm = (string) ($_POST['password'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9._]{4,20}$/', $usernameBaru)) {
            echo json_encode(['status' => 'error', 'pesan' => 'Username harus 4–20 karakter (huruf, angka, titik, atau _).']);
            exit;
        }
        if ($passKonfirm === '') {
            echo json_encode(['status' => 'error', 'pesan' => 'Masukkan kata sandi untuk konfirmasi.']);
            exit;
        }

        if ($kolomPassAktif !== '') {
            $stmtCek = $conn->prepare("SELECT `$kolomPassAktif` AS pass_db FROM `$tabelAktif` WHERE `$kolomIdAktif` = ? LIMIT 1");
            $stmtCek->bind_param('i', $idUser);
            $stmtCek->execute();
            $rowP = $stmtCek->get_result()->fetch_assoc();
            $stmtCek->close();

            if (!cekPasswordCocok($passKonfirm, (string) ($rowP['pass_db'] ?? ''))) {
                echo json_encode(['status' => 'error', 'pesan' => 'Kata sandi konfirmasi salah.']);
                exit;
            }
        }

        $stmtDup = $conn->prepare("SELECT `$kolomIdAktif` FROM `$tabelAktif` WHERE username = ? AND `$kolomIdAktif` != ? LIMIT 1");
        $stmtDup->bind_param('si', $usernameBaru, $idUser);
        $stmtDup->execute();
        $dup = $stmtDup->get_result()->num_rows > 0;
        $stmtDup->close();

        if ($dup) {
            echo json_encode(['status' => 'error', 'pesan' => 'Username sudah dipakai akun lain.']);
            exit;
        }

        $stmtUpd = $conn->prepare("UPDATE `$tabelAktif` SET username = ? WHERE `$kolomIdAktif` = ?");
        $stmtUpd->bind_param('si', $usernameBaru, $idUser);
        if ($stmtUpd->execute()) {
            $_SESSION['username'] = $usernameBaru;
            echo json_encode(['status' => 'ok', 'pesan' => 'Username berhasil diperbarui.', 'username' => $usernameBaru]);
        } else {
            echo json_encode(['status' => 'error', 'pesan' => 'Gagal memperbarui username: ' . $conn->error]);
        }
        $stmtUpd->close();
        exit;
    }

    // 5. GANTI KATA SANDI
    if ($aksi === 'ganti_password') {
        $passLama = (string) ($_POST['password_lama'] ?? '');
        $passBaru = (string) ($_POST['password_baru'] ?? '');
        $konfirmasi = (string) ($_POST['konfirmasi_password'] ?? '');

        if ($passLama === '' || $passBaru === '' || $konfirmasi === '') {
            echo json_encode(['status' => 'error', 'pesan' => 'Lengkapi semua kolom kata sandi.']);
            exit;
        }
        if (strlen($passBaru) < 8) {
            echo json_encode(['status' => 'error', 'pesan' => 'Kata sandi baru minimal 8 karakter.']);
            exit;
        }
        if ($passBaru !== $konfirmasi) {
            echo json_encode(['status' => 'error', 'pesan' => 'Konfirmasi kata sandi tidak sama.']);
            exit;
        }
        if ($kolomPassAktif === '') {
            echo json_encode(['status' => 'error', 'pesan' => 'Kolom kata sandi pada tabel tidak ditemukan.']);
            exit;
        }

        $stmtCek = $conn->prepare("SELECT `$kolomPassAktif` AS pass_db FROM `$tabelAktif` WHERE `$kolomIdAktif` = ? LIMIT 1");
        $stmtCek->bind_param('i', $idUser);
        $stmtCek->execute();
        $rowP = $stmtCek->get_result()->fetch_assoc();
        $stmtCek->close();

        if (!cekPasswordCocok($passLama, (string) ($rowP['pass_db'] ?? ''))) {
            echo json_encode(['status' => 'error', 'pesan' => 'Kata sandi lama tidak sesuai.']);
            exit;
        }

        $hashBaru = password_hash($passBaru, PASSWORD_DEFAULT);
        $stmtUpd = $conn->prepare("UPDATE `$tabelAktif` SET `$kolomPassAktif` = ? WHERE `$kolomIdAktif` = ?");
        $stmtUpd->bind_param('si', $hashBaru, $idUser);
        if ($stmtUpd->execute()) {
            echo json_encode(['status' => 'ok', 'pesan' => 'Kata sandi berhasil diperbarui.']);
        } else {
            echo json_encode(['status' => 'error', 'pesan' => 'Gagal memperbarui kata sandi: ' . $conn->error]);
        }
        $stmtUpd->close();
        exit;
    }

    echo json_encode(['status' => 'error', 'pesan' => 'Aksi tidak dikenal.']);
    exit;
}

$fotoUrl = trim($fotoDb);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil - Sistem Konsumsi Listrik</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'><path d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/></svg>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/global.css">
    <link rel="stylesheet" href="../../css/components.css">
</head>
<body class="page-edit-user page-edit-profil page-pimpinan">

<div class="window">
<div class="app">

    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <div class="logo">
                <svg viewBox="0 0 24 24"><path d="M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z"/></svg>
            </div>
            <span class="brand-text">Sistem Konsumsi<br>Listrik</span>
        </div>

        <nav class="nav">
            <a href="dashboard.php" class="navitem" title="Dashboard">
                <svg class="i" viewBox="0 0 24 24">
                    <rect x="3" y="3" width="7" height="7" rx="2.5"/>
                    <rect x="14" y="3" width="7" height="7" rx="2.5"/>
                    <rect x="3" y="14" width="7" height="7" rx="2.5"/>
                    <rect x="14" y="14" width="7" height="7" rx="2.5"/>
                </svg>
                <span>Dashboard</span>
            </a>
            <a href="laporan.php" class="navitem" title="Laporan">
                <svg class="i" viewBox="0 0 24 24">
                    <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/>
                    <path d="M14 3v5h5"/>
                    <path d="M9 13h6M9 17h4"/>
                </svg>
                <span>Laporan</span>
            </a>
            <a href="analisis.php" class="navitem" title="Analisis">
                <svg class="i" viewBox="0 0 24 24">
                    <path d="M4 21V9M9 21V4M14 21V8M19 21V12"/>
                    <path d="M2 21h20"/>
                </svg>
                <span>Analisis</span>
            </a>
        </nav>

        <div class="sidebar-bottom">
            <a href="../auth/logout.php" class="logout" id="logout" title="Keluar">
                <svg class="i" viewBox="0 0 24 24">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <path d="M16 17l5-5-5-5"/>
                    <path d="M21 12H9"/>
                </svg>
                <span>Keluar</span>
            </a>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="hamb" id="menuBtn" type="button" aria-label="Buka atau tutup menu navigasi" aria-expanded="true">
                <svg class="i" viewBox="0 0 24 24"><path d="M4 7h16M4 12h10M4 17h16"/></svg>
            </button>

            <div class="profile-wrap">
                <button class="profile" id="profileBtn" type="button" aria-haspopup="true" aria-expanded="false">
                    <span id="namaPengguna"><?php echo htmlspecialchars($namaDb, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="avatar" id="topAvatar">
                        <?php if ($fotoUrl !== ''): ?>
                            <img class="avatar-img" src="<?php echo htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Foto profil">
                        <?php else: ?>
                            <svg class="i" viewBox="0 0 24 24">
                                <circle cx="12" cy="8" r="4"/>
                                <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>
                            </svg>
                        <?php endif; ?>
                    </span>
                    <span class="caret">⌄</span>
                </button>

                <div class="dropdown" id="profileMenu" role="menu" hidden>
                    <a href="edit-profil.php" role="menuitem">
                        <svg class="i" viewBox="0 0 24 24">
                            <circle cx="10" cy="8" r="4"/>
                            <path d="M3 21c0-4 3-6.5 7-6.5"/>
                            <path d="M13 21h3.5L21 16.5a1.8 1.8 0 0 0-2.5-2.5L13 19.5V21Z"/>
                        </svg>
                        <span>Edit Profil</span>
                    </a>
                    <a href="pengaturan.php" role="menuitem">
                        <svg class="i" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                        </svg>
                        <span>Pengaturan</span>
                    </a>
                </div>
            </div>
        </header>

        <main class="content">
            <h1>Edit Profil</h1>
            <p class="sub">Ganti foto profil, nama lengkap, username, dan kata sandi akun Anda</p>

            <div class="profile-layout">
                <section class="profile-card">
                    <div class="avatar-lg" id="avatarLg">
                        <?php if ($fotoUrl !== ''): ?>
                            <img src="<?php echo htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Foto profil">
                        <?php else: ?>
                            <svg viewBox="0 0 24 24">
                                <circle cx="12" cy="8" r="4"/>
                                <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7Z"/>
                            </svg>
                        <?php endif; ?>
                    </div>

                    <h3 id="displayName"><?php echo htmlspecialchars($namaDb, ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="role" id="displayUsername">@<?php echo htmlspecialchars($usernameDb, ENT_QUOTES, 'UTF-8'); ?></p>

                    <button class="btn-photo" type="button" id="btnChoosePhoto">Ganti Foto</button>
                    <button class="btn-photo-remove" type="button" id="btnRemovePhoto" <?php echo $fotoUrl === '' ? 'hidden' : ''; ?>>Hapus Foto</button>
                    <input type="file" id="photoInput" accept="image/png,image/jpeg" hidden>

                    <p class="hint">Format JPG atau PNG, maksimal 2 MB</p>
                    <p class="photo-msg" id="photoMsg" role="status" aria-live="polite"></p>
                </section>

                <div class="form-stack">
                    <!-- FORM NAMA LENGKAP -->
                    <section class="form-card">
                        <form id="namaForm" novalidate>
                            <h2>Ganti Nama Lengkap</h2>
                            <div class="field">
                                <label for="namaBaru">Nama Lengkap</label>
                                <input id="namaBaru" type="text" value="<?php echo htmlspecialchars($namaDb, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Masukkan nama lengkap">
                            </div>
                            <small class="field-msg" id="namaFormMsg" style="display:block; margin-top:6px;"></small>
                            <div class="form-actions">
                                <button class="btn-cancel" type="reset">Batal</button>
                                <button class="btn-save" type="submit">Simpan Nama</button>
                            </div>
                        </form>
                    </section>

                    <!-- FORM USERNAME -->
                    <section class="form-card">
                        <form id="usernameForm" novalidate>
                            <h2>Ganti Username</h2>
                            <div class="form-grid">
                                <div class="field">
                                    <label for="usernameLama">Username Saat Ini</label>
                                    <input id="usernameLama" type="text" value="<?php echo htmlspecialchars($usernameDb, ENT_QUOTES, 'UTF-8'); ?>" disabled>
                                </div>
                                <div class="field">
                                    <label for="usernameBaru">Username Baru</label>
                                    <input id="usernameBaru" type="text" autocomplete="username" maxlength="20" placeholder="4–20 karakter">
                                </div>
                            </div>
                            <div class="field password-field">
                                <label for="usernamePass">Kata Sandi (untuk konfirmasi)</label>
                                <div class="input-wrap">
                                    <input id="usernamePass" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi Anda">
                                    <button class="toggle-pass" type="button" data-target="usernamePass" aria-label="Tampilkan kata sandi">
                                        <svg class="i" viewBox="0 0 24 24">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            <small class="field-msg" id="usernameFormMsg" style="display:block; margin-top:6px;"></small>
                            <div class="form-actions">
                                <button class="btn-cancel" type="reset">Batal</button>
                                <button class="btn-save" type="submit">Simpan Username</button>
                            </div>
                        </form>
                    </section>

                    <!-- FORM PASSWORD -->
                    <section class="form-card">
                        <form id="passwordForm" novalidate>
                            <h2>Ganti Kata Sandi</h2>
                            <div class="field password-field">
                                <label for="lama">Kata Sandi Lama</label>
                                <div class="input-wrap">
                                    <input id="lama" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi lama">
                                    <button class="toggle-pass" type="button" data-target="lama" aria-label="Tampilkan kata sandi">
                                        <svg class="i" viewBox="0 0 24 24">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div class="form-grid">
                                <div class="field">
                                    <label for="baru">Kata Sandi Baru</label>
                                    <div class="input-wrap">
                                        <input id="baru" type="password" autocomplete="new-password" placeholder="Minimal 8 karakter">
                                        <button class="toggle-pass" type="button" data-target="baru" aria-label="Tampilkan kata sandi">
                                            <svg class="i" viewBox="0 0 24 24">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                                <div class="field">
                                    <label for="konfirmasi">Konfirmasi Kata Sandi</label>
                                    <div class="input-wrap">
                                        <input id="konfirmasi" type="password" autocomplete="new-password" placeholder="Ulangi kata sandi baru">
                                        <button class="toggle-pass" type="button" data-target="konfirmasi" aria-label="Tampilkan kata sandi">
                                            <svg class="i" viewBox="0 0 24 24">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <small class="field-msg" id="passwordFormMsg" style="display:block; margin-top:6px;"></small>
                            <div class="form-actions">
                                <button class="btn-cancel" type="reset">Batal</button>
                                <button class="btn-save" type="submit">Simpan Kata Sandi</button>
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        </main>
    </div>
</div>
</div>

<script>
(function () {
    const svgLg = '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7Z"/></svg>';
    const svgTop = '<svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>';

    // Dropdown profil & toggle sidebar sederhana bila components.js tidak menanganinya
    const profileBtn = document.getElementById('profileBtn');
    const profileMenu = document.getElementById('profileMenu');
    if (profileBtn && profileMenu) {
        profileBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            const isHidden = profileMenu.hasAttribute('hidden');
            if (isHidden) profileMenu.removeAttribute('hidden');
            else profileMenu.setAttribute('hidden', '');
        });
        document.addEventListener('click', function () {
            if (profileMenu && !profileMenu.hasAttribute('hidden')) {
                profileMenu.setAttribute('hidden', '');
            }
        });
    }

    document.querySelectorAll('.toggle-pass').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const el = document.getElementById(btn.getAttribute('data-target'));
            if (el) el.type = el.type === 'password' ? 'text' : 'password';
        });
    });

    async function kirimPost(fd) {
        const res = await fetch(window.location.href, { method: 'POST', body: fd });
        const text = await res.text();
        try {
            return JSON.parse(text);
        } catch (err) {
            return { status: 'error', pesan: 'Respon server bukan JSON: ' + text.slice(0, 180) };
        }
    }

    // Nama lengkap
    const namaForm = document.getElementById('namaForm');
    const namaFormMsg = document.getElementById('namaFormMsg');
    if (namaForm) {
        namaForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            const fd = new FormData();
            fd.append('aksi_profil', 'ganti_nama');
            fd.append('nama_baru', document.getElementById('namaBaru').value.trim());

            const data = await kirimPost(fd);
            if (data.status === 'ok') {
                document.getElementById('displayName').textContent = data.nama;
                document.getElementById('namaPengguna').textContent = data.nama;
                namaFormMsg.style.color = '#16a34a';
                namaFormMsg.textContent = data.pesan;
            } else {
                namaFormMsg.style.color = '#dc2626';
                namaFormMsg.textContent = data.pesan || 'Gagal menyimpan nama.';
            }
        }, true);
    }

    // Foto profil
    const btnChoose = document.getElementById('btnChoosePhoto');
    const btnRemove = document.getElementById('btnRemovePhoto');
    const photoInput = document.getElementById('photoInput');
    const photoMsg = document.getElementById('photoMsg');

    if (btnChoose && photoInput) {
        btnChoose.addEventListener('click', function () { photoInput.click(); });
        photoInput.addEventListener('change', async function () {
            const file = photoInput.files && photoInput.files[0];
            if (!file) return;

            const fd = new FormData();
            fd.append('aksi_profil', 'ganti_foto');
            fd.append('foto', file);

            const data = await kirimPost(fd);
            if (data.status === 'ok') {
                const url = data.fotoUrl + '?t=' + Date.now();
                document.getElementById('avatarLg').innerHTML = '<img src="' + url + '" alt="Foto profil">';
                document.getElementById('topAvatar').innerHTML = '<img class="avatar-img" src="' + url + '" alt="Foto profil">';
                if (btnRemove) btnRemove.hidden = false;
                photoMsg.style.color = '#16a34a';
                photoMsg.textContent = data.pesan;
            } else {
                photoMsg.style.color = '#dc2626';
                photoMsg.textContent = data.pesan || 'Gagal ganti foto.';
            }
            photoInput.value = '';
        });
    }

    if (btnRemove) {
        btnRemove.addEventListener('click', async function () {
            const fd = new FormData();
            fd.append('aksi_profil', 'hapus_foto');
            const data = await kirimPost(fd);
            if (data.status === 'ok') {
                document.getElementById('avatarLg').innerHTML = svgLg;
                document.getElementById('topAvatar').innerHTML = svgTop;
                btnRemove.hidden = true;
                photoMsg.style.color = '#16a34a';
                photoMsg.textContent = data.pesan;
            } else {
                photoMsg.style.color = '#dc2626';
                photoMsg.textContent = data.pesan || 'Gagal hapus foto.';
            }
        });
    }

    // Username
    const usernameForm = document.getElementById('usernameForm');
    const usernameFormMsg = document.getElementById('usernameFormMsg');
    if (usernameForm) {
        usernameForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            const fd = new FormData();
            fd.append('aksi_profil', 'ganti_username');
            fd.append('username_baru', document.getElementById('usernameBaru').value.trim());
            fd.append('password', document.getElementById('usernamePass').value);

            const data = await kirimPost(fd);
            if (data.status === 'ok') {
                document.getElementById('usernameLama').value = data.username;
                document.getElementById('displayUsername').textContent = '@' + data.username;
                document.getElementById('usernameBaru').value = '';
                document.getElementById('usernamePass').value = '';
                usernameFormMsg.style.color = '#16a34a';
                usernameFormMsg.textContent = data.pesan;
            } else {
                usernameFormMsg.style.color = '#dc2626';
                usernameFormMsg.textContent = data.pesan || 'Gagal ganti username.';
            }
        }, true);
    }

    // Password
    const passwordForm = document.getElementById('passwordForm');
    const passwordFormMsg = document.getElementById('passwordFormMsg');
    if (passwordForm) {
        passwordForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            const fd = new FormData();
            fd.append('aksi_profil', 'ganti_password');
            fd.append('password_lama', document.getElementById('lama').value);
            fd.append('password_baru', document.getElementById('baru').value);
            fd.append('konfirmasi_password', document.getElementById('konfirmasi').value);

            const data = await kirimPost(fd);
            if (data.status === 'ok') {
                passwordForm.reset();
                passwordFormMsg.style.color = '#16a34a';
                passwordFormMsg.textContent = data.pesan;
            } else {
                passwordFormMsg.style.color = '#dc2626';
                passwordFormMsg.textContent = data.pesan || 'Gagal ganti kata sandi.';
            }
        }, true);
    }
})();
</script>

</body>
</html>