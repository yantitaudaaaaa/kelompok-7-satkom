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

$fotoUrl = $fotoUrl ?? '';
if ($fotoUrl === '' && !empty($_SESSION['foto_profil'])) {
    $fotoUrl = '../../assets/uploads/profil/' . rawurlencode(basename((string) $_SESSION['foto_profil']));
}

$idUser = isset($_SESSION['id_user']) ? (int) $_SESSION['id_user'] : 0;
$pengaturanDb = [
    'bahasa'          => 'id',
    'tema'            => 'terang',
    'huruf'           => 'sedang',
    'sidebarOtomatis' => true
];

if ($idUser > 0) {
    $stmt = $conn->prepare("SELECT bahasa, tema, ukuran_huruf, sidebar_otomatis FROM users WHERE id_user = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $idUser);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $bhs = strtolower((string) ($row['bahasa'] ?? 'id'));
            $tma = strtolower((string) ($row['tema'] ?? 'terang'));
            $hrf = strtolower((string) ($row['ukuran_huruf'] ?? 'sedang'));
            $sb  = (int) ($row['sidebar_otomatis'] ?? 1);

            $pengaturanDb = [
                'bahasa'          => in_array($bhs, ['id', 'en'], true) ? $bhs : 'id',
                'tema'            => in_array($tma, ['terang', 'gelap'], true) ? $tma : 'terang',
                'huruf'           => in_array($hrf, ['kecil', 'sedang', 'besar'], true) ? $hrf : 'sedang',
                'sidebarOtomatis' => $sb === 1
            ];
        }
        $stmt->close();
    }
}

$namaTampil = $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pengaturan Admin - Sistem Konsumsi Listrik</title>

    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'><path d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/></svg>">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/global.css">
    <link rel="stylesheet" href="../../css/components.css">
    <?php if (file_exists(__DIR__ . '/../_head_umum.php')) { require_once __DIR__ . '/../_head_umum.php'; } ?>
    <script>
    (function () {
        var kunci = 'pengaturanAdmin';
        var data = {};
        try { data = JSON.parse(localStorage.getItem(kunci)) || {}; } catch (e) {}

        var isGelap = data.tema === 'gelap';
        if (isGelap) {
            document.documentElement.classList.add('dark-theme');
        } else {
            document.documentElement.classList.remove('dark-theme');
        }

        var fontMap = { kecil: 'font-small', besar: 'font-large', sedang: 'font-medium' };
        var fontCls = fontMap[data.huruf] || 'font-medium';

        function pasang() {
            if (!document.body) return false;
            document.body.classList.toggle('dark-theme', isGelap);
            document.body.classList.remove('font-small', 'font-medium', 'font-large');
            document.body.classList.add(fontCls);
            document.body.classList.toggle('nav-collapsed', data.sidebarOtomatis === false);
            return true;
        }

        if (!pasang()) {
            var pengamat = new MutationObserver(function () {
                if (pasang()) pengamat.disconnect();
            });
            pengamat.observe(document.documentElement, { childList: true, subtree: true });
        }
    })();
    </script>
</head>

