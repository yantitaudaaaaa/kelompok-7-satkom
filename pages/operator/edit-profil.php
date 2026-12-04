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

function normalisasiNamaOperator($rawNama): string
{
    $nama = trim((string) $rawNama);
    if ($nama === '' || preg_match('/^operator(\s+gedung)?$/i', $nama)) {
        return 'Operator';
    }
    return $nama;
}

$idUser = (int) ($_SESSION['id_user'] ?? $_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);
$usernameDb = trim((string) ($_SESSION['username'] ?? 'operator'));
$namaDb = normalisasiNamaOperator($_SESSION['nama_lengkap'] ?? $_SESSION['nama'] ?? 'Operator');
$fotoDb = trim((string) ($_SESSION['foto_profil'] ?? $_SESSION['foto'] ?? $_SESSION['avatar'] ?? ''));

if ($idUser > 0 && isset($conn) && $conn instanceof mysqli) {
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

        $kolomId = in_array('id_user', $kolomList, true)
            ? 'id_user'
            : (in_array('id_pengguna', $kolomList, true)
                ? 'id_pengguna'
                : (in_array('id', $kolomList, true) ? 'id' : ''));
        if ($kolomId === '') {
            continue;
        }

        $pilih = [];
        if (in_array('username', $kolomList, true)) {
            $pilih[] = '`username`';
        }
        if (in_array('nama_lengkap', $kolomList, true)) {
            $pilih[] = '`nama_lengkap` AS nama_db';
        } elseif (in_array('nama', $kolomList, true)) {
            $pilih[] = '`nama` AS nama_db';
        }
        if (in_array('foto_profil', $kolomList, true)) {
            $pilih[] = '`foto_profil` AS foto_db';
        } elseif (in_array('foto', $kolomList, true)) {
            $pilih[] = '`foto` AS foto_db';
        } elseif (in_array('avatar', $kolomList, true)) {
            $pilih[] = '`avatar` AS foto_db';
        }

        if (empty($pilih)) {
            continue;
        }

        $sql = "SELECT " . implode(', ', $pilih) . " FROM `" . $namaTabel . "` WHERE `" . $kolomId . "` = ? LIMIT 1";
        $stmt = @$conn->prepare($sql);
        if (!$stmt) {
            continue;
        }

        $stmt->bind_param('i', $idUser);
        if ($stmt->execute()) {
            $res = $stmt->get_result();
            if ($res && ($row = $res->fetch_assoc())) {
                if (!empty($row['username'])) {
                    $usernameDb = trim((string) $row['username']);
                    $_SESSION['username'] = $usernameDb;
                }
                if (!empty($row['nama_db'])) {
                    $namaDb = normalisasiNamaOperator($row['nama_db']);
                    $_SESSION['nama_lengkap'] = $namaDb;
                }
                if (array_key_exists('foto_db', $row)) {
                    $fotoDb = trim((string) ($row['foto_db'] ?? ''));
                    $_SESSION['foto_profil'] = $fotoDb;
                }
            }
            $stmt->close();
            break;
        }
        $stmt->close();
    }
}

if ($usernameDb === '') {
    $usernameDb = 'operator';
}
if ($namaDb === '') {
    $namaDb = 'Operator';
}
$fotoUrl = normalisasiFotoProfil($fotoDb);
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

<body class="page-edit-user page-edit-profil page-operator">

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

            <!-- PROFIL OPERATOR -->
            <div class="profile-wrap">

                <button class="profile" id="profileBtn" type="button"
                        aria-haspopup="true" aria-expanded="false">

                    <span id="namaPengguna"><?php echo htmlspecialchars($namaDb, ENT_QUOTES, 'UTF-8'); ?></span>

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
                        <?php if ($fotoUrl !== ''): ?>
                            <img
                                src="<?php echo htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                alt="Foto profil"
                                onerror="this.style.display='none'; if (this.nextElementSibling) this.nextElementSibling.style.display='';">
                            <svg viewBox="0 0 24 24" style="display:none;">
                                <circle cx="12" cy="8" r="4"/>
                                <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7Z"/>
                            </svg>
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
    window.PROFIL_OPERATOR = {
        username: <?php echo json_encode($usernameDb, JSON_UNESCAPED_UNICODE); ?>,
        nama: <?php echo json_encode($namaDb, JSON_UNESCAPED_UNICODE); ?>,
        foto: <?php echo json_encode($fotoUrl, JSON_UNESCAPED_UNICODE); ?>,
        peran: 'operator'
    };
</script>

<!-- JAVASCRIPT -->
<script src="../../js/components.js?v=20261205"></script>
<script src="../../js/operator/edit-profil.js?v=20261205"></script>

</body>
</html>