(function () {
    // ===== Konstanta =====
    const BARIS_PER_HALAMAN = 10;
    const BATAS_HEMAT = 500;    // di bawah ini = Hemat
    const BATAS_BOROS = 1000;   // 1.000 ke atas = Boros
    const TAHUN_FILTER = 2026;
    const URUTAN_BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const ENDPOINT_TAGIHAN = '/sistem-listrik/http/controller/admin/proses_tagihan.php';
    const ENDPOINT_PROFIL = '/sistem-listrik/http/controller/admin/proses_profil.php';

    const SVG_AVATAR_DEFAULT =
        '<svg class="i" viewBox="0 0 24 24">' +
        '<circle cx="12" cy="8" r="4"/>' +
        '<path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>' +
        '</svg>';

    // ===== Terjemahan nama ruangan =====
    const TERJEMAHAN_RUANG = {
        'kelas':        'Classroom',
        'komputer':     'Computer Room',
        'dosen':        'Lecturer Room',
        'guru':         'Teacher Room',
        'tu':           'Administration Office',
        'rapat':        'Meeting Room',
        'lab':          'Lab Room',
        'seminar':      'Seminar Room',
        'perpustakaan': 'Library',
        'perpus':       'Library',
        'musholla':     'Prayer Room',
        'umum':         'General Room',
        'kantor':       'Office',
        'gudang':       'Storage Room',
        'jt1':          'JT1 Room'
    };

    const TERJEMAHAN_LAB = {
        'komputer':   'Computer',
        'bahasa':     'Language',
        'fisika':     'Physics',
        'kimia':      'Chemistry',
        'biologi':    'Biology',
        'jaringan':   'Network',
        'multimedia': 'Multimedia'
    };

    const TEKS_LOKAL = {
        kosongTabel:  ['Tidak ada data yang cocok.', 'No matching data.'],
        kosongFilter: ['Tidak ada data yang cocok dengan filter.', 'No data matches the filter.']
    };

    const dataTagihan = Array.isArray(window.DATA_TAGIHAN_ADMIN)
        ? window.DATA_TAGIHAN_ADMIN.map(function (item) {
            return {
                bulan: String(item.bulan || ''),
                ruangan: String(item.ruangan || ''),
                kwh: Number(item.kwh) || 0,
                status: String(item.status || '')
            };
        })
        : [];

    // ===== Elemen =====
    const badanTabel = document.getElementById('billRows');
    const formFilter = document.getElementById('filterForm');
    const filterRuangan = document.getElementById('roomFilter');
    const filterBulan = document.getElementById('monthFilter');
    const filterPemakaian = document.getElementById('usageFilter');
    const tombolBack = document.getElementById('backBtn');
    const tombolNext = document.getElementById('nextBtn');
    const infoHalaman = document.getElementById('pageCount');
    const toast = document.getElementById('toast');

    // ===== State =====
    let hasilFilter = dataTagihan.slice();
    let halamanSekarang = 1;
    let timerToast = null;

    // ===== Sinkronisasi Profil (Khusus Header Atas) =====
    function terapkanProfilKeHeader(profil) {
        if (!profil || typeof profil !== 'object') return;

        const topbar = document.querySelector('header.topbar') || document;
        const profileBtn = topbar.querySelector('#profileBtn');

        const namaEl = topbar.querySelector('#namaPengguna') ||
            (profileBtn ? profileBtn.querySelector('.profile-name, .user-name, span') : null);

        const namaBaru = profil.username_baru || profil.nama || profil.nama_lengkap || profil.username;
        if (namaEl && namaBaru && namaEl.textContent !== namaBaru) {
            namaEl.textContent = namaBaru;
        }

        const avatarEl = topbar.querySelector('#topAvatar') ||
            (profileBtn ? profileBtn.querySelector('.avatar') : null);

        if (avatarEl) {
            if (profil.foto_url) {
                let img = avatarEl.querySelector('img');
                if (!img) {
                    img = document.createElement('img');
                    img.alt = 'Foto profil';
                    avatarEl.innerHTML = '';
                    avatarEl.appendChild(img);
                }
                if (img.src !== profil.foto_url) {
                    img.src = profil.foto_url;
                }
            } else if (profil.hapus_foto) {
                avatarEl.innerHTML = SVG_AVATAR_DEFAULT;
            }
        }
    }

    function sinkronkanProfilHeader() {
        try {
            const rawPengguna = sessionStorage.getItem('pengguna');
            const pengguna = rawPengguna ? JSON.parse(rawPengguna) : null;
            if (pengguna) {
                terapkanProfilKeHeader(pengguna);
            }

            const usernameKey = pengguna && pengguna.username ? pengguna.username : 'admin';
            const fotoTersimpan =
                (pengguna && pengguna.foto_url) ||
                localStorage.getItem('fotoProfil_' + usernameKey) ||
                localStorage.getItem('fotoProfil_admin') ||
                localStorage.getItem('foto_profil');

            if (fotoTersimpan) {
                terapkanProfilKeHeader({ foto_url: fotoTersimpan });
            }
        } catch (error) {
            // abaikan jika storage tidak tersedia
        }
    }

    async function ambilProfilTerbaruDariServer() {
        try {
            const res = await fetch(ENDPOINT_PROFIL, {
                method: 'GET',
                cache: 'no-store'
            });
            if (!res.ok) return;
            const hasil = await res.json();
            if (hasil && (hasil.status === 'sukses' || hasil.data)) {
                const sumber = hasil.data || hasil;
                terapkanProfilKeHeader(sumber);
            }
        } catch (error) {
            // abaikan jika endpoint tidak mendukung GET
        }
    }

    // ===== Bahasa =====
    function bahasaDariPengaturan() {
        const cocok = location.pathname.match(/\/pages\/(admin|operator|pimpinan)\//);
        if (!cocok) return null;

        const kunci = 'pengaturan' + cocok[1].charAt(0).toUpperCase() + cocok[1].slice(1);

        try {
            const data = JSON.parse(localStorage.getItem(kunci)) || {};
            for (const k in data) {
                if (typeof data[k] === 'string' &&
                    /^(en|en-[a-z]+|english|inggris|bahasa inggris)$/i.test(data[k].trim())) {
                    return 'en';
                }
            }
        } catch (error) {
            // abaikan
        }
        return null;
    }

    function bahasaAktif() {
        try {
            if (bahasaDariPengaturan() === 'en') return 'en';

            const bagian = document.querySelectorAll('th, #sidebar, label');
            let teks = '';
            for (let i = 0; i < bagian.length; i++) {
                teks += ' ' + bagian[i].textContent;
            }
            if (/Billing Month|Billing Data|Room Data|Select Room|Lamp Count/i.test(teks)) return 'en';
            if (/Bulan Tagihan|Data Tagihan|Data Ruangan|Pilih Ruangan|Jml Lampu/i.test(teks)) return 'id';

            const htmlLang = (document.documentElement.lang || '').toLowerCase();
            return htmlLang.indexOf('en') === 0 ? 'en' : 'id';
        } catch (error) {
            return 'id';
        }
    }

    function teksLokal(kunci) {
        return TEKS_LOKAL[kunci][bahasaAktif() === 'en' ? 1 : 0];
    }

    function normalisasiTeks(teks) {
        return String(teks).toLowerCase().replace(/[\s.]/g, '');
    }

    function namaRuanganTampil(nama) {
        try {
            if (bahasaAktif() !== 'en') return nama;

            const teks = String(nama).trim();
            const polaAwalan = /^(r\.|r\s|ruang\s?|l\.|l\s)\s*/i;
            if (!polaAwalan.test(teks)) return nama;

            const laboratorium = /^l(\.|\s)/i.test(teks);
            const sisa = teks.replace(polaAwalan, '');

            let inti = sisa;
            let akhiran = '';
            const cocok = sisa.match(/^(.+?)\s+([A-Za-z0-9]{1,2})$/);
            if (cocok) {
                inti = cocok[1];
                akhiran = cocok[2].toUpperCase();
            }

            const kunci = normalisasiTeks(inti);
            let hasil = null;

            if (laboratorium) {
                if (TERJEMAHAN_LAB[kunci]) hasil = TERJEMAHAN_LAB[kunci] + ' Lab';
            } else if (TERJEMAHAN_RUANG[kunci]) {
                hasil = TERJEMAHAN_RUANG[kunci];
            } else if (kunci.indexOf('perpus') !== -1) {
                hasil = 'Library';
            }

            if (!hasil) return nama;
            return akhiran ? hasil + ' ' + akhiran : hasil;
        } catch (error) {
            return nama;
        }
    }

    function terjemahkanPilihanRuangan() {
        try {
            Array.from(filterRuangan.options).forEach(function (pilihan) {
                if (pilihan.dataset.asli === undefined) {
                    pilihan.dataset.asli = pilihan.value;
                    pilihan.value = pilihan.dataset.asli;
                }
                if (pilihan.dataset.asli === '') return;

                const teks = namaRuanganTampil(pilihan.dataset.asli);
                if (pilihan.textContent !== teks) pilihan.textContent = teks;
            });
        } catch (error) {
            // abaikan
        }
    }

    // ===== Notifikasi =====
    function tampilkanToast(pesan) {
        if (!toast) return;
        toast.textContent = pesan;
        toast.style.display = 'block';

        clearTimeout(timerToast);
        timerToast = setTimeout(function () {
            toast.style.display = 'none';
        }, 2300);
    }

    // ===== Pilihan bulan: Januari sampai Desember =====
    function isiPilihanBulan() {
        filterBulan.innerHTML = '<option value="">Semua Bulan</option>' +
            URUTAN_BULAN.map(function (bulan) {
                const nilai = bulan + '-' + TAHUN_FILTER;
                return '<option value="' + nilai + '">' + nilai + '</option>';
            }).join('');
    }

    // ===== Status dihitung dari pemakaian =====
    function hitungStatus(kwh) {
        if (kwh < BATAS_HEMAT) return 'Hemat';
        if (kwh < BATAS_BOROS) return 'Normal';
        return 'Boros';
    }

    // ===== Cek rentang pemakaian =====
    function cocokPemakaian(kwh, pilihan) {
        if (pilihan === 'low') return kwh < BATAS_HEMAT;
        if (pilihan === 'medium') return kwh >= BATAS_HEMAT && kwh < BATAS_BOROS;
        if (pilihan === 'high') return kwh >= BATAS_BOROS;
        return true;
    }

    // ===== Filter =====
    function terapkanFilter() {
        const ruangan = filterRuangan.value;
        const bulan = filterBulan.value;
        const pemakaian = filterPemakaian.value;

        hasilFilter = dataTagihan.filter(function (tagihan) {
            const cocokRuangan = ruangan === '' || tagihan.ruangan === ruangan;
            const cocokBulan = bulan === '' || tagihan.bulan === bulan;

            return cocokRuangan && cocokBulan && cocokPemakaian(tagihan.kwh, pemakaian);
        });

        halamanSekarang = 1;
        tampilkanTabel();
    }

    // ===== Tampilan tabel =====
    function buatBaris(tagihan) {
        const status = tagihan.status || hitungStatus(tagihan.kwh);

        const baris = document.createElement('tr');
        baris.innerHTML = '<td></td><td></td><td></td><td><span class="badge"></span></td>';

        baris.children[0].textContent = tagihan.bulan;
        baris.children[1].textContent = namaRuanganTampil(tagihan.ruangan);
        baris.children[2].textContent = formatAngka(tagihan.kwh) + ' kWh';

        const lencana = baris.querySelector('.badge');
        lencana.textContent = status;
        lencana.classList.add(status.toLowerCase());

        return baris;
    }

    function tampilkanBarisKosong() {
        badanTabel.innerHTML =
            '<tr><td colspan="4" style="text-align:center; padding:15px;">' + teksLokal('kosongTabel') + '</td></tr>';
    }

    function tampilkanTabel() {
        const totalHalaman = Math.max(1, Math.ceil(hasilFilter.length / BARIS_PER_HALAMAN));
        const awal = (halamanSekarang - 1) * BARIS_PER_HALAMAN;
        const tampil = hasilFilter.slice(awal, awal + BARIS_PER_HALAMAN);

        badanTabel.innerHTML = '';

        if (tampil.length === 0) {
            tampilkanBarisKosong();
        } else {
            tampil.forEach(function (tagihan) {
                badanTabel.appendChild(buatBaris(tagihan));
            });
        }

        infoHalaman.textContent = halamanSekarang + ' / ' + totalHalaman;
        tombolBack.disabled = halamanSekarang <= 1;
        tombolNext.disabled = halamanSekarang >= totalHalaman;
    }

    // ===== Pagination =====
    function halamanSebelumnya() {
        if (halamanSekarang > 1) {
            halamanSekarang--;
            tampilkanTabel();
        }
    }

    function halamanBerikutnya() {
        const totalHalaman = Math.ceil(hasilFilter.length / BARIS_PER_HALAMAN);

        if (halamanSekarang < totalHalaman) {
            halamanSekarang++;
            tampilkanTabel();
        }
    }

    // ===== Tombol "Simpan dan Analisis" =====
    async function prosesKirimFilter(event) {
        event.preventDefault();
        terapkanFilter();

        if (hasilFilter.length === 0) {
            tampilkanPesanFilter(teksLokal('kosongFilter'), 'galat', 2800);
            return;
        }

        const totalKwh = hasilFilter.reduce(function (acc, item) {
            return acc + (Number(item.kwh) || 0);
        }, 0);

        try {
            const formData = new FormData();
            formData.append('aksi', 'simpan_analisis');
            formData.append('ruangan', filterRuangan.value);
            formData.append('bulan', filterBulan.value);
            formData.append('pemakaian', filterPemakaian.value);
            formData.append('jumlah_data', String(hasilFilter.length));
            formData.append('total_kwh', String(totalKwh));

            await fetch(ENDPOINT_TAGIHAN, {
                method: 'POST',
                body: formData
            });
        } catch (error) {
            // tetap tampilkan pesan hasil filter
        }

        const pesan = bahasaAktif() === 'en'
            ? hasilFilter.length + ' record(s) found.'
            : hasilFilter.length + ' data ditemukan.';
        tampilkanPesanFilter(pesan, 'sukses', 2800);
    }

    // ===== Animasi panah dropdown =====
    function aktifkanAnimasiPanah() {
        document.querySelectorAll('.select-wrapper select').forEach(function (pilihan) {
            const pembungkus = pilihan.closest('.select-wrapper');

            function buka() { pembungkus.classList.add('is-open'); }
            function tutup() { pembungkus.classList.remove('is-open'); }

            pilihan.addEventListener('pointerdown', buka);
            pilihan.addEventListener('focus', buka);
            pilihan.addEventListener('change', tutup);
            pilihan.addEventListener('blur', tutup);

            pilihan.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' || e.key === 'Tab') tutup();
            });
        });

        document.addEventListener('pointerdown', function (e) {
            if (e.target.closest('.select-wrapper')) return;

            document.querySelectorAll('.select-wrapper').forEach(function (pembungkus) {
                pembungkus.classList.remove('is-open');
            });
        });
    }

    // ===== Pesan di samping tombol "Simpan dan Analisis" (tanpa kotak) =====
    const gayaPesanFilter = document.createElement('style');
    gayaPesanFilter.textContent = `
        .baris-aksi {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            margin-top: 10px;
        }
        .baris-aksi .filter-submit { margin-top: 0; }

        .pesan-filter {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-left: auto;
            margin-right: 150px;
            font: 700 14px/1.4 Inter, Arial, sans-serif;
            opacity: 0;
            transform: translateX(-16px);
            transition: opacity .3s ease, transform .45s cubic-bezier(.2, 1.3, .4, 1);
            pointer-events: none;
        }
        .pesan-filter.tampil {
            opacity: 1;
            transform: translateX(0);
        }

        .pesan-filter svg {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
            fill: none;
            stroke: currentColor;
            stroke-width: 2.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .pesan-filter .garis {
            stroke-dasharray: 30;
            stroke-dashoffset: 30;
        }
        .pesan-filter.tampil .garis {
            stroke-dashoffset: 0;
            transition: stroke-dashoffset .45s ease .15s;
        }

        .pesan-filter.sukses { color: #16a34a; }
        .pesan-filter.galat  { color: #dc2626; }

        @media (max-width: 768px) {
            .pesan-filter { margin-left: 0; margin-right: 0; }
        }
    `;
    document.head.appendChild(gayaPesanFilter);

    const IKON_PESAN = {
        sukses: '<svg viewBox="0 0 24 24" aria-hidden="true"><path class="garis" d="M5 12.5l4.5 4.5L19 7.5"/></svg>',
        galat: '<svg viewBox="0 0 24 24" aria-hidden="true"><path class="garis" d="M12 6v8"/><path d="M12 18h.01"/></svg>'
    };

    function siapkanPesanFilter() {
        const tombol = document.querySelector('#filterForm button[type="submit"]');
        if (!tombol) return null;

        const baris = document.createElement('div');
        baris.className = 'baris-aksi';
        tombol.parentNode.insertBefore(baris, tombol);
        baris.appendChild(tombol);

        const pesan = document.createElement('div');
        pesan.id = 'pesanFilter';
        pesan.className = 'pesan-filter';
        pesan.setAttribute('role', 'status');
        baris.appendChild(pesan);

        return pesan;
    }

    const elemenPesanFilter = siapkanPesanFilter();
    let timerPesanFilter = null;

    function tampilkanPesanFilter(teks, jenis, lamaMs) {
        const pesan = elemenPesanFilter;
        if (!pesan) return;

        pesan.classList.remove('tampil');
        void pesan.offsetWidth;

        pesan.className = 'pesan-filter ' + jenis;
        pesan.innerHTML = IKON_PESAN[jenis] + '<span></span>';
        pesan.querySelector('span').textContent = teks;

        requestAnimationFrame(function () {
            pesan.classList.add('tampil');
        });

        clearTimeout(timerPesanFilter);
        timerPesanFilter = setTimeout(function () {
            pesan.classList.remove('tampil');
        }, lamaMs);
    }

    // ===== Ikuti perubahan bahasa =====
    let bahasaTerakhir = bahasaAktif();

    function sinkronkanBahasa() {
        const sekarang = bahasaAktif();

        if (sekarang !== bahasaTerakhir) {
            bahasaTerakhir = sekarang;
            tampilkanTabel();
        }

        terjemahkanPilihanRuangan();
    }

    // ===== Pasang event =====
    formFilter.addEventListener('submit', prosesKirimFilter);
    tombolBack.addEventListener('click', halamanSebelumnya);
    tombolNext.addEventListener('click', halamanBerikutnya);

    [filterRuangan, filterBulan, filterPemakaian].forEach(function (pilihan) {
        pilihan.addEventListener('change', terapkanFilter);
    });

    aktifkanAnimasiPanah();

    // ===== Jalankan =====
    sinkronkanProfilHeader();
    ambilProfilTerbaruDariServer();
    isiPilihanBulan();
    tampilkanTabel();
    terjemahkanPilihanRuangan();

    setInterval(function () {
        sinkronkanBahasa();
        sinkronkanProfilHeader();
    }, 300);

    window.addEventListener('storage', function () {
        sinkronkanBahasa();
        sinkronkanProfilHeader();
    });
    window.addEventListener('focus', function () {
        sinkronkanProfilHeader();
        ambilProfilTerbaruDariServer();
    });
    window.addEventListener('bahasa-berubah', sinkronkanBahasa);
    document.addEventListener('DOMContentLoaded', function () {
        sinkronkanBahasa();
        sinkronkanProfilHeader();
        ambilProfilTerbaruDariServer();
    });
})();