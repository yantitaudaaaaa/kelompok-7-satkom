<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../../http/config/koneksi.php';
if (file_exists(__DIR__ . '/../auth/cek_sesi.php')) {
    require_once __DIR__ . '/../auth/cek_sesi.php';
}
if (file_exists(__DIR__ . '/_topbar_foto.php')) {
    require_once __DIR__ . '/_topbar_foto.php';
}

function formatLabelJabatan(?string $peran): string {
    $p = strtolower(trim((string) $peran));
    if ($p === 'admin') return 'Administrator';
    if ($p === 'operator') return 'Operator';
    if ($p === 'pimpinan') return 'Pimpinan';
    return $p !== '' ? ucfirst($p) : 'Administrator';
}

$daftarUsers = [];
$stmtList = $conn->prepare(
    "SELECT id_user, nama_lengkap, username, email, no_telepon, peran, foto
     FROM users
     WHERE LOWER(peran) IN ('admin', 'operator', 'pimpinan')
     ORDER BY FIELD(LOWER(peran), 'admin', 'operator', 'pimpinan'), id_user ASC"
);
if ($stmtList) {
    $stmtList->execute();
    $resList = $stmtList->get_result();
    while ($rowList = $resList->fetch_assoc()) {
        $peranNorm = strtolower(trim((string) ($rowList['peran'] ?? 'admin')));
        $daftarUsers[] = [
            'id_user'      => (int) $rowList['id_user'],
            'nama_lengkap' => (string) ($rowList['nama_lengkap'] ?? ''),
            'username'     => (string) ($rowList['username'] ?? ''),
            'email'        => (string) ($rowList['email'] ?? ''),
            'no_telepon'   => (string) ($rowList['no_telepon'] ?? ''),
            'peran'        => $peranNorm,
            'jabatan'      => formatLabelJabatan($peranNorm),
            'foto'         => ''
        ];
    }
    $stmtList->close();
}

$sessionId = isset($_SESSION['id_user']) ? (int) $_SESSION['id_user'] : 0;
$userData = null;

if (!empty($daftarUsers)) {
    foreach ($daftarUsers as $u) {
        if ($u['id_user'] === $sessionId) {
            $userData = $u;
            break;
        }
    }
    if ($userData === null) {
        $userData = $daftarUsers[0];
    }
} else {
    $userData = [
        'id_user'      => $sessionId,
        'nama_lengkap' => (string) ($_SESSION['nama_lengkap'] ?? 'Admin'),
        'username'     => (string) ($_SESSION['username'] ?? 'admin'),
        'email'        => '',
        'no_telepon'   => '',
        'peran'        => 'admin',
        'jabatan'      => 'Administrator',
        'foto'         => ''
    ];
}

$labelJabatan = (string) ($userData['jabatan'] ?? 'Administrator');
$namaTopbar = $_SESSION['nama_lengkap'] ?? ($userData['nama_lengkap'] ?? 'Admin');

