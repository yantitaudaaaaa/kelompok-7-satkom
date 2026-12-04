// ===== Elemen =====
const formLogin = document.getElementById('loginForm');
const inputUsername = document.getElementById('username');
const inputPassword = document.getElementById('password');
const tombolMata = document.getElementById('togglePassword');
const ikonMata = document.querySelector('.eye-icon');
const tombolMasuk = formLogin.querySelector('button[type="submit"]');

// ===== Pengaturan waktu (milidetik) =====
const JEDA_PROSES = 400;          // lama tulisan "MEMPROSES..." sebelum hasil tampil
const LAMA_BANNER_KELUAR = 2000;  // lama banner "Berhasil keluar." di halaman login

// ===== Ikon mata =====
const IKON_MATA_TERBUKA = `
    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
    <circle cx="12" cy="12" r="3"/>
`;
const IKON_MATA_TERCORET = `
    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
    <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
    <line x1="1" y1="1" x2="23" y2="23"/>
`;

// ===== Gaya banner hijau, tombol, dan gerakan error =====
const gayaTambahan = document.createElement('style');
gayaTambahan.textContent = `
    .banner-sukses {
        position: fixed;
        top: 16px;
        left: 50%;
        transform: translateX(-50%) translateY(-20px);
        z-index: 2000;
        max-width: calc(100% - 32px);
        padding: 12px 22px;
        border-radius: 10px;
        background: #dcfce7;
        border: 1px solid #86efac;
        color: #166534;
        font: 600 14px/1.4 Inter, Arial, sans-serif;
        box-shadow: 0 8px 22px rgba(15, 42, 67, .15);
        opacity: 0;
        transition: opacity .2s ease, transform .2s ease;
    }
    .banner-sukses.tampil {
        opacity: 1;
        transform: translateX(-50%) translateY(0);
    }

    /* Tombol saat memproses: berdenyut + ikon berputar */
    @keyframes tombolDenyut {
        0%, 100% { transform: scale(1);   opacity: 1; }
        50%      { transform: scale(.98); opacity: .85; }
    }
    @keyframes tombolPutar {
        to { transform: rotate(360deg); }
    }
    .btn.memproses {
        cursor: progress;
        animation: tombolDenyut .8s ease-in-out infinite;
    }
    .btn.memproses::before {
        content: "";
        display: inline-block;
        width: 14px;
        height: 14px;
        margin-right: 8px;
        vertical-align: -2px;
        border: 2px solid rgba(255, 255, 255, .45);
        border-top-color: #fff;
        border-radius: 50%;
        animation: tombolPutar .7s linear infinite;
    }

    /* Kolom dan tulisan error ikut bergerak di setiap klik */
    @keyframes errorGetar {
        0%, 100% { transform: translateX(0); }
        20%      { transform: translateX(-7px); }
        40%      { transform: translateX(7px); }
        60%      { transform: translateX(-4px); }
        80%      { transform: translateX(4px); }
    }
    @keyframes errorTurun {
        from { opacity: 0; transform: translateY(-6px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .input-wrap.bergerak {
        animation: errorGetar .4s ease;
    }
    .error-text.bergerak {
        display: block;
        animation: errorTurun .3s ease;
    }
`;
document.head.appendChild(gayaTambahan);

// ===== Banner hijau di atas (dipakai untuk "Berhasil keluar.") =====
let timerBanner = null;

function tampilkanBanner(pesan, lamaMs) {
    let banner = document.getElementById('bannerSukses');

    if (!banner) {
        banner = document.createElement('div');
        banner.id = 'bannerSukses';
        banner.className = 'banner-sukses';
        banner.setAttribute('role', 'status');
        document.body.appendChild(banner);
    }

    banner.textContent = pesan;

    requestAnimationFrame(function () {
        banner.classList.add('tampil');
    });

    clearTimeout(timerBanner);
    timerBanner = setTimeout(function () {
        banner.classList.remove('tampil');
    }, lamaMs);
}

// Pesan titipan dari halaman lain (mis. "Berhasil keluar.")
function tampilkanPesanTitipan() {
    const pesan = sessionStorage.getItem('pesanFlash');
    if (!pesan) return;

    sessionStorage.removeItem('pesanFlash');
    tampilkanBanner(pesan, LAMA_BANNER_KELUAR);
}

// ===== Fungsi pesan error =====
function tampilkanError(idElemen, pesan) {
    document.getElementById(idElemen).textContent = pesan;
}

function tandaiInvalid(input, invalid) {
    input.closest('.input-wrap').classList.toggle('invalid', invalid);
}

function bersihkanError() {
    tampilkanError('errorUsername', '');
    tampilkanError('errorPassword', '');
    tampilkanError('errorUmum', '');
    tandaiInvalid(inputUsername, false);
    tandaiInvalid(inputPassword, false);
}

