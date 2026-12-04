const formResetPassword = document.getElementById('resetPasswordForm');
const inputPasswordBaru = document.getElementById('passwordBaru');
const inputKonfirmasiPassword = document.getElementById('konfirmasiPassword');
const pesanError = document.getElementById('errorMsg');
const blokSukses = document.getElementById('successBlock');
const teksIntro = document.querySelector('.intro');

function tampilkanError(pesan) {
    if (!pesanError) return;
    pesanError.textContent = pesan;
    pesanError.classList.add('show');
    if (inputPasswordBaru) inputPasswordBaru.classList.add('invalid');
    if (inputKonfirmasiPassword) inputKonfirmasiPassword.classList.add('invalid');
}

function sembunyikanError() {
    if (!pesanError) return;
    pesanError.classList.remove('show');
    if (inputPasswordBaru) inputPasswordBaru.classList.remove('invalid');
    if (inputKonfirmasiPassword) inputKonfirmasiPassword.classList.remove('invalid');
}

function validasiFormReset() {
    const sandiBaru = inputPasswordBaru ? inputPasswordBaru.value : '';
    const konfirmasi = inputKonfirmasiPassword ? inputKonfirmasiPassword.value : '';

    if (sandiBaru === '') {
        tampilkanError('Password baru wajib diisi.');
        return false;
    }

    if (sandiBaru.length < 8) {
        tampilkanError('Password baru minimal 8 karakter.');
        return false;
    }

    if (konfirmasi === '') {
        tampilkanError('Konfirmasi password wajib diisi.');
        return false;
    }

    if (sandiBaru !== konfirmasi) {
        tampilkanError('Konfirmasi password tidak sesuai.');
        return false;
    }

    return true;
}

function tampilkanSuksesReset(pesan) {
    if (formResetPassword) formResetPassword.style.display = 'none';
    if (teksIntro) teksIntro.style.display = 'none';
    const teksSukses = document.getElementById('successText');
    if (teksSukses && pesan) {
        teksSukses.textContent = pesan;
    }
    if (blokSukses) blokSukses.classList.add('show');
}

if (formResetPassword) {
    const tombolSimpan = formResetPassword.querySelector('button[type="submit"]');

    formResetPassword.addEventListener('submit', async function (event) {
        event.preventDefault();
        sembunyikanError();

        if (!validasiFormReset()) return;

        const teksTombolAsli = tombolSimpan ? tombolSimpan.textContent : '';
        if (tombolSimpan) {
            tombolSimpan.disabled = true;
            tombolSimpan.textContent = 'MENYIMPAN...';
        }

        try {
            const formData = new FormData(formResetPassword);
            const response = await fetch(formResetPassword.getAttribute('action') || 'proses_reset_password.php', {
                method: 'POST',
                body: formData
            });

            const hasil = await response.json();

            if (hasil.status !== 'sukses') {
                tampilkanError(hasil.pesan || 'Gagal memperbarui password.');
                return;
            }

            tampilkanSuksesReset(hasil.pesan);
        } catch (error) {
            tampilkanError('Gagal terhubung ke server. Pastikan Apache dan MySQL aktif.');
        } finally {
            if (tombolSimpan) {
                tombolSimpan.disabled = false;
                tombolSimpan.textContent = teksTombolAsli;
            }
        }
    });

    if (inputPasswordBaru) inputPasswordBaru.addEventListener('input', sembunyikanError);
    if (inputKonfirmasiPassword) inputKonfirmasiPassword.addEventListener('input', sembunyikanError);
}