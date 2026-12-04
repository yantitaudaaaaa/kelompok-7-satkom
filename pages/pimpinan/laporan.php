<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'pimpinan') {
    header("Location: ../auth/login.php");
    exit;
}

require_once '../../http/config/koneksi.php';

$singkatanBulanId = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

function tentukanStatusLaporan(int $kwh): string {
    if ($kwh < 500) return 'HEMAT';
    if ($kwh < 1000) return 'NORMAL';
    return 'BOROS';
}

$laporanDb = [];
$sqlLaporan = "
    SELECT
        p.id_pemakaian,
        r.nama_ruangan,
        p.bulan,
        p.tahun,
        p.status,
        COALESCE(p.pemakaian_kwh, 0) AS total_kwh
    FROM data_tagihan p
    JOIN ruangan r ON r.id_ruangan = p.id_ruangan
    ORDER BY p.tahun DESC, p.bulan DESC, r.nama_ruangan ASC
";
$resLaporan = $conn->query($sqlLaporan);
if ($resLaporan) {
    $urut = 1;
    while ($row = $resLaporan->fetch_assoc()) {
        $blnAngka = (int) ($row['bulan'] ?? 0);
        $thnAngka = (int) ($row['tahun'] ?? 2026);
        $kwhVal   = (int) ($row['total_kwh'] ?? 0);
        $statusDb = trim((string) ($row['status'] ?? ''));

        $laporanDb[] = [
            'id'       => (int) ($row['id_pemakaian'] ?? $urut),
            'monthNum' => $blnAngka,
            'month'    => $singkatanBulanId[$blnAngka] ?? (string) $blnAngka,
            'year'     => (string) $thnAngka,
            'room'     => (string) ($row['nama_ruangan'] ?? ''),
            'kwh'      => $kwhVal,
            'status'   => $statusDb !== '' ? strtoupper($statusDb) : tentukanStatusLaporan($kwhVal)
        ];
        $urut++;
    }
}

$namaTampil = (string) ($_SESSION['nama_lengkap'] ?? $_SESSION['nama'] ?? 'Pimpinan');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Laporan - Sistem Konsumsi Listrik</title>

    <link rel="icon" type="image/svg+xml"
        href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'><path d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/></svg>">

    <link rel="stylesheet" href="../../css/global.css">
    <link rel="stylesheet" href="../../css/components.css">
<?php require __DIR__ . '/../_head_umum.php'; ?>
    <link rel="stylesheet" href="../../css/cetak.css">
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

       // <body> belum ada saat <head> dibaca: pasang begitu <body> terbentuk
       if (!pasang()) {
           var pengamat = new MutationObserver(function () {
               if (pasang()) pengamat.disconnect();
           });
           pengamat.observe(document.documentElement, { childList: true });
       }
   })();
   </script>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body class="page-laporan-pimpinan">

