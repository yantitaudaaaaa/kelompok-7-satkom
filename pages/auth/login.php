<?php
session_start();

if (isset($_SESSION['login']) && $_SESSION['login'] === true && isset($_SESSION['peran'])) {
    $tujuanAwal = [
        'admin'    => '../admin/dashboard.php',
        'operator' => '../operator/dashboard.php',
        'pimpinan' => '../pimpinan/dashboard.php'
    ];

    if (isset($tujuanAwal[$_SESSION['peran']])) {
        header("Location: " . $tujuanAwal[$_SESSION['peran']]);
        exit;
    }
}

// ===== Data Hubungi Kami: semua admin dari database =====
require_once '../../http/config/koneksi.php';

function nomorWa(string $telp): string
{
    $angka = preg_replace('/\D/', '', $telp);
    if (strpos($angka, '0') === 0) {
        return '62' . substr($angka, 1);
    }
    return $angka;
}

$daftarAdmin = [];
$resAdmin = $conn->query(
    "SELECT nama_lengkap, email, no_telepon
     FROM users
     WHERE peran = 'admin'
       AND (COALESCE(email, '') <> '' OR COALESCE(no_telepon, '') <> '')
     ORDER BY id_user ASC"
);
if ($resAdmin) {
    while ($a = $resAdmin->fetch_assoc()) {
        $daftarAdmin[] = [
            'nama'  => (string) ($a['nama_lengkap'] ?? ''),
            'email' => trim((string) ($a['email'] ?? '')),
            'telp'  => trim((string) ($a['no_telepon'] ?? ''))
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - Sistem Konsumsi Listrik</title>

    <!-- FAVICON -->
    <link rel="icon" type="image/svg+xml"
        href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'><path d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/></svg>">

    <!-- CSS -->
    <link rel="stylesheet" href="../../css/auth/login.css">
</head>

<body>

    <div class="wrapper">

        <!-- KARTU LOGIN -->
        <main class="card">

            <div class="brand">
                <div class="logo">
                    <img src="../../assets/images/logo-unkhair.png" alt="Logo UNKHAIR">
                </div>
                <h1>Sistem Konsumsi Listrik</h1>
            </div>

           <form id="loginForm" action="/sistem-listrik/http/controller/auth/proses_login.php" method="POST" novalidate>

                <!-- USERNAME -->
                <div class="field">
                    <div class="label-row">
                        <label for="username">Username</label>
                    </div>

                    <div class="input-wrap">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>

                        <input type="text" id="username" name="username"
                            placeholder="Masukkan username"
                            autocomplete="username">
                    </div>

                    <small class="error-text" id="errorUsername" aria-live="polite"></small>
                </div>

                <!-- PASSWORD -->
                <div class="field">
                    <div class="label-row">
                        <label for="password">Kata Sandi</label>
                        <a href="lupa-password.php" class="forgot">Lupa kata sandi?</a>
                    </div>

                    <div class="input-wrap">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="11" width="18" height="11" rx="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>

                        <input type="password" id="password" name="password"
                            placeholder="Masukkan kata sandi"
                            autocomplete="current-password">

                        <button type="button" class="toggle-pw" id="togglePassword"
                            aria-label="Tampilkan kata sandi">
                            <svg class="eye-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>

                    <small class="error-text" id="errorPassword" aria-live="polite"></small>
                </div>

                <!-- ERROR UMUM -->
                <small class="error-text" id="errorUmum" aria-live="polite"></small>

                <button type="submit" class="btn">MASUK</button>

            </form>

        </main>

        <!-- BANTUAN -->
        <div class="preview">
            <span>Perlu bantuan?</span>
            <a href="#" id="btnKontak">Hubungi Kami</a>
        </div>

    </div>

    <!-- POP-UP HUBUNGI KAMI -->
    <div class="kontak-back" id="kontakBack">
        <div class="kontak-box" role="dialog" aria-modal="true" aria-labelledby="kontakJudul">

            <h3 id="kontakJudul">Hubungi Kami</h3>
            <p class="kontak-sub">Butuh bantuan akses atau lupa akun? Hubungi admin:</p>

<div class="kontak-list" style="max-height:60vh; overflow-y:auto;">
                            <?php if (empty($daftarAdmin)): ?>
                <div class="kontak-item">
                    <span><small>Kontak</small><strong>Belum ada kontak admin yang terdaftar</strong></span>
                </div>
                <?php endif; ?>

                <?php foreach ($daftarAdmin as $adm): ?>
                    <?php
                        $namaAdm = htmlspecialchars($adm['nama'] !== '' ? $adm['nama'] : 'Admin', ENT_QUOTES, 'UTF-8');
                    ?>

                    <?php if ($adm['telp'] !== ''): ?>
                                    <?php if (empty($daftarAdmin)): ?>
                <div class="kontak-item">
                    <span><small>Kontak</small><strong>Belum ada kontak admin yang terdaftar</strong></span>
                </div>
                <?php endif; ?>

                <?php foreach ($daftarAdmin as $adm): ?>
                    <?php $namaAdm = htmlspecialchars($adm['nama'] !== '' ? $adm['nama'] : 'Admin', ENT_QUOTES, 'UTF-8'); ?>

                    <?php if ($adm['telp'] !== ''): ?>
                    <a class="kontak-item"
                        href="https://wa.me/<?php echo htmlspecialchars(nomorWa($adm['telp']), ENT_QUOTES, 'UTF-8'); ?>?text=<?php echo rawurlencode('Halo Admin, saya butuh bantuan Sistem Konsumsi Listrik'); ?>"
                        target="_blank" rel="noopener">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M21 11.5a8.4 8.4 0 0 1-12.4 7.3L3 20.5l1.7-5.5A8.5 8.5 0 1 1 21 11.5Z"/>
                            <path d="M9 9c.3 2.4 2.6 4.7 6 6l1.2-1.3-2-1-1 .8a5 5 0 0 1-2.2-2.2l.8-1-1-2L9 9Z"/>
                        </svg>
                        <span><small>WhatsApp - <?php echo $namaAdm; ?></small><strong><?php echo htmlspecialchars($adm['telp'], ENT_QUOTES, 'UTF-8'); ?></strong></span>
                    </a>
                    <?php endif; ?>

                    <?php if ($adm['email'] !== ''): ?>
                    <a class="kontak-item"
                        href="https://mail.google.com/mail/?view=cm&fs=1&to=<?php echo rawurlencode($adm['email']); ?>&su=<?php echo rawurlencode('Bantuan Sistem Konsumsi Listrik'); ?>"
                        target="_blank" rel="noopener">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                            <path d="m3 7 9 6 9-6"/>
                        </svg>
                        <span><small>Email - <?php echo $namaAdm; ?></small><strong><?php echo htmlspecialchars($adm['email'], ENT_QUOTES, 'UTF-8'); ?></strong></span>
                    </a>
                    <?php endif; ?>
                <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if ($adm['email'] !== ''): ?>
                    <!-- EMAIL (membuka Gmail di browser) -->
                    <a class="kontak-item"
                        href="https://mail.google.com/mail/?view=cm&fs=1&to=<?php echo rawurlencode($adm['email']); ?>&su=<?php echo rawurlencode('Bantuan Sistem Konsumsi Listrik'); ?>"
                        target="_blank" rel="noopener">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                            <path d="m3 7 9 6 9-6"/>
                        </svg>
                        <span><small>Email - <?php echo $namaAdm; ?></small><strong><?php echo htmlspecialchars($adm['email'], ENT_QUOTES, 'UTF-8'); ?></strong></span>
                    </a>
                    <?php endif; ?>
                <?php endforeach; ?>

                <!-- JAM LAYANAN -->
                <div class="kontak-item">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                    <span><small>Jam layanan</small><strong>Senin - Jumat, 08.00 - 16.00 WITA</strong></span>
                </div>

            </div>

            <button type="button" class="kontak-tutup" id="kontakTutup">Tutup</button>

        </div>
    </div>

    <!-- JAVASCRIPT -->
   <script src="../../js/auth/login.js?v=2"></script>

</body>
</html>