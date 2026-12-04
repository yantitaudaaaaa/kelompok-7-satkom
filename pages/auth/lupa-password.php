<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Sistem Konsumsi Listrik</title>

    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23fbbf24'><path d='M13.5 2 5 13.5h6L10 22l9-12h-6.2L13.5 2Z'/></svg>">

    <!-- Font Inter (sama seperti desain Figma) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../../css/auth/lupa-password.css">
</head>
<body>

    <main class="card" id="card">

        <!-- BRAND -->
        <div class="brand">

            <div class="logo">
                <img src="../../assets/images/logo-unkhair.png" alt="Logo UNKHAIR">
            </div>

            <h1>Lupa Password?</h1>
            <p class="intro">
                Masukkan username atau email Anda. Kami akan mengirimkan tautan untuk mengatur ulang password.
            </p>

        </div>

        <!-- FORM -->
        <form id="resetForm" action="proses_lupa_password.php" method="POST" novalidate>

            <div class="field">

                <label for="identity">Username atau Email</label>

                <div class="input-wrap">

                    <svg class="icon" viewBox="0 0 24 24">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                        <polyline points="22,6 12,13 2,6"></polyline>
                    </svg>

                    <input
                        type="text"
                        id="identity"
                        name="identity"
                        placeholder="Masukkan username atau email"
                        autocomplete="username"
                    >

                </div>

                <span class="error" id="errorMsg">Harap masukkan username atau email Anda.</span>

            </div>

            <button type="submit" class="btn">KIRIM TAUTAN RESET</button>

        </form>

        <!-- PESAN BERHASIL -->
        <div class="success" id="successBlock">

            <div class="check">
                <svg viewBox="0 0 24 24">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </div>

            <h2>Tautan Terkirim!</h2>
            <p id="successText">Kami telah mengirimkan tautan untuk mengatur ulang password ke akun Anda. Silakan periksa kotak masuk email Anda.</p>

        </div>

        <!-- KEMBALI KE LOGIN -->
        <a href="login.php" class="back">
            <svg viewBox="0 0 24 24">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            Kembali ke halaman login
        </a>

    </main>

    <!-- JAVASCRIPT -->
    <script src="../../js/auth/lupa-password.js"></script>

</body>
</html>