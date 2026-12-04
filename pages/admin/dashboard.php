<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../../http/config/koneksi.php';
require_once __DIR__ . '/../auth/cek_sesi.php';
require_once __DIR__ . '/_topbar_foto.php';

$fotoUrl = $fotoUrl ?? '';

$namaBulanSingkat = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

$namaBulanLengkap = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$tahunAktif = (int) date('Y');
$resTahun = $conn->query("SELECT MAX(tahun) AS t FROM data_tagihan");
if ($resTahun && ($rt = $resTahun->fetch_assoc()) && !empty($rt['t'])) {
    $tahunAktif = (int) $rt['t'];
}
$dataBulanan = [];

$query = "
    SELECT 
        p.bulan,
        p.tahun,
        COALESCE(SUM(p.pemakaian_kwh), 0) AS total_kwh,
        COALESCE(ROUND(AVG((p.pemakaian_kwh / NULLIF(r.batas_kwh, 0)) * 100)), 0) AS rata_persen
    FROM data_tagihan p
    JOIN ruangan r ON r.id_ruangan = p.id_ruangan
    WHERE p.tahun = ?
    GROUP BY p.tahun, p.bulan
    ORDER BY p.bulan ASC
";

$stmt = $conn->prepare($query);
if ($stmt) {
    $stmt->bind_param('i', $tahunAktif);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $b = (int) $row['bulan'];
        $dataBulanan[] = [
            'bulan'       => $namaBulanSingkat[$b] ?? (string) $b,
            'namaLengkap' => $namaBulanLengkap[$b] ?? (string) $b,
            'tahun'       => (int) $row['tahun'],
            'kwh'         => (int) $row['total_kwh'],
            'persen'      => (int) $row['rata_persen']
        ];
    }
    $stmt->close();
}

$dataTerakhir = !empty($dataBulanan)
    ? $dataBulanan[count($dataBulanan) - 1]
    : ['bulan' => 'Okt', 'namaLengkap' => 'Oktober', 'tahun' => $tahunAktif, 'kwh' => 0, 'persen' => 0];

$namaTampil = $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Admin - Sistem Konsumsi Listrik</title>

  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'%3E%3Cpath d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/%3E%3C/svg%3E">

  <link rel="stylesheet" href="../../css/global.css">
  <link rel="stylesheet" href="../../css/components.css">
  <?php require __DIR__ . '/../_head_umum.php'; ?>
</head>
<body class="dashboard-layout">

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
        <a href="dashboard.php" class="navitem active" title="Dashboard">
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

        <a href="laporan.php" class="navitem" title="Laporan">
          <svg class="i" viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/></svg>
          <span>Laporan</span>
        </a>
      </nav>

      <div class="sidebar-bottom">
        <a href="#" class="logout" id="logoutBtn" title="Keluar">
          <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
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

      <header class="topbar">

        <button class="hamb" id="menuBtn" type="button"
          aria-label="Buka atau tutup menu navigasi" aria-expanded="true">
          <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M4 7h16M4 12h10M4 17h16"/>
          </svg>
        </button>

        <div class="profile-wrap">

          <button class="profile" id="profileBtn" type="button"
            aria-haspopup="true" aria-expanded="false">

            <span id="namaPengguna"><?php echo htmlspecialchars($namaTampil, ENT_QUOTES, 'UTF-8'); ?></span>

            <span class="avatar">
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

            <a href="edit-profil.php" class="navitem" title="Edit Profil">
              <svg class="i" viewBox="0 0 24 24"><circle cx="10" cy="8" r="4"/><path d="M3 21c0-4 3-6.5 7-6.5"/><path d="M13 21h3.5L21 16.5a1.8 1.8 0 0 0-2.5-2.5L13 19.5V21Z"/></svg>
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

      <!-- KONTEN DASHBOARD -->
      <main class="content">

        <h1>Dashboard Admin</h1>
        <p class="sub">Ringkasan pemakaian listrik seluruh ruangan, <?php echo htmlspecialchars($dataTerakhir['namaLengkap'] . ' ' . $dataTerakhir['tahun'], ENT_QUOTES, 'UTF-8'); ?></p>

        <section class="stats" aria-label="Statistik Penggunaan">

          <div class="stat">
            <div class="icon yellow" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z"/>
              </svg>
            </div>
            <div>
              <div class="label">Total Pemakaian</div>
              <div class="value"><span id="totalPemakaian"><?php echo number_format($dataTerakhir['kwh'], 0, ',', '.'); ?></span> <small>kWh</small></div>
              <div class="desc">Akumulasi dari seluruh ruangan</div>
            </div>
          </div>

          <div class="stat">
            <div class="icon blue" aria-hidden="true">
              <svg class="i" viewBox="0 0 24 24">
                <path d="M3.5 17a9 9 0 1 1 17 0"/>
                <path d="M12 15l4-5"/>
              </svg>
            </div>
            <div>
              <div class="label">Total Rata-rata</div>
              <div class="value" id="rataRata"><?php echo (int) $dataTerakhir['persen']; ?>%</div>
              <div class="desc">Rata-rata pemakaian terhadap batas ruangan</div>
            </div>
          </div>

        </section>

        <section class="card" aria-labelledby="grafik-heading">

          <div class="card-head">
            <h2 id="grafik-heading">Grafik Bulanan</h2>
            <span>Pemakaian listrik per bulan (kWh)</span>
          </div>

          <div class="chart">

            <div class="y-axis" aria-hidden="true">
              <span>2.000</span>
              <span>1.500</span>
              <span>1.000</span>
              <span>500</span>
              <span>0</span>
            </div>

            <div class="plot">
              <div class="gridline" style="top:0%"></div>
              <div class="gridline" style="top:25%"></div>
              <div class="gridline" style="top:50%"></div>
              <div class="gridline" style="top:75%"></div>

              <div class="bars"></div>
            </div>

            <div class="x-axis" aria-hidden="true"></div>

          </div>
        </section>

      </main>
    </div>
  </div>
</div>

<!-- DATA DARI DATABASE -->
<script>
  window.DATA_DASHBOARD_ADMIN = <?php echo json_encode($dataBulanan, JSON_UNESCAPED_UNICODE); ?>;
</script>

<!-- JAVASCRIPT (urutan penting) -->
<script src="../../js/helper.js"></script>
<script src="../../js/components.js"></script>
<script src="../../js/admin/dashboard.js"></script>

</body>
</html>