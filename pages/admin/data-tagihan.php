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

$bulanSingkatMap = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

$daftarRuangan = [];
$resRuangan = $conn->query("SELECT id_ruangan, nama_ruangan FROM ruangan ORDER BY nama_ruangan ASC");
if ($resRuangan) {
    while ($r = $resRuangan->fetch_assoc()) {
        $daftarRuangan[] = $r['nama_ruangan'];
    }
}

$dataTagihanDb = [];
$queryTagihan = "
    SELECT p.id_pemakaian, p.bulan, p.tahun, p.pemakaian_kwh, p.status, r.nama_ruangan
    FROM data_tagihan p
    JOIN ruangan r ON r.id_ruangan = p.id_ruangan
    ORDER BY p.tahun DESC, p.bulan DESC, p.id_pemakaian DESC
";
$resTagihan = $conn->query($queryTagihan);
if ($resTagihan) {
    while ($row = $resTagihan->fetch_assoc()) {
        $b = (int) $row['bulan'];
        $t = (int) $row['tahun'];
        $labelBulan = ($bulanSingkatMap[$b] ?? (string) $b) . '-' . $t;
        $dataTagihanDb[] = [
            'id'      => (int) $row['id_pemakaian'],
            'bulan'   => $labelBulan,
            'ruangan' => $row['nama_ruangan'],
            'kwh'     => (int) $row['pemakaian_kwh'],
            'status'  => (string) ($row['status'] ?? '')
        ];
    }
}

$namaTampil = 'Admin';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>Data Tagihan - Sistem Konsumsi Listrik</title>

  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="icon" type="image/svg+xml"
    href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'%3E%3Cpath d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/%3E%3C/svg%3E">

  <link rel="stylesheet" href="../../css/global.css">
  <link rel="stylesheet" href="../../css/components.css">
  <?php if (file_exists(__DIR__ . '/../_head_umum.php')) { require_once __DIR__ . '/../_head_umum.php'; } ?>

</head>

<body>

<div class="window">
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

      <nav class="nav" aria-label="Menu Utama">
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
        <a href="../auth/logout.php" class="logout" id="logoutBtn" title="Keluar">
          <svg class="i" viewBox="0 0 24 24">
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

      <header class="topbar">

        <button class="hamb" id="menuBtn" type="button"
          aria-label="Buka atau tutup menu navigasi"
          aria-expanded="true">
          <svg class="i" viewBox="0 0 24 24">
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
        <button class="btn-primary" id="btnTambahTagihan" type="button" style="margin-bottom: 14px;">
          + Tambah Tagihan
        </button>

        <form id="filterForm">

          <div class="filters">

            <div class="filter-item">
              <label for="roomFilter">Pilih Ruangan</label>
              <div class="select-wrapper">
                <select id="roomFilter">
                  <option value="">Semua Ruangan</option>
                  <?php foreach ($daftarRuangan as $namaRuang): ?>
                    <option value="<?php echo htmlspecialchars($namaRuang, ENT_QUOTES, 'UTF-8'); ?>">
                      <?php echo htmlspecialchars($namaRuang, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <svg class="select-icon" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="m6 9 6 6 6-6" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
              </div>
            </div>

            <div class="filter-item">
              <label for="monthFilter">Bulan</label>
              <div class="select-wrapper">
                <select id="monthFilter"></select>
                <svg class="select-icon" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="m6 9 6 6 6-6" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
              </div>
            </div>

            <div class="filter-item">
              <label for="usageFilter">Pemakaian</label>
              <div class="select-wrapper">
                <select id="usageFilter">
                  <option value="">Semua Pemakaian</option>
                  <option value="low">Di bawah 500</option>
                  <option value="medium">500–999</option>
                  <option value="high">1.000 ke atas</option>
                </select>
                <svg class="select-icon" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="m6 9 6 6 6-6" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
              </div>
            </div>

          </div>

          <button class="btn-primary" type="submit" style="margin-top: 10px;">
            SIMPAN DAN ANALISIS
          </button>

        </form>

        <div class="table-wrap" style="margin-top: 14px;">
          <table>
            <thead>
              <tr>
                <th>Tanggal Bulan</th>
                <th>N. Ruangan</th>
                <th>Pemakaian</th>
                <th>STATUS</th>
              </tr>
            </thead>
            <tbody id="billRows"></tbody>
          </table>
        </div>

        <div class="pagination">
          <button class="back" id="backBtn" type="button">Back</button>
          <span id="pageCount" class="page-info">1 / 1</span>
          <button class="next" id="nextBtn" type="button">Next</button>
        </div>

      </main>

    </div>

  </div>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>
<div class="modal-overlay" id="modalTagihan" role="dialog" aria-modal="true" aria-labelledby="judulModalTagihan" hidden>
  <div class="modal-box">
    <h2 id="judulModalTagihan">Tambah Tagihan</h2>

    <form id="formTagihan" novalidate>

      <div class="modal-field">
        <label for="tagihanRuangan">Ruangan</label>
        <select id="tagihanRuangan">
          <option value="">Pilih ruangan</option>
          <?php foreach ($daftarRuangan as $namaRuang): ?>
            <option value="<?php echo htmlspecialchars($namaRuang, ENT_QUOTES, 'UTF-8'); ?>">
              <?php echo htmlspecialchars($namaRuang, ENT_QUOTES, 'UTF-8'); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="modal-field">
        <label for="tagihanBulan">Bulan</label>
        <select id="tagihanBulan"></select>
      </div>

      <div class="modal-field">
        <label for="tagihanKwh">Pemakaian (kWh)</label>
        <input type="text" id="tagihanKwh" inputmode="numeric" placeholder="Masukkan angka">
      </div>

      <p id="tagihanPesan" role="alert" hidden style="color:#dc2626;font-size:13px;margin:6px 0 0;"></p>

      <div class="modal-actions">
        <button type="button" class="btn-batal" id="btnBatalTagihan">Batal</button>
        <button type="submit" class="btn-simpan">Simpan</button>
      </div>

    </form>
  </div>
</div>

<script>
  window.DATA_TAGIHAN_ADMIN = <?php echo json_encode($dataTagihanDb, JSON_UNESCAPED_UNICODE); ?>;
</script>

<!-- JAVASCRIPT (urutan penting) -->
<script src="../../js/helper.js"></script>
<script src="../../js/components.js"></script>
<script src="../../js/admin/data-tagihan.js"></script>
<script src="../../js/admin/input-tagihan.js"></script>
<script>
  (function () {
    var el = document.getElementById('namaPengguna');
    if (!el) return;
    el.textContent = 'Admin';
    var pengamat = new MutationObserver(function () {
      if (el.textContent.trim() !== 'Admin') {
        el.textContent = 'Admin';
      }
    });
    pengamat.observe(el, { childList: true, characterData: true, subtree: true });
  })();
</script>

</body>
</html>