<body class="page-pengaturan">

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
                <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="2.5"/>
                    <rect x="14" y="3" width="7" height="7" rx="2.5"/>
                    <rect x="3" y="14" width="7" height="7" rx="2.5"/>
                    <rect x="14" y="14" width="7" height="7" rx="2.5"/>
                </svg>
                <span>Dashboard</span>
            </a>

            <a href="data-ruangan.php" class="navitem" title="Data Ruangan">
                <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M6 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16"/>
                    <path d="M16 9h2a2 2 0 0 1 2 2v10"/>
                    <path d="M3 21h18"/>
                    <path d="M9 7h2M9 11h2M9 15h2"/>
                </svg>
                <span>Data Ruangan</span>
            </a>

            <a href="data-tagihan.php" class="navitem" title="Data Tagihan">
                <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/>
                    <path d="M9 8h6M9 12h6"/>
                </svg>
                <span>Data Tagihan</span>
            </a>

            <a href="edit-user.php" class="navitem" title="Edit User">
                <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="10" cy="8" r="4"/>
                    <path d="M3 21c0-4 3-6.5 7-6.5"/>
                    <path d="M13 21h3.5L21 16.5a1.8 1.8 0 0 0-2.5-2.5L13 19.5V21Z"/>
                </svg>
                <span>Edit User</span>
            </a>

            <a href="laporan.php" class="navitem" title="Laporan">
                <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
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
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <path d="m16 17 5-5-5-5M21 12H9"/>
                </svg>
                <span>Keluar</span>
            </a>
        </div>

    </aside>

    <!-- MAIN -->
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
                    <span id="namaPengguna"><?php echo htmlspecialchars($namaTampil, ENT_QUOTES, 'UTF-8'); ?></span>

                    <span class="avatar" id="topbarAvatar">
                        <?php if ($fotoUrl !== ''): ?>
                            <img class="avatar-img" src="<?php echo htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Foto profil">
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

                    <a href="pengaturan.php" role="menuitem" id="menuPengaturan">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                        </svg>
                        <span>Pengaturan</span>
                    </a>

                </div>

            </div>
        </header>

        <!-- KONTEN -->
        <main class="content">

            <div class="page-heading">
                <h1>Pengaturan</h1>
                <p>Atur bahasa dan tampilan aplikasi</p>
            </div>

            <section class="settings-card">

                <form id="settingsForm">

                    <!-- BAHASA -->
                    <div class="language-field">
                        <label for="bahasa">Bahasa</label>

                        <select id="bahasa" name="bahasa">
                            <option value="id">Bahasa Indonesia</option>
                            <option value="en">English</option>
                        </select>
                    </div>

                    <!-- TEMA -->
                    <div class="setting-row">

                        <div class="setting-info">
                            <strong>Tema</strong>
                            <small>Pilih warna tampilan aplikasi</small>
                        </div>

                        <div class="seg">
                            <label>
                                <input type="radio" name="tema" value="terang">
                                <span>Terang</span>
                            </label>

                            <label>
                                <input type="radio" name="tema" value="gelap">
                                <span>Gelap</span>
                            </label>
                        </div>

                    </div>

                    <!-- UKURAN HURUF -->
                    <div class="setting-row">

                        <div class="setting-info">
                            <strong>Ukuran Huruf</strong>
                            <small>Atur besar teks agar nyaman dibaca</small>
                        </div>

                        <div class="seg">
                            <label>
                                <input type="radio" name="huruf" value="kecil">
                                <span>Kecil</span>
                            </label>

                            <label>
                                <input type="radio" name="huruf" value="sedang">
                                <span>Sedang</span>
                            </label>

                            <label>
                                <input type="radio" name="huruf" value="besar">
                                <span>Besar</span>
                            </label>
                        </div>

                    </div>

                    <!-- SIDEBAR OTOMATIS -->
                    <div class="setting-row sidebar-setting">

                        <div class="setting-info">
                            <strong>Sidebar terbuka otomatis</strong>
                            <small>
                                Tampilkan menu samping secara penuh
                                saat halaman dibuka
                            </small>
                        </div>

                        <label class="switch">
                            <input type="checkbox" id="sidebarOtomatis" checked>
                            <span class="slider"></span>
                        </label>

                    </div>

                    <!-- TOMBOL -->
                    <div class="form-actions">

                        <button type="reset" class="btn-cancel">
                            Batal
                        </button>

                        <button type="submit" class="btn-save">
                            Simpan Pengaturan
                        </button>

                    </div>

                </form>

            </section>

        </main>
    </div>

</div>
</div>

    <script>
      window.PENGATURAN_DB_ADMIN = <?php echo json_encode($pengaturanDb, JSON_UNESCAPED_UNICODE); ?>;
    </script>

    <!-- JAVASCRIPT -->
    <script src="../../js/helper.js"></script>
    <script src="../../js/components.js"></script>
    <script src="../../js/admin/pengaturan.js"></script>

</body>
</html>