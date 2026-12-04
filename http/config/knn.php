<?php
// Klasifikasi status konsumsi listrik dengan algoritma K-Nearest Neighbors (KNN)
// Fitur: kWh, jumlah AC, jumlah lampu, jumlah perangkat lain (TV + komputer + laptop + proyektor)

function statusAmbang(float $kwh): string
{
    if ($kwh < 500) return 'Hemat';
    if ($kwh < 1000) return 'Normal';
    return 'Boros';
}

function ambilFiturRuangan(mysqli $conn, int $idRuangan): array
{
    $stmt = $conn->prepare(
        "SELECT jumlah_ac, jumlah_lampu,
                jumlah_smart_tv + jumlah_komputer + jumlah_laptop + jumlah_proyektor AS perangkat
         FROM ruangan WHERE id_ruangan = ? LIMIT 1"
    );
    if (!$stmt) {
        return [0, 0, 0];
    }
    $stmt->bind_param('i', $idRuangan);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$row) {
        return [0, 0, 0];
    }
    return [(int) $row['jumlah_ac'], (int) $row['jumlah_lampu'], (int) $row['perangkat']];
}

function klasifikasiKnn(mysqli $conn, float $kwh, int $ac, int $lampu, int $perangkat, int $k = 3): string
{
    $bobot = [3, 1, 1, 1]; // kWh paling berpengaruh
    $uji = [$kwh, (float) $ac, (float) $lampu, (float) $perangkat];

    $latih = [];
    $res = $conn->query("SELECT kwh, jumlah_ac, jumlah_lampu, jumlah_perangkat, label FROM data_latih_knn");
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $latih[] = [
                [(float) $r['kwh'], (float) $r['jumlah_ac'], (float) $r['jumlah_lampu'], (float) $r['jumlah_perangkat']],
                (string) $r['label']
            ];
        }
    }

    // Data latih kurang: pakai aturan ambang agar sistem tetap jalan
    if (count($latih) < $k) {
        return statusAmbang($kwh);
    }

    // Min-max normalisasi
    $min = $uji;
    $max = $uji;
    foreach ($latih as $baris) {
        foreach ($baris[0] as $i => $v) {
            if ($v < $min[$i]) $min[$i] = $v;
            if ($v > $max[$i]) $max[$i] = $v;
        }
    }

    // Jarak Euclidean berbobot ke semua data latih
    $jarak = [];
    foreach ($latih as $baris) {
        $jumlah = 0.0;
        foreach ($baris[0] as $i => $v) {
            $rentang = $max[$i] - $min[$i];
            if ($rentang <= 0) continue;
            $d = (($v - $uji[$i]) / $rentang) * $bobot[$i];
            $jumlah += $d * $d;
        }
        $jarak[] = ['d' => sqrt($jumlah), 'label' => $baris[1]];
    }

    usort($jarak, function ($a, $b) {
        return $a['d'] <=> $b['d'];
    });

    // Voting k tetangga terdekat
    $suara = [];
    $totalJarak = [];
    foreach (array_slice($jarak, 0, $k) as $t) {
        $lb = $t['label'];
        $suara[$lb] = ($suara[$lb] ?? 0) + 1;
        $totalJarak[$lb] = ($totalJarak[$lb] ?? 0) + $t['d'];
    }

    // Suara terbanyak menang; jika seri, pilih yang total jaraknya lebih kecil
    uksort($suara, function ($a, $b) use ($suara, $totalJarak) {
        if ($suara[$a] !== $suara[$b]) return $suara[$b] <=> $suara[$a];
        return $totalJarak[$a] <=> $totalJarak[$b];
    });

    return (string) array_key_first($suara);
}