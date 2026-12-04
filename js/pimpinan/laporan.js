/* =================================
   BAHASA
================================= */

const isEn = (function () {
    var data = {};
    try {
        data = JSON.parse(localStorage.getItem('pengaturanPimpinan')) || {};
    } catch (e) {}

    var b = String(data.bahasa || data.language || data.lang || '').toLowerCase();
    return (b === 'en' || b.indexOf('eng') === 0 || b.indexOf('ing') === 0);
})();

const kamus = {
    'Laporan Konsumsi Listrik': 'Electricity Consumption Report',
    'Rekapitulasi pemakaian listrik berdasarkan ruangan dan periode':
        'Summary of electricity usage by room and period',
    'Bulan': 'Month',
    'Tahun': 'Year',
    'Semua Bulan': 'All Months',
    'Semua Status': 'All Statuses',
    'Okt': 'Oct',
    'Sep': 'Sep',
    'Agu': 'Aug',
    'Mei': 'May',
    'Des': 'Dec',
    'Nama Ruangan': 'Room Name',
    'Tampilkan': 'Show',
    'Cetak PDF': 'Print PDF',
    'NORMAL': 'NORMAL',
    'BOROS': 'WASTEFUL',
    'HEMAT': 'SAVING',
    'Tidak ada data laporan yang sesuai.': 'No matching report data found.',
    'Laporan berhasil ditampilkan.': 'Report displayed successfully.',

    // Nama ruangan
    'R. Kelas A': 'Classroom A',
    'L. Komputer': 'Computer Lab',
    'R. Dosen': 'Lecturers Room',
    'R. T.U': 'Admin Office',

    // Menu & header
    'Laporan': 'Reports',
    'Analisis': 'Analysis',
    'Keluar': 'Logout',
    'Pimpinan': 'Leader',
    'Edit Profil': 'Edit Profile',
    'Pengaturan': 'Settings'
};

const T = text => (isEn && kamus[text]) ? kamus[text] : text;

/* =================================
   DATA LAPORAN
================================= */

;

let reports = (Array.isArray(window.LAPORAN_PIMPINAN) && window.LAPORAN_PIMPINAN.length > 0)
    ? window.LAPORAN_PIMPINAN
    : [];

let page = 1;
const perPage = 10;

const $ = id => document.getElementById(id);

const formatNumber = number =>
    Number(number).toLocaleString(isEn ? 'en-US' : 'id-ID');

/* =================================
   NOTIFIKASI
================================= */

function notify(message) {
    const notice = $('notice');

    if (!notice) return;

    notice.textContent = message;
    notice.style.display = 'block';

    clearTimeout(window.noticeTimer);

    window.noticeTimer = setTimeout(() => {
        notice.style.display = 'none';
    }, 2500);
}

/* =================================
   FILTER DATA
================================= */

function cocokBulan(report, selectedMonth) {
    if (!selectedMonth) return true;
    const mNum = String(report.monthNum || '');
    const mStr = String(report.month || '').toLowerCase();
    const sel = String(selectedMonth).toLowerCase();
    return mNum === sel || mStr === sel;
}

function filteredReports() {
    const month = $('month').value;
    const year = $('year').value;
    const status = $('statusFilter').value;
    const search = $('search').value.trim().toLowerCase();

    return reports.filter(report => {
        return (
            cocokBulan(report, month) &&
            (!year || String(report.year) === String(year)) &&
            (!status || String(report.status).toUpperCase() === String(status).toUpperCase()) &&
            (
                `${report.room} ${T(report.room)} ${report.month} ${T(report.month)} ${report.year} ${report.kwh} ${report.status} ${T(report.status)}`
            ).toLowerCase().includes(search)
        );
    });
}

/* =================================
   TAMPILKAN DATA
================================= */

function render() {
    const list = filteredReports();

    const totalPages = Math.max(
        1,
        Math.ceil(list.length / perPage)
    );

    if (page > totalPages) {
        page = totalPages;
    }

    const start = (page - 1) * perPage;

    const displayed = list.slice(
        start,
        start + perPage
    );

    if (displayed.length > 0) {

        $('rows').innerHTML = displayed.map((report, index) => `
            <tr>
                <td>${start + index + 1}</td>
                <td>${T(report.room)}</td>
                <td>${T(report.month)} ${report.year}</td>
                <td>${formatNumber(report.kwh)} kWh</td>
                <td>
                    <span class="status ${String(report.status).toLowerCase()}">
                        ${T(report.status)}
                    </span>
                </td>
            </tr>
        `).join('');

    } else {

        $('rows').innerHTML = `
            <tr>
                <td colspan="4" class="empty">
                    ${T('Tidak ada data laporan yang sesuai.')}
                </td>
            </tr>
        `;

    }

    $('pageCount').textContent =
        `${page} / ${totalPages}`;

    $('back').disabled = page <= 1;
    $('next').disabled = page >= totalPages;
}

$('showBtn').addEventListener('click', () => {
    page = 1;
    render();

    var pesan = T('Laporan berhasil ditampilkan.');

    if (typeof tampilkanPesanSimpan === 'function') {
        tampilkanPesanSimpan(pesan);
    } else {
        notify(pesan);
    }
});

/* =================================
   PENCARIAN
================================= */

$('search').addEventListener('input', () => {
    page = 1;
    render();
});

