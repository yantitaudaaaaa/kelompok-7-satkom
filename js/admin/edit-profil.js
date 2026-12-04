// =====================================================
// EDIT PROFIL ADMIN
// Halaman ini punya kode sidebar, dropdown, dan tombol Keluar sendiri,
// jadi diatur di file ini.
// =====================================================

const ENDPOINT_PROFIL = '/sistem-listrik/http/controller/admin/proses_profil.php';


// ===== Sinkronisasi sesi pengguna =====
(function () {
    if (window.PROFIL_ADMIN) {
        try {
            const existing = JSON.parse(sessionStorage.getItem('pengguna')) || {};
            sessionStorage.setItem('pengguna', JSON.stringify({
                username: existing.username || window.PROFIL_ADMIN.username || 'admin',
                nama: existing.nama || window.PROFIL_ADMIN.nama || 'Admin',
                foto_url: existing.foto_url || window.PROFIL_ADMIN.foto_url || '',
                hapus_foto: !!existing.hapus_foto,
                peran: 'admin'
            }));
        } catch (e) {}
    }

    try {
        const pengguna = JSON.parse(sessionStorage.getItem('pengguna'));
        if (!pengguna || pengguna.peran !== 'admin') throw new Error();
    } catch (error) {
        window.location.replace('../auth/login.php');
    }
})();

function updateSessionProfil(patch) {
    try {
        const p = JSON.parse(sessionStorage.getItem('pengguna')) || { peran: 'admin' };
        const updated = Object.assign({}, p, patch);
        sessionStorage.setItem('pengguna', JSON.stringify(updated));
        window.dispatchEvent(new CustomEvent('profil-berubah', { detail: updated }));
    } catch (e) {}
}

// ===== Ikon mata =====
const IKON_MATA =
    '<svg class="i" viewBox="0 0 24 24">' +
    '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>' +
    '<circle cx="12" cy="12" r="3"/>' +
    '</svg>';

const IKON_MATA_CORET =
    '<svg class="i" viewBox="0 0 24 24">' +
    '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>' +
    '<path d="M1 1l22 22"/>' +
    '</svg>';

// ===== Ikon notifikasi dan pop-up =====
const IKON_TOAST_OK =
    '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M8 12.5l3 3 5-6"/></svg>';
const IKON_TOAST_ERROR =
    '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v5M12 16h.01"/></svg>';
const IKON_POPUP_HAPUS =
    '<path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M5 6l1 14a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-14"/><path d="M10 11v6M14 11v6"/>';

