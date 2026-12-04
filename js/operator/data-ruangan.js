(function () {
    // ===== Konstanta =====
    var KUNCI_PENYIMPANAN = 'dataRuangan';
    var BARIS_PER_HALAMAN = 10;
    var ENDPOINT_RUANGAN = '/sistem-listrik/http/controller/operator/proses_ruangan.php';

    var DATA_AWAL = [
        { id: 1,  nama: 'R. Kelas',        ac: 3, lampu: 12, smart_tv: 0, komputer: 0, laptop: 0, proyektor: 0, peralatan_lain: '' },
        { id: 2,  nama: 'R. Komputer',     ac: 5, lampu: 20, smart_tv: 0, komputer: 0, laptop: 0, proyektor: 0, peralatan_lain: '' },
        { id: 3,  nama: 'R. Dosen',        ac: 2, lampu: 8,  smart_tv: 0, komputer: 0, laptop: 0, proyektor: 0, peralatan_lain: '' },
        { id: 4,  nama: 'R. T.U',          ac: 3, lampu: 8,  smart_tv: 0, komputer: 0, laptop: 0, proyektor: 0, peralatan_lain: '' },
        { id: 5,  nama: 'R. JT1',          ac: 3, lampu: 2,  smart_tv: 0, komputer: 0, laptop: 0, proyektor: 0, peralatan_lain: '' },
        { id: 6,  nama: 'R. Rapat',        ac: 2, lampu: 6,  smart_tv: 0, komputer: 0, laptop: 0, proyektor: 0, peralatan_lain: '' },
        { id: 7,  nama: 'R. Lab',          ac: 4, lampu: 14, smart_tv: 0, komputer: 0, laptop: 0, proyektor: 0, peralatan_lain: '' },
        { id: 8,  nama: 'R. Seminar',      ac: 3, lampu: 10, smart_tv: 0, komputer: 0, laptop: 0, proyektor: 0, peralatan_lain: '' },
        { id: 9,  nama: 'R. Perpustakaan', ac: 4, lampu: 16, smart_tv: 0, komputer: 0, laptop: 0, proyektor: 0, peralatan_lain: '' },
        { id: 10, nama: 'R. Musholla',     ac: 1, lampu: 4,  smart_tv: 0, komputer: 0, laptop: 0, proyektor: 0, peralatan_lain: '' }
    ];

    var TERJEMAHAN_NAMA = {
        'rkelas':            'Classroom',
        'ruangkelas':        'Classroom',
        'rkomputer':         'Computer Room',
        'ruangkomputer':     'Computer Room',
        'rdosen':            'Lecturer Room',
        'ruangdosen':        'Lecturer Room',
        'rguru':             'Teacher Room',
        'ruangguru':         'Teacher Room',
        'rtu':               'Administration Office',
        'ruangtu':           'Administration Office',
        'rjt1':              'JT1 Room',
        'rrapat':            'Meeting Room',
        'ruangrapat':        'Meeting Room',
        'rlab':              'Lab Room',
        'ruanglab':          'Lab Room',
        'rseminar':          'Seminar Room',
        'ruangseminar':      'Seminar Room',
        'rperpustakaan':     'Library',
        'ruangperpustakaan': 'Library',
        'rperpus':           'Library',
        'ruangperpus':       'Library',
        'perpustakaan':      'Library',
        'perpus':            'Library',
        'rmusholla':         'Prayer Room',
        'ruangmusholla':     'Prayer Room',
        'rumum':             'General Room',
        'ruangumum':         'General Room',
        'ruang':             'Room'
    };

    var KATA_RUANGAN = {
        'kelas': 'Class',
        'komputer': 'Computer',
        'dosen': 'Lecturer',
        'guru': 'Teacher',
        'umum': 'General',
        'rapat': 'Meeting',
        'lab': 'Lab',
        'seminar': 'Seminar',
        'perpustakaan': 'Library',
        'perpus': 'Library',
        'musholla': 'Prayer',
        'kantor': 'Office',
        'gudang': 'Storage',
        'tu': 'Administration'
    };

    var KATA_TANPA_ROOM = { 'Library': true };

    var TEKS = {
        namaWajib:     ['Nama ruangan wajib diisi', 'Room name is required'],
        namaAda:       ['Nama ruangan sudah ada', 'Room name already exists'],
        acWajib:       ['Jumlah AC wajib diisi', 'Number of ACs is required'],
        acAngka:       ['Jumlah AC harus berupa angka bulat, minimal 0', 'Number of ACs must be a whole number, minimum 0'],
        lampuWajib:    ['Jumlah lampu wajib diisi', 'Number of lamps is required'],
        lampuAngka:    ['Jumlah lampu harus berupa angka bulat, minimal 0', 'Number of lamps must be a whole number, minimum 0'],
        jumlahAngka:   ['Harus berupa angka bulat, minimal 0', 'Must be a whole number, minimum 0'],
        kosong:        ['Data tidak ditemukan', 'No data found'],
        hapusJudul:    ['Hapus ruangan?', 'Delete room?'],
        hapusBatal:    ['Batal', 'Cancel'],
        hapusYa:       ['Ya, Hapus', 'Yes, Delete'],
        toastTambah:   ['Data ruangan berhasil ditambahkan.', 'Room data added successfully.'],
        toastUbah:     ['Data ruangan berhasil diperbarui.', 'Room data updated successfully.'],
        toastHapus:    ['Data ruangan berhasil dihapus.', 'Room data deleted successfully.'],
        gagalServer:   ['Gagal menyimpan ke database. Periksa koneksi atau respons server.', 'Failed to save to database.'],
        tombolHapus:   ['Hapus', 'Delete']
    };

    var IKON_EDIT = '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4L19 9a2.1 2.1 0 0 0-3-3L5 17v3Z"/><path d="M14 7l3 3"/></svg>';
    var IKON_HAPUS = '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M5 6l1 14a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-14"/><path d="M10 11v6M14 11v6"/></svg>';

    // ===== Elemen =====
    var badanTabel = document.querySelector('#tabelRuangan tbody');
    var inputCari = document.getElementById('cari');
    var tombolBack = document.getElementById('btnBack');
    var tombolNext = document.getElementById('btnNext');
    var infoHalaman = document.getElementById('pageInfo');
    var toast = document.getElementById('toast');

    var sidebar = document.getElementById('sidebar');
    var tombolMenu = document.getElementById('menuBtn');

    var tombolProfil = document.getElementById('profileBtn');
    var menuProfil = document.getElementById('profileMenu');

    var tombolTambah = document.getElementById('btnTambah');
    var modalTambah = document.getElementById('modalTambah');
    var formTambah = document.getElementById('formTambah');
    var addNama = document.getElementById('addNama');
    var addAC = document.getElementById('addAc');
    var addLampu = document.getElementById('addLampu');
    var addTv = document.getElementById('addTv');
    var addKomputer = document.getElementById('addKomputer');
    var addLaptop = document.getElementById('addLaptop');
    var addProyektor = document.getElementById('addProyektor');
    var addPeralatanLain = document.getElementById('addPeralatanLain');
    var pesanTambahError = document.getElementById('modalTambahError');
    var tombolBatalTambah = document.getElementById('btnBatalTambah');

    var modal = document.getElementById('modalEdit');
    var formEdit = document.getElementById('formEdit');
    var inputNama = document.getElementById('inNama');
    var inputAC = document.getElementById('inAc');
    var inputLampu = document.getElementById('inLampu');
    var inputTv = document.getElementById('inTv');
    var inputKomputer = document.getElementById('inKomputer');
    var inputLaptop = document.getElementById('inLaptop');
    var inputProyektor = document.getElementById('inProyektor');
    var inputPeralatanLain = document.getElementById('inPeralatanLain');
    var pesanError = document.getElementById('modalError');
    var tombolBatal = document.getElementById('btnBatal');

    function angkaAtau0(nilai) {
        var n = parseInt(nilai, 10);
        return Number.isFinite(n) && n >= 0 ? n : 0;
    }

    // ===== Normalisasi item ruangan agar tidak undefined =====
    function normalisasiItem(item, index) {
        var r = item && typeof item === 'object' ? item : {};
        var fallback = DATA_AWAL[index] || { id: index + 1, nama: 'Ruangan ' + (index + 1), ac: 0, lampu: 0 };

        var idBersih = Number(r.id !== undefined ? r.id : (r.id_ruangan !== undefined ? r.id_ruangan : fallback.id));
        if (!Number.isFinite(idBersih) || idBersih <= 0) idBersih = fallback.id;

        var rawNama = r.nama !== undefined ? r.nama : (r.nama_ruangan !== undefined ? r.nama_ruangan : fallback.nama);
        var namaBersih = String(rawNama !== undefined && rawNama !== null ? rawNama : fallback.nama).trim();
        if (!namaBersih) namaBersih = fallback.nama;

        var rawAc = r.ac !== undefined ? r.ac : (r.jumlah_ac !== undefined ? r.jumlah_ac : fallback.ac);
        var acBersih = parseInt(rawAc, 10);
        if (!Number.isFinite(acBersih) || acBersih < 0) acBersih = fallback.ac;

        var rawLampu = r.lampu !== undefined ? r.lampu : (r.jumlah_lampu !== undefined ? r.jumlah_lampu : fallback.lampu);
        var lampuBersih = parseInt(rawLampu, 10);
        if (!Number.isFinite(lampuBersih) || lampuBersih < 0) lampuBersih = fallback.lampu;

        var rawLain = r.peralatan_lain !== undefined ? r.peralatan_lain : '';

        return {
            id: idBersih,
            nama: namaBersih,
            ac: acBersih,
            lampu: lampuBersih,
            smart_tv: angkaAtau0(r.smart_tv !== undefined ? r.smart_tv : r.jumlah_smart_tv),
            komputer: angkaAtau0(r.komputer !== undefined ? r.komputer : r.jumlah_komputer),
            laptop: angkaAtau0(r.laptop !== undefined ? r.laptop : r.jumlah_laptop),
            proyektor: angkaAtau0(r.proyektor !== undefined ? r.proyektor : r.jumlah_proyektor),
            peralatan_lain: String(rawLain || '').trim()
        };
    }

    function normalisasiDaftar(daftar) {
        if (!Array.isArray(daftar)) return [];
        return daftar.map(function (item, idx) {
            return normalisasiItem(item, idx);
        });
    }

    // ===== State =====
    var daftarRuangan = muatData();
    var halamanSekarang = 1;
    var idSedangDiedit = null;
    var namaAwalTampil = '';
    var timerToast = null;

    // ===== Pesan error per kolom =====
    var pesanKolom = new Map();

    [
        inputNama, inputAC, inputLampu, inputTv, inputKomputer, inputLaptop, inputProyektor,
        addNama, addAC, addLampu, addTv, addKomputer, addLaptop, addProyektor
    ].forEach(function (input) {
        if (!input) return;
        var el = document.createElement('small');
        el.className = 'pesan-kolom';
        el.setAttribute('role', 'alert');
        input.insertAdjacentElement('afterend', el);
        pesanKolom.set(input, el);
    });

    function setErrorKolom(input, pesan) {
        if (!input) return;
        var el = pesanKolom.get(input);
        if (!el) return;
        el.textContent = pesan;
        el.classList.toggle('tampil', pesan !== '');
        input.classList.toggle('invalid', pesan !== '');
    }

    function bersihkanSemuaError() {
        [
            inputNama, inputAC, inputLampu, inputTv, inputKomputer, inputLaptop, inputProyektor,
            addNama, addAC, addLampu, addTv, addKomputer, addLaptop, addProyektor
        ].forEach(function (input) {
            setErrorKolom(input, '');
        });
        if (pesanError) {
            pesanError.textContent = '';
            pesanError.hidden = true;
        }
        if (pesanTambahError) {
            pesanTambahError.textContent = '';
            pesanTambahError.hidden = true;
        }
    }

    // ===== Penyimpanan =====
    function muatData() {
        if (Array.isArray(window.DATA_RUANGAN_DB)) {
            var dariDb = normalisasiDaftar(window.DATA_RUANGAN_DB);
            try {
                localStorage.setItem(KUNCI_PENYIMPANAN, JSON.stringify(dariDb));
            } catch (e) {}
            return dariDb;
        }

        try {
            var tersimpan = JSON.parse(localStorage.getItem(KUNCI_PENYIMPANAN));
            if (Array.isArray(tersimpan) && tersimpan.length > 0) {
                var valid = tersimpan.every(function (item) {
                    return item && typeof item.nama === 'string' && item.nama.trim() !== '' &&
                           item.lampu !== undefined && item.lampu !== null;
                });
                if (valid) return normalisasiDaftar(tersimpan);
            }
        } catch (error) {}

        var awal = normalisasiDaftar(DATA_AWAL);
        try {
            localStorage.setItem(KUNCI_PENYIMPANAN, JSON.stringify(awal));
        } catch (e) {}
        return awal;
    }

    function simpanData() {
        try {
            localStorage.setItem(KUNCI_PENYIMPANAN, JSON.stringify(daftarRuangan));
        } catch (error) {}
    }

    async function kirimKeServer(payload) {
        var formData = new FormData();
        Object.keys(payload).forEach(function (k) {
            formData.append(k, String(payload[k]));
        });

        try {
            var res = await fetch(ENDPOINT_RUANGAN, {
                method: 'POST',
                body: formData
            });
            var teks = await res.text();
            var json = null;
            try {
                json = JSON.parse(teks);
            } catch (parseErr) {
                return { ok: false, data: { pesan: 'Respons server tidak valid: ' + teks.slice(0, 120) } };
            }
            if (!res.ok || !json || json.status !== 'sukses') {
                return { ok: false, data: json };
            }
            return { ok: true, data: json };
        } catch (e) {
            return { ok: false, data: { pesan: t('gagalServer') } };
        }
    }

    // ===== Notifikasi =====
    function tampilkanToast(pesan) {
        if (typeof tampilkanPesanSimpan === 'function') {
            tampilkanPesanSimpan(pesan);
            return;
        }
        if (!toast) return;

        toast.textContent = pesan;
        toast.style.display = 'block';

        clearTimeout(timerToast);
        timerToast = setTimeout(function () {
            toast.style.display = 'none';
        }, 2400);
    }

    // ===== Util =====
    function escapeHtml(teks) {
        return String(teks)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function normalisasiTeks(teks) {
        return String(teks).toLowerCase().replace(/[\s.]/g, '');
    }

    // ===== Bahasa =====
    function bahasaDariPengaturan() {
        var cocok = location.pathname.match(/\/pages\/(admin|operator|pimpinan)\//);
        if (!cocok) return null;

        var kunci = 'pengaturan' + cocok[1].charAt(0).toUpperCase() + cocok[1].slice(1);

        try {
            var data = JSON.parse(localStorage.getItem(kunci)) || {};
            for (var k in data) {
                if (typeof data[k] === 'string' &&
                    /^(en|en-[a-z]+|english|inggris|bahasa inggris)$/i.test(data[k].trim())) {
                    return 'en';
                }
            }
        } catch (error) {}
        return null;
    }

    function bahasaAktif() {
        if (bahasaDariPengaturan() === 'en') return 'en';

        var bagian = document.querySelectorAll('th, #sidebar');
        var teks = '';
        for (var i = 0; i < bagian.length; i++) {
            teks += ' ' + bagian[i].textContent;
        }
        if (/Room Name|Room Data|Lamp Count|AC Count/i.test(teks)) return 'en';
        if (/Nama Ruangan|Data Ruangan|Jml Lampu|Jml AC|Jumlah Lampu/i.test(teks)) return 'id';

        var htmlLang = (document.documentElement.lang || '').toLowerCase();
        return htmlLang.indexOf('en') === 0 ? 'en' : 'id';
    }

    function t(kunci) {
        return TEKS[kunci][bahasaAktif() === 'en' ? 1 : 0];
    }

    function teksKonfirmasiHapus(nama) {
        return bahasaAktif() === 'en'
            ? 'The room "' + nama + '" will be removed from the list. This action cannot be undone.'
            : 'Ruangan "' + nama + '" akan dihapus dari daftar. Tindakan ini tidak dapat dibatalkan.';
    }

    function namaTampil(ruangan) {
        var namaAsli = String(ruangan.nama || '');
        if (bahasaAktif() !== 'en') return namaAsli;

        var kunci = normalisasiTeks(namaAsli);
        if (TERJEMAHAN_NAMA[kunci]) return TERJEMAHAN_NAMA[kunci];

        if (kunci.indexOf('perpus') !== -1) return 'Library';

        var cocok = namaAsli.trim().match(/^(?:r\.|r\s|ruang\s?)\s*(.+)$/i);
        var inti = normalisasiTeks(cocok ? cocok[1] : namaAsli);
        var kata = KATA_RUANGAN[inti];

        if (kata) return KATA_TANPA_ROOM[kata] ? kata : kata + ' Room';

        return namaAsli;
    }

    // ===== Hamburger =====
    if (tombolMenu && sidebar) {
        tombolMenu.addEventListener('click', function () {
            var menciut = sidebar.classList.toggle('collapsed');
            tombolMenu.setAttribute('aria-expanded', String(!menciut));
        });
    }

    // ===== Dropdown profil =====
    function bukaMenuProfil() {
        if (!menuProfil || !tombolProfil) return;
        menuProfil.hidden = false;
        tombolProfil.setAttribute('aria-expanded', 'true');
    }

    function tutupMenuProfil() {
        if (!menuProfil || !tombolProfil) return;
        menuProfil.hidden = true;
        tombolProfil.setAttribute('aria-expanded', 'false');
    }

    if (tombolProfil && menuProfil) {
        tombolProfil.addEventListener('click', function (e) {
            e.stopPropagation();
            if (menuProfil.hidden) {
                bukaMenuProfil();
            } else {
                tutupMenuProfil();
            }
        });

        menuProfil.addEventListener('click', function (e) {
            e.stopPropagation();
        });

        document.addEventListener('click', tutupMenuProfil);
    }

    // ===== Filter =====
    function ambilHasilFilter() {
        var kata = normalisasiTeks(inputCari ? inputCari.value : '');

        return daftarRuangan.filter(function (r) {
            return normalisasiTeks(r.nama).indexOf(kata) !== -1 ||
                   normalisasiTeks(namaTampil(r)).indexOf(kata) !== -1 ||
                   String(r.ac).indexOf(kata) !== -1 ||
                   String(r.lampu).indexOf(kata) !== -1 ||
                   String(r.smart_tv).indexOf(kata) !== -1 ||
                   String(r.komputer).indexOf(kata) !== -1 ||
                   String(r.laptop).indexOf(kata) !== -1 ||
                   String(r.proyektor).indexOf(kata) !== -1 ||
                   normalisasiTeks(r.peralatan_lain).indexOf(kata) !== -1;
        });
    }

    // ===== Tampilan tabel =====
    function buatBaris(ruangan, nomor) {
        var lainTampil = ruangan.peralatan_lain ? escapeHtml(ruangan.peralatan_lain) : '-';
        return '' +
            '<tr>' +
                '<td>' + nomor + '</td>' +
                '<td>' + escapeHtml(namaTampil(ruangan)) + '</td>' +
                '<td>' + ruangan.ac + '</td>' +
                '<td>' + ruangan.lampu + '</td>' +
                '<td>' + ruangan.smart_tv + '</td>' +
                '<td>' + ruangan.komputer + '</td>' +
                '<td>' + ruangan.laptop + '</td>' +
                '<td>' + ruangan.proyektor + '</td>' +
                '<td>' + lainTampil + '</td>' +
                '<td>' +
                    '<span class="actions">' +
                        '<button class="edit" type="button" data-id="' + ruangan.id + '" title="Edit" aria-label="Edit">' + IKON_EDIT + '</button>' +
                        '<button class="del" type="button" data-id="' + ruangan.id + '" title="' + t('tombolHapus') + '" aria-label="' + t('tombolHapus') + '">' + IKON_HAPUS + '</button>' +
                    '</span>' +
                '</td>' +
            '</tr>';
    }

    function tampilkanTabel() {
        var hasil = ambilHasilFilter();
        var totalHalaman = Math.max(1, Math.ceil(hasil.length / BARIS_PER_HALAMAN));

        if (halamanSekarang > totalHalaman) halamanSekarang = totalHalaman;

        var awal = (halamanSekarang - 1) * BARIS_PER_HALAMAN;
        var tampil = hasil.slice(awal, awal + BARIS_PER_HALAMAN);

        if (tampil.length === 0) {
            badanTabel.innerHTML =
                '<tr class="baris-kosong"><td colspan="10">' + t('kosong') + '</td></tr>';
        } else {
            badanTabel.innerHTML = tampil.map(function (r) {
                return buatBaris(r, daftarRuangan.indexOf(r) + 1);
            }).join('');
        }

        if (infoHalaman) infoHalaman.textContent = halamanSekarang + ' / ' + totalHalaman;
        if (tombolBack) tombolBack.disabled = halamanSekarang <= 1;
        if (tombolNext) tombolNext.disabled = halamanSekarang >= totalHalaman;
    }

    // ===== Validasi =====
    function namaSudahAda(nama) {
        var namaBersih = normalisasiTeks(nama);

        return daftarRuangan.some(function (r) {
            return r.id !== idSedangDiedit && (
                normalisasiTeks(r.nama) === namaBersih ||
                normalisasiTeks(namaTampil(r)) === namaBersih
            );
        });
    }

    function jumlahValid(input) {
        return input && /^[0-9]+$/.test(input.value.trim());
    }

    function validasiFormFields(fields, errBox) {
        var valid = true;
        var pertama = null;

        function salah(input, pesan) {
            setErrorKolom(input, pesan);
            valid = false;
            if (!pertama) pertama = input;
        }

        var nama = fields.nama.value.trim();

        if (nama === '') {
            salah(fields.nama, t('namaWajib'));
        } else if (namaSudahAda(nama)) {
            salah(fields.nama, t('namaAda'));
        } else {
            setErrorKolom(fields.nama, '');
        }

        if (fields.ac.value.trim() === '') {
            salah(fields.ac, t('acWajib'));
        } else if (!jumlahValid(fields.ac)) {
            salah(fields.ac, t('acAngka'));
        } else {
            setErrorKolom(fields.ac, '');
        }

        if (fields.lampu.value.trim() === '') {
            salah(fields.lampu, t('lampuWajib'));
        } else if (!jumlahValid(fields.lampu)) {
            salah(fields.lampu, t('lampuAngka'));
        } else {
            setErrorKolom(fields.lampu, '');
        }

        [fields.tv, fields.komputer, fields.laptop, fields.proyektor].forEach(function (inp) {
            if (!inp) return;
            if (inp.value.trim() === '' || !jumlahValid(inp)) {
                salah(inp, t('jumlahAngka'));
            } else {
                setErrorKolom(inp, '');
            }
        });

        if (errBox) errBox.hidden = true;
        if (pertama) pertama.focus();
        return valid;
    }

    function validasiForm() {
        return validasiFormFields({
            nama: inputNama,
            ac: inputAC,
            lampu: inputLampu,
            tv: inputTv,
            komputer: inputKomputer,
            laptop: inputLaptop,
            proyektor: inputProyektor
        }, pesanError);
    }

    function validasiFormTambah() {
        return validasiFormFields({
            nama: addNama,
            ac: addAC,
            lampu: addLampu,
            tv: addTv,
            komputer: addKomputer,
            laptop: addLaptop,
            proyektor: addProyektor
        }, pesanTambahError);
    }

    // ===== Modal tambah =====
    function bukaModalTambah() {
        if (!modalTambah) return;
        idSedangDiedit = null;
        bersihkanSemuaError();
        if (formTambah) formTambah.reset();
        if (addAC) addAC.value = 0;
        if (addLampu) addLampu.value = 0;
        if (addTv) addTv.value = 0;
        if (addKomputer) addKomputer.value = 0;
        if (addLaptop) addLaptop.value = 0;
        if (addProyektor) addProyektor.value = 0;
        if (addPeralatanLain) addPeralatanLain.value = '';
        modalTambah.hidden = false;
        if (addNama) addNama.focus();
    }

    function tutupModalTambah() {
        if (!modalTambah) return;
        modalTambah.hidden = true;
        if (formTambah) formTambah.reset();
        bersihkanSemuaError();
    }

    async function prosesTambah(event) {
        event.preventDefault();
        if (!validasiFormTambah()) return;

        var payload = {
            aksi: 'tambah',
            nama: addNama.value.trim(),
            ac: Number(addAC.value),
            lampu: Number(addLampu.value),
            smart_tv: addTv ? Number(addTv.value) : 0,
            komputer: addKomputer ? Number(addKomputer.value) : 0,
            laptop: addLaptop ? Number(addLaptop.value) : 0,
            proyektor: addProyektor ? Number(addProyektor.value) : 0,
            peralatan_lain: addPeralatanLain ? addPeralatanLain.value.trim() : ''
        };

        var hasilServer = await kirimKeServer(payload);
        if (!hasilServer.ok) {
            if (pesanTambahError) {
                pesanTambahError.textContent = (hasilServer.data && hasilServer.data.pesan) || t('gagalServer');
                pesanTambahError.hidden = false;
            }
            return;
        }

        var idBaru = (hasilServer.data && hasilServer.data.id)
            ? Number(hasilServer.data.id)
            : (daftarRuangan.reduce(function (max, r) { return Math.max(max, r.id); }, 0) + 1);

        var itemBaru = normalisasiItem({
            id: idBaru,
            nama: payload.nama,
            ac: payload.ac,
            lampu: payload.lampu,
            smart_tv: payload.smart_tv,
            komputer: payload.komputer,
            laptop: payload.laptop,
            proyektor: payload.proyektor,
            peralatan_lain: payload.peralatan_lain
        }, daftarRuangan.length);

        daftarRuangan.push(itemBaru);
        simpanData();
        tutupModalTambah();
        tampilkanTabel();
        tampilkanToast((hasilServer.data && hasilServer.data.pesan) || t('toastTambah'));
    }

    // ===== Modal edit =====
    function bukaModalEdit(ruangan) {
        idSedangDiedit = ruangan.id;
        bersihkanSemuaError();

        namaAwalTampil = namaTampil(ruangan);
        inputNama.value = namaAwalTampil;
        inputAC.value = ruangan.ac;
        inputLampu.value = ruangan.lampu;
        if (inputTv) inputTv.value = ruangan.smart_tv;
        if (inputKomputer) inputKomputer.value = ruangan.komputer;
        if (inputLaptop) inputLaptop.value = ruangan.laptop;
        if (inputProyektor) inputProyektor.value = ruangan.proyektor;
        if (inputPeralatanLain) inputPeralatanLain.value = ruangan.peralatan_lain || '';

        modal.hidden = false;
        inputNama.focus();
    }

    function tutupModal() {
        modal.hidden = true;
        idSedangDiedit = null;
        namaAwalTampil = '';
        formEdit.reset();
        bersihkanSemuaError();
    }

    async function prosesSimpan(event) {
        event.preventDefault();

        if (idSedangDiedit === null || !validasiForm()) return;

        var namaBaru = inputNama.value.trim();

        if (namaBaru === namaAwalTampil) {
            var asli = daftarRuangan.find(function (r) {
                return r.id === idSedangDiedit;
            });
            if (asli) namaBaru = asli.nama;
        }

        var acBaru = Number(inputAC.value);
        var lampuBaru = Number(inputLampu.value);
        var tvBaru = inputTv ? Number(inputTv.value) : 0;
        var komputerBaru = inputKomputer ? Number(inputKomputer.value) : 0;
        var laptopBaru = inputLaptop ? Number(inputLaptop.value) : 0;
        var proyektorBaru = inputProyektor ? Number(inputProyektor.value) : 0;
        var lainBaru = inputPeralatanLain ? inputPeralatanLain.value.trim() : '';
        var idEdit = idSedangDiedit;

        var hasilServer = await kirimKeServer({
            aksi: 'edit',
            id: idEdit,
            nama: namaBaru,
            ac: acBaru,
            lampu: lampuBaru,
            smart_tv: tvBaru,
            komputer: komputerBaru,
            laptop: laptopBaru,
            proyektor: proyektorBaru,
            peralatan_lain: lainBaru
        });

        if (!hasilServer.ok) {
            if (pesanError) {
                pesanError.textContent = (hasilServer.data && hasilServer.data.pesan) || t('gagalServer');
                pesanError.hidden = false;
            }
            return;
        }

        daftarRuangan = daftarRuangan.map(function (r) {
            if (r.id !== idEdit) return r;
            return {
                id: r.id,
                nama: namaBaru,
                ac: acBaru,
                lampu: lampuBaru,
                smart_tv: tvBaru,
                komputer: komputerBaru,
                laptop: laptopBaru,
                proyektor: proyektorBaru,
                peralatan_lain: lainBaru
            };
        });

        simpanData();
        tutupModal();
        tampilkanTabel();
        tampilkanToast((hasilServer.data && hasilServer.data.pesan) || t('toastUbah'));
    }

    // ===== Hapus (pop-up konfirmasi) =====
    var popupHapus = document.createElement('div');
    popupHapus.className = 'hapus-back';
    popupHapus.innerHTML =
        '<div class="hapus-kotak" role="alertdialog" aria-modal="true" ' +
             'aria-labelledby="hapusJudul" aria-describedby="hapusTeks">' +
            '<div class="hapus-ikon">' +
                '<svg viewBox="0 0 24 24" aria-hidden="true">' +
                    '<path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/>' +
                    '<path d="M5 6l1 14a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-14"/><path d="M10 11v6M14 11v6"/>' +
                '</svg>' +
            '</div>' +
            '<h3 class="hapus-judul" id="hapusJudul">Hapus ruangan?</h3>' +
            '<p class="hapus-teks" id="hapusTeks"></p>' +
            '<div class="hapus-aksi">' +
                '<button type="button" class="hapus-batal">Batal</button>' +
                '<button type="button" class="hapus-ya">Ya, Hapus</button>' +
            '</div>' +
        '</div>';
    document.body.appendChild(popupHapus);

    var judulHapus = popupHapus.querySelector('.hapus-judul');
    var teksHapus = popupHapus.querySelector('.hapus-teks');
    var tombolBatalHapus = popupHapus.querySelector('.hapus-batal');
    var tombolYaHapus = popupHapus.querySelector('.hapus-ya');
    var ruanganAkanDihapus = null;

    function tutupPopupHapus() {
        popupHapus.classList.remove('tampil');
        ruanganAkanDihapus = null;
    }

    function hapusRuangan(ruangan) {
        ruanganAkanDihapus = ruangan;

        judulHapus.textContent = t('hapusJudul');
        tombolBatalHapus.textContent = t('hapusBatal');
        tombolYaHapus.textContent = t('hapusYa');
        teksHapus.textContent = teksKonfirmasiHapus(namaTampil(ruangan));

        popupHapus.classList.add('tampil');
        tombolBatalHapus.focus();
    }

    tombolBatalHapus.addEventListener('click', tutupPopupHapus);

    tombolYaHapus.addEventListener('click', async function () {
        var ruangan = ruanganAkanDihapus;
        tutupPopupHapus();
        if (!ruangan) return;

        var hasilServer = await kirimKeServer({
            aksi: 'hapus',
            id: ruangan.id
        });

        if (!hasilServer.ok) {
            tampilkanToast((hasilServer.data && hasilServer.data.pesan) || t('gagalServer'));
            return;
        }

        daftarRuangan = daftarRuangan.filter(function (r) {
            return r.id !== ruangan.id;
        });

        simpanData();
        tampilkanTabel();
        tampilkanToast((hasilServer.data && hasilServer.data.pesan) || t('toastHapus'));
    });

    popupHapus.addEventListener('click', function (e) {
        if (e.target === popupHapus) tutupPopupHapus();
    });

    // ===== Klik tombol di tabel =====
    function prosesKlikTabel(event) {
        var tombol = event.target.closest('button[data-id]');
        if (!tombol) return;

        var id = Number(tombol.dataset.id);
        var ruangan = daftarRuangan.find(function (r) { return r.id === id; });
        if (!ruangan) return;

        if (tombol.classList.contains('edit')) {
            bukaModalEdit(ruangan);
        } else if (tombol.classList.contains('del')) {
            hapusRuangan(ruangan);
        }
    }

    // ===== Pasang event =====
    badanTabel.addEventListener('click', prosesKlikTabel);
    if (tombolTambah) tombolTambah.addEventListener('click', bukaModalTambah);
    if (formTambah) formTambah.addEventListener('submit', prosesTambah);
    if (tombolBatalTambah) tombolBatalTambah.addEventListener('click', tutupModalTambah);
    if (formEdit) formEdit.addEventListener('submit', prosesSimpan);
    if (tombolBatal) tombolBatal.addEventListener('click', tutupModal);

    if (inputCari) {
        inputCari.addEventListener('input', function () {
            halamanSekarang = 1;
            tampilkanTabel();
        });
    }

    if (tombolBack) {
        tombolBack.addEventListener('click', function () {
            if (halamanSekarang > 1) {
                halamanSekarang--;
                tampilkanTabel();
            }
        });
    }

    if (tombolNext) {
        tombolNext.addEventListener('click', function () {
            halamanSekarang++;
            tampilkanTabel();
        });
    }

    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) tutupModal();
        });
    }

    if (modalTambah) {
        modalTambah.addEventListener('click', function (e) {
            if (e.target === modalTambah) tutupModalTambah();
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (popupHapus.classList.contains('tampil')) tutupPopupHapus();
        if (modal && !modal.hidden) tutupModal();
        if (modalTambah && !modalTambah.hidden) tutupModalTambah();
        tutupMenuProfil();
    });

    [
        inputNama, inputAC, inputLampu, inputTv, inputKomputer, inputLaptop, inputProyektor,
        addNama, addAC, addLampu, addTv, addKomputer, addLaptop, addProyektor
    ].forEach(function (input) {
        if (!input) return;
        input.addEventListener('input', function () {
            setErrorKolom(input, '');
        });
    });

    // ===== Ikuti perubahan bahasa =====
    var bahasaTerakhir = bahasaAktif();

    function cekPerubahanBahasa() {
        var sekarang = bahasaAktif();
        if (sekarang !== bahasaTerakhir) {
            bahasaTerakhir = sekarang;
            tampilkanTabel();
        }
    }

    setInterval(cekPerubahanBahasa, 300);
    window.addEventListener('storage', cekPerubahanBahasa);
    window.addEventListener('bahasa-berubah', cekPerubahanBahasa);
    document.addEventListener('DOMContentLoaded', cekPerubahanBahasa);

    // ===== Jalankan =====
    tampilkanTabel();
})();