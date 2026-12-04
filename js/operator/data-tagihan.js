(function () {

// ===== Konstanta =====
const BARIS_PER_HALAMAN = 10;
const BATAS_HEMAT = 500;
const BATAS_BOROS = 1000;
const TAHUN = 2026;
const URUTAN_BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const ENDPOINT_TAGIHAN = '/sistem-listrik/http/controller/operator/proses_tagihan.php';

// ===== Terjemahan =====
const KAMUS_RUANGAN = {
    'kelas': 'Classroom', 'komputer': 'Computer', 'dosen': 'Lecturer',
    'guru': 'Teacher', 'tu': 'Administration Office', 'rapat': 'Meeting',
    'lab': 'Lab', 'seminar': 'Seminar', 'perpustakaan': 'Library',
    'perpus': 'Library', 'musholla': 'Prayer', 'umum': 'General', 'jt1': 'JT1'
};

const TANPA_AKHIRAN = { 'Classroom': true, 'Library': true, 'Administration Office': true };

const BULAN_EN = {
    'Jan': 'Jan', 'Feb': 'Feb', 'Mar': 'Mar', 'Apr': 'Apr', 'Mei': 'May', 'Jun': 'Jun',
    'Jul': 'Jul', 'Agu': 'Aug', 'Sep': 'Sep', 'Okt': 'Oct', 'Nov': 'Nov', 'Des': 'Dec'
};

const STATUS_EN = { 'Hemat': 'Efficient', 'Normal': 'Normal', 'Boros': 'Wasteful' };

const TEKS = {
    id: {
        semuaBulan: 'Semua Bulan',
        kosong: 'Tidak ada data tagihan yang cocok.',
        edit: 'Edit',
        hapus: 'Hapus',
        pemakaianWajib: 'Pemakaian wajib diisi',
        pemakaianAngka: 'Pemakaian harus berupa angka bulat, minimal 0',
        diperbarui: 'Data tagihan berhasil diperbarui.',
        dihapus: 'Data tagihan berhasil dihapus.',
        filterKosong: 'Tidak ada data yang cocok dengan filter.',
        filterAda: function (n) { return n + ' data ditemukan.'; },
        hapusJudul: 'Hapus data tagihan?',
        hapusBatal: 'Batal',
        hapusYa: 'Ya, Hapus',
        hapusIsi: function (ruangan, bulan) {
            return 'Data tagihan ' + ruangan + ' (' + bulan + ') akan dihapus. Tindakan ini tidak dapat dibatalkan.';
        }
    },
    en: {
        semuaBulan: 'All Months',
        kosong: 'No matching billing data found.',
        edit: 'Edit',
        hapus: 'Delete',
        pemakaianWajib: 'Usage is required',
        pemakaianAngka: 'Usage must be a whole number, minimum 0',
        diperbarui: 'Billing data updated successfully.',
        dihapus: 'Billing data deleted successfully.',
        filterKosong: 'No data matches the filter.',
        filterAda: function (n) { return n + (n === 1 ? ' record found.' : ' records found.'); },
        hapusJudul: 'Delete billing data?',
        hapusBatal: 'Cancel',
        hapusYa: 'Yes, Delete',
        hapusIsi: function (ruangan, bulan) {
            return 'Billing data for ' + ruangan + ' (' + bulan + ') will be deleted. This action cannot be undone.';
        }
    }
};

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
    if (bahasaDariPengaturan() === 'en') return 'en';

    const bagian = document.querySelectorAll('#sidebar, th, label, .filter-submit');
    let teks = '';
    for (let i = 0; i < bagian.length; i++) {
        teks += ' ' + bagian[i].textContent;
    }
    if (/Billing Month|Billing Data|Room Data|Select Room|Save and Analyze/i.test(teks)) return 'en';
    if (/Bulan Tagihan|Data Tagihan|Data Ruangan|Pilih Ruangan|Simpan dan Analisis/i.test(teks)) return 'id';

    const htmlLang = (document.documentElement.lang || '').toLowerCase();
    return htmlLang.indexOf('en') === 0 ? 'en' : 'id';
}

function t(kunci) {
    return TEKS[bahasaAktif() === 'en' ? 'en' : 'id'][kunci];
}

function terjemahkanRuangan(nama) {
    const teks = String(nama).trim();

    const m = teks.match(/^(ruang|laboratorium|lab|r|l)(?:\.\s*|\s+)(\S+)\s*(.*)$/i);
    if (!m) return teks;

    const awalan = m[1].toLowerCase();
    const kataInti = m[2].toLowerCase().replace(/\./g, '');

    let inti = KAMUS_RUANGAN[kataInti];
    if (!inti && kataInti.indexOf('perpus') === 0) inti = 'Library';
    if (!inti) return teks;

    const sisa = m[3] ? ' ' + m[3] : '';
    if (TANPA_AKHIRAN[inti]) return inti + sisa;

    const jenis = (awalan === 'l' || awalan === 'lab' || awalan === 'laboratorium') ? 'Lab' : 'Room';
    return inti + ' ' + jenis + sisa;
}

function terjemahkanBulan(teks) {
    return String(teks).replace(/[A-Za-z]+/g, function (kata) {
        const kunci = kata.charAt(0).toUpperCase() + kata.slice(1).toLowerCase();
        return BULAN_EN[kunci] || kata;
    });
}

function ruanganTampil(nama) {
    return bahasaAktif() === 'en' ? terjemahkanRuangan(nama) : nama;
}

function bulanTampil(teks) {
    return bahasaAktif() === 'en' ? terjemahkanBulan(teks) : teks;
}

function statusTampil(status) {
    return bahasaAktif() === 'en' ? (STATUS_EN[status] || status) : status;
}

// ===== Data dari PHP & database (dengan fallback contoh jika kosong) =====
const DATA_CONTOH = [
    { id: 0, bulan: 'Okt-2026', ruangan: 'R. Kelas A',  kwh: 800,  status: 'Normal' },
    { id: 0, bulan: 'Sep-2026', ruangan: 'L. Komputer', kwh: 1200, status: 'Boros' },
    { id: 0, bulan: 'Agu-2026', ruangan: 'R. Dosen B',  kwh: 450,  status: 'Hemat' },
    { id: 0, bulan: 'Jul-2026', ruangan: 'R. T.U',      kwh: 620,  status: 'Normal' },
    { id: 0, bulan: 'Jul-2026', ruangan: 'R. Kelas A',  kwh: 980,  status: 'Normal' },
    { id: 0, bulan: 'Agu-2026', ruangan: 'L. Komputer', kwh: 1100, status: 'Boros' },
    { id: 0, bulan: 'Sep-2026', ruangan: 'R. Dosen B',  kwh: 540,  status: 'Normal' },
    { id: 0, bulan: 'Okt-2026', ruangan: 'R. T.U',      kwh: 300,  status: 'Hemat' },
    { id: 0, bulan: 'Agu-2026', ruangan: 'R. Kelas A',  kwh: 720,  status: 'Normal' }
];

const dataTagihan = (Array.isArray(window.DATA_TAGIHAN_OPERATOR) && window.DATA_TAGIHAN_OPERATOR.length > 0)
    ? window.DATA_TAGIHAN_OPERATOR.map(function (item) {
        const kwhVal = Number(item.kwh) || 0;
        return {
            id: Number(item.id) || 0,
            bulan: String(item.bulan || ''),
            ruangan: String(item.ruangan || ''),
            kwh: kwhVal,
            status: item.status || hitungStatus(kwhVal)
        };
    })
    : DATA_CONTOH.slice();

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

const latarModal = document.getElementById('modalBack');
const formEdit = document.getElementById('billForm');
const pilihBulanForm = document.getElementById('billMonth');
const pilihRuanganForm = document.getElementById('billRoom');
const inputKwh = document.getElementById('billUsage');
const pilihStatusForm = document.getElementById('billStatus');
const tombolBatal = document.getElementById('cancelBtn');

// ===== State =====
let hasilFilter = dataTagihan.slice();
let halamanSekarang = 1;
let dataSedangDiedit = null;
let timerToast = null;
let timerPesanFilter = null;

function tampilkanToast(pesan) {
    toast.textContent = pesan;
    toast.style.display = 'block';

    clearTimeout(timerToast);
    timerToast = setTimeout(function () {
        toast.style.display = 'none';
    }, 2400);
}

const gayaPesanFilter = document.createElement('style');
gayaPesanFilter.textContent = `
    .baris-aksi-filter {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
    }

    .pesan-filter {
        display: none;
        align-items: center;
        gap: 8px;
        margin-left: auto;
        padding: 9px 16px;
        border-radius: 10px;
        background: #dcfce7;
        border: 1px solid #86efac;
        color: #166534;
        font: 600 14px/1.3 Inter, Arial, sans-serif;
    }
    .pesan-filter.tampil {
        display: inline-flex;
        animation: pesanFilterMasuk .25s ease;
    }
    .pesan-filter.peringatan {
        background: #fee2e2;
        border-color: #fca5a5;
        color: #b91c1c;
    }
    .pesan-filter svg {
        width: 18px;
        height: 18px;
        flex: none;
        stroke: currentColor;
        fill: none;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    @keyframes pesanFilterMasuk {
        from { opacity: 0; transform: translateX(8px); }
        to   { opacity: 1; transform: translateX(0); }
    }
`;
document.head.appendChild(gayaPesanFilter);

const tombolSimpanFilter = formFilter.querySelector('.filter-submit');
const barisAksiFilter = document.createElement('div');
barisAksiFilter.className = 'baris-aksi-filter';
tombolSimpanFilter.parentNode.insertBefore(barisAksiFilter, tombolSimpanFilter);
barisAksiFilter.appendChild(tombolSimpanFilter);

const pesanFilter = document.createElement('div');
pesanFilter.className = 'pesan-filter';
pesanFilter.setAttribute('role', 'status');
pesanFilter.innerHTML =
    '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 12.5l3 3 5-6"/></svg><span></span>';
barisAksiFilter.appendChild(pesanFilter);

function tampilkanPesanFilter(teks, jenis) {
    const peringatan = jenis === 'peringatan';

    pesanFilter.classList.remove('tampil');
    void pesanFilter.offsetWidth;

    pesanFilter.classList.toggle('peringatan', peringatan);

    pesanFilter.querySelector('svg').innerHTML = peringatan
        ? '<circle cx="12" cy="12" r="10"/><path d="M12 7v6M12 16.5v.5"/>'
        : '<circle cx="12" cy="12" r="10"/><path d="M8 12.5l3 3 5-6"/>';

    pesanFilter.querySelector('span').textContent = teks;
    pesanFilter.classList.add('tampil');

    clearTimeout(timerPesanFilter);
    timerPesanFilter = setTimeout(sembunyikanPesanFilter, 4000);
}

function sembunyikanPesanFilter() {
    clearTimeout(timerPesanFilter);
    pesanFilter.classList.remove('tampil');
}

function hitungStatus(kwh) {
    if (kwh < BATAS_HEMAT) return 'Hemat';
    if (kwh < BATAS_BOROS) return 'Normal';
    return 'Boros';
}

function cocokPemakaian(kwh, pilihan) {
    if (pilihan === 'low') return kwh < BATAS_HEMAT;
    if (pilihan === 'medium') return kwh >= BATAS_HEMAT && kwh < BATAS_BOROS;
    if (pilihan === 'high') return kwh >= BATAS_BOROS;
    return true;
}

function isiPilihanBulan() {
    const opsi = URUTAN_BULAN.map(function (bulan) {
        const nilai = bulan + '-' + TAHUN;
        return '<option value="' + nilai + '">' + bulanTampil(nilai) + '</option>';
    }).join('');

    filterBulan.innerHTML = '<option value="">' + t('semuaBulan') + '</option>' + opsi;
    pilihBulanForm.innerHTML = opsi;
}

function perbaruiTeksPilihan() {
    const en = bahasaAktif() === 'en';

    function ruangan(select) {
        Array.from(select.options).forEach(function (opt) {
            if (opt.value === '') return;
            opt.textContent = en ? terjemahkanRuangan(opt.value) : opt.value;
        });
    }

    function bulan(select) {
        Array.from(select.options).forEach(function (opt) {
            if (opt.value === '') {
                opt.textContent = t('semuaBulan');
                return;
            }
            opt.textContent = en ? terjemahkanBulan(opt.value) : opt.value;
        });
    }

    ruangan(filterRuangan);
    ruangan(pilihRuanganForm);
    bulan(filterBulan);
    bulan(pilihBulanForm);

    Array.from(pilihStatusForm.options).forEach(function (opt) {
        if (opt.value === '') return;
        opt.textContent = en ? (STATUS_EN[opt.value] || opt.value) : opt.value;
    });
}

function terapkanFilter() {
    const ruangan = filterRuangan.value;
    const bulan = filterBulan.value;
    const pemakaian = filterPemakaian.value;

    hasilFilter = dataTagihan.filter(function (tagihan) {
        return (ruangan === '' || tagihan.ruangan === ruangan) &&
               (bulan === '' || tagihan.bulan === bulan) &&
               cocokPemakaian(tagihan.kwh, pemakaian);
    });

    halamanSekarang = 1;
    tampilkanTabel();
}

function buatBaris(tagihan) {
    const baris = document.createElement('tr');

    baris.innerHTML = `
        <td></td>
        <td></td>
        <td></td>
        <td><span class="status ${tagihan.status.toLowerCase()}"></span></td>
        <td>
            <div class="actions">
                <button class="iconbtn edit" type="button">
                    <svg class="i" viewBox="0 0 24 24"><path d="M4 20h4L19 9a2.1 2.1 0 0 0-3-3L5 17v3Z"/><path d="M14 7l3 3"/></svg>
                </button>
                <button class="iconbtn delete" type="button">
                    <svg class="i" viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M5 6l1 14a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-14"/><path d="M10 11v6M14 11v6"/></svg>
                </button>
            </div>
        </td>
    `;

    const tombolEdit = baris.querySelector('.edit');
    const tombolHapus = baris.querySelector('.delete');

    tombolEdit.title = t('edit');
    tombolEdit.setAttribute('aria-label', t('edit'));
    tombolHapus.title = t('hapus');
    tombolHapus.setAttribute('aria-label', t('hapus'));

    baris.children[0].textContent = bulanTampil(tagihan.bulan);
    baris.children[1].textContent = ruanganTampil(tagihan.ruangan);
    baris.children[2].textContent = formatAngka(tagihan.kwh) + ' kWh';
    baris.querySelector('.status').textContent = statusTampil(tagihan.status);

    tombolEdit.addEventListener('click', function () {
        bukaModalEdit(tagihan);
    });
    tombolHapus.addEventListener('click', function () {
        hapusTagihan(tagihan);
    });

    return baris;
}

function tampilkanTabel() {
    const totalHalaman = Math.max(1, Math.ceil(hasilFilter.length / BARIS_PER_HALAMAN));
    if (halamanSekarang > totalHalaman) halamanSekarang = totalHalaman;

    const awal = (halamanSekarang - 1) * BARIS_PER_HALAMAN;
    const tampil = hasilFilter.slice(awal, awal + BARIS_PER_HALAMAN);

    badanTabel.innerHTML = '';

    if (tampil.length === 0) {
        badanTabel.innerHTML = '<tr><td colspan="5" class="empty-row"></td></tr>';
        badanTabel.querySelector('.empty-row').textContent = t('kosong');
    } else {
        tampil.forEach(function (tagihan) {
            badanTabel.appendChild(buatBaris(tagihan));
        });
    }

    infoHalaman.textContent = halamanSekarang + ' / ' + totalHalaman;
    tombolBack.disabled = halamanSekarang <= 1;
    tombolNext.disabled = halamanSekarang >= totalHalaman;
}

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

function setErrorKwh(pesan) {
    document.getElementById('errorUsage').textContent = pesan;
    inputKwh.classList.toggle('invalid', pesan !== '');
}

function validasiKwh() {
    const nilai = inputKwh.value.trim();

    if (nilai === '') {
        setErrorKwh(t('pemakaianWajib'));
        return false;
    }
    if (!/^[0-9]+$/.test(nilai)) {
        setErrorKwh(t('pemakaianAngka'));
        return false;
    }
    setErrorKwh('');
    return true;
}

function bukaModalEdit(tagihan) {
    dataSedangDiedit = tagihan;
    setErrorKwh('');

    if (!Array.from(pilihBulanForm.options).some(function (o) { return o.value === tagihan.bulan; })) {
        const opt = document.createElement('option');
        opt.value = tagihan.bulan;
        opt.textContent = bulanTampil(tagihan.bulan);
        pilihBulanForm.appendChild(opt);
    }
    if (!Array.from(pilihRuanganForm.options).some(function (o) { return o.value === tagihan.ruangan; })) {
        const optR = document.createElement('option');
        optR.value = tagihan.ruangan;
        optR.textContent = ruanganTampil(tagihan.ruangan);
        pilihRuanganForm.appendChild(optR);
    }

    pilihBulanForm.value = tagihan.bulan;
    pilihRuanganForm.value = tagihan.ruangan;
    inputKwh.value = tagihan.kwh;
    pilihStatusForm.value = tagihan.status;

    latarModal.style.display = 'flex';
    inputKwh.focus();
}

function tutupModal() {
    latarModal.style.display = 'none';
    dataSedangDiedit = null;
    setErrorKwh('');
}

async function prosesSimpanEdit(event) {
    event.preventDefault();

    if (dataSedangDiedit === null || !validasiKwh()) return;

    const bulanBaru = pilihBulanForm.value;
    const ruanganBaru = pilihRuanganForm.value;
    const kwhBaru = Number(inputKwh.value);
    const statusBaru = pilihStatusForm.value;

    const formData = new FormData();
    formData.append('aksi', 'update');
    formData.append('id', String(dataSedangDiedit.id || 0));
    formData.append('bulan', bulanBaru);
    formData.append('ruangan', ruanganBaru);
    formData.append('kwh', String(kwhBaru));
    formData.append('status', statusBaru);

    try {
        const res = await fetch(ENDPOINT_TAGIHAN, {
            method: 'POST',
            body: formData
        });
        const json = await res.json();

        if (!res.ok || json.status !== 'sukses') {
            if (json.field === 'kwh') setErrorKwh(json.pesan || t('pemakaianAngka'));
            else tampilkanToast(json.pesan || 'Gagal memperbarui data tagihan.');
            return;
        }

        if (json.item && json.item.id) {
            dataSedangDiedit.id = Number(json.item.id);
        }
        dataSedangDiedit.bulan = bulanBaru;
        dataSedangDiedit.ruangan = ruanganBaru;
        dataSedangDiedit.kwh = kwhBaru;
        dataSedangDiedit.status = (json.item && json.item.status) ? json.item.status : statusBaru;

        tutupModal();
        terapkanFilter();
        tampilkanPesanSimpan(json.pesan || t('diperbarui'));
    } catch (error) {
        dataSedangDiedit.bulan = bulanBaru;
        dataSedangDiedit.ruangan = ruanganBaru;
        dataSedangDiedit.kwh = kwhBaru;
        dataSedangDiedit.status = statusBaru;
        tutupModal();
        terapkanFilter();
        tampilkanPesanSimpan(t('diperbarui'));
    }
}

const gayaHapus = document.createElement('style');
gayaHapus.textContent = `
    .hapus-back {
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
    .hapus-back.tampil {
        opacity: 1;
        pointer-events: auto;
    }
    .hapus-kotak {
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
    .hapus-back.tampil .hapus-kotak {
        transform: translateY(0) scale(1);
    }
    .hapus-ikon {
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
    .hapus-ikon svg {
        width: 30px;
        height: 30px;
        stroke: currentColor;
        fill: none;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }
    .hapus-judul {
        margin: 0 0 8px;
        font-size: 20px;
        font-weight: 700;
        color: #1e293b;
    }
    .hapus-teks {
        margin: 0 0 22px;
        font-size: 14px;
        line-height: 1.5;
        color: #64748b;
    }
    .hapus-aksi {
        display: flex;
        gap: 10px;
    }
    .hapus-aksi button {
        flex: 1;
        padding: 12px 0;
        border: 0;
        border-radius: 10px;
        font: 600 14px Inter, Arial, sans-serif;
        cursor: pointer;
        transition: transform .15s ease, background .15s ease;
    }
    .hapus-aksi button:active { transform: scale(.97); }
    .hapus-batal { background: #f1f5f9; color: #334155; }
    .hapus-batal:hover { background: #e2e8f0; }
    .hapus-ya { background: #dc2626; color: #fff; }
    .hapus-ya:hover { background: #b91c1c; }

    body.dark-theme .hapus-kotak {
        background: #13243b;
        border: 1px solid #2a3b52;
        box-shadow: 0 24px 60px rgba(0, 0, 0, .55);
    }
    body.dark-theme .hapus-judul { color: #e5edf7; }
    body.dark-theme .hapus-teks { color: #94a3b8; }
    body.dark-theme .hapus-batal {
        background: #1b3150;
        border: 1px solid #2a3b52;
        color: #e5edf7;
    }
    body.dark-theme .hapus-batal:hover { background: #223a5e; }
`;
document.head.appendChild(gayaHapus);

const popupHapus = document.createElement('div');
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
        '<h3 class="hapus-judul" id="hapusJudul"></h3>' +
        '<p class="hapus-teks" id="hapusTeks"></p>' +
        '<div class="hapus-aksi">' +
            '<button type="button" class="hapus-batal"></button>' +
            '<button type="button" class="hapus-ya"></button>' +
        '</div>' +
    '</div>';
document.body.appendChild(popupHapus);

const judulHapus = popupHapus.querySelector('.hapus-judul');
const teksHapus = popupHapus.querySelector('.hapus-teks');
const tombolBatalHapus = popupHapus.querySelector('.hapus-batal');
const tombolYaHapus = popupHapus.querySelector('.hapus-ya');
let tagihanAkanDihapus = null;

function perbaruiTeksPopup() {
    judulHapus.textContent = t('hapusJudul');
    tombolBatalHapus.textContent = t('hapusBatal');
    tombolYaHapus.textContent = t('hapusYa');

    if (tagihanAkanDihapus) {
        teksHapus.textContent = t('hapusIsi')(
            ruanganTampil(tagihanAkanDihapus.ruangan),
            bulanTampil(tagihanAkanDihapus.bulan)
        );
    }
}

function tutupPopupHapus() {
    popupHapus.classList.remove('tampil');
    tagihanAkanDihapus = null;
}

function hapusTagihan(tagihan) {
    tagihanAkanDihapus = tagihan;
    perbaruiTeksPopup();
    popupHapus.classList.add('tampil');
    tombolBatalHapus.focus();
}

tombolBatalHapus.addEventListener('click', tutupPopupHapus);

tombolYaHapus.addEventListener('click', async function () {
    const tagihan = tagihanAkanDihapus;
    tutupPopupHapus();
    if (!tagihan) return;

    if (tagihan.id > 0) {
        try {
            const formData = new FormData();
            formData.append('aksi', 'delete');
            formData.append('id', String(tagihan.id));
            const res = await fetch(ENDPOINT_TAGIHAN, {
                method: 'POST',
                body: formData
            });
            const json = await res.json();
            if (!res.ok || json.status !== 'sukses') {
                tampilkanToast(json.pesan || 'Gagal menghapus data tagihan.');
                return;
            }
        } catch (error) {
            // lanjutkan hapus di tampilan lokal jika offline
        }
    }

    const indeks = dataTagihan.indexOf(tagihan);
    if (indeks !== -1) dataTagihan.splice(indeks, 1);

    terapkanFilter();
    tampilkanPesanSimpan(t('dihapus'));
});

popupHapus.addEventListener('click', function (e) {
    if (e.target === popupHapus) tutupPopupHapus();
});

function prosesKirimFilter(event) {
    event.preventDefault();
    terapkanFilter();

    if (hasilFilter.length === 0) {
        tampilkanPesanFilter(t('filterKosong'), 'peringatan');
    } else {
        tampilkanPesanFilter(t('filterAda')(hasilFilter.length));
    }
}

formFilter.addEventListener('submit', prosesKirimFilter);
formEdit.addEventListener('submit', prosesSimpanEdit);
tombolBatal.addEventListener('click', tutupModal);
tombolBack.addEventListener('click', halamanSebelumnya);
tombolNext.addEventListener('click', halamanBerikutnya);

[filterRuangan, filterBulan, filterPemakaian].forEach(function (pilihan) {
    pilihan.addEventListener('change', function () {
        sembunyikanPesanFilter();
        terapkanFilter();
    });
});

inputKwh.addEventListener('input', function () {
    setErrorKwh('');
    const nilai = inputKwh.value.trim();
    if (/^[0-9]+$/.test(nilai)) {
        pilihStatusForm.value = hitungStatus(Number(nilai));
    }
});

latarModal.addEventListener('click', function (e) {
    if (e.target === latarModal) tutupModal();
});

document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    if (popupHapus.classList.contains('tampil')) tutupPopupHapus();
    tutupModal();
});

let bahasaTerakhir = bahasaAktif();

function cekPerubahanBahasa() {
    const sekarang = bahasaAktif();
    if (sekarang === bahasaTerakhir) return;

    bahasaTerakhir = sekarang;
    perbaruiTeksPilihan();
    perbaruiTeksPopup();
    sembunyikanPesanFilter();
    tampilkanTabel();
}

setInterval(cekPerubahanBahasa, 300);
window.addEventListener('storage', cekPerubahanBahasa);
window.addEventListener('bahasa-berubah', cekPerubahanBahasa);
document.addEventListener('DOMContentLoaded', cekPerubahanBahasa);

isiPilihanBulan();
perbaruiTeksPilihan();
perbaruiTeksPopup();
tampilkanTabel();

})();