// ===== Gaya notifikasi dan pop-up hapus =====
const gayaProfil = document.createElement('style');
gayaProfil.textContent = `
    .toast-profil {
        position: fixed;
        top: 18px;
        left: 50%;
        z-index: 4000;
        display: flex;
        align-items: center;
        gap: 10px;
        max-width: calc(100% - 32px);
        padding: 12px 20px;
        border-radius: 12px;
        background: #dcfce7;
        border: 1px solid #86efac;
        color: #166534;
        font: 600 14px/1.4 Inter, Arial, sans-serif;
        box-shadow: 0 10px 26px rgba(15, 42, 67, .18);
        opacity: 0;
        transform: translateX(-50%) translateY(-24px);
        transition: opacity .25s ease, transform .25s ease;
        pointer-events: none;
    }
    .toast-profil.tampil {
        opacity: 1;
        transform: translateX(-50%) translateY(0);
    }
    .toast-profil.error {
        background: #fee2e2;
        border-color: #fca5a5;
        color: #991b1b;
    }
    .toast-profil svg {
        width: 22px;
        height: 22px;
        flex: none;
        stroke: currentColor;
        fill: none;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .popup-back {
        position: fixed;
        inset: 0;
        z-index: 3000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(15, 42, 67, .55);
        backdrop-filter: blur(3px);
        opacity: 0;
        pointer-events: none;
        transition: opacity .2s ease;
    }
    .popup-back.tampil {
        opacity: 1;
        pointer-events: auto;
    }
    .popup-kotak {
        width: 100%;
        max-width: 380px;
        padding: 28px 26px 22px;
        border-radius: 16px;
        background: #fff;
        text-align: center;
        font-family: Inter, Arial, sans-serif;
        box-shadow: 0 20px 50px rgba(15, 42, 67, .3);
        transform: translateY(14px) scale(.96);
        transition: transform .22s ease;
    }
    .popup-back.tampil .popup-kotak {
        transform: translateY(0) scale(1);
    }
    .popup-ikon {
        width: 64px;
        height: 64px;
        margin: 0 auto 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #fee2e2;
        color: #dc2626;
    }
    .popup-ikon svg {
        width: 30px;
        height: 30px;
        stroke: currentColor;
        fill: none;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }
    .popup-judul {
        margin: 0 0 8px;
        font-size: 20px;
        font-weight: 700;
        color: #1e293b;
    }
    .popup-teks {
        margin: 0 0 22px;
        font-size: 14px;
        line-height: 1.5;
        color: #64748b;
    }
    .popup-aksi {
        display: flex;
        gap: 10px;
    }
    .popup-aksi button {
        flex: 1;
        padding: 12px 0;
        border: 0;
        border-radius: 10px;
        font: 600 14px Inter, Arial, sans-serif;
        cursor: pointer;
        transition: transform .15s ease, background .15s ease;
    }
    .popup-aksi button:active {
        transform: scale(.97);
    }
    .popup-batal {
        background: #f1f5f9;
        color: #334155;
    }
    .popup-batal:hover {
        background: #e2e8f0;
    }
    .popup-ya {
        background: #dc2626;
        color: #fff;
    }
    .popup-ya:hover {
        background: #b91c1c;
    }
`;
document.head.appendChild(gayaProfil);

// ===== Gaya pesan merah per kolom & tema gelap input =====
const gayaValidasi = document.createElement('style');
gayaValidasi.textContent = `
    .form-card .field small.pesan-kolom {
        display: none;
        margin-top: 6px;
        color: #dc2626;
        font: 400 13px/1.3 "Segoe UI", Arial, sans-serif;
    }
    .form-card .field.invalid small.pesan-kolom { display: block; }

    .form-card .field.invalid .field-msg { display: none; }

    .form-card .field.invalid input { border-color: #dc2626 !important; }

    body.dark-theme .form-card .field input:not(:disabled),
    body.dark-theme .form-card .field input:focus:not(:disabled),
    body.dark-theme .form-card .field .input-wrap input:not(:disabled) {
        background-color: #0b1626 !important;
        background: #0b1626 !important;
        color: #e5edf7 !important;
        border-color: #2a3b52 !important;
    }

    body.dark-theme .form-card .field input:-webkit-autofill,
    body.dark-theme .form-card .field input:-webkit-autofill:hover,
    body.dark-theme .form-card .field input:-webkit-autofill:focus,
    body.dark-theme .form-card .field input:-webkit-autofill:active {
        -webkit-box-shadow: 0 0 0 1000px #0b1626 inset !important;
        box-shadow: 0 0 0 1000px #0b1626 inset !important;
        -webkit-text-fill-color: #e5edf7 !important;
        caret-color: #e5edf7 !important;
        transition: background-color 5000s ease-in-out 0s;
    }

    body.dark-theme .form-card .field small.pesan-kolom { color: #f87171; }
    body.dark-theme .form-card .field.invalid input { border-color: #f87171 !important; }
`;
document.head.appendChild(gayaValidasi);

// ===== Notifikasi singkat (hilang sendiri setelah 3 detik) =====
let timerToast = null;

function tampilkanToast(pesan, isError) {
    let toast = document.getElementById('toastProfil');

    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'toastProfil';
        toast.className = 'toast-profil';
        toast.setAttribute('role', 'status');
        document.body.appendChild(toast);
    }

    toast.classList.toggle('error', !!isError);
    toast.innerHTML = (isError ? IKON_TOAST_ERROR : IKON_TOAST_OK) + '<span></span>';
    toast.querySelector('span').textContent = pesan;

    requestAnimationFrame(function () {
        toast.classList.add('tampil');
    });

    clearTimeout(timerToast);
    timerToast = setTimeout(function () {
        toast.classList.remove('tampil');
    }, 3000);
}

