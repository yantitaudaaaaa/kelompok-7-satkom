document.addEventListener("DOMContentLoaded", function () {

    // ==========================================
    // PENGATURAN
    // false = kata sandi boleh dikosongkan (hanya diperiksa kalau diisi)
    // true  = kata sandi baru dan konfirmasi wajib diisi setiap kali simpan
    // ==========================================
    const SANDI_WAJIB = false;
    const ENDPOINT_EDIT_USER = "/sistem-listrik/http/controller/admin/proses_edit_user.php";
    // ==========================================
    // PESAN ERROR DUA BAHASA (id = Indonesia, en = Inggris)
    // ==========================================
    const PESAN = {
        namaWajib:    { id: "Nama lengkap wajib diisi.",                     en: "Full name is required." },
        emailWajib:   { id: "Email wajib diisi.",                            en: "Email is required." },
        emailFormat:  { id: "Format email tidak valid.",                     en: "Invalid email format." },
        telpWajib:    { id: "Nomor telepon wajib diisi.",                    en: "Phone number is required." },
        telpFormat:   { id: "Nomor telepon harus berupa angka, 8–15 digit.", en: "Phone number must be 8–15 digits." },
        sandiWajib:   { id: "Kata sandi baru wajib diisi.",                  en: "New password is required." },
        sandiMin:     { id: "Kata sandi baru minimal 8 karakter.",           en: "New password must be at least 8 characters." },
        konfirmWajib: { id: "Konfirmasi kata sandi wajib diisi.",            en: "Password confirmation is required." },
        konfirmCocok: { id: "Konfirmasi kata sandi tidak cocok.",            en: "Password confirmation does not match." }
    };

    function bahasaAktif() {
        let bhs = "";
        try {
            const p = JSON.parse(localStorage.getItem("pengaturanAdmin") || "{}");
            bhs = p.bahasa || p.language || p.lang || "";
        } catch (e) { /* abaikan */ }

        if (!bhs) {
            bhs = localStorage.getItem("bahasa") ||
                  localStorage.getItem("lang") ||
                  document.documentElement.lang ||
                  "id";
        }

        bhs = String(bhs).toLowerCase();
        return (bhs.startsWith("id") || bhs.includes("indo")) ? "id" : "en";
    }

    function t(kunci) {
        return PESAN[kunci][bahasaAktif()];
    }

    function normalisasiJabatan(peran, fallbackLabel) {
        const p = String(peran || "").toLowerCase().trim();
        if (p === "admin" || p === "administrator") return "Administrator";
        if (p === "operator") return "Operator";
        if (p === "pimpinan") return "Pimpinan";
        return fallbackLabel || "Administrator";
    }

    const form = document.getElementById("profileForm");
    const inputIdTarget = document.getElementById("idUserTarget");
    const inputNama = document.getElementById("nama");
    const inputEmail = document.getElementById("email");
    const inputTelp = document.getElementById("telp");
    const selectJabatan = document.getElementById("jabatan");
    const inputPasswordBaru = document.getElementById("passwordBaru");
    const inputKonfirmasiSandi = document.getElementById("konfirmasiSandi");
    const inputFoto = document.getElementById("gantiFoto");
    const btnBatal = document.querySelector(".btn-batal");

    const daftarUsers = Array.isArray(window.DAFTAR_USER_EDIT) ? window.DAFTAR_USER_EDIT : [];
    const dataAwal = window.DATA_USER_EDIT || {};
    let userAktif = Object.assign({}, dataAwal);
    let idUser = dataAwal.id_user
        ? String(dataAwal.id_user)
        : (selectJabatan && selectJabatan.value ? String(selectJabatan.value) : "");

    form.setAttribute("novalidate", "");

    // ==========================================
    // GAYA: PESAN MERAH PER KOLOM + KOTAK BATAL
    // ==========================================
    const gaya = document.createElement("style");
    gaya.textContent = `
        .form-card .field small.pesan-kolom {
            display: none;
            margin-top: 6px;
            color: #dc2626;
            font: 400 13px/1.3 "Segoe UI", Arial, sans-serif;
        }
        .form-card .field.invalid small.pesan-kolom { display: block; }
        .form-card .field.invalid input,
        .form-card .field.invalid select { border-color: #dc2626 !important; }

        body.dark-theme .form-card .field small.pesan-kolom { color: #f87171; }
        body.dark-theme .form-card .field.invalid input,
        body.dark-theme .form-card .field.invalid select { border-color: #f87171 !important; }

        .bt-latar {
            position: fixed;
            inset: 0;
            z-index: 3000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: rgba(15, 23, 42, .55);
            backdrop-filter: blur(3px);
            opacity: 0;
            transition: opacity .2s ease;
        }
        .bt-latar.tampil { opacity: 1; }

        .bt-kotak {
            width: 100%;
            max-width: 380px;
            padding: 28px 26px 22px;
            border-radius: 18px;
            background: #fff;
            text-align: center;
            font-family: Inter, Arial, sans-serif;
            box-shadow: 0 24px 60px rgba(15, 23, 42, .3);
            transform: translateY(14px) scale(.96);
            transition: transform .25s cubic-bezier(.2, .9, .3, 1.2);
        }
        .bt-latar.tampil .bt-kotak { transform: translateY(0) scale(1); }

        .bt-ikon {
            width: 64px;
            height: 64px;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #fef3c7;
            color: #d97706;
        }
        .bt-ikon svg {
            width: 30px;
            height: 30px;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .bt-kotak h3 {
            margin: 0 0 8px;
            color: #0f172a;
            font-size: 19px;
            font-weight: 800;
        }
        .bt-kotak p {
            margin: 0 0 22px;
            color: #64748b;
            font-size: 13.5px;
            line-height: 1.55;
        }

        .bt-aksi { display: flex; gap: 10px; }
        .bt-aksi button {
            flex: 1;
            height: 42px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
        }
        .bt-kembali {
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #334155;
        }
        .bt-kembali:hover { background: #f1f5f9; }
        .bt-ya {
            border: none;
            background: #dc2626;
            color: #fff;
        }
        .bt-ya:hover { background: #b91c1c; }

        body.dark-theme .bt-kotak {
            background: #13243b;
            border: 1px solid #2a3b52;
            box-shadow: 0 24px 60px rgba(0, 0, 0, .55);
        }
        body.dark-theme .bt-kotak h3 { color: #e5edf7; }
        body.dark-theme .bt-kotak p { color: #94a3b8; }
        body.dark-theme .bt-ikon { background: rgba(217, 119, 6, .18); color: #fbbf24; }
        body.dark-theme .bt-kembali {
            background: #1b3150;
            border-color: #2a3b52;
            color: #e5edf7;
        }
        body.dark-theme .bt-kembali:hover { background: #223a5e; }
    `;
    document.head.appendChild(gaya);

    // ==========================================
    // PESAN ERROR MERAH PER KOLOM
    // ==========================================
    const daftarKolom = [
        inputNama, inputEmail, inputTelp, inputPasswordBaru, inputKonfirmasiSandi
    ].filter(Boolean);

    let fokusDariKode = false;

    function tampilkanError(el, teks) {
        const field = el.closest(".field");
        field.classList.add("invalid");
        field.querySelector(".pesan-kolom").textContent = teks;
    }

    function bersihkanError(el) {
        el.closest(".field").classList.remove("invalid");
    }

    daftarKolom.forEach(function (el) {
        const pesan = document.createElement("small");
        pesan.className = "pesan-kolom";
        pesan.setAttribute("role", "alert");
        el.closest(".field").appendChild(pesan);

        el.addEventListener("input", function () { bersihkanError(el); });
        el.addEventListener("focus", function () {
            if (!fokusDariKode) bersihkanError(el);
        });
    });

    function validasiForm() {
        let pertama = null;

        function salah(el, teks) {
            tampilkanError(el, teks);
            if (!pertama) pertama = el;
        }

        daftarKolom.forEach(bersihkanError);

        if (inputNama.value.trim() === "") {
            salah(inputNama, t("namaWajib"));
        }

        const email = inputEmail.value.trim();
        if (email === "") {
            salah(inputEmail, t("emailWajib"));
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            salah(inputEmail, t("emailFormat"));
        }

        const telp = inputTelp.value.replace(/[\s-]/g, "");
        if (telp === "") {
            salah(inputTelp, t("telpWajib"));
        } else if (!/^\+?[0-9]{8,15}$/.test(telp)) {
            salah(inputTelp, t("telpFormat"));
        }

        const baru = inputPasswordBaru.value;
        const konfirmasi = inputKonfirmasiSandi.value;

        if (SANDI_WAJIB || baru !== "" || konfirmasi !== "") {
            if (baru === "") {
                salah(inputPasswordBaru, t("sandiWajib"));
            } else if (baru.length < 8) {
                salah(inputPasswordBaru, t("sandiMin"));
            }

            if (konfirmasi === "") {
                salah(inputKonfirmasiSandi, t("konfirmWajib"));
            } else if (baru !== "" && baru !== konfirmasi) {
                salah(inputKonfirmasiSandi, t("konfirmCocok"));
            }
        }

        return pertama;
    }

    // ==========================================
    // GANTI FOTO: buka dialog pilih file + preview
    // ==========================================
    const btnGantiFoto = document.getElementById("btnGantiFoto");
    const avatarLg = document.querySelector(".avatar-lg");
    const kartuNamaUser = document.getElementById("kartuNamaUser");
    const roleKartu = document.querySelector(".profile-card .role");

    function tampilkanFoto(wadah, src) {
        if (!wadah) return;
        let img = wadah.querySelector("img");
        const svg = wadah.querySelector("svg");

        if (!src) {
            if (img) img.remove();
            if (svg) svg.style.display = "";
            return;
        }

        if (!img) {
            img = document.createElement("img");
            img.alt = "Foto Profil";
            img.style.cssText = "width:100%;height:100%;border-radius:50%;object-fit:cover;";
            wadah.appendChild(img);
        }
        img.src = src;
        if (svg) svg.style.display = "none";
    }

    function sinkronKartuProfil(namaBaru, jabatanBaru) {
        if (kartuNamaUser) kartuNamaUser.textContent = namaBaru;
        if (roleKartu) roleKartu.textContent = jabatanBaru;
    }

    function muatUserKeForm(user) {
        if (!user) return;
        const jabatanFix = normalisasiJabatan(user.peran, user.jabatan);
        const namaFix = user.nama_lengkap || user.username || "User";

        userAktif = Object.assign({}, user, { jabatan: jabatanFix });
        idUser = user.id_user ? String(user.id_user) : "";

        if (inputIdTarget) inputIdTarget.value = idUser;
        if (inputNama) inputNama.value = user.nama_lengkap || "";
        if (inputEmail) inputEmail.value = user.email || "";
        if (inputTelp) inputTelp.value = user.no_telepon || "";
        if (inputPasswordBaru) inputPasswordBaru.value = "";
        if (inputKonfirmasiSandi) inputKonfirmasiSandi.value = "";
        if (inputFoto) inputFoto.value = "";

        sinkronKartuProfil(namaFix, jabatanFix);
        if (selectJabatan && idUser) selectJabatan.value = idUser;

        tampilkanFoto(avatarLg, user.foto || "");
        daftarKolom.forEach(bersihkanError);

        setTimeout(function () {
            sinkronKartuProfil(namaFix, jabatanFix);
        }, 0);
    }

    function perbaruiLabelOpsiSelect(idTarget, namaBaru, jabatanBaru) {
        if (!selectJabatan) return;
        const opt = Array.from(selectJabatan.options).find(function (o) {
            return String(o.value) === String(idTarget);
        });
        if (opt) {
            const labelJab = jabatanBaru || opt.dataset.jabatan || opt.textContent.split(" - ")[0];
            opt.dataset.jabatan = labelJab;
            opt.dataset.nama = namaBaru;
            opt.textContent = labelJab + " - " + namaBaru;
        }
        const item = daftarUsers.find(function (u) {
            return String(u.id_user) === String(idTarget);
        });
        if (item) {
            item.nama_lengkap = namaBaru;
            if (jabatanBaru) item.jabatan = jabatanBaru;
        }
    }

    function ambilDataDariSelect(selectedVal) {
        const dariArray = daftarUsers.find(function (u) {
            return String(u.id_user) === String(selectedVal);
        });
        if (dariArray) return dariArray;

        if (!selectJabatan) return null;
        const opt = selectJabatan.options[selectJabatan.selectedIndex];
        if (!opt) return null;

        const peranOpt = opt.dataset.peran || "";
        const jabatanOpt = normalisasiJabatan(peranOpt, opt.dataset.jabatan || opt.textContent.split(" - ")[0]);
        const namaOpt = opt.dataset.nama || (opt.textContent.includes(" - ") ? opt.textContent.split(" - ").slice(1).join(" - ") : opt.textContent);

        return {
            id_user: opt.value,
            nama_lengkap: namaOpt,
            email: "",
            no_telepon: "",
            peran: peranOpt,
            jabatan: jabatanOpt,
            foto: ""
        };
    }

    muatUserKeForm(userAktif);

    if (selectJabatan) {
        selectJabatan.addEventListener("change", function () {
            const dipilih = ambilDataDariSelect(selectJabatan.value);
            if (dipilih) {
                muatUserKeForm(dipilih);
            }
        });
    }

    if (btnGantiFoto && inputFoto) {
        btnGantiFoto.addEventListener("click", function () {
            inputFoto.click();
        });

        inputFoto.addEventListener("change", function (e) {
            const file = e.target.files[0];
            if (!file) return;

            if (!["image/jpeg", "image/png"].includes(file.type)) {
                alert("Format foto harus JPG atau PNG!");
                inputFoto.value = "";
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                alert("Ukuran foto terlalu besar! Maksimal 2 MB.");
                inputFoto.value = "";
                return;
            }

            const reader = new FileReader();
            reader.onload = function (ev) {
                tampilkanFoto(avatarLg, ev.target.result);
            };
            reader.readAsDataURL(file);
        });
    }

    // ==========================================
    // 1. Simpan Perubahan ke PHP & MySQL
    // ==========================================
    form.addEventListener("submit", async function (event) {
        event.preventDefault();

        const kolomSalah = validasiForm();
        if (kolomSalah) {
            fokusDariKode = true;
            kolomSalah.focus();
            fokusDariKode = false;
            return;
        }

        const passwordBaru = inputPasswordBaru.value;
        const konfirmasiSandi = inputKonfirmasiSandi.value;

        if (inputFoto && inputFoto.files && inputFoto.files[0]) {
            const file = inputFoto.files[0];

            if (!["image/jpeg", "image/png"].includes(file.type)) {
                alert("Format foto harus JPG atau PNG!");
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                alert("Ukuran foto terlalu besar! Maksimal 2 MB.");
                return;
            }
        }

        const idKirim = (selectJabatan && selectJabatan.value)
            ? String(selectJabatan.value)
            : ((inputIdTarget && inputIdTarget.value) ? String(inputIdTarget.value) : idUser);

        const formData = new FormData();
        if (idKirim) formData.append("id_user", idKirim);
        formData.append("nama_lengkap", inputNama.value.trim());
        formData.append("email", inputEmail.value.trim());
        formData.append("no_telepon", inputTelp.value.replace(/[\s-]/g, ""));
        if (passwordBaru) formData.append("kata_sandi_baru", passwordBaru);
        if (konfirmasiSandi) formData.append("konfirmasi_password", konfirmasiSandi);
        if (inputFoto && inputFoto.files[0]) {
            formData.append("foto", inputFoto.files[0]);
        }

        const tombolSimpan = form.querySelector('button[type="submit"]');
        if (tombolSimpan) tombolSimpan.disabled = true;

        try {
            const response = await fetch(ENDPOINT_EDIT_USER, {
                method: "POST",
                body: formData
            });

            const hasil = await response.json();

            if (!response.ok || hasil.status !== "sukses") {
                if (hasil.field === "nama") tampilkanError(inputNama, hasil.pesan);
                else if (hasil.field === "email") tampilkanError(inputEmail, hasil.pesan);
                else if (hasil.field === "telp") tampilkanError(inputTelp, hasil.pesan);
                else if (hasil.field === "password") tampilkanError(inputPasswordBaru, hasil.pesan);
                else if (hasil.field === "konfirmasi") tampilkanError(inputKonfirmasiSandi, hasil.pesan);
                else alert(hasil.pesan || "Gagal menyimpan perubahan.");
                return;
            }

            const dataDb = hasil.data || {};
            const idTersimpan = dataDb.id_user ? String(dataDb.id_user) : idKirim;
            const namaTersimpan = dataDb.nama_lengkap ?? hasil.nama_lengkap ?? inputNama.value.trim();
            const emailTersimpan = dataDb.email ?? inputEmail.value.trim();
            const telpTersimpan = dataDb.no_telepon ?? inputTelp.value.replace(/[\s-]/g, "");
            const peranTersimpan = dataDb.peran || hasil.peran || userAktif.peran;
            const jabatanTersimpan = normalisasiJabatan(peranTersimpan, dataDb.jabatan ?? hasil.jabatan ?? (roleKartu ? roleKartu.textContent : "Administrator"));
            const fotoTersimpan = hasil.foto_url || (dataDb.foto ? "../../assets/uploads/profil/" + encodeURIComponent(dataDb.foto) : (userAktif.foto || ""));

            idUser = idTersimpan;
            if (inputIdTarget) inputIdTarget.value = idTersimpan;
            if (selectJabatan && idTersimpan) selectJabatan.value = idTersimpan;
            if (inputNama) inputNama.value = namaTersimpan;
            if (inputEmail) inputEmail.value = emailTersimpan;
            if (inputTelp) inputTelp.value = telpTersimpan;

            sinkronKartuProfil(namaTersimpan, jabatanTersimpan);
            if (fotoTersimpan) tampilkanFoto(avatarLg, fotoTersimpan);

            userAktif = Object.assign({}, userAktif, {
                id_user: Number(idTersimpan) || idTersimpan,
                nama_lengkap: namaTersimpan,
                email: emailTersimpan,
                no_telepon: telpTersimpan,
                peran: peranTersimpan,
                jabatan: jabatanTersimpan,
                foto: fotoTersimpan
            });

            const item = daftarUsers.find(function (u) {
                return String(u.id_user) === String(idTersimpan);
            });
            if (item) {
                item.nama_lengkap = namaTersimpan;
                item.email = emailTersimpan;
                item.no_telepon = telpTersimpan;
                if (peranTersimpan) item.peran = peranTersimpan;
                item.jabatan = jabatanTersimpan;
                item.foto = fotoTersimpan;
            }

            perbaruiLabelOpsiSelect(idTersimpan, namaTersimpan, jabatanTersimpan);

            alert(hasil.pesan || "Perubahan berhasil disimpan!");
            inputPasswordBaru.value = "";
            inputKonfirmasiSandi.value = "";
            if (inputFoto) inputFoto.value = "";
            daftarKolom.forEach(bersihkanError);

        } catch (error) {
            console.error("Error:", error);
            alert("Gagal terhubung ke server. Pastikan Apache dan MySQL aktif.");
        } finally {
            if (tombolSimpan) tombolSimpan.disabled = false;
        }
    });

    // ==========================================
    // 2. Tombol Batal (kotak konfirmasi kustom)
    // ==========================================
    function tampilkanKonfirmasiBatal(saatYa) {
        if (document.getElementById("btLatar")) return;

        const latar = document.createElement("div");
        latar.id = "btLatar";
        latar.className = "bt-latar";
        latar.innerHTML =
            '<div class="bt-kotak" role="alertdialog" aria-modal="true" ' +
                 'aria-labelledby="btJudul" aria-describedby="btTeks">' +
                '<div class="bt-ikon">' +
                    '<svg viewBox="0 0 24 24" aria-hidden="true">' +
                        '<circle cx="12" cy="12" r="10"/><path d="M12 7v6"/><path d="M12 16.5v.5"/>' +
                    '</svg>' +
                '</div>' +
                '<h3 id="btJudul">Batalkan perubahan?</h3>' +
                '<p id="btTeks">Perubahan yang belum disimpan akan hilang.</p>' +
                '<div class="bt-aksi">' +
                    '<button type="button" class="bt-kembali">Kembali</button>' +
                    '<button type="button" class="bt-ya">Ya, Batalkan</button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(latar);

        requestAnimationFrame(function () {
            latar.classList.add("tampil");
        });

        function tekanTombol(e) {
            if (e.key === "Escape") tutup();
        }

        function tutup() {
            document.removeEventListener("keydown", tekanTombol);
            latar.classList.remove("tampil");
            setTimeout(function () { latar.remove(); }, 200);
        }

        latar.querySelector(".bt-kembali").addEventListener("click", tutup);
        latar.querySelector(".bt-ya").addEventListener("click", function () {
            this.disabled = true;
            saatYa();
            tutup();
        });

        latar.addEventListener("click", function (e) {
            if (e.target === latar) tutup();
        });

        document.addEventListener("keydown", tekanTombol);
        latar.querySelector(".bt-kembali").focus();
    }

    if (btnBatal) {
        btnBatal.addEventListener("click", function (event) {
            event.preventDefault();
            tampilkanKonfirmasiBatal(function () {
                const terbaru = daftarUsers.find(function (u) {
                    return String(u.id_user) === String(idUser);
                }) || userAktif;
                muatUserKeForm(terbaru);
            });
        });
    }
});