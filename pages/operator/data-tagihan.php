<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'operator') {
    header("Location: ../auth/login.php");
    exit;
}

require_once '../../http/config/koneksi.php';

$singkatanBulanId = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

function tentukanStatusTagihan(int $kwh): string {
    if ($kwh < 500) return 'Hemat';
    if ($kwh < 1000) return 'Normal';
    return 'Boros';
}

$daftarRuanganDb = [];
$resRuangan = $conn->query("SELECT nama_ruangan FROM ruangan ORDER BY id_ruangan ASC");
if ($resRuangan) {
    while ($r = $resRuangan->fetch_assoc()) {
        $nama = trim((string) ($r['nama_ruangan'] ?? ''));
        if ($nama !== '') {
            $daftarRuanganDb[] = $nama;
        }
    }
}
if (empty($daftarRuanganDb)) {
    $daftarRuanganDb = ['R. Kelas A', 'L. Komputer', 'R. Dosen B', 'R. T.U'];
}

$tagihanDb = [];
$sqlTagihan = "
    SELECT
        p.id_pemakaian,
        r.nama_ruangan,
        p.bulan,
        p.tahun,
        p.pemakaian_kwh,
        p.status
    FROM data_tagihan p
    JOIN ruangan r ON r.id_ruangan = p.id_ruangan
    ORDER BY p.tahun DESC, p.bulan DESC, p.id_pemakaian DESC
";
$resTagihan = $conn->query($sqlTagihan);
if ($resTagihan) {
    while ($row = $resTagihan->fetch_assoc()) {
        $bln = (int) ($row['bulan'] ?? 0);
        $thn = (int) ($row['tahun'] ?? date('Y'));
        $kwh = (int) ($row['pemakaian_kwh'] ?? 0);
        $labelBln = (isset($singkatanBulanId[$bln]) ? $singkatanBulanId[$bln] : (string) $bln) . '-' . $thn;

        $tagihanDb[] = [
            'id'      => (int) ($row['id_pemakaian'] ?? 0),
            'bulan'   => $labelBln,
            'ruangan' => (string) ($row['nama_ruangan'] ?? ''),
            'kwh'     => $kwh,
            'status'  => (($row['status'] ?? '') !== '') ? $row['status'] : tentukanStatusTagihan($kwh)
        ];
    }
}

$namaTampil = $_SESSION['nama_lengkap'] ?? 'Operator';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sistem Konsumsi Listrik — Data Tagihan</title>

  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'><path d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/></svg>">

  <link rel="stylesheet" href="../../css/global.css">
  <link rel="stylesheet" href="../../css/components.css">
  <?php require __DIR__ . '/../_head_umum.php'; ?>
</head>

<body class="dashboard layout page-edit-profil page-data-tagihan">

<div class="window" id="browser">

  <div class="app">
    <aside class="sidebar" id="sidebar">
      <div class="brand">
        <div class="logo">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z"/>
          </svg>
        </div>
        <span class="brand-text">Sistem Konsumsi<br>Listrik</span>
      </div>

      <nav class="nav">
        <a href="dashboard.php" class="navitem" title="Dashboard">
          <svg class="i" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="2.5"/><rect x="14" y="3" width="7" height="7" rx="2.5"/><rect x="3" y="14" width="7" height="7" rx="2.5"/><rect x="14" y="14" width="7" height="7" rx="2.5"/></svg>
          <span>Dashboard</span>
        </a>

        <a href="data-ruangan.php" class="navitem" title="Data Ruangan">
          <svg class="i" viewBox="0 0 24 24"><path d="M6 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16"/><path d="M16 9h2a2 2 0 0 1 2 2v10"/><path d="M3 21h18"/><path d="M9 7h2M9 11h2M9 15h2"/></svg>
          <span>Data Ruangan</span>
        </a>

        <a href="data-tagihan.php" class="navitem active" title="Data Tagihan">
          <svg class="i" viewBox="0 0 24 24"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9 8h6M9 12h6"/></svg>
          <span>Data Tagihan</span>
        </a>
      </nav>

      <div class="sidebar-bottom">
        <a href="../auth/logout.php" class="logout" id="logout" title="Keluar">
          <svg class="i" viewBox="0 0 24 24">
            <path d="M10 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h4"/>
            <path d="M14 8l4 4-4 4"/>
            <path d="M18 12H8"/>
          </svg>
          <span>Keluar</span>
        </a>
      </div>
    </aside>

    <main class="main">
      <header>
        <button class="hamb" id="menuBtn" type="button"
          aria-label="Buka atau tutup menu navigasi" aria-expanded="true">
          <svg class="i" viewBox="0 0 24 24">
            <path d="M6 8h12M6 12h8M6 16h12"/>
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

    <a href="pengaturan.php" role="menuitem" id="menuPengaturan">
        <svg class="i" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="3"/>
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
        </svg>
        <span>Pengaturan</span>
    </a>