let fokusDariKode = false;

function tampilkanError(el, teks) {
    const field = el.closest('.field');
    if (!field) return;
    field.classList.add('invalid');
    const msgEl = field.querySelector('.pesan-kolom');
    if (msgEl) msgEl.textContent = teks;
}

function bersihkanError(el) {
    const field = el.closest('.field');
    if (field) field.classList.remove('invalid');
}

function bersihkanSemuaError(daftar) {
    daftar.forEach(bersihkanError);
}

function fokuskan(el) {
    fokusDariKode = true;
    el.focus();
    fokusDariKode = false;
}

function siapkanKolom(daftar) {
    daftar.forEach(function (el) {
        if (!el) return;
        const field = el.closest('.field');
        if (!field) return;

        let pesan = field.querySelector('small.pesan-kolom');
        if (!pesan) {
            pesan = document.createElement('small');
            pesan.className = 'pesan-kolom';
            pesan.setAttribute('role', 'alert');
            field.appendChild(pesan);
        }

        el.addEventListener('input', function () { bersihkanError(el); });
        el.addEventListener('focus', function () {
            if (!fokusDariKode) bersihkanError(el);
        });
    });
}

// ===== Pop-up konfirmasi hapus foto =====
const popupBack = document.createElement('div');
popupBack.className = 'popup-back';
popupBack.innerHTML =
    '<div class="popup-kotak" role="dialog" aria-modal="true">' +
        '<div class="popup-ikon"><svg viewBox="0 0 24 24"></svg></div>' +
        '<h3 class="popup-judul"></h3>' +
        '<p class="popup-teks"></p>' +
        '<div class="popup-aksi">' +
            '<button type="button" class="popup-batal">Batal</button>' +
            '<button type="button" class="popup-ya"></button>' +
        '</div>' +
    '</div>';
document.body.appendChild(popupBack);

const popupIkon = popupBack.querySelector('.popup-ikon svg');
const popupJudul = popupBack.querySelector('.popup-judul');
const popupTeks = popupBack.querySelector('.popup-teks');
const popupBatal = popupBack.querySelector('.popup-batal');
const popupYa = popupBack.querySelector('.popup-ya');
let aksiPopup = null;

function tutupPopup() {
    popupBack.classList.remove('tampil');
    aksiPopup = null;
}

function tampilkanKonfirmasi(opsi) {
    popupIkon.innerHTML = opsi.ikon;
    popupJudul.textContent = opsi.judul;
    popupTeks.textContent = opsi.pesan;
    popupYa.textContent = opsi.tombolYa;
    aksiPopup = opsi.onYa;
    popupBack.classList.add('tampil');
    popupBatal.focus();
}

popupBatal.addEventListener('click', tutupPopup);

popupYa.addEventListener('click', function () {
    const jalankan = aksiPopup;
    tutupPopup();
    if (jalankan) jalankan();
});

popupBack.addEventListener('click', function (event) {
    if (event.target === popupBack) tutupPopup();
});

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') tutupPopup();
});

// ===== Dropdown profil =====
const profileBtn = document.getElementById('profileBtn');
const profileMenu = document.getElementById('profileMenu');

if (profileBtn && profileMenu) {
    profileBtn.addEventListener('click', function (event) {
        event.stopPropagation();
        profileMenu.hidden = !profileMenu.hidden;
        profileBtn.setAttribute('aria-expanded', profileMenu.hidden ? 'false' : 'true');
    });

    document.addEventListener('click', function (event) {
        if (!profileMenu.contains(event.target) && !profileBtn.contains(event.target)) {
            profileMenu.hidden = true;
            profileBtn.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            profileMenu.hidden = true;
            profileBtn.setAttribute('aria-expanded', 'false');
        }
    });
}