function gerakkanError() {
    const elemen = formLogin.querySelectorAll('.input-wrap.invalid, .error-text');

    elemen.forEach(function (el) {
        if (el.classList.contains('error-text') && el.textContent === '') return;

        el.classList.remove('bergerak');
        void el.offsetWidth;
        el.classList.add('bergerak');
    });
}

// ===== Toggle password =====
function togglePassword() {
    const sedangTersembunyi = inputPassword.type === 'password';

    inputPassword.type = sedangTersembunyi ? 'text' : 'password';
    ikonMata.innerHTML = sedangTersembunyi ? IKON_MATA_TERCORET : IKON_MATA_TERBUKA;
    tombolMata.setAttribute(
        'aria-label',
        sedangTersembunyi ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'
    );
}

// ===== Validasi =====
function validasiLogin() {
    let valid = true;
    bersihkanError();

    if (inputUsername.value.trim() === '') {
        tampilkanError('errorUsername', 'Username wajib diisi');
        tandaiInvalid(inputUsername, true);
        valid = false;
    }

    if (inputPassword.value.trim() === '') {
        tampilkanError('errorPassword', 'Kata sandi wajib diisi');
        tandaiInvalid(inputPassword, true);
        valid = false;
    }

    return valid;
}

// ===== Status tombol =====
let sedangMemproses = false;

function setLoading(status) {
    sedangMemproses = status;
    tombolMasuk.classList.toggle('memproses', status);
    tombolMasuk.setAttribute('aria-busy', status ? 'true' : 'false');
    tombolMasuk.textContent = status ? 'MEMPROSES...' : 'MASUK';
}

function tungguJeda(ms) {
    return new Promise(function (resolve) {
        setTimeout(resolve, ms);
    });
}

// ===== Proses login =====
async function prosesLogin(event) {
    event.preventDefault();

    if (sedangMemproses) return;

    setLoading(true);

    if (!validasiLogin()) {
        await tungguJeda(JEDA_PROSES);
        setLoading(false);
        gerakkanError();
        return;
    }

    const bodyData = new URLSearchParams();
    bodyData.append('username', inputUsername.value.trim());
    bodyData.append('password', inputPassword.value);

    try {
        const [response] = await Promise.all([
          fetch('/sistem-listrik/http/controller/auth/proses_login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: bodyData.toString()
            }),
            tungguJeda(JEDA_PROSES)
        ]);

        const rawText = await response.text();
        let data = null;

        try {
            data = JSON.parse(rawText);
        } catch (parseErr) {
            const ringkas = rawText.replace(/<[^>]*>/g, ' ').trim().slice(0, 140);
            tampilkanError('errorUmum', ringkas || 'Respons server tidak valid (HTTP ' + response.status + ')');
            tandaiInvalid(inputUsername, true);
            tandaiInvalid(inputPassword, true);
            setLoading(false);
            gerakkanError();
            return;
        }

        if (!response.ok || !data || data.status !== 'sukses') {
            tampilkanError('errorUmum', (data && data.pesan) || 'Username atau kata sandi salah');
            tandaiInvalid(inputUsername, true);
            tandaiInvalid(inputPassword, true);
            setLoading(false);
            gerakkanError();
            return;
        }

        if (data.pengguna) {
            sessionStorage.setItem('pengguna', JSON.stringify(data.pengguna));
        }

        sessionStorage.setItem('pesanLogin', 'Berhasil login');
        window.location.href = data.redirect;
    } catch (error) {
        tampilkanError('errorUmum', 'Terjadi kesalahan koneksi ke server');
        tandaiInvalid(inputUsername, true);
        tandaiInvalid(inputPassword, true);
        setLoading(false);
        gerakkanError();
    }
}

// ===== Pasang event =====
tombolMata.addEventListener('click', togglePassword);
formLogin.addEventListener('submit', prosesLogin);
inputUsername.addEventListener('input', bersihkanError);
inputPassword.addEventListener('input', bersihkanError);

// ==========================================
// POP-UP HUBUNGI KAMI
// ==========================================
(function () {
    const back = document.getElementById("kontakBack");
    const btnKontak = document.getElementById("btnKontak");
    const btnTutup = document.getElementById("kontakTutup");

    if (!back || !btnKontak || !btnTutup) return;

    const buka = () => { back.style.display = "flex"; };
    const tutup = () => { back.style.display = "none"; };

    btnKontak.addEventListener("click", function (e) {
        e.preventDefault();
        buka();
    });

    btnTutup.addEventListener("click", tutup);

    back.addEventListener("click", function (e) {
        if (e.target === back) tutup();
    });

    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") tutup();
    });
})();

// ===== Jalankan =====
tampilkanPesanTitipan();