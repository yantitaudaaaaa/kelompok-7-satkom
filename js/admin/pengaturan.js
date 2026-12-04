const ENDPOINT_PENGATURAN = '/sistem-listrik/http/controller/admin/proses_pengaturan.php';
const settingsForm = document.getElementById('settingsForm');
const storageKey = 'pengaturanAdmin';

function bersihkanKelasTemaGelap() {
    document.body.classList.remove('dark-theme');
    document.documentElement.classList.remove('dark-theme');
}

function terapkanTemaKeDokumen(tema) {
    const isGelap = tema === 'gelap';
    if (isGelap) {
        document.body.classList.add('dark-theme');
        document.documentElement.classList.add('dark-theme');
    } else {
        bersihkanKelasTemaGelap();
    }
}

function applySettings(data) {
    const temaValid = data.tema === 'gelap' ? 'gelap' : 'terang';
    terapkanTemaKeDokumen(temaValid);

    if (typeof terapkanBahasa === 'function') {
        terapkanBahasa(data.bahasa);
    }

    document.body.classList.remove('font-small', 'font-medium', 'font-large');
    const fontClass = {
        kecil: 'font-small',
        sedang: 'font-medium',
        besar: 'font-large'
    };
    document.body.classList.add(fontClass[data.huruf] || 'font-medium');

    document.body.classList.toggle('nav-collapsed', data.sidebarOtomatis === false);
}

function sinkronkanFormDenganData(data) {
    const bahasaEl = document.getElementById('bahasa');
    if (bahasaEl) bahasaEl.value = data.bahasa;

    const temaTarget = data.tema === 'gelap' ? 'gelap' : 'terang';
    const temaInput = document.querySelector(`input[name="tema"][value="${temaTarget}"]`);
    if (temaInput) temaInput.checked = true;

    const hurufInput = document.querySelector(`input[name="huruf"][value="${data.huruf}"]`);
    if (hurufInput) hurufInput.checked = true;

    const sidebarEl = document.getElementById('sidebarOtomatis');
    if (sidebarEl) sidebarEl.checked = data.sidebarOtomatis !== false;
}

function simpanKeLocalStorage(data) {
    try {
        localStorage.setItem(storageKey, JSON.stringify(data));
        localStorage.removeItem('pengaturanGelap');
    } catch (error) {
        console.error('Gagal menyimpan pengaturan ke localStorage:', error);
    }
}

function ambilPengaturanAktif() {
    const defaults = {
        bahasa: 'id',
        tema: 'terang',
        huruf: 'sedang',
        sidebarOtomatis: true
    };

    const dbData = (window.PENGATURAN_DB_ADMIN && typeof window.PENGATURAN_DB_ADMIN === 'object')
        ? window.PENGATURAN_DB_ADMIN
        : {};

    let savedData = {};
    try {
        const saved = localStorage.getItem(storageKey);
        if (saved) {
            savedData = JSON.parse(saved) || {};
        }
    } catch (error) {
        console.error('Gagal membaca pengaturan dari localStorage:', error);
    }

    const merged = {
        ...defaults,
        ...dbData,
        ...savedData
    };

    merged.tema = merged.tema === 'gelap' ? 'gelap' : 'terang';
    if (!['kecil', 'sedang', 'besar'].includes(merged.huruf)) {
        merged.huruf = 'sedang';
    }
    if (!['id', 'en'].includes(merged.bahasa)) {
        merged.bahasa = 'id';
    }
    merged.sidebarOtomatis = merged.sidebarOtomatis !== false;

    simpanKeLocalStorage(merged);
    return merged;
}

function loadSettings() {
    const data = ambilPengaturanAktif();
    sinkronkanFormDenganData(data);
    applySettings(data);
}

function ambilNilaiFormSaatIni() {
    const temaChecked = document.querySelector('input[name="tema"]:checked');
    const hurufChecked = document.querySelector('input[name="huruf"]:checked');
    const bahasaEl = document.getElementById('bahasa');
    const sidebarEl = document.getElementById('sidebarOtomatis');

    return {
        bahasa: bahasaEl ? bahasaEl.value : 'id',
        tema: temaChecked && temaChecked.value === 'gelap' ? 'gelap' : 'terang',
        huruf: hurufChecked ? hurufChecked.value : 'sedang',
        sidebarOtomatis: sidebarEl ? sidebarEl.checked : true
    };
}

if (settingsForm) {
    settingsForm.addEventListener('change', function () {
        const current = ambilNilaiFormSaatIni();
        simpanKeLocalStorage(current);
        applySettings(current);
    });

    settingsForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        const data = ambilNilaiFormSaatIni();

        const formData = new FormData();
        formData.append('bahasa', data.bahasa);
        formData.append('tema', data.tema);
        formData.append('huruf', data.huruf);
        formData.append('sidebar_otomatis', data.sidebarOtomatis ? '1' : '0');

        try {
            const res = await fetch(ENDPOINT_PENGATURAN, {
                method: 'POST',
                body: formData
            });
            const json = await res.json();

            if (!res.ok || json.status !== 'sukses') {
                alert(json.pesan || 'Gagal menyimpan pengaturan ke database.');
                return;
            }

            const finalData = {
                ...data,
                ...(json.data && typeof json.data === 'object' ? json.data : {}),
                tema: data.tema
            };

            simpanKeLocalStorage(finalData);
            sinkronkanFormDenganData(finalData);
            applySettings(finalData);

            if (typeof tampilkanPopupBerhasil === 'function') {
                tampilkanPopupBerhasil(json.pesan || 'Pengaturan Admin berhasil disimpan.');
            } else if (typeof tampilkanPesanSimpan === 'function') {
                tampilkanPesanSimpan(json.pesan || 'Pengaturan Admin berhasil disimpan.');
            }
        } catch (error) {
            console.error('Gagal menyimpan pengaturan:', error);
            alert('Gagal terhubung ke server.');
        }
    });

    settingsForm.addEventListener('reset', function () {
        setTimeout(loadSettings, 0);
    });

    loadSettings();
    window.addEventListener('DOMContentLoaded', loadSettings);
    window.addEventListener('load', loadSettings);
    window.addEventListener('pageshow', loadSettings);
}