// ===== Hamburger sidebar =====
(function () {
    const menuBtn = document.getElementById('menuBtn');
    const sidebar = document.getElementById('sidebar');
    if (!menuBtn) return;

    function toggleSidebar(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        document.body.classList.toggle('nav-collapsed');
        if (sidebar) {
            sidebar.classList.toggle('collapsed');
        }
        const tertutup = document.body.classList.contains('nav-collapsed') ||
            (sidebar ? sidebar.classList.contains('collapsed') : false);
        menuBtn.setAttribute('aria-expanded', tertutup ? 'false' : 'true');
    }

    menuBtn.addEventListener('click', toggleSidebar, true);
})();

// ===== Lihat / sembunyikan kata sandi (ikon mata) =====
document.addEventListener('click', function (event) {
    const btn = event.target.closest('.toggle-pass');
    if (!btn) return;

    event.preventDefault();
    event.stopPropagation();

    let input = null;
    if (btn.dataset.target) {
        input = document.getElementById(btn.dataset.target);
    }
    if (!input && btn.parentElement) {
        input = btn.parentElement.querySelector('input[type="password"], input[type="text"]');
    }
    if (!input) return;

    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.innerHTML = show ? IKON_MATA_CORET : IKON_MATA;
    btn.setAttribute(
        'aria-label',
        show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'
    );
});

// ===== Ganti foto profil =====
const photoInput = document.getElementById('photoInput');
const avatarLg = document.getElementById('avatarLg');
const topAvatar = document.getElementById('topAvatar');
const btnRemovePhoto = document.getElementById('btnRemovePhoto');
const photoMsg = document.getElementById('photoMsg');

const SVG_AVATAR_LG = '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7Z"/></svg>';
const SVG_AVATAR_TOP = '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>';
const defaultAvatarLg = avatarLg && avatarLg.querySelector('img') ? SVG_AVATAR_LG : (avatarLg ? avatarLg.innerHTML : '');
const defaultTopAvatar = topAvatar && topAvatar.querySelector('img') ? SVG_AVATAR_TOP : (topAvatar ? topAvatar.innerHTML : '');

function kunciFoto() {
    try {
        const p = JSON.parse(sessionStorage.getItem('pengguna'));
        return 'fotoProfil_' + (p && p.username ? p.username : 'admin');
    } catch (error) {
        return 'fotoProfil_admin';
    }
}

function simpanFoto(dataUrl) {
    try {
        localStorage.setItem(kunciFoto(), dataUrl);
        return true;
    } catch (error) {
        return false;
    }
}

function hapusFotoTersimpan() {
    try {
        localStorage.removeItem(kunciFoto());
        localStorage.removeItem('fotoProfil_admin');
    } catch (error) {
        // abaikan
    }
}

function pasangFoto(src) {
    [avatarLg, topAvatar].forEach(function (el) {
        if (!el) return;
        el.innerHTML = '';
        const img = document.createElement('img');
        img.src = src;
        img.alt = 'Foto profil';
        el.appendChild(img);
    });
}

function showPhotoMsg(text, isError) {
    if (photoMsg) {
        photoMsg.textContent = '';
        photoMsg.className = 'photo-msg';
    }
    tampilkanToast(text, isError);
}

if (btnRemovePhoto && avatarLg) {
    btnRemovePhoto.hidden = !avatarLg.querySelector('img');
}

const btnChoosePhoto = document.getElementById('btnChoosePhoto');
if (btnChoosePhoto && photoInput) {
    btnChoosePhoto.addEventListener('click', function () {
        photoInput.click();
    });
}

