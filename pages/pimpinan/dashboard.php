<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'pimpinan') {
    header("Location: ../auth/login.php");
    exit;
}

require_once '../../http/config/koneksi.php';
if (file_exists(__DIR__ . '/../auth/cek_sesi.php')) {
    require_once __DIR__ . '/../auth/cek_sesi.php';
}

$namaBulanId = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Ambil profil terbaru (nama & foto) dari database / session
$idUser = (int) ($_SESSION['id_user'] ?? $_SESSION['id'] ?? $_SESSION['user_id'] ?? 0);
$namaTampil = (string) ($_SESSION['nama_lengkap'] ?? $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pimpinan');
$fotoProfil = (string) ($_SESSION['foto'] ?? $_SESSION['foto_profil'] ?? '');

if (isset($conn) && $conn instanceof mysqli) {
    $kandidat = [
        ['users', 'id_user'],
        ['users', 'id'],
        ['pengguna', 'id_pengguna'],
        ['pengguna', 'id'],
    ];

    foreach ($kandidat as [$tbl, $colId]) {
        $cek = @$conn->query("SHOW COLUMNS FROM `$tbl`");
        if (!$cek) {
            continue;
        }
        $kolom = [];
        while ($c = $cek->fetch_assoc()) {
            $kolom[] = strtolower((string) ($c['Field'] ?? ''));
        }
        if (!in_array($colId, $kolom, true)) {
            continue;
        }

        $colNama = in_array('nama_lengkap', $kolom, true) ? 'nama_lengkap' : (in_array('nama', $kolom, true) ? 'nama' : '');
        $colFoto = '';
        foreach (['foto', 'foto_profil', 'avatar'] as $kf) {
            if (in_array($kf, $kolom, true)) {
                $colFoto = $kf;
                break;
            }
        }

        if ($idUser <= 0 && in_array('username', $kolom, true) && !empty($_SESSION['username'])) {
            $uSess = (string) $_SESSION['username'];
            $stU = @$conn->prepare("SELECT `$colId` AS uid FROM `$tbl` WHERE username = ? LIMIT 1");
            if ($stU) {
                $stU->bind_param('s', $uSess);
                if ($stU->execute()) {
                    $rU = $stU->get_result()->fetch_assoc();
                    if ($rU && !empty($rU['uid'])) {
                        $idUser = (int) $rU['uid'];
                    }
                }
                $stU->close();
            }
        }

        if ($idUser > 0) {
            $selects = ['username'];
            if ($colNama !== '') $selects[] = "`$colNama` AS nama_db";
            if ($colFoto !== '') $selects[] = "`$colFoto` AS foto_db";

            $st = @$conn->prepare("SELECT " . implode(', ', $selects) . " FROM `$tbl` WHERE `$colId` = ? LIMIT 1");
            if ($st) {
                $st->bind_param('i', $idUser);
                if ($st->execute()) {
                    $row = $st->get_result()->fetch_assoc();
                    if ($row) {
                        if (!empty($row['nama_db'])) {
                            $namaTampil = (string) $row['nama_db'];
                            $_SESSION['nama_lengkap'] = $namaTampil;
                            $_SESSION['nama'] = $namaTampil;
                        } elseif (!empty($row['username'])) {
                            $namaTampil = (string) $row['username'];
                        }
                        if (!empty($row['foto_db'])) {
                            $fotoProfil = (string) $row['foto_db'];
                            $_SESSION['foto'] = $fotoProfil;
                        }
                    }
                }
                $st->close();
            }
        }
        break;
    }
}

// Periode: bulan terbaru yang punya data tagihan
$bulanAktif = (int) date('n');
$tahunAktif = (int) date('Y');
$resPeriode = $conn->query("SELECT bulan, tahun FROM data_tagihan ORDER BY tahun DESC, bulan DESC LIMIT 1");
if ($resPeriode && ($rowP = $resPeriode->fetch_assoc())) {
    $bulanAktif = (int) ($rowP['bulan'] ?? $bulanAktif);
    $tahunAktif = (int) ($rowP['tahun'] ?? $tahunAktif);
}
$labelPeriode = ($namaBulanId[$bulanAktif] ?? '') . ' ' . $tahunAktif;

// Grafik: 3 ruangan dengan pemakaian terbesar pada periode itu
$dataRuanganChart = [];
$stmtChart = $conn->prepare("
    SELECT r.nama_ruangan, COALESCE(SUM(p.pemakaian_kwh), 0) AS total_kwh
    FROM ruangan r
    LEFT JOIN data_tagihan p
        ON p.id_ruangan = r.id_ruangan
        AND p.bulan = ?
        AND p.tahun = ?
    GROUP BY r.id_ruangan, r.nama_ruangan
    ORDER BY total_kwh DESC, r.id_ruangan ASC
    LIMIT 3
");
if ($stmtChart) {
    $stmtChart->bind_param('ii', $bulanAktif, $tahunAktif);
    $stmtChart->execute();
    $resChart = $stmtChart->get_result();
    while ($r = $resChart->fetch_assoc()) {
        $dataRuanganChart[] = [
            'nama' => (string) ($r['nama_ruangan'] ?? ''),
            'kwh'  => (int) ($r['total_kwh'] ?? 0)
        ];
    }
    $stmtChart->close();
}

// Ringkasan: total kWh, jumlah ruang Boros (status KNN), efisiensi
$totalKwh = 0;
$jumlahBoros = 0;
$efisiensiRata = 0;

$stmtStat = $conn->prepare("
    SELECT p.pemakaian_kwh, p.status
    FROM data_tagihan p
    WHERE p.bulan = ? AND p.tahun = ?
");
if ($stmtStat) {
    $stmtStat->bind_param('ii', $bulanAktif, $tahunAktif);
    $stmtStat->execute();
    $resStat = $stmtStat->get_result();
    $jumlahData = 0;
    while ($s = $resStat->fetch_assoc()) {
        $kwh = (int) ($s['pemakaian_kwh'] ?? 0);
        $totalKwh += $kwh;
        $jumlahData++;

        $statusBaris = (string) ($s['status'] ?? '');
        if ($statusBaris === '') {
            $statusBaris = $kwh >= 1000 ? 'Boros' : 'Normal';
        }
        if ($statusBaris === 'Boros') {
            $jumlahBoros++;
        }
    }
    $stmtStat->close();

    if ($jumlahData > 0) {
        $efisiensiRata = (int) round(($jumlahData - $jumlahBoros) / $jumlahData * 100);
    }
}

$maxKwh = 2500;
foreach ($dataRuanganChart as $item) {
    if ($item['kwh'] > $maxKwh) {
        $maxKwh = (int) (ceil($item['kwh'] / 500) * 500);
    }
}
$stepY = (int) ($maxKwh / 5);
$posisiX = [220, 400, 580];
$fotoUrl = trim($fotoProfil);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Pimpinan - Sistem Konsumsi Listrik</title>

    <link rel="icon" type="image/svg+xml"
        href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'><path d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/></svg>">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../../css/global.css">
    <link rel="stylesheet" href="../../css/components.css">
    <style>
        body.sidebar-mini .app,
        body.sidebar-tertutup .app,
        body.sidebar-collapsed .app {
            grid-template-columns: 74px minmax(0, 1fr) !important;
        }

        body.sidebar-mini .sidebar,
        body.sidebar-tertutup .sidebar,
        body.sidebar-collapsed .sidebar,
        .sidebar.collapsed {
            width: 74px !important;
            min-width: 74px !important;
            padding-left: 10px !important;
            padding-right: 10px !important;
        }

        body.sidebar-mini .sidebar .brand,
        body.sidebar-tertutup .sidebar .brand,
        body.sidebar-collapsed .sidebar .brand,
        .sidebar.collapsed .brand {
            justify-content: center !important;
            gap: 0 !important;
        }

        body.sidebar-mini .sidebar .brand-text,
        body.sidebar-tertutup .sidebar .brand-text,
        body.sidebar-collapsed .sidebar .brand-text,
        .sidebar.collapsed .brand-text,
        body.sidebar-mini .sidebar .navitem span,
        body.sidebar-tertutup .sidebar .navitem span,
        body.sidebar-collapsed .sidebar .navitem span,
        .sidebar.collapsed .navitem span,
        body.sidebar-mini .sidebar .logout span,
        body.sidebar-tertutup .sidebar .logout span,
        body.sidebar-collapsed .sidebar .logout span,
        .sidebar.collapsed .logout span {
            display: none !important;
        }

        body.sidebar-mini .sidebar .navitem,
        body.sidebar-tertutup .sidebar .navitem,
        body.sidebar-collapsed .sidebar .navitem,
        .sidebar.collapsed .navitem,
        body.sidebar-mini .sidebar .logout,
        body.sidebar-tertutup .sidebar .logout,
        body.sidebar-collapsed .sidebar .logout,
        .sidebar.collapsed .logout {
            justify-content: center !important;
            gap: 0 !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }
    </style>
<?php require __DIR__ . '/../_head_umum.php'; ?>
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

<body class="page-dashboard-pimpinan">

<div class="app">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">

        <div class="brand">
            <div class="logo">
                <svg viewBox="0 0 24 24">
                    <path d="M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z"/>
                </svg>
            </div>

            <span class="brand-text">Sistem Konsumsi<br>Listrik</span>
        </div>

        <nav class="nav">

            <a href="dashboard.php" class="navitem active" title="Dashboard">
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
            <a href="../auth/logout.php" class="logout" title="Keluar">
                <svg class="i" viewBox="0 0 24 24">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <path d="M16 17l5-5-5-5"/>
                    <path d="M21 12H9"/>
                </svg>
                <span>Keluar</span>
            </a>
        </div>

    </aside>

    <!-- MAIN -->
    <div class="main">

        <!-- HEADER -->
        <header>

            <button
                class="hamb"
                id="menuBtn"
                type="button"
                aria-label="Buka atau tutup sidebar"
                aria-expanded="true">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M5 7h14M5 12h10M5 17h14"/>
                </svg>

            </button>

            <!-- PROFIL -->
            <div class="profile-wrap">

                <button
                    class="profile"
                    id="profileBtn"
                    type="button"
                    aria-haspopup="true"
                    aria-expanded="false">

                    <span id="namaPengguna"><?php echo htmlspecialchars($namaTampil, ENT_QUOTES, 'UTF-8'); ?></span>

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

                <!-- DROPDOWN PROFIL -->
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

        <!-- KONTEN DASHBOARD -->
        <main class="content">

            <h1>Dashboard Pimpinan</h1>

            <p class="sub">
                Ringkasan konsumsi dan efisiensi energi gedung kampus, <?php echo htmlspecialchars($labelPeriode, ENT_QUOTES, 'UTF-8'); ?>
            </p>

            <!-- RINGKASAN -->
            <div class="cards">

                <div class="stat">

                    <div class="stat-icon yellow">
                        <svg class="i" viewBox="0 0 24 24">
                            <path d="M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z"/>
                        </svg>
                    </div>

                    <div>
                        <div class="stat-label">Total Pemakaian Listrik</div>

                        <div class="stat-value">
                            <?php echo number_format($totalKwh, 0, ',', '.'); ?><span>kWh</span>
                        </div>
                    </div>

                </div>

                <div class="stat">

                    <div class="stat-icon green">
                        <svg class="i" viewBox="0 0 24 24">
                            <path d="M4 16a8 8 0 1 1 16 0"/>
                            <path d="M12 16l4-5"/>
                        </svg>
                    </div>

                    <div>
                        <div class="stat-label">Efisiensi Rata-rata</div>
                        <div class="stat-value"><?php echo (int) $efisiensiRata; ?>%</div>
                    </div>

                </div>

            </div>

            <!-- PERINGATAN -->
            <div class="alert" role="alert">

                <svg class="i" viewBox="0 0 24 24">
                    <path d="M12 3 2 20h20L12 3Z"/>
                    <path d="M12 10v4M12 17.5v.5"/>
                </svg>

                <div>
                    <strong>Peringatan: <?php echo (int) $jumlahBoros; ?> ruang Boros</strong>

                    <p>
                        Lihat rekomendasi efisiensi pada menu
                        <a href="analisis.php" id="linkAnalisis">Analisis</a>.
                    </p>
                </div>

            </div>

            <!-- GRAFIK PERBANDINGAN -->
            <section class="card chart">

                <div class="card-head">
                    <h2>Perbandingan per Ruangan</h2>
                    <span class="hint">Pemakaian listrik (kWh)</span>
                </div>

                <svg
                    viewBox="0 0 800 285"
                    role="img"
                    aria-label="Grafik batang pemakaian listrik per ruangan">

                    <line class="grid" x1="60" x2="790" y1="20" y2="20"/>
                    <line class="grid" x1="60" x2="790" y1="64" y2="64"/>
                    <line class="grid" x1="60" x2="790" y1="108" y2="108"/>
                    <line class="grid" x1="60" x2="790" y1="152" y2="152"/>
                    <line class="grid" x1="60" x2="790" y1="196" y2="196"/>
                    <line class="base" x1="60" x2="790" y1="240" y2="240"/>

                    <text class="axis" x="52" y="24" text-anchor="end"><?php echo $stepY * 5; ?></text>
                    <text class="axis" x="52" y="68" text-anchor="end"><?php echo $stepY * 4; ?></text>
                    <text class="axis" x="52" y="112" text-anchor="end"><?php echo $stepY * 3; ?></text>
                    <text class="axis" x="52" y="156" text-anchor="end"><?php echo $stepY * 2; ?></text>
                    <text class="axis" x="52" y="200" text-anchor="end"><?php echo $stepY; ?></text>
                    <text class="axis" x="52" y="244" text-anchor="end">0</text>

                    <?php foreach ($dataRuanganChart as $idx => $item):
                        if ($idx >= 4) break;
                        $cx = $posisiX[$idx];
                        $xLeft = $cx - 28;
                        $kwhItem = max(0, (int) $item['kwh']);
                        $tinggi = ($maxKwh > 0) ? ($kwhItem / $maxKwh) * 220 : 0;
                        $yTop = round(240 - $tinggi, 1);
                        if ($tinggi < 6 && $kwhItem > 0) $yTop = 234.0;
                        $yLabel = max(14, $yTop - 8);
                        $namaSafe = htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8');
                        $kwhFormatted = number_format($kwhItem, 0, ',', '.');
                    ?>
                    <?php if ($kwhItem > 0): ?>
                    <path class="bar"
                        d="M<?php echo $xLeft; ?> 240 V<?php echo $yTop + 5; ?> a5 5 0 0 1 5-5 H<?php echo $xLeft + 51; ?> a5 5 0 0 1 5 5 V240 Z">
                        <title><?php echo $namaSafe; ?>: <?php echo $kwhFormatted; ?> kWh</title>
                    </path>
                    <?php endif; ?>

                    <text class="val" x="<?php echo $cx; ?>" y="<?php echo $yLabel; ?>" text-anchor="middle"><?php echo $kwhFormatted; ?></text>
                    <text class="xlabel" x="<?php echo $cx; ?>" y="264" text-anchor="middle"><?php echo $namaSafe; ?></text>
                    <?php endforeach; ?>

                </svg>

                <div style="text-align:right; margin-top:10px;">
                    <a href="analisis.php" class="btn-primary" style="display:inline-block; text-decoration:none;">
                        Lihat selengkapnya
                    </a>
                </div>

            </section>

        </main>

    </div>

</div>

<!-- JAVASCRIPT -->
<script src="../../js/components.js"></script>
<script src="../../js/pimpinan/dashboard.js"></script>
<script>
(function () {
    var PROFIL_SERVER = {
        nama: <?php echo json_encode($namaTampil, JSON_UNESCAPED_UNICODE); ?>,
        foto: <?php echo json_encode($fotoUrl, JSON_UNESCAPED_UNICODE); ?>
    };

    function bacaProfilLocal() {
        var hasil = { nama: '', foto: '' };
        try {
            for (var i = 0; i < localStorage.length; i++) {
                var k = localStorage.key(i) || '';
                if (!/profil|user|pimpinan/i.test(k)) continue;
                var raw = localStorage.getItem(k);
                if (!raw) continue;
                var obj = JSON.parse(raw);
                if (obj && typeof obj === 'object') {
                    if (!hasil.nama && (obj.nama_lengkap || obj.nama || obj.username)) {
                        hasil.nama = String(obj.nama_lengkap || obj.nama || obj.username);
                    }
                    if (!hasil.foto && (obj.foto || obj.foto_profil || obj.fotoUrl || obj.avatar)) {
                        hasil.foto = String(obj.foto || obj.foto_profil || obj.fotoUrl || obj.avatar);
                    }
                }
            }
        } catch (e) {}
        return hasil;
    }

    function sinkronProfilTopbar() {
        var local = bacaProfilLocal();
        var namaFinal = PROFIL_SERVER.nama || local.nama;
        var fotoFinal = PROFIL_SERVER.foto || local.foto;

        var elNama = document.getElementById('namaPengguna');
        if (elNama && namaFinal && elNama.textContent.trim() !== namaFinal) {
            elNama.textContent = namaFinal;
        }

        var elAvatar = document.getElementById('topAvatar');
        if (elAvatar && fotoFinal) {
            var currentImg = elAvatar.querySelector('img');
            var cleanFoto = fotoFinal.split('?')[0];
            if (!currentImg || (currentImg.getAttribute('src') || '').indexOf(cleanFoto) === -1) {
                var src = fotoFinal + (fotoFinal.indexOf('?') === -1 ? '?v=' + Date.now() : '');
                elAvatar.innerHTML = '<img class="avatar-img" src="' + src + '" alt="Foto profil">';
            }
        }
    }

    function pasangMiniSidebar() {
        var btn = document.getElementById('menuBtn');
        var sidebar = document.getElementById('sidebar') || document.querySelector('.sidebar');
        var app = document.querySelector('.app');
        if (!btn || !sidebar) return;

        var cleanBtn = btn.cloneNode(true);
        btn.parentNode.replaceChild(cleanBtn, btn);

        var mini = false;

        function terapkanMini(aktif) {
            mini = Boolean(aktif);
            document.body.classList.toggle('sidebar-mini', mini);
            document.body.classList.toggle('sidebar-collapsed', mini);
            document.body.classList.toggle('sidebar-tertutup', mini);
            sidebar.classList.toggle('collapsed', mini);

            if (app) {
                app.style.gridTemplateColumns = mini ? '74px minmax(0, 1fr)' : '';
            }
            sidebar.style.width = mini ? '74px' : '';
            sidebar.style.minWidth = mini ? '74px' : '';
            sidebar.style.paddingLeft = mini ? '10px' : '';
            sidebar.style.paddingRight = mini ? '10px' : '';

            var texts = sidebar.querySelectorAll('.brand-text, .navitem span, .logout span');
            texts.forEach(function (t) {
                t.style.display = mini ? 'none' : '';
            });

            var items = sidebar.querySelectorAll('.brand, .navitem, .logout');
            items.forEach(function (it) {
                it.style.justifyContent = mini ? 'center' : '';
                it.style.gap = mini ? '0' : '';
                it.style.paddingLeft = mini ? '0' : '';
                it.style.paddingRight = mini ? '0' : '';
            });

            cleanBtn.setAttribute('aria-expanded', mini ? 'false' : 'true');
        }

        terapkanMini(false);

        cleanBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            terapkanMini(!mini);
        }, true);
    }

    function jalankanSemua() {
        sinkronProfilTopbar();
        pasangMiniSidebar();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', jalankanSemua);
    } else {
        jalankanSemua();
    }

    window.addEventListener('load', function () {
        jalankanSemua();
        setTimeout(sinkronProfilTopbar, 200);
    });
})();
</script>

</body>
</html>