// ===== Constants =====
const ROWS_PER_PAGE = 10;
const EFFICIENT_LIMIT = 500;
const WASTEFUL_LIMIT = 1000;
const ENDPOINT_LAPORAN = '/sistem-listrik/http/controller/admin/proses_laporan.php';

// ===== Language =====
// Membaca bahasa dari pengaturan admin (localStorage: pengaturanAdmin -> bahasa)
function getLang() {
    try {
        const saved = JSON.parse(localStorage.getItem('pengaturanAdmin'));
        if (saved && saved.bahasa) {
            return /^id/i.test(String(saved.bahasa).trim()) ? 'id' : 'en';
        }
    } catch (error) {
        // abaikan, pakai bawaan
    }
    return 'id';
}

const TEXT = {
    en: { noData: 'No data found' },
    id: { noData: 'Data tidak ditemukan' }
};

function t(key) {
    return TEXT[getLang()][key];
}

// Status labels: key is used for CSS class and comparison
const STATUS_LABEL = {
    efficient: { en: 'Efficient', id: 'Hemat' },
    normal:    { en: 'Normal',    id: 'Normal' },
    wasteful:  { en: 'Wasteful',  id: 'Boros' }
};

// Accept English or Indonesian values from the HTML <select>
const STATUS_ALIAS = {
    'hemat': 'efficient', 'efficient': 'efficient',
    'normal': 'normal',
    'boros': 'wasteful', 'wasteful': 'wasteful'
};

// Accept many month spellings from the HTML <select> -> month index 0..11
const MONTH_ALIAS = {
    'jan': 0, 'january': 0, 'januari': 0,
    'feb': 1, 'february': 1, 'februari': 1,
    'mar': 2, 'march': 2, 'maret': 2,
    'apr': 3, 'april': 3,
    'may': 4, 'mei': 4,
    'jun': 5, 'june': 5, 'juni': 5,
    'jul': 6, 'july': 6, 'juli': 6,
    'aug': 7, 'august': 7, 'agu': 7, 'agt': 7, 'agustus': 7,
    'sep': 8, 'sept': 8, 'september': 8,
    'oct': 9, 'october': 9, 'okt': 9, 'oktober': 9,
    'nov': 10, 'november': 10, 'nop': 10, 'nopember': 10,
    'dec': 11, 'december': 11, 'des': 11, 'desember': 11
};

const ROOM_TRANSLATION = {
    'rkelas':        'Classroom',
    'rkomputer':     'Computer Room',
    'rdosen':        'Lecturer Room',
    'rtu':           'Admin Office',
    'rjt1':          'JT1 Room',
    'rrapat':        'Meeting Room',
    'rlab':          'Laboratory',
    'rseminar':      'Seminar Room',
    'rperpustakaan': 'Library',
    'rmusholla':     'Prayer Room'
};

let reportData = [];

// ===== Elements =====
const filterMonth = document.getElementById('bulan');
const filterYear = document.getElementById('tahun');
const filterStatus = document.getElementById('status');
const showButton = document.getElementById('btnTampilkan');
const printButton = document.getElementById('btnCetak');
const searchInput = document.getElementById('cari');
const tableBody = document.getElementById('tabelLaporan');
const backButton = document.getElementById('btnBack');
const nextButton = document.getElementById('btnNext');
const pageInfo = document.getElementById('infoHalaman');

// ===== State =====
let filteredResults = [];
let currentPage = 1;

// ===== Utils =====
function normalizeText(text) {
    return String(text).toLowerCase().replace(/[\s.]/g, '');
}

function normalizeReportRows(rows) {
    if (!Array.isArray(rows)) return [];
    return rows.map(function (row) {
        const bulanAngka = Number(row.bulan);
        const monthIndex = bulanAngka >= 1 && bulanAngka <= 12 ? bulanAngka - 1 : -1;
        return {
            monthIndex: monthIndex,
            year: Number(row.tahun) || 0,
            roomNameId: String(row.nama_ruangan || ''),
            kwh: Number(row.total_kwh) || 0,
            status: String(row.status || '')

            
        };
    }).filter(function (item) {
        return item.monthIndex >= 0 && item.roomNameId !== '';
    });
}

function getStatusKey(kwh) {
    if (kwh < EFFICIENT_LIMIT) return 'efficient';
    if (kwh < WASTEFUL_LIMIT) return 'normal';
    return 'wasteful';
}


function roomName(item) {
    if (getLang() === 'en') {
        const key = normalizeText(item.roomNameId);
        if (ROOM_TRANSLATION[key]) return ROOM_TRANSLATION[key];
    }
    return item.roomNameId;
}

function formatNumber(n) {
    return Number(n).toLocaleString(getLang() === 'id' ? 'id-ID' : 'en-US');
}

// Returns month index 0..11, or -1 for "all months"
function parseMonth(value) {
    const v = String(value).trim().toLowerCase();
    if (v === '') return -1;
    if (/^\d+$/.test(v)) {
        const n = Number(v);
        return n >= 1 && n <= 12 ? n - 1 : -1;
    }
    return MONTH_ALIAS.hasOwnProperty(v) ? MONTH_ALIAS[v] : -1;
}

function parseStatus(value) {
    const v = String(value).trim().toLowerCase();
    return STATUS_ALIAS[v] || '';
}