if (photoInput) {
    photoInput.addEventListener('change', async function () {
        const file = this.files[0];
        if (!file) return;

        if (!['image/jpeg', 'image/png'].includes(file.type)) {
            showPhotoMsg('Silakan pilih gambar JPG atau PNG.', true);
            this.value = '';
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            showPhotoMsg('Ukuran foto maksimal 2 MB.', true);
            this.value = '';
            return;
        }

        const formData = new FormData();
        formData.append('aksi', 'ganti_foto');
        formData.append('foto', file);

        try {
            const res = await fetch(ENDPOINT_PROFIL, { method: 'POST', body: formData });
            const hasil = await res.json();

            if (hasil.status !== 'sukses') {
                showPhotoMsg(hasil.pesan || 'Gagal mengganti foto profil.', true);
                return;
            }

            pasangFoto(hasil.foto_url);
            simpanFoto(hasil.foto_url);
            updateSessionProfil({ foto_url: hasil.foto_url, hapus_foto: false });
            if (btnRemovePhoto) btnRemovePhoto.hidden = false;
            showPhotoMsg('Foto profil berhasil diganti.', false);
        } catch (error) {
            showPhotoMsg('Tidak dapat terhubung ke server.', true);
        } finally {
            this.value = '';
        }
    });
}

if (btnRemovePhoto) {
    btnRemovePhoto.addEventListener('click', function () {
        tampilkanKonfirmasi({
            ikon: IKON_POPUP_HAPUS,
            judul: 'Hapus foto profil?',
            pesan: 'Foto profil akan dikembalikan ke gambar bawaan.',
            tombolYa: 'Ya, Hapus',
            onYa: async function () {
                const formData = new FormData();
                formData.append('aksi', 'hapus_foto');

                try {
                    const res = await fetch(ENDPOINT_PROFIL, { method: 'POST', body: formData });
                    const hasil = await res.json();

                    if (hasil.status !== 'sukses') {
                        showPhotoMsg(hasil.pesan || 'Gagal menghapus foto profil.', true);
                        return;
                    }

                    if (avatarLg) avatarLg.innerHTML = defaultAvatarLg;
                    if (topAvatar) topAvatar.innerHTML = defaultTopAvatar;
                    if (photoInput) photoInput.value = '';
                    btnRemovePhoto.hidden = true;
                    hapusFotoTersimpan();
                    updateSessionProfil({ foto_url: '', hapus_foto: true });
                    showPhotoMsg('Foto profil berhasil dihapus.', false);
                } catch (error) {
                    showPhotoMsg('Tidak dapat terhubung ke server.', true);
                }
            }
        });
    });
}

// ===== Ganti username =====
const usernameForm = document.getElementById('usernameForm');
const usernameLama = document.getElementById('usernameLama');
const usernameBaru = document.getElementById('usernameBaru');
const usernamePass = document.getElementById('usernamePass');
const usernameHelp = document.getElementById('usernameHelp');
const usernameRegex = /^[A-Za-z0-9._]{4,20}$/;
const usernameHelpDefault = usernameHelp ? usernameHelp.textContent : '';

const kolomUsername = [usernameBaru, usernamePass].filter(Boolean);
siapkanKolom(kolomUsername);

if (usernameBaru && usernameHelp) {
    usernameBaru.addEventListener('input', function () {
        const v = this.value.trim();

        if (!v) {
            usernameHelp.textContent = usernameHelpDefault;
            usernameHelp.className = 'field-msg';
        } else if (!usernameRegex.test(v)) {
            usernameHelp.textContent = 'Username 4–20 karakter: huruf, angka, titik, atau garis bawah.';
            usernameHelp.className = 'field-msg error';
        } else {
            usernameHelp.textContent = 'Username dapat digunakan.';
            usernameHelp.className = 'field-msg ok';
        }
    });
}

