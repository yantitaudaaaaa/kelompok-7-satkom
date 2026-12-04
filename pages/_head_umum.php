<?php
// pages/_head_umum.php
// Dipanggil di <head> semua halaman admin, operator, dan pimpinan
// (setelah session_start dan cek login).
// 1) Memuat pengaturan dari server dan menyamakan penyimpanan browser.
// 2) Menyiapkan $fotoUrl untuk avatar di topbar.

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../http/config/koneksi.php';

// Peran ditentukan dari folder halaman yang memanggil.
$_huPeran = 'operator';
$_huJalur = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
if (preg_match('#/pages/(admin|operator|pimpinan)/#', $_huJalur, $_huCocok)) {
    $_huPeran = $_huCocok[1];
}

$_huId = (int) ($_SESSION['id_user'] ?? $_SESSION['id'] ?? 0);

$pengaturanServer = [
    'bahasa'          => 'id',
    'tema'            => 'terang',
    'huruf'           => 'sedang',
    'sidebarOtomatis' => true
];
$fotoUrl = '';

try {
    $_huStmt = $conn->prepare("SELECT bahasa, tema, ukuran_huruf, sidebar_otomatis FROM pengaturan_pengguna WHERE peran = ? AND id_user = ? ORDER BY id_pengaturan DESC LIMIT 1");
    if ($_huStmt) {
        $_huStmt->bind_param('si', $_huPeran, $_huId);
        $_huStmt->execute();
        $_huRes = $_huStmt->get_result();
        if ($_huRow = $_huRes->fetch_assoc()) {
            $pengaturanServer['bahasa'] = in_array($_huRow['bahasa'], ['id', 'en'], true) ? $_huRow['bahasa'] : 'id';
            $pengaturanServer['tema'] = in_array($_huRow['tema'], ['terang', 'gelap'], true) ? $_huRow['tema'] : 'terang';
            $pengaturanServer['huruf'] = in_array($_huRow['ukuran_huruf'], ['kecil', 'sedang', 'besar'], true) ? $_huRow['ukuran_huruf'] : 'sedang';
            $pengaturanServer['sidebarOtomatis'] = ((int) $_huRow['sidebar_otomatis']) === 1;
        }
        $_huStmt->close();
    }

    $_huStmtFoto = $conn->prepare("SELECT foto FROM users WHERE id_user = ? LIMIT 1");
    if ($_huStmtFoto) {
        $_huStmtFoto->bind_param('i', $_huId);
        $_huStmtFoto->execute();
        $_huResFoto = $_huStmtFoto->get_result();
        $_huRowFoto = $_huResFoto ? $_huResFoto->fetch_assoc() : null;
        $_huStmtFoto->close();

        if ($_huRowFoto && !empty($_huRowFoto['foto'])) {
            $_huFile = basename($_huRowFoto['foto']);
            if (is_file(__DIR__ . '/../assets/uploads/profil/' . $_huFile)) {
                $fotoUrl = '../../assets/uploads/profil/' . rawurlencode($_huFile);
            }
        }
    }
} catch (Throwable $_huErr) {
    // Jika gagal, pakai nilai bawaan.
}
?>
<script>
(function () {
    var d = <?php echo json_encode($pengaturanServer, JSON_UNESCAPED_UNICODE); ?>;
    var peran = <?php echo json_encode($_huPeran); ?>;
    var foto = <?php echo json_encode($fotoUrl); ?>;

    window.PERAN_PENGGUNA = peran;
    window.FOTO_PENGGUNA = foto;
    window['FOTO_' + peran.toUpperCase()] = foto; // tetap ada: FOTO_OPERATOR, FOTO_ADMIN, FOTO_PIMPINAN

    var kunci = 'pengaturan' + peran.charAt(0).toUpperCase() + peran.slice(1);
    try { localStorage.setItem(kunci, JSON.stringify(d)); } catch (e) {}
    document.documentElement.lang = d.bahasa === 'en' ? 'en' : 'id';

    var kelasHuruf = { kecil: 'font-small', besar: 'font-large' }[d.huruf] || 'font-medium';
    var gelap = d.tema === 'gelap';
    if (gelap) document.documentElement.classList.add('dark-theme');

    function pasang() {
        if (!document.body) return false;
        document.body.classList.remove('font-small', 'font-medium', 'font-large');
        document.body.classList.add(kelasHuruf);
        document.body.classList.toggle('dark-theme', gelap);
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