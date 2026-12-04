<?php
// Halaman tampilan "Atur Ulang Password".
// Token diambil dari tautan email: reset-password.php?token=...
$token = (string) ($_GET['token'] ?? '');
if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    $token = '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Atur Ulang Password - Sistem Konsumsi Listrik</title>

    <link rel="icon" type="image/svg+xml"
        href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'><path d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/></svg>">

    <link rel="stylesheet" href="../../css/auth/login.css">

    <style>
        .pesan-reset { margin: 0 0 14px; padding: 10px 12px; border-radius: 8px; font-size: 14px; line-height: 1.4; }
        .pesan-reset[hidden] { display: none; }
        .pesan-reset.galat { color: #b91c1c; background: #fee2e2; border: 1px solid #fca5a5; }
        .pesan-reset.sukses { color: #166534; background: #dcfce7; border: 1px solid #86efac; }
        .opsi-tampil { display: flex; align-items: center; gap: 8px; margin: 4px 0 16px; font-size: 14px; }
        .tautan-kembali { display: block; text-align: center; margin-top: 16px; color: #1d4ed8; font-weight: 600; text-decoration: none; }
    </style>
</head>

<body>

    <div class="wrapper">

        <main class="card">

            <div class="brand">
                <div class="logo">
                    <img src="../../assets/images/logo-unkhair.png" alt="Logo UNKHAIR">
                </div>
                <h1>Atur Ulang Password</h1>
            </div>

            <?php if ($token === ''): ?>

                <p class="pesan-reset galat">Tautan reset tidak valid. Silakan minta tautan baru.</p>
                <a class="tautan-kembali" href="lupa-password.php">Minta tautan baru</a>

            <?php else: ?>

                <form id="resetPasswordForm" novalidate>

                    <input type="hidden" id="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">

                    <p class="pesan-reset" id="pesanReset" role="alert" hidden></p>

                    <div class="field">
                        <div class="label-row">
                            <label for="passwordBaru">Password Baru</label>
                        </div>
                        <div class="input-wrap">
                            <input type="password" id="passwordBaru"
                                placeholder="Minimal 8 karakter"
                                autocomplete="new-password">
                        </div>
                    </div>

                    <div class="field">
                        <div class="label-row">
                            <label for="konfirmasiPassword">Konfirmasi Password</label>
                        </div>
                        <div class="input-wrap">
                            <input type="password" id="konfirmasiPassword"
                                placeholder="Ulangi password baru"
                                autocomplete="new-password">
                        </div>
                    </div>

                    <label class="opsi-tampil">
                        <input type="checkbox" id="tampilPassword"> Tampilkan password
                    </label>

                    <button type="submit" class="btn" id="tombolSimpan">SIMPAN PASSWORD BARU</button>

                </form>

                <a class="tautan-kembali" href="login.php">Kembali ke halaman login</a>

            <?php endif; ?>

        </main>

    </div>

    <script>
    (function () {
        var form = document.getElementById('resetPasswordForm');
        if (!form) return;

        var inputBaru = document.getElementById('passwordBaru');
        var inputKonfirmasi = document.getElementById('konfirmasiPassword');
        var tampil = document.getElementById('tampilPassword');
        var pesan = document.getElementById('pesanReset');
        var tombol = document.getElementById('tombolSimpan');
        var sedangProses = false;

        function tampilkanPesan(teks, sukses) {
            pesan.textContent = teks;
            pesan.className = 'pesan-reset ' + (sukses ? 'sukses' : 'galat');
            pesan.hidden = false;
        }

        tampil.addEventListener('change', function () {
            var tipe = tampil.checked ? 'text' : 'password';
            inputBaru.type = tipe;
            inputKonfirmasi.type = tipe;
        });

        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (sedangProses) return;

            var baru = inputBaru.value;
            var konfirmasi = inputKonfirmasi.value;

            if (baru === '') {
                tampilkanPesan('Password baru wajib diisi.', false);
                return;
            }
            if (baru.length < 8) {
                tampilkanPesan('Password baru minimal 8 karakter.', false);
                return;
            }
            if (baru !== konfirmasi) {
                tampilkanPesan('Konfirmasi password tidak sesuai.', false);
                return;
            }

            sedangProses = true;
            tombol.disabled = true;
            tombol.textContent = 'MENYIMPAN...';

            var body = new URLSearchParams();
            body.append('token', document.getElementById('token').value);
            body.append('password_baru', baru);
            body.append('konfirmasi_password', konfirmasi);

            try {
                var respons = await fetch('/sistem-listrik/http/controller/auth/proses_reset_password.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: body.toString()
                });
                var data = await respons.json();

                if (data.status === 'sukses') {
                    tampilkanPesan(data.pesan || 'Password berhasil diperbarui.', true);
                    sessionStorage.setItem('pesanFlash', 'Password berhasil diperbarui. Silakan login.');
                    setTimeout(function () { window.location.href = 'login.php'; }, 1800);
                    return;
                }

                tampilkanPesan(data.pesan || 'Gagal menyimpan password baru.', false);
            } catch (error) {
                tampilkanPesan('Gagal terhubung ke server.', false);
            }

            sedangProses = false;
            tombol.disabled = false;
            tombol.textContent = 'SIMPAN PASSWORD BARU';
        });
    })();
    </script>

</body>
</html>