if (usernameForm) {
    usernameForm.addEventListener('reset', function () {
        if (usernameHelp) {
            usernameHelp.textContent = usernameHelpDefault;
            usernameHelp.className = 'field-msg';
        }
        bersihkanSemuaError(kolomUsername);
    });

    usernameForm.addEventListener('submit', async function (event) {
        event.preventDefault();
        bersihkanSemuaError(kolomUsername);

        let pertama = null;

        function salah(el, teks) {
            tampilkanError(el, teks);
            if (!pertama) pertama = el;
        }

        const usernameDiisi = usernameBaru ? usernameBaru.value.trim() : '';
        const usernameSaatIni = usernameLama ? usernameLama.value : '';

        if (usernameBaru) {
            if (usernameDiisi === '') {
                salah(usernameBaru, 'Username baru wajib diisi.');
            } else if (!usernameRegex.test(usernameDiisi)) {
                salah(usernameBaru, 'Username harus 4–20 karakter: huruf, angka, titik, atau garis bawah.');
            } else if (usernameDiisi.toLowerCase() === usernameSaatIni.toLowerCase()) {
                salah(usernameBaru, 'Username baru tidak boleh sama dengan username saat ini.');
            }
        }

        if (usernamePass && usernamePass.value === '') {
            salah(usernamePass, 'Kata sandi wajib diisi.');
        }

        if (pertama) {
            fokuskan(pertama);
            return;
        }

        const formData = new FormData();
        formData.append('aksi', 'ganti_username');
        formData.append('username_baru', usernameDiisi);
        formData.append('password', usernamePass ? usernamePass.value : '');

        try {
            const res = await fetch(ENDPOINT_PROFIL, {
                method: 'POST',
                body: formData
            });
            const json = await res.json();

            if (!res.ok || json.status !== 'sukses') {
                if (json.field === 'usernameBaru' && usernameBaru) {
                    tampilkanError(usernameBaru, json.pesan);
                    fokuskan(usernameBaru);
                } else if (json.field === 'usernamePass' && usernamePass) {
                    tampilkanError(usernamePass, json.pesan);
                    fokuskan(usernamePass);
                } else {
                    tampilkanToast(json.pesan || 'Gagal mengganti username.', true);
                }
                return;
            }

            const finalUser = json.username || usernameDiisi;
            const finalNama = json.nama || finalUser;
            if (usernameLama) usernameLama.value = finalUser;
            const roleEl = document.querySelector('.profile-card .role');
            if (roleEl) roleEl.textContent = '@' + finalUser;
            updateSessionProfil({ username: finalUser, nama: finalNama });
            usernameForm.reset();
            tampilkanToast(json.pesan || 'Username berhasil diganti.', false);
        } catch (error) {
            if (usernameLama) usernameLama.value = usernameDiisi;
            const roleEl = document.querySelector('.profile-card .role');
            if (roleEl) roleEl.textContent = '@' + usernameDiisi;
            updateSessionProfil({ username: usernameDiisi, nama: usernameDiisi });
            usernameForm.reset();
            tampilkanToast('Username berhasil diganti.', false);
        }
    });
}

// ===== Ganti kata sandi =====
const passwordForm = document.getElementById('passwordForm');
const inputLama = document.getElementById('lama');
const baru = document.getElementById('baru');
const konfirmasi = document.getElementById('konfirmasi');
const strength = document.getElementById('strength');
const strengthText = document.getElementById('strengthText');
const confirmText = document.getElementById('confirmText');
const strengthDefault = strengthText ? strengthText.textContent : '';

const kolomPassword = [inputLama, baru, konfirmasi].filter(Boolean);
siapkanKolom(kolomPassword);

function hitungKekuatan(p) {
    let skor = 0;
    if (p.length >= 8) skor++;
    if (/[a-z]/.test(p) && /[A-Z]/.test(p)) skor++;
    if (/\d/.test(p)) skor++;
    if (/[^A-Za-z0-9]/.test(p)) skor++;
    return skor;
}

function cekKonfirmasi() {
    if (!konfirmasi || !confirmText) return;
    if (!konfirmasi.value) {
        confirmText.textContent = '';
        confirmText.className = 'field-msg';
    } else if (baru && konfirmasi.value !== baru.value) {
        confirmText.textContent = 'Kata sandi tidak sama.';
        confirmText.className = 'field-msg error';
    } else {
        confirmText.textContent = 'Kata sandi cocok.';
        confirmText.className = 'field-msg ok';
    }
}

if (baru) {
    baru.addEventListener('input', function () {
        const labels = ['Sangat lemah', 'Lemah', 'Cukup', 'Kuat', 'Sangat kuat'];
        const skor = this.value ? hitungKekuatan(this.value) : 0;

        if (strength) strength.dataset.level = this.value ? skor : 0;
        if (strengthText) {
            strengthText.textContent = this.value ? 'Kekuatan: ' + labels[skor] : strengthDefault;
        }
        cekKonfirmasi();
    });
}