$fotoTopbar = '';
if (!empty($fotoUrl)) {
    $fotoTopbar = (string) $fotoUrl;
} elseif (!empty($_SESSION['foto_profil'])) {
    $fotoTopbar = '../../assets/uploads/profil/' . rawurlencode(basename((string) $_SESSION['foto_profil']));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit User - Sistem Konsumsi Listrik</title>

    <!-- FAVICON -->
    <link rel="icon" type="image/svg+xml"
        href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'><path d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/></svg>">

    <!-- FONT -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link rel="stylesheet" href="../../css/global.css">
    <link rel="stylesheet" href="../../css/components.css">
    <?php if (file_exists(__DIR__ . '/../_head_umum.php')) { require_once __DIR__ . '/../_head_umum.php'; } ?>
    <script>
    (function () {
        var cocok = location.pathname.match(/\/pages\/(admin|operator|pimpinan)\//);
        if (!cocok) return;

        var kunci = 'pengaturan' + cocok[1].charAt(0).toUpperCase() + cocok[1].slice(1);
        var data = {};

        try { data = JSON.parse(localStorage.getItem(kunci)) || {}; } catch (e) {}

        var kelas = [];
        if (data.tema === 'gelap') { kelas.push('dark-theme'); document.documentElement.classList.add('dark-theme'); }
        kelas.push({ kecil: 'font-small', besar: 'font-large' }[data.huruf] || 'font-medium');

        function pasang() {
            if (!document.body) return false;
            kelas.forEach(function (k) { document.body.classList.add(k); });
            return true;
        }

        if (!pasang()) {
            var pengamat = new MutationObserver(function () {
                if (pasang()) pengamat.disconnect();
            });
            pengamat.observe(document.documentElement, { childList: true });
        }
    })();
    </script>
</head>

<body class="page-edit-user">

<div class="window">
<div class="app">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar" aria-label="Sidebar Navigasi">

        <div class="brand">
            <div class="logo" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <path d="M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z"/>
                </svg>
            </div>
            <span class="brand-text">Sistem Konsumsi<br>Listrik</span>
        </div>

        <nav class="nav" aria-label="Menu Utama">

            <a href="dashboard.php" class="navitem" title="Dashboard">
                <svg class="i" viewBox="0 0 24 24">
                    <rect x="3" y="3" width="7" height="7" rx="2.5"/>
                    <rect x="14" y="3" width="7" height="7" rx="2.5"/>
                    <rect x="3" y="14" width="7" height="7" rx="2.5"/>
                    <rect x="14" y="14" width="7" height="7" rx="2.5"/>
                </svg>
                <span>Dashboard</span>
            </a>

            <a href="data-ruangan.php" class="navitem" title="Data Ruangan">
                <svg class="i" viewBox="0 0 24 24">
                    <path d="M6 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16"/>
                    <path d="M16 9h2a2 2 0 0 1 2 2v10"/>
                    <path d="M3 21h18"/>
                    <path d="M9 7h2M9 11h2M9 15h2"/>
                </svg>
                <span>Data Ruangan</span>
            </a>

            <a href="data-tagihan.php" class="navitem" title="Data Tagihan">
                <svg class="i" viewBox="0 0 24 24">
                    <path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/>
                    <path d="M9 8h6M9 12h6"/>
                </svg>
                <span>Data Tagihan</span>
            </a>

            <a href="edit-user.php" class="navitem active" title="Edit User">
                <svg class="i" viewBox="0 0 24 24">
                    <circle cx="10" cy="8" r="4"/>
                    <path d="M3 21c0-4 3-6.5 7-6.5"/>
                    <path d="M13 21h3.5L21 16.5a1.8 1.8 0 0 0-2.5-2.5L13 19.5V21Z"/>
                </svg>
                <span>Edit User</span>
            </a>

            <a href="laporan.php" class="navitem" title="Laporan">
                <svg class="i" viewBox="0 0 24 24">
                    <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/>
                    <path d="M14 3v5h5"/>
                    <path d="M9 13h6M9 17h4"/>
                </svg>
                <span>Laporan</span>
            </a>

        </nav>

        <div class="sidebar-bottom">
            <a href="../auth/logout.php" class="logout" id="logoutBtn" title="Keluar">
                <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M10 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h4"/>
                    <path d="M14 8l4 4-4 4"/>
                    <path d="M18 12H8"/>
                </svg>
                <span>Keluar</span>
            </a>
        </div>

    </aside>

    <!-- AREA UTAMA -->
    <div class="main">

        <!-- TOPBAR -->
        <header class="topbar">

            <button class="hamb" id="menuBtn" type="button"
                aria-label="Buka atau tutup menu navigasi"
                aria-expanded="true">

                <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 7h16M4 12h10M4 17h16"/>
                </svg>
            </button>

            <div class="profile-wrap">

                <button class="profile" id="profileBtn" type="button"
                    aria-haspopup="true" aria-expanded="false">

                    <span id="namaPengguna"><?php echo htmlspecialchars($namaTopbar, ENT_QUOTES, 'UTF-8'); ?></span>

                    <span class="avatar" id="topbarAvatar">
                        <?php if ($fotoTopbar !== ''): ?>
                            <img class="avatar-img" src="<?php echo htmlspecialchars($fotoTopbar, ENT_QUOTES, 'UTF-8'); ?>" alt="Foto profil">
                        <?php else: ?>
                            <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="8" r="4"/>
                                <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>
                            </svg>
                        <?php endif; ?>
                    </span>

                    <span class="caret">⌄</span>
                </button>

                <div class="dropdown" id="profileMenu" role="menu" hidden>

                    <a href="edit-profil.php" role="menuitem">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="10" cy="8" r="4"/>
                            <path d="M3 21c0-4 3-6.5 7-6.5"/>
                            <path d="M13 21h3.5L21 16.5a1.8 1.8 0 0 0-2.5-2.5L13 19.5V21Z"/>
                        </svg>
                        <span>Edit Profil</span>
                    </a>

                    <a href="pengaturan.php" role="menuitem">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                        </svg>
                        <span>Pengaturan</span>
                    </a>

                </div>
            </div>
        </header>

        <!-- KONTEN EDIT USER -->
        <main class="content">

            <h1>Edit User</h1>
            <p class="sub">Perbarui data akun dan kata sandi Anda</p>

            <div class="profile-layout">

                <!-- KARTU PROFIL STATIS (TIDAK BERUBAH SAAT EDIT PROFIL DIUBAH) -->
                <section class="profile-card" id="kartuUserTetap">

                    <div class="avatar-lg" id="avatarUserTetap">
                        <svg viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7Z"/>
                        </svg>
                    </div>

                    <h3 id="kartuNamaUser"><?php echo htmlspecialchars($userData['nama_lengkap'] ?? 'Admin', ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="role"><?php echo htmlspecialchars($labelJabatan, ENT_QUOTES, 'UTF-8'); ?></p>

                </section>

                <!-- FORM INFORMASI AKUN -->
                <section class="form-card">

                    <form id="profileForm">

                        <h2>Informasi Akun</h2>

                        <div class="form-grid">

                            <div class="field">
                                <label for="nama">Nama Lengkap</label>
                                <input id="nama" type="text"
                                    value="<?php echo htmlspecialchars($userData['nama_lengkap'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                    placeholder="Masukkan nama lengkap">
                            </div>

                            <div class="field">
                                <label for="email">Email</label>
                                <input id="email" type="email"
                                    value="<?php echo htmlspecialchars($userData['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                    placeholder="contoh: admin@gmail.com">
                            </div>

                        </div>

                        <div class="form-grid">

                            <div class="field">
                                <label for="telp">No. Telepon</label>
                                <input id="telp" type="tel"
                                    value="<?php echo htmlspecialchars($userData['no_telepon'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                    placeholder="Masukkan nomor telepon">
                            </div>

                            <div class="field">
                                <label for="jabatan">Jabatan</label>
                                <select id="jabatan">
                                    <?php foreach ($daftarUsers as $u): ?>
                                        <option value="<?php echo (int) $u['id_user']; ?>"
                                            <?php echo ((int) $u['id_user'] === (int) $userData['id_user']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($u['jabatan'] . ' - ' . ($u['nama_lengkap'] !== '' ? $u['nama_lengkap'] : $u['username']), ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                        </div>

                        <div class="form-divider"></div>

                        <h2>Masukkan Kata Sandi</h2>

                        <div class="form-grid">

                            <div class="field">
                                <label for="passwordBaru">Kata Sandi Baru</label>
                                <input id="passwordBaru" type="password"
                                    minlength="8"
                                    placeholder="Minimal 8 karakter">
                            </div>

                            <div class="field">
                                <label for="konfirmasiSandi">Konfirmasi Kata Sandi</label>
                                <input id="konfirmasiSandi" type="password"
                                    placeholder="Ulangi kata sandi baru">
                            </div>

                        </div>

                        <div class="form-actions">

                            <button class="btn-cancel btn-batal" type="reset">
                                Batal
                            </button>

                            <button class="btn-save btn-primary" type="submit">
                                Simpan Perubahan
                            </button>

                        </div>

                    </form>
                </section>

            </div>
        </main>

    </div>
</div>

<script>
window.DAFTAR_USER_EDIT = <?php echo json_encode($daftarUsers, JSON_UNESCAPED_UNICODE); ?>;
window.DATA_USER_EDIT = <?php echo json_encode([
    'id_user'      => (int) ($userData['id_user'] ?? 0),
    'nama_lengkap' => (string) ($userData['nama_lengkap'] ?? ''),
    'email'        => (string) ($userData['email'] ?? ''),
    'no_telepon'   => (string) ($userData['no_telepon'] ?? ''),
    'peran'        => (string) ($userData['peran'] ?? 'admin'),
    'jabatan'      => (string) ($userData['jabatan'] ?? 'Administrator'),
    'foto'         => ''
], JSON_UNESCAPED_UNICODE); ?>;
</script>

<!-- JAVASCRIPT BERSAMA -->
<script src="../../js/helper.js"></script>
<script src="../../js/components.js"></script>

<!-- JAVASCRIPT EDIT USER -->
<script src="../../js/admin/edit-user.js"></script>

</body>
</html>