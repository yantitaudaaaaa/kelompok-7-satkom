<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'operator') {
    header("Location: ../auth/login.php");
    exit;
}

require_once '../../http/config/koneksi.php';

function normalisasiFotoProfil($rawFoto): string
{
    $foto = trim((string) $rawFoto);
    if ($foto === '') {
        return '';
    }

    if (preg_match('#^(https?://|data:image/)#i', $foto)) {
        return $foto;
    }

    if (strpos($foto, '/') === 0) {
        return $foto;
    }

    $fotoBersih = preg_replace('#^(\./|\.\./)+#', '', $foto);
    $fotoBersih = ltrim((string) $fotoBersih, '/');

    if (strpos($fotoBersih, 'sistem-listrik/') === 0) {
        return '/' . $fotoBersih;
    }

    if (strpos($fotoBersih, 'uploads/') === 0 || strpos($fotoBersih, 'assets/') === 0 || strpos($fotoBersih, 'img/') === 0) {
        return '/sistem-listrik/' . $fotoBersih;
    }

    return '/sistem-listrik/uploads/profil/' . $fotoBersih;
}

$namaTampil = trim((string) ($_SESSION['nama_lengkap'] ?? $_SESSION['nama'] ?? 'Operator'));
if ($namaTampil === '' || preg_match('/^operator\s+gedung$/i', $namaTampil)) {
    $namaTampil = 'Operator';
}

$fotoUrl = normalisasiFotoProfil(
    $_SESSION['foto_profil'] ?? $_SESSION['foto'] ?? $_SESSION['avatar'] ?? ''
);

// Sinkronkan foto terbaru dari database jika id user / username tersedia
$idUser = $_SESSION['id_user'] ?? $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;
$usernameSesi = trim((string) ($_SESSION['username'] ?? ''));

$kandidatTabel = ['users', 'pengguna', 'akun'];
foreach ($kandidatTabel as $namaTabel) {
    $cekTabel = @$conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($namaTabel) . "'");
    if (!$cekTabel || $cekTabel->num_rows === 0) {
        continue;
    }

    $kolomList = [];
    $resKolom = @$conn->query("SHOW COLUMNS FROM `" . $namaTabel . "`");
    if ($resKolom) {
        while ($k = $resKolom->fetch_assoc()) {
            $kolomList[] = strtolower((string) ($k['Field'] ?? ''));
        }
    }

    $kolomFoto = in_array('foto_profil', $kolomList, true)
        ? 'foto_profil'
        : (in_array('foto', $kolomList, true)
            ? 'foto'
            : (in_array('avatar', $kolomList, true) ? 'avatar' : ''));

    if ($kolomFoto === '') {
        continue;
    }

    $whereClause = '';
    if (!empty($idUser) && is_numeric($idUser)) {
        $kolomId = in_array('id_user', $kolomList, true)
            ? 'id_user'
            : (in_array('id', $kolomList, true) ? 'id' : '');
        if ($kolomId !== '') {
            $whereClause = "`$kolomId` = " . (int) $idUser;
        }
    } elseif ($usernameSesi !== '' && in_array('username', $kolomList, true)) {
        $whereClause = "`username` = '" . $conn->real_escape_string($usernameSesi) . "'";
    }

    if ($whereClause === '') {
        continue;
    }

    $sqlUser = "SELECT `$kolomFoto` AS foto_db FROM `$namaTabel` WHERE $whereClause LIMIT 1";
    $resUser = @$conn->query($sqlUser);
    if ($resUser && $rowUser = $resUser->fetch_assoc()) {
        $fotoDb = trim((string) ($rowUser['foto_db'] ?? ''));
        if ($fotoDb !== '') {
            $fotoUrl = normalisasiFotoProfil($fotoDb);
            $_SESSION['foto_profil'] = $fotoDb;
        }
        break;
    }
}

$daftarRuangan = [];
$resRuangan = @$conn->query("SELECT id_ruangan, nama_ruangan FROM ruangan ORDER BY id_ruangan ASC");
if ($resRuangan) {
    while ($r = $resRuangan->fetch_assoc()) {
        $nama = trim((string) ($r['nama_ruangan'] ?? ''));
        if ($nama !== '') {
            $daftarRuangan[] = $nama;
        }
    }
}
if (empty($daftarRuangan)) {
    $daftarRuangan = ['R. Kelas A', 'L. Komputer', 'R. Dosen', 'R. TU'];
}

$namaBulanId = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$riwayatDb = [];
$sqlRiwayat = "
    SELECT
        p.id_pemakaian,
        r.nama_ruangan,
        p.bulan,
        p.tahun,
        p.pemakaian_kwh,
        p.status,
        DATE_FORMAT(COALESCE(p.tanggal_input, CURDATE()), '%d-%m-%Y') AS tanggal_tampil
    FROM data_tagihan p
    JOIN ruangan r ON r.id_ruangan = p.id_ruangan
    ORDER BY p.id_pemakaian DESC