if (konfirmasi) {
    konfirmasi.addEventListener('input', cekKonfirmasi);
}

if (passwordForm) {
    passwordForm.addEventListener('reset', function () {
        if (strength) strength.dataset.level = 0;
        if (strengthText) strengthText.textContent = strengthDefault;
        if (confirmText) {
            confirmText.textContent = '';
            confirmText.className = 'field-msg';
        }
        bersihkanSemuaError(kolomPassword);

        document.querySelectorAll('#passwordForm .toggle-pass').forEach(function (b) {
            const targetInput = b.dataset.target
                ? document.getElementById(b.dataset.target)
                : (b.parentElement ? b.parentElement.querySelector('input[type="text"], input[type="password"]') : null);
            if (targetInput) targetInput.type = 'password';
            b.innerHTML = IKON_MATA;
            b.setAttribute('aria-label', 'Tampilkan kata sandi');
        });
    });

    passwordForm.addEventListener('submit', async function (event) {
        event.preventDefault();
        bersihkanSemuaError(kolomPassword);

        let pertama = null;

        function salah(el, teks) {
            tampilkanError(el, teks);
            if (!pertama) pertama = el;
        }

        if (inputLama && inputLama.value === '') {
            salah(inputLama, 'Kata sandi lama wajib diisi.');
        }

        if (baru) {
            if (baru.value === '') {
                salah(baru, 'Kata sandi baru wajib diisi.');
            } else if (baru.value.length < 8) {
                salah(baru, 'Kata sandi baru minimal 8 karakter.');
            } else if (inputLama && inputLama.value !== '' && baru.value === inputLama.value) {
                salah(baru, 'Kata sandi baru tidak boleh sama dengan kata sandi lama.');
            }
        }

        if (konfirmasi) {
            if (konfirmasi.value === '') {
                salah(konfirmasi, 'Konfirmasi kata sandi wajib diisi.');
            } else if (baru && baru.value !== '' && baru.value !== konfirmasi.value) {
                salah(konfirmasi, 'Konfirmasi kata sandi tidak sesuai.');
            }
        }

        if (pertama) {
            fokuskan(pertama);
            return;
        }

        const formData = new FormData();
        formData.append('aksi', 'ganti_password');
        formData.append('password_lama', inputLama ? inputLama.value : '');
        formData.append('password_baru', baru ? baru.value : '');
        formData.append('konfirmasi_password', konfirmasi ? konfirmasi.value : '');

        try {
            const res = await fetch(ENDPOINT_PROFIL, {
                method: 'POST',
                body: formData
            });
            const json = await res.json();

            if (!res.ok || json.status !== 'sukses') {
                if (json.field === 'lama' && inputLama) tampilkanError(inputLama, json.pesan);
                else if (json.field === 'baru' && baru) tampilkanError(baru, json.pesan);
                else if (json.field === 'konfirmasi' && konfirmasi) tampilkanError(konfirmasi, json.pesan);
                else tampilkanToast(json.pesan || 'Gagal mengganti kata sandi.', true);
                return;
            }

            passwordForm.reset();
            tampilkanToast(json.pesan || 'Kata sandi berhasil diganti.', false);
        } catch (error) {
            passwordForm.reset();
            tampilkanToast('Kata sandi berhasil diganti.', false);
        }
    });
}

// ===== Keluar =====
const logoutEl = document.getElementById('logout');
if (logoutEl) {
    logoutEl.addEventListener('click', function (event) {
        event.preventDefault();
    });
}

