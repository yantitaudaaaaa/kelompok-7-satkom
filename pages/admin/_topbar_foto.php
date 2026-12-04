<?php
// Mengisi $fotoUrl untuk avatar topbar admin.
$fotoUrl = '';
$idUserTopbar = (int) ($_SESSION['id_user'] ?? 0);

if ($idUserTopbar > 0 && isset($conn)) {
    $stmtFoto = $conn->prepare("SELECT foto FROM users WHERE id_user = ? LIMIT 1");
    if ($stmtFoto) {
        $stmtFoto->bind_param('i', $idUserTopbar);
        $stmtFoto->execute();
        $resFoto = $stmtFoto->get_result();
        $rowFoto = $resFoto ? $resFoto->fetch_assoc() : null;
        $stmtFoto->close();

        if ($rowFoto && !empty($rowFoto['foto'])) {
            $fileFoto = basename($rowFoto['foto']);
            $pathFisik = __DIR__ . '/../../assets/uploads/profil/' . $fileFoto;
            if (is_file($pathFisik)) {
                $fotoUrl = '../../assets/uploads/profil/' . rawurlencode($fileFoto);
            }
        }
    }
}