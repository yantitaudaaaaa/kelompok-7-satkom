<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'operator') {
    header("Location: ../auth/login.php");
    exit;
}

require_once '../../http/config/koneksi.php';

$dataRuanganDb = [];
$sql = "SELECT * FROM ruangan ORDER BY id_ruangan ASC";
$res = $conn->query($sql);

if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $idVal = (int) ($row['id'] ?? $row['id_ruangan'] ?? 0);
        $namaVal = (string) ($row['nama'] ?? $row['nama_ruangan'] ?? '');
        $acVal = (int) ($row['ac'] ?? $row['jumlah_ac'] ?? 0);
        $lampuVal = (int) ($row['lampu'] ?? $row['jumlah_lampu'] ?? 0);
        $tvVal = (int) ($row['jumlah_smart_tv'] ?? 0);
        $komputerVal = (int) ($row['jumlah_komputer'] ?? 0);
        $laptopVal = (int) ($row['jumlah_laptop'] ?? 0);
        $proyektorVal = (int) ($row['jumlah_proyektor'] ?? 0);
        $peralatanLainVal = (string) ($row['peralatan_lain'] ?? '');

        if ($namaVal !== '') {
            $dataRuanganDb[] = [
                'id' => $idVal,
                'nama' => $namaVal,
                'ac' => $acVal,
                'lampu' => $lampuVal,
                'smart_tv' => $tvVal,
                'komputer' => $komputerVal,
                'laptop' => $laptopVal,
                'proyektor' => $proyektorVal,
                'peralatan_lain' => $peralatanLainVal
            ];
        }
    }
}
$verJs = time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Ruangan - Sistem Konsumsi Listrik</title>

    <!-- FAVICON -->
    <link rel="icon" type="image/svg+xml"
        href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'><path d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/></svg>">

    <!-- FONT -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link rel="stylesheet" href="../../css/global.css">
    <link rel="stylesheet" href="../../css/components.css">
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

<body class="data-ruangan-page">

<div class="window">

    <!-- TITLEBAR -->
    <div class="titlebar">
        <div class="dots">
            <span></span>
            <span></span>
            <span></span>
        </div>

        <span class="close">
            <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M6 6l12 12M18 6L6 18"/>
            </svg>
        </span>
    </div>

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

                <a href="data-ruangan.php" class="navitem active" title="Data Ruangan">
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

            </nav>

            <div class="sidebar-bottom">
                <a href="../auth/logout.php" class="logout" title="Keluar">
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
                    aria-label="Buka atau tutup sidebar"
                    aria-expanded="true">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M5 7h14M5 12h10M5 17h14"/>
                    </svg>
                </button>

                <div class="profile-wrap">

                    <button class="profile" id="profileBtn" type="button"
                        aria-haspopup="true" aria-expanded="false">

                        Operator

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

            <!-- KONTEN UTAMA -->
            <main class="content">

                <!-- TOOLBAR PENCARIAN & TAMBAH -->
                <div class="toolbar">
                    <div class="search">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path d="M20 20l-3.5-3.5"/>
                        </svg>
                        <input type="text" id="cari"
                            placeholder="Pencarian"
                            aria-label="Pencarian">
                    </div>

                    <button type="button" class="btn-primary" id="btnTambah">+ Tambah Ruangan</button>
                </div>

                <!-- TABEL DATA RUANGAN -->
                <div class="table-wrap">
                    <table id="tabelRuangan">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Ruangan</th>
                                <th>Jml AC</th>
                                <th>Jml Lampu</th>
                                <th>Smart TV</th>
                                <th>Komputer</th>
                                <th>Laptop</th>
                                <th>Proyektor</th>
                                <th>Peralatan Lain</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Data dimuat lewat JavaScript -->
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <div class="pagination">
                    <button class="back" id="btnBack" type="button">Back</button>
                    <span class="page-info" id="pageInfo">1 / 1</span>
                    <button class="next" id="btnNext" type="button">Next</button>
                </div>

            </main>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH RUANGAN -->
