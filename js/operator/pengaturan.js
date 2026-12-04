// ===== HAMBURGER SIDEBAR =====
const menuBtn = document.getElementById('menuBtn');

menuBtn.addEventListener('click', function () {
    document.body.classList.toggle('nav-collapsed');
});

// ===== DROPDOWN PROFIL =====
const profileBtn = document.getElementById('profileBtn');
const profileMenu = document.getElementById('profileMenu');

profileBtn.addEventListener('click', function (event) {
    event.stopPropagation();
    profileMenu.hidden = !profileMenu.hidden;
});

document.addEventListener('click', function (event) {
    if (!profileBtn.contains(event.target) && !profileMenu.contains(event.target)) {
        profileMenu.hidden = true;
    }
});

// ===== TOMBOL KELUAR (dengan konfirmasi) =====
const tombolKeluar = document.getElementById('logout');

tombolKeluar.addEventListener('click', function (event) {
    event.preventDefault();
    if (tombolKeluar.getAttribute('href') && tombolKeluar.getAttribute('href') !== '#') {
        window.location.href = tombolKeluar.getAttribute('href');
    }
});

// ===== PENGATURAN OPERATOR =====
const settingsForm = document.getElementById('settingsForm');
const storageKey = 'pengaturanOperator';
const endpointPengaturan = '/sistem-listrik/http/controller/operator/proses_pengaturan.php';

function applySettings(data) {

    document.body.classList.toggle('dark-theme', data.tema === 'gelap');
    document.documentElement.classList.toggle('dark-theme', data.tema === 'gelap');
    document.documentElement.lang = data.bahasa === 'en' ? 'en' : 'id';

    if (typeof terapkanBahasa === 'function') terapkanBahasa();

    document.body.classList.remove(
        'font-small',
        'font-medium',
        'font-large'
    );

    const fontClass = {
        kecil: 'font-small',
        sedang: 'font-medium',
        besar: 'font-large'
    };

    document.body.classList.add(
        fontClass[data.huruf] || 'font-medium'
    );

    document.body.classList.toggle(
        'nav-collapsed',
        data.sidebarOtomatis === false
    );

    window.dispatchEvent(new CustomEvent('bahasa-berubah', { detail: data.bahasa }));

}

// ===== MEMUAT PENGATURAN =====
function loadSettings() {

    const defaults = {
        bahasa: 'id',
        tema: 'terang',
        huruf: 'sedang',
        sidebarOtomatis: true
    };

    let data = { ...defaults };

    try {

        const saved = localStorage.getItem(storageKey);

        if (saved) {
            data = {
                ...data,
                ...JSON.parse(saved)
            };
        }

    } catch (error) {
        console.error('Gagal membaca pengaturan:', error);
    }

    if (window.PENGATURAN_OPERATOR && typeof window.PENGATURAN_OPERATOR === 'object') {
        data = {
            ...data,
            ...window.PENGATURAN_OPERATOR
        };
    }

    document.getElementById('bahasa').value = data.bahasa;

    const temaInput = document.querySelector(
        `input[name="tema"][value="${data.tema}"]`
    );

    if (temaInput) {
        temaInput.checked = true;
    }

    const hurufInput = document.querySelector(
        `input[name="huruf"][value="${data.huruf}"]`
    );

    if (hurufInput) {
        hurufInput.checked = true;
    }

    document.getElementById('sidebarOtomatis').checked =
        data.sidebarOtomatis !== false;

    try {
        localStorage.setItem(storageKey, JSON.stringify(data));
    } catch (e) {}

    applySettings(data);

}

// ===== SIMPAN PENGATURAN =====
settingsForm.addEventListener('submit', async function (event) {

    event.preventDefault();

    const temaChecked = document.querySelector(
        'input[name="tema"]:checked'
    );

    const hurufChecked = document.querySelector(
        'input[name="huruf"]:checked'
    );

    const data = {
        bahasa: document.getElementById('bahasa').value,
        tema: temaChecked ? temaChecked.value : 'terang',
        huruf: hurufChecked ? hurufChecked.value : 'sedang',
        sidebarOtomatis: document.getElementById('sidebarOtomatis').checked
    };

    localStorage.setItem(storageKey, JSON.stringify(data));

    applySettings(data);

    const formData = new FormData();
    formData.append('bahasa', data.bahasa);
    formData.append('tema', data.tema);
    formData.append('huruf', data.huruf);
    formData.append('sidebarOtomatis', data.sidebarOtomatis ? '1' : '0');

        try {
        const res = await fetch(endpointPengaturan, {
            method: 'POST',
            body: formData
        });
        const json = await res.json();

        if (json.status === 'sukses') {
            alert(json.pesan || 'Pengaturan Operator berhasil disimpan.');
        } else {
            alert(json.pesan || 'Gagal menyimpan pengaturan ke server.');
        }
    } catch (error) {
        alert('Gagal terhubung ke server. Pengaturan belum tersimpan.');
    }

});

// ===== TOMBOL BATAL =====
settingsForm.addEventListener('reset', function () {
    setTimeout(loadSettings, 0);
});

// ===== JALANKAN SAAT HALAMAN DIBUKA =====
loadSettings();

// ==========================================
// SINKRONKAN TEMA (html mengikuti body)
// ==========================================
(function () {

    function sinkron() {
        var gelap = document.body.classList.contains('dark-theme');
        document.documentElement.classList.toggle('dark-theme', gelap);
    }

    new MutationObserver(sinkron).observe(document.body, {
        attributes: true,
        attributeFilter: ['class']
    });

    sinkron();

})();