";
$resRiwayat = @$conn->query($sqlRiwayat);
if ($resRiwayat) {
    while ($row = $resRiwayat->fetch_assoc()) {
        $blnAngka = (int) ($row['bulan'] ?? 0);
        $thnAngka = (int) ($row['tahun'] ?? date('Y'));
        $labelBulan = (isset($namaBulanId[$blnAngka]) ? $namaBulanId[$blnAngka] : (string) $blnAngka) . ' ' . $thnAngka;

        $riwayatDb[] = [
            'tanggal' => (string) ($row['tanggal_tampil'] ?? date('d-m-Y')),
            'ruangan' => (string) ($row['nama_ruangan'] ?? ''),
            'bulan'   => $labelBulan,
            'kwh'     => (int) ($row['pemakaian_kwh'] ?? 0),
            'status'  => (string) ($row['status'] ?? '')
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>Dashboard Operator - Sistem Konsumsi Listrik</title>

  <!-- Favicon -->
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'><path d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/></svg>">

  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- CSS -->
  <link rel="stylesheet" href="../../css/global.css">
  <link rel="stylesheet" href="../../css/components.css">
  <?php require __DIR__ . '/../_head_umum.php'; ?>
</head>

<body class="operator-page">

<div class="window">

  <!-- TITLEBAR -->
  <div class="titlebar">
    <div class="dots">
      <span></span>
      <span></span>
      <span></span>
    </div>

    <span class="close">
      <svg class="i" viewBox="0 0 24 24">
        <path d="M6 6l12 12M18 6L6 18"/>
      </svg>
    </span>
  </div>

  <div class="app">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar" aria-label="Sidebar Navigasi">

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

      <!-- MENU NAVIGASI -->
      <nav class="nav">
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
      </nav>

      <!-- LOGOUT -->
      <div class="sidebar-bottom">

        <a href="../auth/logout.php" class="logout" id="logoutBtn" title="Keluar">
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
      <header class="topbar">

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

        <!-- PROFIL OPERATOR -->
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
                <img
                  class="avatar-img"
                  src="<?php echo htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8'); ?>"
                  alt="Foto profil"
                  onerror="this.style.display='none'; if (this.nextElementSibling) this.nextElementSibling.style.display='';">
                <svg class="i" viewBox="0 0 24 24" style="display:none;">
                  <circle cx="12" cy="8" r="4"/>
                  <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>
                </svg>
              <?php else: ?>
                <svg class="i" viewBox="0 0 24 24">
                  <circle cx="12" cy="8" r="4"/>
                  <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>
                </svg>
              <?php endif; ?>
            </span>

            <span class="caret">⌄</span>

          </button>

          <!-- DROPDOWN -->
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

      <!-- KONTEN DASHBOARD -->
      <main class="content">

        <h1>Dashboard Operator</h1>

        <p class="sub">
          Input pemakaian listrik per ruangan dan pantau riwayatnya
        </p>

        <!-- FORM INPUT -->
        <section class="card operator-card">

          <h2>Input Pemakaian Listrik</h2>

          <form id="inputForm" class="operator-form" novalidate>

            <div class="filters">

              <!-- RUANGAN -->
              <div class="field">

                <label for="ruangan">Ruangan</label>

                <select id="ruangan" name="ruangan">
                  <option value="" selected disabled>Pilih ruangan</option>
                  <?php foreach ($daftarRuangan as $namaRuang): ?>
                    <option value="<?php echo htmlspecialchars($namaRuang, ENT_QUOTES, 'UTF-8'); ?>">
                      <?php echo htmlspecialchars($namaRuang, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                  <?php endforeach; ?>
                </select>

              </div>

              <!-- BULAN -->
              <div class="field">

                <label for="bulan">Bulan</label>

                <select id="bulan" name="bulan">
                  <option value="" selected disabled>Pilih bulan</option>
                  <?php for ($b = 1; $b <= 12; $b++): ?>
                    <?php $labelOpsi = $namaBulanId[$b] . ' ' . date('Y'); ?>
                    <option value="<?php echo $labelOpsi; ?>"><?php echo $labelOpsi; ?></option>
                  <?php endfor; ?>
                </select>

              </div>

              <!-- PEMAKAIAN -->
              <div class="field">

                <label for="kwh">Pemakaian (kWh)</label>

                <input
                  id="kwh"
                  name="kwh"
                  type="number"
                  min="0"
                  placeholder="Masukkan angka">

              </div>

              <!-- SIMPAN -->
              <button class="btn-primary" type="submit">
                Simpan
              </button>

            </div>

          </form>

        </section>

        <!-- TABEL RIWAYAT -->
        <section class="card operator-card">

          <h2>Riwayat Input Pemakaian</h2>

          <div class="table-wrap">

            <table>

              <thead>
                <tr>
                  <th>Tanggal</th>
                  <th>Ruangan</th>
                  <th>Pemakaian (kWh)</th>
                  <th>Status</th>
                </tr>
              </thead>

              <tbody id="tabelRiwayat"></tbody>

            </table>

          </div>

          <!-- PAGINATION -->
          <div class="pagination report-pag">
            <button class="back" id="btnBack" type="button">Back</button>
            <span class="page-info" id="infoHalaman">1 / 1</span>
            <button class="next" id="btnNext" type="button">Next</button>
          </div>

        </section>

      </main>
    </div>
  </div>
</div>

<script>
  window.RIWAYAT_OPERATOR_DB = <?php echo json_encode($riwayatDb, JSON_UNESCAPED_UNICODE); ?>;
</script>

<!-- JAVASCRIPT -->
<script src="../../js/components.js"></script>
<script src="../../js/operator/dashboard.js"></script>

</body>
</html>