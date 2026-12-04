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

$dataLaporanDb = [];
$sqlLaporan = "
    SELECT
        r.id_ruangan,
        r.nama_ruangan,
        p.bulan,
        p.tahun,
        COALESCE(SUM(p.pemakaian_kwh), 0) AS total_kwh
    FROM data_tagihan p
    JOIN ruangan r ON r.id_ruangan = p.id_ruangan
    GROUP BY r.id_ruangan, r.nama_ruangan, p.tahun, p.bulan
    ORDER BY p.tahun DESC, p.bulan DESC, r.id_ruangan ASC
";
$resLaporan = $conn->query($sqlLaporan);
if ($resLaporan) {
    while ($row = $resLaporan->fetch_assoc()) {
        $dataLaporanDb[] = [
            'id_ruangan'   => (int) $row['id_ruangan'],
            'nama_ruangan' => (string) $row['nama_ruangan'],
            'bulan'        => (int) $row['bulan'],
            'tahun'        => (int) $row['tahun'],
            'total_kwh'    => (int) $row['total_kwh']
        ];
    }
}

$namaTampil = $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan (Admin) - Sistem Konsumsi Listrik</title>

    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'><path d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/></svg>">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../../css/global.css">
    <link rel="stylesheet" href="../../css/components.css">
    <?php if (file_exists(__DIR__ . '/../_head_umum.php')) { require_once __DIR__ . '/../_head_umum.php'; } ?>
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

        if (!pasang()) {
            var pengamat = new MutationObserver(function () {
                if (pasang()) pengamat.disconnect();
            });
            pengamat.observe(document.documentElement, { childList: true });
        }
    })();
    </script>
</head>

