<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

require_once '../../http/config/koneksi.php';
require_once __DIR__ . '/_topbar_foto.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Ruangan Admin - Sistem Konsumsi Listrik</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'><path d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/></svg>">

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

       // <body> belum ada saat <head> dibaca: pasang begitu <body> terbentuk
       if (!pasang()) {
           var pengamat = new MutationObserver(function () {
               if (pasang()) pengamat.disconnect();
           });
           pengamat.observe(document.documentElement, { childList: true });
       }
   })();
   </script>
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
                <a href="dashboard.php" class="navitem" title="Dashboard">
                    <svg class="i" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="2.5"/><rect x="14" y="3" width="7" height="7" rx="2.5"/><rect x="3" y="14" width="7" height="7" rx="2.5"/><rect x="14" y="14" width="7" height="7" rx="2.5"/></svg>
                    <span>Dashboard</span>
                </a>

                <a href="data-ruangan.php" class="navitem active" title="Data Ruangan">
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
                    aria-label="Buka atau tutup menu navigasi" aria-expanded="true">
                    <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4 7h16M4 12h10M4 17h16"/>
                    </svg>
                </button>

                <div class="profile-wrap">

                    <button class="profile" id="profileBtn" type="button"
                        aria-haspopup="true" aria-expanded="false">

                        <span id="namaPengguna">Admin</span>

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

                <div class="pesan-sukses" id="pesanSukses" role="status"></div>

                <div class="toolbar">

                    <button class="btn-add" id="btnTambah" type="button">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="18" rx="4"/>
                            <path d="M12 8v8M8 12h8"/>
                        </svg>
                        Tambah Ruangan Baru
                    </button>

                    <div class="search">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path d="M20 20l-3.5-3.5"/>
                        </svg>
                        <input type="text" id="cari" placeholder="Pencarian" aria-label="Pencarian">
                    </div>

                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Ruangan</th>
                                <th>Jml AC</th>
                                <th>Jml Lampu</th>
                                <th>Smart TV</th>        <!-- baru -->
                                <th>Komputer</th>        <!-- baru -->
                                <th>Laptop</th>          <!-- baru -->
                                <th>Proyektor</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tabelRuangan"></tbody>
                    </table>
                </div>

                <div class="pagination">
                    <button type="button" id="btnBack">Back</button>
                    <span class="page-info" id="infoHalaman">1 / 1</span>
                    <button type="button" id="btnNext">Next</button>
                </div>

            </main>

        </div>

    </div>
</div>

<!-- MODAL TAMBAH / EDIT -->
<div class="modal-overlay" id="modalRuangan" role="dialog" aria-modal="true" aria-labelledby="judulModal" hidden>
    <div class="modal-box">

        <h2 id="judulModal">Tambah Ruangan Baru</h2>

        <form id="formRuangan" novalidate>

            <div class="modal-field">
                <label for="namaRuangan">Nama Ruangan</label>
                <input type="text" id="namaRuangan">
                <small class="error-text" id="errorNama"></small>
            </div>

            <div class="modal-field">
                <label for="jumlahAC">Jumlah AC</label>
                <input type="text" id="jumlahAC" inputmode="numeric">
                <small class="error-text" id="errorAC"></small>
            </div>

            <div class="modal-field">
                <label for="jumlahLampu">Jumlah Lampu</label>
                <input type="text" id="jumlahLampu" inputmode="numeric">
                <small class="error-text" id="errorLampu"></small>
            </div>
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 16px;">
                <div class="modal-field">
                    <label for="jumlahTv">Jumlah Smart TV</label>
                    <input type="text" id="jumlahTv" inputmode="numeric" value="0">
                </div>
                <div class="modal-field">
                    <label for="jumlahKomputer">Jumlah Komputer</label>
                    <input type="text" id="jumlahKomputer" inputmode="numeric" value="0">
                </div>
                <div class="modal-field">
                    <label for="jumlahLaptop">Jumlah Laptop</label>
                    <input type="text" id="jumlahLaptop" inputmode="numeric" value="0">
                </div>
                <div class="modal-field">
                    <label for="jumlahProyektor">Jumlah Proyektor</label>
                    <input type="text" id="jumlahProyektor" inputmode="numeric" value="0">
                </div>
            </div>
            
            <div class="modal-actions">
                <button type="button" class="btn-batal" id="btnBatal">Batal</button>
                <button type="submit" class="btn-simpan">Simpan</button>
            </div>

        </form>

    </div>
</div>

<!-- JAVASCRIPT (urutan penting) -->
<script src="../../js/helper.js"></script>
<script src="../../js/components.js"></script>
<script src="../../js/admin/data-ruangan.js"></script>

</body>
</html>