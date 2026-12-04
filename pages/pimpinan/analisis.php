<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'pimpinan') {
    header("Location: ../auth/login.php");
    exit;
}

require_once '../../http/config/koneksi.php';
require_once '../../http/config/knn.php';

$namaBulanId = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$bulanAktif = 10;
$tahunAktif = 2026;
$resPeriode = $conn->query("SELECT bulan, tahun FROM data_tagihan ORDER BY tahun DESC, bulan DESC LIMIT 1");
if ($resPeriode && ($rowP = $resPeriode->fetch_assoc())) {
    $bulanAktif = (int) date('n');
    $tahunAktif = (int) date('Y');
}
$labelPeriode = ($namaBulanId[$bulanAktif] ?? 'Oktober') . ' ' . $tahunAktif;

$kolomAc = 'jumlah_ac';
$kolomLampu = 'jumlah_lampu';
$resKolom = $conn->query("SHOW COLUMNS FROM ruangan");
if ($resKolom) {
    $kolomTersedia = [];
    while ($k = $resKolom->fetch_assoc()) {
        $kolomTersedia[] = strtolower((string) ($k['Field'] ?? ''));
    }
    if (!in_array('jumlah_ac', $kolomTersedia, true)) {
        if (in_array('jml_ac', $kolomTersedia, true)) $kolomAc = 'jml_ac';
        elseif (in_array('ac', $kolomTersedia, true)) $kolomAc = 'ac';
        else $kolomAc = '0';
    }
    if (!in_array('jumlah_lampu', $kolomTersedia, true)) {
        if (in_array('jml_lampu', $kolomTersedia, true)) $kolomLampu = 'jml_lampu';
        elseif (in_array('lampu', $kolomTersedia, true)) $kolomLampu = 'lampu';
        else $kolomLampu = '0';
    }
}

$dataAnalisisDb = []; 
$stmt = $conn->prepare("
    SELECT
        r.id_ruangan,
        r.nama_ruangan,
        COALESCE(r.$kolomAc, 0) AS jml_ac,
        COALESCE(r.$kolomLampu, 0) AS jml_lampu,
        COALESCE(SUM(p.pemakaian_kwh), 0) AS total_kwh
    FROM ruangan r
    LEFT JOIN data_tagihan p
        ON p.id_ruangan = r.id_ruangan
        AND p.bulan = ?
        AND p.tahun = ?
    GROUP BY r.id_ruangan, r.nama_ruangan, jml_ac, jml_lampu
    ORDER BY r.id_ruangan ASC
");
if ($stmt) {
    $stmt->bind_param('ii', $bulanAktif, $tahunAktif);
    $stmt->execute();
    $res = $stmt->get_result();
    $no = 1;
    while ($row = $res->fetch_assoc()) {
        $ac = (int) ($row['jml_ac'] ?? 0);
        $lampu = (int) ($row['jml_lampu'] ?? 0);
        $kwh = (int) ($row['total_kwh'] ?? 0);
        $pembagi = max(1, $ac + $lampu);
        $statusKnn = '';
        if ($kwh > 0) {
            [$acF, $lampuF, $perangkatF] = ambilFiturRuangan($conn, (int) $row['id_ruangan']);
            $statusKnn = klasifikasiKnn($conn, (float) $kwh, $acF, $lampuF, $perangkatF);
        }
        $rasio = round($kwh / $pembagi, 1);

        $dataAnalisisDb[] = [
            'no'    => $no++,
            'nama'  => (string) ($row['nama_ruangan'] ?? ''),
            'ac'    => $ac,
            'lampu' => $lampu,
            'kwh'   => $kwh,
            'rasio' => $rasio,
            'status' => $statusKnn
        ];
    }
    $stmt->close();
}

$namaTampil = (string) ($_SESSION['nama_lengkap'] ?? $_SESSION['nama'] ?? 'Pimpinan');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Analisis - Sistem Konsumsi Listrik</title>

  <!-- FAVICON -->
  <link rel="icon" type="image/svg+xml"
      href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'><path d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/></svg>">

  <!-- FONT -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- CSS UTAMA -->
  <link rel="stylesheet" href="../../css/global.css">
  <link rel="stylesheet" href="../../css/components.css">
<?php require __DIR__ . '/../_head_umum.php'; ?>

  <!-- Library Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="page-analisis">

<div class="app" id="app">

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

      <a href="analisis.php" class="navitem active" title="Analisis">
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

  <!-- AREA UTAMA -->
  <main class="main">

    <!-- HEADER -->
    <header class="topbar">

      <button class="hamb" id="btn-hamburger" type="button"
        aria-label="Buka atau tutup menu"
        aria-expanded="true">

        <svg viewBox="0 0 24 24">
          <path d="M5 7h14M5 12h10M5 17h14"/>
        </svg>

      </button>

      <!-- PROFIL PIMPINAN -->
      <div class="profile-wrap" id="user-profile">

        <button class="profile" id="userBtn" type="button"
          aria-haspopup="true" aria-expanded="false">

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
        <div class="dropdown" id="user-dropdown" role="menu" hidden>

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

    <!-- KONTEN -->
    <section class="content">

      <div class="page-head">
        <h1>Analisis Pimpinan</h1>
        <p id="periodeSubjudul">
          Perbandingan konsumsi dan efisiensi energi per ruangan,
          <?php echo htmlspecialchars($labelPeriode, ENT_QUOTES, 'UTF-8'); ?>
        </p>
      </div>

      <!-- GRAFIK -->
      <div class="card chart-card">

        <div class="card-head">
          <h2>Perbandingan Listrik (bulan ini)</h2>
          <span>Pemakaian listrik (kWh)</span>
        </div>

        <div class="chart-shell">
          <div class="chart">
             <canvas id="grafikListrik"></canvas>
          </div>
        </div>

      </div>

      <!-- TABEL -->
      <div class="card table-card">

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>No</th>
                <th>N. Ruangan</th>
                <th>Jml<br>AC</th>
                <th>Jml<br>Lampu</th>
                <th>kWh</th>
                <th>RASIO</th>
                 <th>STATUS</th>
              </tr>
            </thead>

            <tbody id="tabel-data"></tbody>
          </table>
        </div>

      </div>

      <!-- PAGINATION -->
      <div class="pagination">
        <button class="pagebtn" id="btn-back" type="button">
          Back
        </button>

        <span id="page-info">1 / 1</span>

        <button class="pagebtn" id="btn-next" type="button">
          Next
        </button>
      </div>

    </section>
  </main>
</div>

<script>
  window.ANALISIS_PIMPINAN = <?php echo json_encode($dataAnalisisDb, JSON_UNESCAPED_UNICODE); ?>;
</script>

<!-- JAVASCRIPT HALAMAN -->
<script src="../../js/components.js"></script>
<script src="../../js/pimpinan/analisis.js"></script>

</body>
</html>