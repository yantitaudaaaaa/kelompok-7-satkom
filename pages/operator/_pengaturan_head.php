<?php
// Dipanggil di <head> setiap halaman operator (setelah session_start dan cek login).
// 1) Memuat pengaturan dari server dan menyamakan penyimpanan browser.
// 2) Menyiapkan $fotoUrl untuk avatar di topbar.

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../../http/config/koneksi.php';

$idOp = (int) ($_SESSION['id_user'] ?? $_SESSION['id'] ?? 0);

$pengaturanServer = [
    'bahasa'          => 'id',
    'tema'            => 'terang',
    'huruf'           => 'sedang',
    'sidebarOtomatis' => true
];
$fotoUrl = '';

try {
    $stmtPengOp = $conn->prepare("SELECT bahasa, tema, ukuran_huruf, sidebar_otomatis FROM pengaturan_pengguna WHERE peran = 'operator' AND id_user = ? ORDER BY id_pengaturan DESC LIMIT 1");
    if ($stmtPengOp) {
        $stmtPengOp->bind_param('i', $idOp);
        $stmtPengOp->execute();
        $resPengOp = $stmtPengOp->get_result();
        if ($rowPengOp = $resPengOp->fetch_assoc()) {
            $pengaturanServer['bahasa'] = in_array($rowPengOp['bahasa'], ['id', 'en'], true) ? $rowPengOp['bahasa'] : 'id';
            $pengaturanServer['tema'] = in_array($rowPengOp['tema'], ['terang', 'gelap'], true) ? $rowPengOp['tema'] : 'terang';
            $pengaturanServer['huruf'] = in_array($rowPengOp['ukuran_huruf'], ['kecil', 'sedang', 'besar'], true) ? $rowPengOp['ukuran_huruf'] : 'sedang';
            $pengaturanServer['sidebarOtomatis'] = ((int) $rowPengOp['sidebar_otomatis']) === 1;
        }
        $stmtPengOp->close();
    }

    $stmtFotoOp = $conn->prepare("SELECT foto FROM users WHERE id_user = ? LIMIT 1");
    if ($stmtFotoOp) {
        $stmtFotoOp->bind_param('i', $idOp);
        $stmtFotoOp->execute();
        $resFotoOp = $stmtFotoOp->get_result();
        $rowFotoOp = $resFotoOp ? $resFotoOp->fetch_assoc() : null;
        $stmtFotoOp->close();

        if ($rowFotoOp && !empty($rowFotoOp['foto'])) {
            $fileFotoOp = basename($rowFotoOp['foto']);
            if (is_file(__DIR__ . '/../../assets/uploads/profil/' . $fileFotoOp)) {
                $fotoUrl = '../../assets/uploads/profil/' . rawurlencode($fileFotoOp);
            }
        }
    }
} catch (Throwable $eOp) {
    // Jika gagal, pakai nilai bawaan.
}
?>
<script>
(function () {
    var d = <?php echo json_encode($pengaturanServer, JSON_UNESCAPED_UNICODE); ?>;
    window.FOTO_OPERATOR = <?php echo json_encode($fotoUrl); ?>;
    try { localStorage.setItem('pengaturanOperator', JSON.stringify(d)); } catch (e) {}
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