<body>
  <div class="window">

    <div class="app">
      <!-- Sidebar -->
      <aside class="sidebar" id="sidebar" aria-label="Sidebar Navigasi">
        <div class="brand">
          <div class="logo">
            <svg viewBox="0 0 24 24"><path d="M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z"/></svg>
          </div>
          <span class="brand-text">Sistem Konsumsi<br>Listrik</span>
        </div>

        <nav class="nav" aria-label="Menu Utama">
          <a href="dashboard.php" class="navitem" title="Dashboard">
            <svg class="i" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="2.5"/><rect x="14" y="3" width="7" height="7" rx="2.5"/><rect x="3" y="14" width="7" height="7" rx="2.5"/><rect x="14" y="14" width="7" height="7" rx="2.5"/></svg>
            <span>Dashboard</span>
          </a>

          <a href="data-ruangan.php" class="navitem" title="Data Ruangan">
            <svg class="i" viewBox="0 0 24 24"><path d="M6 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16"/><path d="M16 9h2a2 2 0 0 1 2 2v10"/><path d="M3 21h18"/><path d="M9 7h2M9 11h2M9 15h2"/></svg>
            <span>Data Ruangan</span>
          </a>

          <a href="data-tagihan.php" class="navitem" title="Data Tagihan">
            <svg class="i" viewBox="0 0 24 24"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9 8h6M9 12h6"/></svg>
            <span>Data Tagihan</span>
          </a>

          <a href="edit-user.php" class="navitem" title="Edit User">
            <svg class="i" viewBox="0 0 24 24"><circle cx="10" cy="8" r="4"/><path d="M3 21c0-4 3-6.5 7-6.5"/><path d="M13 21h3.5L21 16.5a1.8 1.8 0 0 0-2.5-2.5L13 19.5V21Z"/></svg>
            <span>Edit User</span>
          </a>

          <a href="laporan.php" class="navitem active" title="Laporan">
            <svg class="i" viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/></svg>
            <span>Laporan</span>
          </a>
        </nav>

        <div class="sidebar-bottom">
          <a href="../auth/logout.php" class="logout" id="logoutBtn" title="Keluar">
            <svg class="i" viewBox="0 0 24 24"><path d="M10 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h4"/><path d="M14 8l4 4-4 4"/><path d="M18 12H8"/></svg>
            <span>Keluar</span>
          </a>
        </div>
      </aside>

      <!-- Main -->
      <div class="main">
        <header class="topbar">
          <button class="hamb" id="menuBtn" type="button"
                  aria-label="Buka atau tutup sidebar"
                  aria-expanded="true">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M5 7h14M5 12h10M5 17h14"/>
            </svg>
          </button>

          <div class="profile-wrap">
            <button class="profile" id="profileBtn" type="button" aria-haspopup="true" aria-expanded="false">
              <span id="namaPengguna"><?php echo htmlspecialchars($namaTampil, ENT_QUOTES, 'UTF-8'); ?></span>
              <span class="avatar" id="topbarAvatar">
                <?php if ($fotoUrl !== ''): ?>
                  <img class="avatar-img" src="<?php echo htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Foto profil">
                <?php else: ?>
                  <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>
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

        <main class="content">

          <div class="kop-cetak">
            <img src="../../assets/images/logo-unkhair.png" alt="Logo UNKHAIR">
            <div class="kop-teks">
              <h1>Laporan Konsumsi Listrik</h1>
              <p>Universitas Khairun - Sistem Konsumsi Listrik</p>
            </div>
          </div>
          <div class="info-cetak" id="infoCetak"></div>

          <div class="report">
            <div class="filters">
              <label for="bulan">Bulan</label>
              <select id="bulan">
                <option value="Jan">Jan</option><option value="Feb">Feb</option>
                <option value="Mar">Mar</option><option value="Apr">Apr</option>
                <option value="Mei">Mei</option><option value="Jun">Jun</option>
                <option value="Jul">Jul</option><option value="Agu">Agu</option>
                <option value="Sep">Sep</option><option value="Okt">Okt</option>
                <option value="Nov" selected>Nov</option><option value="Des">Des</option>
              </select>
              <label for="tahun">Tahun</label>
              <select id="tahun">
                <option value="2024">2024</option>
                <option value="2025">2025</option>
                <option value="2026" selected>2026</option>
              </select>
              <span></span>
              <select id="status" aria-label="Status">
                <option value="">Semua Status</option>
                <option value="Normal">Normal</option>
                <option value="Boros">Boros</option>
                <option value="Hemat">Hemat</option>
              </select>
              <span></span>
              <div class="filter-actions">
                <button class="btn-primary" id="btnTampilkan" type="button">Tampilkan</button>
                <button class="btn-outline" id="btnCetak" type="button">
                  <svg class="i" viewBox="0 0 24 24"><path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7" rx="1"/></svg>
                  Cetak PDF
                </button>
              </div>
            </div>

            <div class="search search-wide">
              <svg class="i" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
              <input type="text" id="cari" placeholder="Pencarian" aria-label="Pencarian">
            </div>

            <div class="table-wrap">
              <table>
                <thead>
                  <tr><th>No</th><th>Nama Ruangan</th><th>Total kWh</th><th>STATUS</th></tr>
                </thead>
                <tbody id="tabelLaporan"></tbody>
              </table>
            </div>

            <div class="pagination report-pag">
              <button class="back" id="btnBack" type="button">Back</button>
              <span class="page-info" id="infoHalaman">1 / 1</span>
              <button class="next" id="btnNext" type="button">Next</button>
            </div>
          </div>

          <div class="ttd-cetak">
            <p>Ternate, <span id="tglCetak"></span></p>
            <p>Dicetak oleh,</p>
            <div class="ruang-ttd"></div>
            <p><strong><?php echo htmlspecialchars($namaTampil, ENT_QUOTES, 'UTF-8'); ?></strong></p>
          </div>

        </main>
      </div>
    </div>

  </div>

  <script>
    window.DATA_LAPORAN_ADMIN = <?php echo json_encode($dataLaporanDb, JSON_UNESCAPED_UNICODE); ?>;
  </script>

  <script src="../../js/helper.js"></script>
  <script src="../../js/components.js"></script>
  <script src="../../js/admin/laporan.js"></script>
</body>
</html>