// ===== Filter =====
function applyFilter() {
    const month = parseMonth(filterMonth.value);
    const year = Number(filterYear.value) || 0;
    const status = parseStatus(filterStatus.value);
    const keyword = normalizeText(searchInput.value);

    filteredResults = reportData.filter(function (item) {
        const matchPeriod = (month === -1 || item.monthIndex === month) &&
                            (year === 0 || item.year === year);
        const matchStatus = status === '' || getStatusKey(item.kwh) === status;
        const matchSearch = normalizeText(roomName(item)).includes(keyword) ||
                            normalizeText(item.roomNameId).includes(keyword) ||
                            String(item.kwh).includes(keyword);

        return matchPeriod && matchStatus && matchSearch;
    });

    currentPage = 1;
    renderTable();
}

// ===== Table rendering =====
function buildRow(item, number) {
    const statusKey = getStatusKey(item.kwh);

    const row = document.createElement('tr');
    row.innerHTML = '<td></td><td></td><td></td><td><span class="badge"></span></td>';

    row.children[0].textContent = number;
    row.children[1].textContent = roomName(item);
    row.children[2].textContent = formatNumber(item.kwh) + ' kWh';

    const badge = row.querySelector('.badge');
    badge.textContent = STATUS_LABEL[statusKey][getLang()];

    // Add both English and Indonesian class names so any CSS keeps working
    badge.classList.add(statusKey);
    if (statusKey === 'efficient') badge.classList.add('hemat');
    if (statusKey === 'wasteful') badge.classList.add('boros');

    return row;
}

function renderTable() {
    const totalPages = Math.max(1, Math.ceil(filteredResults.length / ROWS_PER_PAGE));

    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1;

    const start = (currentPage - 1) * ROWS_PER_PAGE;
    const visible = filteredResults.slice(start, start + ROWS_PER_PAGE);

    tableBody.innerHTML = '';

    if (visible.length === 0) {
        tableBody.innerHTML =
            '<tr class="baris-kosong"><td colspan="4">' + t('noData') + '</td></tr>';
    } else {
        visible.forEach(function (item, index) {
            tableBody.appendChild(buildRow(item, start + index + 1));
        });
    }

    pageInfo.textContent = currentPage + ' / ' + totalPages;
    backButton.disabled = currentPage <= 1;
    nextButton.disabled = currentPage >= totalPages;
}

// ===== Pagination =====
function previousPage() {
    if (currentPage > 1) {
        currentPage--;
        renderTable();
    }
}

function nextPage() {
    const totalPages = Math.ceil(filteredResults.length / ROWS_PER_PAGE);

    if (currentPage < totalPages) {
        currentPage++;
        renderTable();
    }
}

async function refreshReportFromServer() {
    try {
        const res = await fetch(ENDPOINT_LAPORAN + '?aksi=list');
        const json = await res.json();
        if (json.status === 'sukses' && Array.isArray(json.data)) {
            reportData = normalizeReportRows(json.data);
            applyFilter();
        }
    } catch (error) {
        // pertahankan data yang sudah ada
    }
}

// ===== Attach events =====
showButton.addEventListener('click', applyFilter);
function isiInfoCetak() {
    var info = document.getElementById('infoCetak');
    var tgl = document.getElementById('tglCetak');
    var sekarang = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
    if (tgl) tgl.textContent = sekarang;
    if (info) {
        var teksStatus = filterStatus.value === '' ? 'Semua Status' : filterStatus.value;
        info.textContent = 'Periode: ' + filterMonth.value + ' ' + filterYear.value +
            '  |  Status: ' + teksStatus + '  |  Jumlah data: ' + filteredResults.length;
    }
}

window.addEventListener('beforeprint', function () {
    isiInfoCetak();
    tableBody.innerHTML = '';
    filteredResults.forEach(function (item, index) {
        tableBody.appendChild(buildRow(item, index + 1));
    });
});
window.addEventListener('afterprint', renderTable);

function teksPilihan(selectEl) {
    return selectEl.options[selectEl.selectedIndex] ? selectEl.options[selectEl.selectedIndex].text : '';
}

function isiInfoCetak() {
    var info = document.getElementById('infoCetak');
    var tgl = document.getElementById('tglCetak');
    var sekarang = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
    if (tgl) tgl.textContent = sekarang;
    if (info) {
        info.textContent = 'Periode: ' + teksPilihan(filterMonth) + ' ' + teksPilihan(filterYear) +
            '  |  Status: ' + teksPilihan(filterStatus) +
            '  |  Jumlah data: ' + filteredResults.length;
    }
}

window.addEventListener('beforeprint', function () {
    isiInfoCetak();
    tableBody.innerHTML = '';
    filteredResults.forEach(function (item, index) {
        tableBody.appendChild(buildRow(item, index + 1));
    });
});
window.addEventListener('afterprint', renderTable);

printButton.addEventListener('click', function () { window.print(); });
backButton.addEventListener('click', previousPage);
nextButton.addEventListener('click', nextPage);
searchInput.addEventListener('input', applyFilter);

// Re-render when the language is changed in settings
window.addEventListener('storage', renderTable);
window.addEventListener('languagechange', renderTable);
window.addEventListener('pageshow', refreshReportFromServer);

// ===== Run =====
reportData = normalizeReportRows(window.DATA_LAPORAN_ADMIN);
applyFilter();
if (reportData.length === 0) {
    refreshReportFromServer();
}