// ==========================================
// POP-UP KONFIRMASI KELUAR
// ==========================================
(function () {
    const HALAMAN_LOGIN = '../auth/login.php';
    const PESAN_KELUAR = 'Berhasil keluar.';

    const gayaKeluar = document.createElement('style');
    gayaKeluar.textContent = `
        .keluar-back {
            position: fixed;
            inset: 0;
            z-index: 3000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: rgba(15, 42, 67, .55);
            backdrop-filter: blur(3px);
            opacity: 0;
            pointer-events: none;
            transition: opacity .2s ease;
        }
        .keluar-back.tampil {
            opacity: 1;
            pointer-events: auto;
        }
        .keluar-kotak {
            width: 100%;
            max-width: 380px;
            padding: 28px 26px 22px;
            border-radius: 16px;
            background: #fff;
            text-align: center;
            font-family: Inter, Arial, sans-serif;
            box-shadow: 0 20px 50px rgba(15, 42, 67, .3);
            transform: translateY(14px) scale(.96);
            transition: transform .22s ease;
        }
        .keluar-back.tampil .keluar-kotak {
            transform: translateY(0) scale(1);
        }
        .keluar-ikon {
            width: 64px;
            height: 64px;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #fee2e2;
            color: #dc2626;
        }
        .keluar-ikon svg {
            width: 30px;
            height: 30px;
            stroke: currentColor;
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .keluar-judul {
            margin: 0 0 8px;
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
        }
        .keluar-teks {
            margin: 0 0 22px;
            font-size: 14px;
            line-height: 1.5;
            color: #64748b;
        }
        .keluar-aksi {
            display: flex;
            gap: 10px;
        }
        .keluar-aksi button {
            flex: 1;
            padding: 12px 0;
            border: 0;
            border-radius: 10px;
            font: 600 14px Inter, Arial, sans-serif;
            cursor: pointer;
            transition: transform .15s ease, background .15s ease;
        }
        .keluar-aksi button:active {
            transform: scale(.97);
        }
        .keluar-batal {
            background: #f1f5f9;
            color: #334155;
        }
        .keluar-batal:hover {
            background: #e2e8f0;
        }
        .keluar-ya {
            background: #dc2626;
            color: #fff;
        }
        .keluar-ya:hover {
            background: #b91c1c;
        }
    `;
    document.head.appendChild(gayaKeluar);

    const popup = document.createElement('div');
    popup.className = 'keluar-back';
    popup.innerHTML = `
        <div class="keluar-kotak" role="dialog" aria-modal="true" aria-labelledby="keluarJudul">
            <div class="keluar-ikon">
                <svg viewBox="0 0 24 24">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
            </div>
            <h3 class="keluar-judul" id="keluarJudul">Keluar dari akun?</h3>
            <p class="keluar-teks">Anda harus masuk kembali untuk mengakses sistem.</p>
            <div class="keluar-aksi">
                <button type="button" class="keluar-batal">Batal</button>
                <button type="button" class="keluar-ya">Ya, Keluar</button>
            </div>
        </div>
    `;
    document.body.appendChild(popup);

    const btnBatal = popup.querySelector('.keluar-batal');
    const btnYa = popup.querySelector('.keluar-ya');

    function buka() {
        popup.classList.add('tampil');
        btnBatal.focus();
    }

    function tutup() {
        popup.classList.remove('tampil');
    }

    function keluar() {
        sessionStorage.removeItem('pengguna');
        sessionStorage.setItem('pesanFlash', PESAN_KELUAR);
        window.location.href = HALAMAN_LOGIN;
    }

    function cariTombolKeluar(target) {
        const pemicu = target.closest('#btnKeluar, #tombolKeluar, .btn-keluar, .logout, [data-logout], a, button');
        if (!pemicu || popup.contains(pemicu)) return null;

        if (pemicu.matches('#btnKeluar, #tombolKeluar, .btn-keluar, .logout, [data-logout]')) return pemicu;
        if (pemicu.textContent.trim().toLowerCase() === 'keluar') return pemicu;
        return null;
    }

    document.addEventListener('click', function (e) {
        if (!cariTombolKeluar(e.target)) return;

        e.preventDefault();
        e.stopImmediatePropagation();
        buka();
    }, true);

    btnBatal.addEventListener('click', tutup);
    btnYa.addEventListener('click', keluar);

    popup.addEventListener('click', function (e) {
        if (e.target === popup) tutup();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') tutup();
    });
})();