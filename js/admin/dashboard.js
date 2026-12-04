const BATAS_SUMBU_Y = 2000;

const dataBulanan = Array.isArray(window.DATA_DASHBOARD_ADMIN) && window.DATA_DASHBOARD_ADMIN.length > 0
    ? window.DATA_DASHBOARD_ADMIN
    : [{ bulan: 'Okt', namaLengkap: 'Oktober', tahun: 2026, kwh: 0, persen: 0 }];

// ===== Kartu ringkasan (per bulan) =====
function tampilkanRingkasan(item) {
    if (!item) return;
    document.getElementById('totalPemakaian').textContent = formatAngka(Number(item.kwh) || 0);
    document.getElementById('rataRata').textContent = (Number(item.persen) || 0) + '%';
    document.querySelector('.sub').textContent =
        'Ringkasan pemakaian listrik seluruh ruangan, ' + item.namaLengkap + ' ' + (item.tahun || 2026);
}

// ===== Grafik =====
function buatBatang(item, indeks, indeksAktif) {
    const nilaiKwh = Number(item.kwh) || 0;
    const tinggi = Math.min((nilaiKwh / BATAS_SUMBU_Y) * 100, 100);
    const kelasAktif = indeks === indeksAktif ? ' current' : '';

    return `
        <div class="bar-col" data-indeks="${indeks}" style="cursor:pointer">
            <div class="bar${kelasAktif}" style="height:${tinggi}%">
                <span class="val">${formatAngka(nilaiKwh)}</span>
            </div>
        </div>
    `;
}

function tampilkanGrafik(indeksAktif) {
    document.querySelector('.bars').innerHTML = dataBulanan.map(function (item, indeks) {
        return buatBatang(item, indeks, indeksAktif);
    }).join('');

    document.querySelector('.x-axis').innerHTML = dataBulanan.map(function (item) {
        return '<span>' + item.bulan + '</span>';
    }).join('');
}

// ===== Pilih bulan =====
function pilihBulan(indeks) {
    tampilkanRingkasan(dataBulanan[indeks]);
    tampilkanGrafik(indeks);
}

function aktifkanKlikBatang() {
    document.querySelector('.bars').addEventListener('click', function (e) {
        const kolom = e.target.closest('.bar-col');
        if (!kolom) return;
        pilihBulan(Number(kolom.dataset.indeks));
    });
}

// ===== Jalankan =====
pilihBulan(dataBulanan.length - 1);   // default: bulan terakhir
aktifkanKlikBatang();