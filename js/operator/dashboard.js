(function () {

  // ===== KONSTANTA =====
  const BARIS_PER_HALAMAN = 10;
  const BATAS_HEMAT = 500;
  const BATAS_BOROS = 1000;
 const ENDPOINT_PEMAKAIAN = '/sistem-listrik/http/controller/operator/proses_input_pemakaian.php';

  // ===== TERJEMAHAN =====
  const KAMUS_RUANGAN = {
    'kelas': 'Classroom',
    'komputer': 'Computer',
    'dosen': 'Lecturer',
    'guru': 'Teacher',
    'tu': 'Administration Office',
    'rapat': 'Meeting',
    'lab': 'Lab',
    'seminar': 'Seminar',
    'perpustakaan': 'Library',
    'perpus': 'Library',
    'musholla': 'Prayer',
    'umum': 'General',
    'jt1': 'JT1'
  };

  const TANPA_AKHIRAN = { 'Classroom': true, 'Library': true, 'Administration Office': true };

  const KAMUS_BULAN = {
    'januari': 'January', 'februari': 'February', 'maret': 'March',
    'april': 'April', 'mei': 'May', 'juni': 'June', 'juli': 'July',
    'agustus': 'August', 'september': 'September', 'oktober': 'October',
    'november': 'November', 'desember': 'December'
  };

  const STATUS_EN = { 'Hemat': 'Efficient', 'Normal': 'Normal', 'Boros': 'Wasteful' };

  const TEKS = {
    id: {
      wajib: 'Harap lengkapi semua kolom.',
      negatif: 'Pemakaian tidak boleh kurang dari 0.',
      sukses: 'Data pemakaian listrik berhasil disimpan!',
      kosong: 'Belum ada riwayat input',
      gagalKirim: 'Gagal menyimpan data pemakaian listrik.'
    },
    en: {
      wajib: 'Please fill in all fields.',
      negatif: 'Usage cannot be less than 0.',
      sukses: 'Electricity usage data saved successfully!',
      kosong: 'No input history yet',
      gagalKirim: 'Failed to save electricity usage data.'
    }
  };

  // ===== BAHASA =====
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

    const bagian = document.querySelectorAll('#sidebar, h1, h2, th');
    let teks = '';
    for (let i = 0; i < bagian.length; i++) {
      teks += ' ' + bagian[i].textContent;
    }
    if (/Room Data|Billing Data|Usage Input|Operator Dashboard/i.test(teks)) return 'en';
    if (/Data Ruangan|Data Tagihan|Riwayat|Input Pemakaian|Dasbor/i.test(teks)) return 'id';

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
      return KAMUS_BULAN[kata.toLowerCase()] || kata;
    });
  }

  function namaRuanganTampil(nama) {
    return bahasaAktif() === 'en' ? terjemahkanRuangan(nama) : nama;
  }

  function namaStatusTampil(status) {
    return bahasaAktif() === 'en' ? STATUS_EN[status] : status;
  }

  // ===== GAYA: PESAN PER KOLOM + NOTIFIKASI =====
  const gayaOperator = document.createElement('style');
  gayaOperator.textContent = `
    .operator-form { position: relative; padding-bottom: 22px; }
    .operator-form .field { position: relative; }

    .operator-form .field small.pesan-kolom {
      display: none;
      position: absolute;
      top: 100%;
      left: 0;
      margin-top: 4px;
      color: #dc2626;
      font-family: "Segoe UI", Arial, sans-serif !important;
      font-size: 13px !important;
      font-weight: 400 !important;
      line-height: 1.3;
      white-space: nowrap;
    }
    .operator-form .field.invalid small.pesan-kolom { display: block; }
    .operator-form .field.invalid select,
    .operator-form .field.invalid input { border-color: #dc2626; }

    .toast-operator {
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
    .toast-operator.tampil {
      opacity: 1;
      transform: translateX(-50%) translateY(0);
    }
    .toast-operator svg {
      width: 22px;
      height: 22px;
      flex: none;
      stroke: currentColor;
      fill: none;
      stroke-width: 2;
      stroke-linecap: round;
      stroke-linejoin: round;
    }
  `;
  document.head.appendChild(gayaOperator);

  // ===== NOTIFIKASI (pengganti alert) =====
  let timerToast = null;

  function tampilkanToast(pesan) {
    let toast = document.getElementById('toastOperator');

    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'toastOperator';
      toast.className = 'toast-operator';
      toast.setAttribute('role', 'status');
      document.body.appendChild(toast);
    }

    toast.innerHTML =
      '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M8 12.5l3 3 5-6"/></svg><span></span>';
    toast.querySelector('span').textContent = pesan;

    toast.classList.remove('tampil');
    void toast.offsetWidth;
    requestAnimationFrame(function () {
      toast.classList.add('tampil');
    });

    clearTimeout(timerToast);
    timerToast = setTimeout(function () {
      toast.classList.remove('tampil');
    }, 3000);
  }

  // ===== DATA RIWAYAT DARI PHP & DATABASE =====
  let dataRiwayat = Array.isArray(window.RIWAYAT_OPERATOR_DB)
    ? window.RIWAYAT_OPERATOR_DB.slice()
    : [];

  // ===== ELEMEN =====
  const form = document.getElementById('inputForm');
  const selRuangan = document.getElementById('ruangan');
  const selBulan = document.getElementById('bulan');
  const inKwh = document.getElementById('kwh');

  const badanTabel = document.getElementById('tabelRiwayat');
  const tombolBack = document.getElementById('btnBack');
  const tombolNext = document.getElementById('btnNext');
  const infoHalaman = document.getElementById('infoHalaman');

  // ===== STATE =====
  let halamanSekarang = 1;
  let fokusDariKode = false;

  // ===== PESAN ERROR PER KOLOM =====
  function tampilkanErrorKolom(el, teks) {
    const field = el.closest('.field');
    field.classList.add('invalid');
    field.querySelector('.pesan-kolom').textContent = teks;
  }

  function bersihkanErrorKolom(el) {
    el.closest('.field').classList.remove('invalid');
  }

  [selRuangan, selBulan, inKwh].forEach(function (el) {
    const pesan = document.createElement('small');
    pesan.className = 'pesan-kolom';
    pesan.setAttribute('role', 'alert');
    el.closest('.field').appendChild(pesan);

    el.addEventListener('input', function () { bersihkanErrorKolom(el); });
    el.addEventListener('change', function () { bersihkanErrorKolom(el); });

    el.addEventListener('focus', function () {
      if (!fokusDariKode) bersihkanErrorKolom(el);
    });
  });

  // ===== UTIL =====
  function hitungStatus(kwh) {
    if (kwh < BATAS_HEMAT) return 'Hemat';
    if (kwh < BATAS_BOROS) return 'Normal';
    return 'Boros';
  }

  function formatAngka(n) {
    return Number(n).toLocaleString('id-ID');
  }

  function tanggalHariIni() {
    const d = new Date();
    const hh = String(d.getDate()).padStart(2, '0');
    const bb = String(d.getMonth() + 1).padStart(2, '0');
    return hh + '-' + bb + '-' + d.getFullYear();
  }

  // ===== DROPDOWN (teks mengikuti bahasa, value tetap asli) =====
  function perbaruiDropdown() {
    const en = bahasaAktif() === 'en';

    Array.from(selRuangan.options).forEach(function (opt) {
      if (opt.value === '') return;
      opt.textContent = en ? terjemahkanRuangan(opt.value) : opt.value;
    });

    Array.from(selBulan.options).forEach(function (opt) {
      if (opt.value === '') return;
      opt.textContent = en ? terjemahkanBulan(opt.value) : opt.value;
    });
  }

  // ===== TAMPILAN TABEL =====
  function buatBaris(item) {
   const status = item.status || hitungStatus(item.kwh);

    const baris = document.createElement('tr');
    baris.innerHTML = '<td></td><td></td><td></td><td><span class="badge"></span></td>';

    baris.children[0].textContent = item.tanggal;
    baris.children[1].textContent = namaRuanganTampil(item.ruangan);
    baris.children[2].textContent = formatAngka(item.kwh);

    const lencana = baris.querySelector('.badge');
    lencana.textContent = namaStatusTampil(status);
    lencana.classList.add(status.toLowerCase());

    return baris;
  }

  function tampilkanTabel() {
    const totalHalaman = Math.max(1, Math.ceil(dataRiwayat.length / BARIS_PER_HALAMAN));
    if (halamanSekarang > totalHalaman) halamanSekarang = totalHalaman;

    const awal = (halamanSekarang - 1) * BARIS_PER_HALAMAN;
    const tampil = dataRiwayat.slice(awal, awal + BARIS_PER_HALAMAN);

    badanTabel.innerHTML = '';

    if (tampil.length === 0) {
      badanTabel.innerHTML =
        '<tr class="baris-kosong"><td colspan="4"></td></tr>';
      badanTabel.querySelector('td').textContent = t('kosong');
    } else {
      tampil.forEach(function (item) {
        badanTabel.appendChild(buatBaris(item));
      });
    }

    infoHalaman.textContent = halamanSekarang + ' / ' + totalHalaman;
    tombolBack.disabled = halamanSekarang <= 1;
    tombolNext.disabled = halamanSekarang >= totalHalaman;
  }

  async function muatRiwayatServer() {
    try {
      const res = await fetch(ENDPOINT_PEMAKAIAN + '?aksi=list');
      const json = await res.json();
      if (res.ok && json.status === 'sukses' && Array.isArray(json.data)) {
        dataRiwayat = json.data;
        tampilkanTabel();
      }
    } catch (error) {
      // pertahankan data awal jika offline
    }
  }

  // ===== PAGINATION =====
  tombolBack.addEventListener('click', function () {
    if (halamanSekarang > 1) {
      halamanSekarang--;
      tampilkanTabel();
    }
  });

  tombolNext.addEventListener('click', function () {
    const totalHalaman = Math.ceil(dataRiwayat.length / BARIS_PER_HALAMAN);
    if (halamanSekarang < totalHalaman) {
      halamanSekarang++;
      tampilkanTabel();
    }
  });

  // ===== FORM INPUT =====
  form.addEventListener('submit', async function (e) {
    e.preventDefault();

    const ruangan = selRuangan.value;
    const bulan = selBulan.value;
    const kwh = inKwh.value;

    let kolomPertamaError = null;

    if (ruangan === '') {
      tampilkanErrorKolom(selRuangan, t('wajib'));
      kolomPertamaError = kolomPertamaError || selRuangan;
    } else {
      bersihkanErrorKolom(selRuangan);
    }

    if (bulan === '') {
      tampilkanErrorKolom(selBulan, t('wajib'));
      kolomPertamaError = kolomPertamaError || selBulan;
    } else {
      bersihkanErrorKolom(selBulan);
    }

    if (kwh === '') {
      tampilkanErrorKolom(inKwh, t('wajib'));
      kolomPertamaError = kolomPertamaError || inKwh;
    } else if (Number(kwh) < 0) {
      tampilkanErrorKolom(inKwh, t('negatif'));
      kolomPertamaError = kolomPertamaError || inKwh;
    } else {
      bersihkanErrorKolom(inKwh);
    }

    if (kolomPertamaError) {
      fokusDariKode = true;
      kolomPertamaError.focus();
      fokusDariKode = false;
      return;
    }

    const formData = new FormData();
    formData.append('ruangan', ruangan);
    formData.append('bulan', bulan);
    formData.append('kwh', String(Number(kwh)));

    const btnSimpan = form.querySelector('button[type="submit"]');
    if (btnSimpan) btnSimpan.disabled = true;

    try {
      const res = await fetch(ENDPOINT_PEMAKAIAN, {
        method: 'POST',
        body: formData
      });
      const json = await res.json();

      if (!res.ok || json.status !== 'sukses') {
        if (json.field === 'ruangan') tampilkanErrorKolom(selRuangan, json.pesan || t('wajib'));
        else if (json.field === 'bulan') tampilkanErrorKolom(selBulan, json.pesan || t('wajib'));
        else if (json.field === 'kwh') tampilkanErrorKolom(inKwh, json.pesan || t('negatif'));
        else tampilkanToast(json.pesan || t('gagalKirim'));
        return;
      }

      const itemBaru = json.item || {
        tanggal: tanggalHariIni(),
        ruangan: ruangan,
        bulan: bulan,
        kwh: Number(kwh)
      };

      dataRiwayat.unshift(itemBaru);
      form.reset();
      halamanSekarang = 1;
      tampilkanTabel();
      tampilkanToast(json.pesan || t('sukses'));
    } catch (error) {
      tampilkanToast(t('gagalKirim'));
    } finally {
      if (btnSimpan) btnSimpan.disabled = false;
    }
  });

  // ===== IKUTI PERUBAHAN BAHASA =====
  let bahasaTerakhir = bahasaAktif();

  function cekPerubahanBahasa() {
    const sekarang = bahasaAktif();
    if (sekarang !== bahasaTerakhir) {
      bahasaTerakhir = sekarang;
      perbaruiDropdown();
      tampilkanTabel();
    }
  }

  setInterval(cekPerubahanBahasa, 300);
  window.addEventListener('storage', cekPerubahanBahasa);
  window.addEventListener('bahasa-berubah', cekPerubahanBahasa);
  document.addEventListener('DOMContentLoaded', cekPerubahanBahasa);
  window.addEventListener('pageshow', muatRiwayatServer);

  // ===== JALANKAN =====
  perbaruiDropdown();
  tampilkanTabel();
  if (dataRiwayat.length === 0) {
    muatRiwayatServer();
  }

})();