/* =================================
   FILTER BULAN, TAHUN, STATUS
================================= */

['month', 'year', 'statusFilter'].forEach(id => {

    $(id).addEventListener('change', () => {
        page = 1;
        render();
    });

});

/* =================================
   PAGINATION
================================= */

$('back').addEventListener('click', () => {

    if (page > 1) {
        page--;
        render();
    }

});

$('next').addEventListener('click', () => {

    const totalPages = Math.max(
        1,
        Math.ceil(filteredReports().length / perPage)
    );

    if (page < totalPages) {
        page++;
        render();
    }

});

/* =================================
   CETAK PDF
================================= */

function teksPilihan(selectEl) {
    const opt = selectEl.options[selectEl.selectedIndex];
    return opt ? opt.text : '';
}

function isiInfoCetak() {
    const info = $('infoCetak');
    const tgl = $('tglCetak');

    const sekarang = new Date().toLocaleDateString(
        isEn ? 'en-US' : 'id-ID',
        { day: 'numeric', month: 'long', year: 'numeric' }
    );

    if (tgl) tgl.textContent = sekarang;

    if (info) {
        info.textContent =
            'Periode: ' + teksPilihan($('month')) + ' ' + teksPilihan($('year')) +
            '  |  Status: ' + teksPilihan($('statusFilter')) +
            '  |  Jumlah data: ' + filteredReports().length;
    }
}

// Saat cetak: tampilkan SEMUA data hasil filter (tanpa pagination)
window.addEventListener('beforeprint', () => {
    isiInfoCetak();

    const list = filteredReports();

    $('rows').innerHTML = list.length
        ? list.map((report, index) => `
            <tr>
                <td>${index + 1}</td>
                <td>${T(report.room)}</td>
                <td>${T(report.month)} ${report.year}</td>
                <td>${formatNumber(report.kwh)} kWh</td>
                <td>
                    <span class="status ${String(report.status).toLowerCase()}">
                        ${T(report.status)}
                    </span>
                </td>
            </tr>
        `).join('')
        : `<tr><td colspan="4" class="empty">${T('Tidak ada data laporan yang sesuai.')}</td></tr>`;
});

// Setelah cetak: kembalikan tabel ke tampilan layar (10 baris per halaman)
window.addEventListener('afterprint', render);

$('pdfBtn').addEventListener('click', () => {
    window.print();
});

/* =================================
   DROPDOWN PROFIL
================================= */

(function () {

    var profileBtn = document.getElementById('profileBtn');
    var profileMenu = document.getElementById('profileMenu');

    if (!profileBtn || !profileMenu) return;

    function setProfileMenu(open) {
        profileMenu.hidden = !open;
        profileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    profileBtn.addEventListener('click', function (event) {
        event.stopImmediatePropagation();
        event.stopPropagation();
        setProfileMenu(profileMenu.hidden);
    }, true);

    document.addEventListener('click', function (event) {
        if (!profileMenu.contains(event.target) && !profileBtn.contains(event.target)) {
            setProfileMenu(false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setProfileMenu(false);
        }
    });

})();

/* =================================
   KONFIRMASI KELUAR
================================= */

$('logoutBtn').addEventListener('click', event => {
    // ditangani oleh skrip keluar / link logout
});

/* =================================
   DATA AWAL
================================= */

render();

/* =================================
   TERJEMAHAN TEKS HALAMAN (statis)
================================= */

(function () {

    if (!isEn) return;

    try {

        document.documentElement.lang = 'en';

        document.querySelectorAll('option').forEach(function (opt) {
            var asli = opt.textContent.trim();

            if (kamus[asli]) {
                if (!opt.hasAttribute('value')) {
                    opt.value = asli;
                }
                opt.textContent = kamus[asli];
            }
        });

        var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
        var node;

        while ((node = walker.nextNode())) {
            var induk = node.parentNode;
            var nama = induk.nodeName;

            if (nama === 'SCRIPT' || nama === 'STYLE' || nama === 'OPTION') continue;
            if (induk.closest('#rows') || induk.closest('#notice')) continue;

            var teksAsli = node.nodeValue;
            var bersih = teksAsli.trim();
            if (!bersih) continue;

            if (kamus[bersih]) {
                node.nodeValue = teksAsli.replace(bersih, kamus[bersih]);
            }
        }

        var brand = document.querySelector('.brand-text');
        if (brand && brand.textContent.indexOf('Sistem') !== -1) {
            brand.innerHTML = 'Electricity Usage<br>System';
        }

        var search = $('search');
        if (search && search.placeholder === 'Pencarian...') {
            search.placeholder = 'Search...';
        }

        document.title = 'Reports - Electricity Usage System';

        render();

    } catch (error) {
        console.error('Terjemahan gagal:', error);
    }

})();

/* =================================
   PERBAIKAN TOMBOL SIDEBAR
================================= */

(function () {

    var menuBtn = document.getElementById('menuBtn');
    var sidebar = document.getElementById('sidebar');

    if (!menuBtn || !sidebar) return;

    menuBtn.addEventListener('click', function (event) {
        event.stopImmediatePropagation();
        event.preventDefault();

        sidebar.classList.toggle('collapsed');

        menuBtn.setAttribute(
            'aria-expanded',
            sidebar.classList.contains('collapsed') ? 'false' : 'true'
        );
    }, true);

})();