<div class="modal" id="modalTambah" hidden>
    <form class="modal-box" id="formTambah" novalidate>

        <h3>Tambah Ruangan</h3>

        <div class="modal-field">
            <label for="addNama">Nama Ruangan</label>
            <input type="text" id="addNama" required>
        </div>

        <div class="modal-field">
            <label for="addAc">Jumlah AC</label>
            <input type="number" id="addAc" min="0" value="0" required>
        </div>

        <div class="modal-field">
            <label for="addLampu">Jumlah Lampu</label>
            <input type="number" id="addLampu" min="0" value="0" required>
        </div>

        <div class="modal-field">
            <label for="addTv">Jumlah Smart TV</label>
            <input type="number" id="addTv" min="0" value="0">
        </div>

        <div class="modal-field">
            <label for="addKomputer">Jumlah Komputer</label>
            <input type="number" id="addKomputer" min="0" value="0">
        </div>

        <div class="modal-field">
            <label for="addLaptop">Jumlah Laptop</label>
            <input type="number" id="addLaptop" min="0" value="0">
        </div>

        <div class="modal-field">
            <label for="addProyektor">Jumlah Proyektor</label>
            <input type="number" id="addProyektor" min="0" value="0">
        </div>

        <div class="modal-field">
            <label for="addPeralatanLain">Peralatan Lain</label>
            <input type="text" id="addPeralatanLain" placeholder="-">
        </div>

        <p class="modal-error" id="modalTambahError" role="alert" hidden></p>

        <div class="modal-actions">
            <button type="button" class="btn-outline" id="btnBatalTambah">Batal</button>
            <button type="submit" class="btn-primary">Simpan</button>
        </div>

    </form>
</div>

<!-- MODAL EDIT RUANGAN -->
<div class="modal" id="modalEdit" hidden>
    <form class="modal-box" id="formEdit" novalidate>

        <h3>Edit Ruangan</h3>

        <div class="modal-field">
            <label for="inNama">Nama Ruangan</label>
            <input type="text" id="inNama" required>
        </div>

        <div class="modal-field">
            <label for="inAc">Jumlah AC</label>
            <input type="number" id="inAc" min="0" required>
        </div>

        <div class="modal-field">
            <label for="inLampu">Jumlah Lampu</label>
            <input type="number" id="inLampu" min="0" required>
        </div>

        <div class="modal-field">
            <label for="inTv">Jumlah Smart TV</label>
            <input type="number" id="inTv" min="0" value="0">
        </div>

        <div class="modal-field">
            <label for="inKomputer">Jumlah Komputer</label>
            <input type="number" id="inKomputer" min="0" value="0">
        </div>

        <div class="modal-field">
            <label for="inLaptop">Jumlah Laptop</label>
            <input type="number" id="inLaptop" min="0" value="0">
        </div>

        <div class="modal-field">
            <label for="inProyektor">Jumlah Proyektor</label>
            <input type="number" id="inProyektor" min="0" value="0">
        </div>

        <div class="modal-field">
            <label for="inPeralatanLain">Peralatan Lain</label>
            <input type="text" id="inPeralatanLain" placeholder="-">
        </div>

        <p class="modal-error" id="modalError" role="alert" hidden></p>

        <div class="modal-actions">
            <button type="button" class="btn-outline" id="btnBatal">Batal</button>
            <button type="submit" class="btn-primary">Simpan</button>
        </div>

    </form>
</div>

<!-- NOTIFIKASI -->
<div id="pesanSukses"></div>

<script>
    window.DATA_RUANGAN_DB = <?php echo json_encode($dataRuanganDb, JSON_UNESCAPED_UNICODE); ?>;
</script>

<!-- JAVASCRIPT -->
<script src="../../js/components.js?v=<?php echo $verJs; ?>"></script>
<script src="../../js/operator/data-ruangan.js?v=<?php echo $verJs; ?>"></script>

</body>
</html>