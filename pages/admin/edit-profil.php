<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['peran'] ?? '') !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

require_once '../../http/config/koneksi.php';

$idUser = (int) ($_SESSION['id_user'] ?? $_SESSION['id'] ?? 0);
$usernameDb = (string) ($_SESSION['username'] ?? 'admin');
$namaDb = (string) ($_SESSION['nama_lengkap'] ?? $_SESSION['nama'] ?? 'Admin');
$fotoDb = '';

if ($idUser > 0 && isset($conn) && $conn instanceof mysqli) {
    $stmt = @$conn->prepare("SELECT username, nama_lengkap, foto FROM users WHERE id_user = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $idUser);
        if ($stmt->execute()) {
            $res = $stmt->get_result();
            if ($res && ($row = $res->fetch_assoc())) {
                if (!empty($row['username'])) {
                    $usernameDb = (string) $row['username'];
                }
                if (!empty($row['nama_lengkap'])) {
                    $namaDb = (string) $row['nama_lengkap'];
                }
                if (!empty($row['foto'])) {
                    $fotoDb = '../../assets/uploads/profil/' . rawurlencode((string) $row['foto']);
                }
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Profil - Sistem Konsumsi Listrik</title>

    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'><path d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/></svg>">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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

<body class="page-edit-user page-edit-profil page-admin">

<div class="window">
<div class="app">

    <!-- SIDEBAR ADMIN -->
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

            <a href="data-ruangan.php" class="navitem" title="Data Ruangan">
                <svg class="i" viewBox="0 0 24 24">
                    <path d="M6 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16"/>
                    <path d="M16 9h2a2 2 0 0 1 2 2v10"/>
                    <path d="M3 21h18"/>
                    <path d="M9 7h2M9 11h2M9 15h2"/>
                </svg>
                <span>Data Ruangan</span>
            </a>

            <a href="data-tagihan.php" class="navitem" title="Data Tagihan">
                <svg class="i" viewBox="0 0 24 24">
                    <path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/>
                    <path d="M9 8h6M9 12h6"/>
                </svg>
                <span>Data Tagihan</span>
            </a>

            <a href="edit-user.php" class="navitem" title="Edit User">
                <svg class="i" viewBox="0 0 24 24">
                    <circle cx="10" cy="8" r="4"/>
                    <path d="M3 21c0-4 3-6.5 7-6.5"/>
                    <path d="M13 21h3.5L21 16.5a1.8 1.8 0 0 0-2.5-2.5L13 19.5V21Z"/>
                </svg>
                <span>Edit User</span>
            </a>

            <a href="laporan.php" class="navitem" title="Laporan">
                <svg class="i" viewBox="0 0 24 24">
                    <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/>
                    <path d="M14 3v5h5"/>
                    <path d="M9 13h6M9 17h4"/>
                </svg>
                <span>Laporan</span>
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

    <!-- AREA UTAMA -->
    <div class="main">

        <!-- TOPBAR -->
        <header class="topbar">

            <button class="hamb" id="menuBtn" type="button"
                    aria-label="Buka atau tutup menu navigasi"
                    aria-expanded="true">
                <svg class="i" viewBox="0 0 24 24">
                    <path d="M4 7h16M4 12h10M4 17h16"/>
                </svg>
            </button>

            <!-- PROFIL ADMIN -->
            <div class="profile-wrap">

                <button class="profile" id="profileBtn" type="button"
                        aria-haspopup="true" aria-expanded="false">

                    <?php echo htmlspecialchars($namaDb, ENT_QUOTES, 'UTF-8'); ?>

                    <span class="avatar" id="topAvatar">
                        <svg class="i" viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>
                        </svg>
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

        <!-- KONTEN EDIT PROFIL -->
        <main class="content">

            <h1>Edit Profil</h1>

            <p class="sub">
                Ganti foto profil, username, dan kata sandi akun Anda
            </p>

            <div class="profile-layout">

                <!-- KARTU FOTO PROFIL -->
                <section class="profile-card">

                    <div class="avatar-lg" id="avatarLg">
                        <?php if ($fotoDb !== ''): ?>
                            <img src="<?php echo htmlspecialchars($fotoDb, ENT_QUOTES, 'UTF-8'); ?>"
                                 alt="Foto Profil"
                                 style="width:100%;height:100%;border-radius:50%;object-fit:cover;">
                        <?php else: ?>
                            <svg viewBox="0 0 24 24">
                                <circle cx="12" cy="8" r="4"/>
                                <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7Z"/>
                            </svg>
                        <?php endif; ?>
                    </div>

                    <h3 id="displayName"><?php echo htmlspecialchars($namaDb, ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="role">@<?php echo htmlspecialchars($usernameDb, ENT_QUOTES, 'UTF-8'); ?></p>

                    <button class="btn-photo" type="button" id="btnChoosePhoto">
                        Ganti Foto
                    </button>

                    <button class="btn-photo-remove" type="button"
                            id="btnRemovePhoto" hidden>
                        Hapus Foto
                    </button>

                    <input type="file" id="photoInput"
                           accept="image/png,image/jpeg" hidden>

                    <p class="hint">
                        Format JPG atau PNG, maksimal 2 MB
                    </p>

                    <p class="photo-msg" id="photoMsg" role="status" aria-live="polite"></p>

                </section>

                <div class="form-stack">

                    <!-- FORM GANTI USERNAME -->
                    <section class="form-card">

                        <form id="usernameForm" novalidate>

                            <h2>Ganti Username</h2>

                            <div class="form-grid">

                                <div class="field">
                                    <label for="usernameLama">Username Saat Ini</label>
                                    <input id="usernameLama" type="text"
                                           value="<?php echo htmlspecialchars($usernameDb, ENT_QUOTES, 'UTF-8'); ?>" disabled>
                                </div>

                                <div class="field">
                                    <label for="usernameBaru">Username Baru</label>
                                    <input id="usernameBaru" type="text"
                                           autocomplete="username"
                                           maxlength="20"
                                           placeholder="4–20 karakter"
                                           aria-describedby="usernameHelp">
                                    <small class="field-msg" id="usernameHelp">
                                        Huruf, angka, titik, dan garis bawah (_)
                                    </small>
                                </div>

                            </div>

                            <div class="field password-field">
                                <label for="usernamePass">Kata Sandi (untuk konfirmasi)</label>
                                <div class="input-wrap">
                                    <input id="usernamePass" type="password"
                                           autocomplete="current-password"
                                           placeholder="Masukkan kata sandi Anda">
                                    <button class="toggle-pass" type="button"
                                            data-target="usernamePass"
                                            aria-label="Tampilkan kata sandi">
                                        <svg class="i" viewBox="0 0 24 24">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button class="btn-cancel" type="reset">Batal</button>
                                <button class="btn-save" type="submit">Simpan Username</button>
                            </div>

                        </form>

                    </section>

                    <!-- FORM GANTI PASSWORD -->
                    <section class="form-card">

                        <form id="passwordForm" novalidate>

                            <h2>Ganti Kata Sandi</h2>

                            <div class="field password-field">
                                <label for="lama">Kata Sandi Lama</label>
                                <div class="input-wrap">
                                    <input id="lama" type="password"
                                           autocomplete="current-password"
                                           placeholder="Masukkan kata sandi lama">
                                    <button class="toggle-pass" type="button"
                                            data-target="lama"
                                            aria-label="Tampilkan kata sandi">
                                        <svg class="i" viewBox="0 0 24 24">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div class="form-grid">

                                <div class="field">
                                    <label for="baru">Kata Sandi Baru</label>
                                    <div class="input-wrap">
                                        <input id="baru" type="password"
                                               autocomplete="new-password"
                                               placeholder="Minimal 8 karakter">
                                        <button class="toggle-pass" type="button"
                                                data-target="baru"
                                                aria-label="Tampilkan kata sandi">
                                            <svg class="i" viewBox="0 0 24 24">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>
                                        </button>
                                    </div>
                                    <div class="strength" id="strength" aria-hidden="true">
                                        <span></span><span></span><span></span><span></span>
                                    </div>
                                    <small class="field-msg" id="strengthText">
                                        Gunakan kombinasi huruf besar, kecil, angka, dan simbol
                                    </small>
                                </div>

                                <div class="field">
                                    <label for="konfirmasi">Konfirmasi Kata Sandi</label>
                                    <div class="input-wrap">
                                        <input id="konfirmasi" type="password"
                                               autocomplete="new-password"
                                               placeholder="Ulangi kata sandi baru">
                                        <button class="toggle-pass" type="button"
                                                data-target="konfirmasi"
                                                aria-label="Tampilkan kata sandi">
                                            <svg class="i" viewBox="0 0 24 24">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>
                                        </button>
                                    </div>
                                    <small class="field-msg" id="confirmText"></small>
                                </div>

                            </div>

                            <div class="form-actions">
                                <button class="btn-cancel" type="reset">Batal</button>
                                <button class="btn-save" type="submit">Simpan Kata Sandi</button>
                            </div>

                        </form>

                    </section>

                </div>

            </div>

        </main>

    </div>

</div>
</div>

<script>
    window.PROFIL_ADMIN = {
        username: <?php echo json_encode($usernameDb, JSON_UNESCAPED_UNICODE); ?>,
        nama: <?php echo json_encode($namaDb, JSON_UNESCAPED_UNICODE); ?>,
        peran: 'admin'
    };
    // dipakai juga oleh JS salinan operator
    window.PROFIL_OPERATOR = window.PROFIL_ADMIN;
</script>

<!-- JAVASCRIPT -->
<script src="../../js/components.js"></script>
<script src="../../js/admin/edit-profil.js?v=<?php echo time(); ?>"></script>

</body>
</html>