<div class="app">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">

        <div class="brand">

            <div class="logo">
                <svg viewBox="0 0 24 24">
                    <path d="M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z"/>
                </svg>
            </div>

            <span class="brand-text">
                Sistem Konsumsi<br>Listrik
            </span>

        </div>

        <nav class="nav">

            <a href="dashboard.php" class="navitem">
                <svg class="i" viewBox="0 0 24 24">
                    <rect x="3" y="3" width="7" height="7" rx="2"/>
                    <rect x="14" y="3" width="7" height="7" rx="2"/>
                    <rect x="3" y="14" width="7" height="7" rx="2"/>
                    <rect x="14" y="14" width="7" height="7" rx="2"/>
                </svg>
                <span>Dashboard</span>
            </a>

            <a href="laporan.php" class="navitem active">
                <svg class="i" viewBox="0 0 24 24">
                    <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/>
                    <path d="M14 3v5h5"/>
                    <path d="M9 13h6M9 17h4"/>
                </svg>
                <span>Laporan</span>
            </a>

            <a href="analisis.php" class="navitem">
                <svg class="i" viewBox="0 0 24 24">
                    <path d="M4 21V9M9 21V4M14 21V8M19 21V12"/>
                    <path d="M2 21h20"/>
                </svg>
                <span>Analisis</span>
            </a>

        </nav>

        <div class="sidebar-bottom">

            <a href="../auth/logout.php" class="logout" id="logoutBtn">
                <svg class="i" viewBox="0 0 24 24">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <path d="M16 17l5-5-5-5"/>
                    <path d="M21 12H9"/>
                </svg>
                <span>Keluar</span>
            </a>

        </div>

    </aside>

    <!-- AREA UTAMA -->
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

                    <span><?php echo htmlspecialchars($namaTampil, ENT_QUOTES, 'UTF-8'); ?></span>

                    <span class="avatar" id="topAvatar">
                        <svg class="i" viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>
                        </svg>
                    </span>

                    <span class="caret">⌄</span>

                </button>

                <!-- DROPDOWN PROFIL -->
                <div
                    class="dropdown"
                    id="profileMenu"
                    role="menu"
                    hidden>

                    <a href="edit-profil.php" role="menuitem">
                        <svg class="i" viewBox="0 0 24 24">
                            <circle cx="10" cy="8" r="4"/>
                            <path d="M3 21c0-4 3-6.5 7-6.5"/>
                            <path d="M13 21h3.5L21 16.5a1.8 1.8 0 0 0-2.5-2.5L13 19.5V21Z"/>
                        </svg>
                        Edit Profil
                    </a>

                    <a href="pengaturan.php" role="menuitem">
                        <svg class="i" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                        </svg>
                        Pengaturan
                    </a>

                </div>

            </div>

        </header>

        <!-- KONTEN LAPORAN -->
        <main class="content">

    <!-- KOP (hanya tampil saat cetak) -->
    <div class="kop-cetak">
        <img src="../../assets/images/logo-unkhair.png" alt="Logo UNKHAIR">
        <div class="kop-teks">
            <h1>Laporan Konsumsi Listrik</h1>
            <p>Universitas Khairun - Sistem Konsumsi Listrik</p>
        </div>
    </div>
    <div class="info-cetak" id="infoCetak"></div>

    <h1 class="page-title">Laporan Konsumsi Listrik</h1>
    <p class="page-subtitle">Rekapitulasi pemakaian listrik berdasarkan ruangan dan periode</p>

    <!-- FILTER -->
    <div class="filters">
        <label for="month">Bulan</label>
        <select id="month">
            <option value="" data-i18n="allMonths">Semua Bulan</option>
            <option value="1">Jan</option>
            <option value="2">Feb</option>
            <option value="3">Mar</option>
            <option value="4">Apr</option>
            <option value="5">Mei</option>
            <option value="6">Jun</option>
            <option value="7">Jul</option>
            <option value="8">Agu</option>
            <option value="9">Sep</option>
            <option value="10">Okt</option>
            <option value="11">Nov</option>
            <option value="12">Des</option>
        </select>

        <label for="year">Tahun</label>
        <select id="year" class="year-select">
            <option value="2026">2026</option>
            <option value="2025">2025</option>
            <option value="2024">2024</option>
        </select>

        <label for="statusFilter">Status</label>
        <select id="statusFilter" class="status-select">
            <option value="" data-i18n="allStatus">Semua Status</option>
            <option value="NORMAL">Normal</option>
            <option value="BOROS">Boros</option>
            <option value="HEMAT">Hemat</option>
        </select>

        <div class="filter-actions">
            <button class="btn-show" id="showBtn" type="button">Tampilkan</button>
            <button class="btn-pdf" id="pdfBtn" type="button">
                <svg class="i" viewBox="0 0 24 24">
                    <path d="M6 9V3h12v6"/>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                    <path d="M6 14h12v7H6z"/>
                    <path d="M17 12h.01"/>
                </svg>
                Cetak PDF
            </button>
        </div>
    </div>

    <!-- PENCARIAN -->
    <div class="search">
        <svg class="i" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="7"/>
            <path d="m20 20-4-4"/>
        </svg>
        <input type="text" id="search" placeholder="Pencarian..." aria-label="Cari laporan">
    </div>

    <!-- TABEL -->
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Ruangan</th>
                    <th>Periode</th>
                    <th>Total kWh</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="rows"></tbody>
        </table>
    </div>

    <!-- TANDA TANGAN (hanya tampil saat cetak) -->
    <div class="ttd-cetak">
        <p>Ternate, <span id="tglCetak"></span></p>
        <p>Dicetak oleh,</p>
        <div class="ruang-ttd"></div>
        <p><strong><?php echo htmlspecialchars($namaTampil, ENT_QUOTES, 'UTF-8'); ?></strong></p>
    </div>

    <!-- PAGINATION -->
    <div class="pagination">
        <button id="back" type="button" disabled>Back</button>
        <span id="pageCount">1 / 1</span>
        <button id="next" type="button">Next</button>
    </div>

</main>

    </div><!-- /.main -->

</div><!-- /.app -->

<!-- NOTIFIKASI -->
<div class="notice" id="notice"></div>

<script>
    window.LAPORAN_PIMPINAN = <?php echo json_encode($laporanDb, JSON_UNESCAPED_UNICODE); ?>;
</script>

<!-- JAVASCRIPT -->
<script src="../../js/components.js"></script>
<script src="../../js/pimpinan/laporan.js"></script>

</body>
</html>