</div>
        </div>
      </header>

      <section class="content">
        <form id="filterForm">
          <div class="filters">
            <div>
              <label for="roomFilter">Pilih Ruangan</label>
              <select id="roomFilter">
                <option value="">Semua Ruangan</option>
                <?php foreach ($daftarRuanganDb as $nmRuang): ?>
                  <option value="<?php echo htmlspecialchars($nmRuang, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($nmRuang, ENT_QUOTES, 'UTF-8'); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div>
              <label for="monthFilter">Bulan</label>
              <select id="monthFilter"></select>
            </div>

            <div>
              <label for="usageFilter">Pemakaian</label>
              <select id="usageFilter">
                <option value="">Semua Pemakaian</option>
                <option value="low">Di bawah 500 kWh</option>
                <option value="medium">500–999 kWh</option>
                <option value="high">1000 kWh ke atas</option>
              </select>
            </div>
          </div>

          <button class="primary filter-submit" type="submit">
            SIMPAN DAN ANALISIS
          </button>
        </form>

        <div class="tablewrap">
          <table>
            <thead>
              <tr>
                <th>Tanggal Bulan</th>
                <th>N. Ruangan</th>
                <th>Pemakaian</th>
                <th>STATUS</th>
                <th>AKSI</th>
              </tr>
            </thead>
            <tbody id="billRows"></tbody>
          </table>
        </div>

        <div class="footer">
          <button class="pager" id="backBtn" type="button">Back</button>
          <span class="pagecount" id="pageCount">1 / 1</span>
          <button class="pager" id="nextBtn" type="button">Next</button>
        </div>
      </section>
    </main>
  </div>
</div>

<div class="modalback" id="modalBack" role="dialog"
  aria-modal="true" aria-labelledby="modalTitle">

  <form class="modal" id="billForm" novalidate>
    <h2 id="modalTitle">Edit Data Tagihan</h2>

    <div class="field">
      <label for="billMonth">Tanggal Bulan</label>
      <select id="billMonth"></select>
    </div>

    <div class="field">
      <label for="billRoom">Nama Ruangan</label>
      <select id="billRoom">
        <?php foreach ($daftarRuanganDb as $nmRuang): ?>
          <option value="<?php echo htmlspecialchars($nmRuang, ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo htmlspecialchars($nmRuang, ENT_QUOTES, 'UTF-8'); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label for="billUsage">Pemakaian (kWh)</label>
      <input id="billUsage" type="text" inputmode="numeric">
      <small class="error-text" id="errorUsage"></small>
    </div>

    <div class="field">
      <label for="billStatus">Status</label>
      <select id="billStatus" disabled>
        <option>Normal</option>
        <option>Boros</option>
        <option>Hemat</option>
      </select>
    </div>

    <div class="modalactions">
      <button type="button" class="secondary" id="cancelBtn">Batal</button>
      <button class="save" type="submit">Simpan</button>
    </div>
  </form>
</div>

<div class="toast" id="toast"></div>

<script>
  window.DATA_TAGIHAN_OPERATOR = <?php echo json_encode($tagihanDb, JSON_UNESCAPED_UNICODE); ?>;
</script>

<script src="../../js/helper.js"></script>
<script src="../../js/components.js"></script>
<script src="../../js/operator/data-tagihan.js"></script>

</body>
</html>