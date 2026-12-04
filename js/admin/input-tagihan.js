(function () {
    var NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                      'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    var ENDPOINT = '/sistem-listrik/http/controller/admin/proses_tagihan.php';

    var tombolBuka = document.getElementById('btnTambahTagihan');
    var modal = document.getElementById('modalTagihan');
    if (!tombolBuka || !modal) return;

    var form = document.getElementById('formTagihan');
    var selRuangan = document.getElementById('tagihanRuangan');
    var selBulan = document.getElementById('tagihanBulan');
    var inKwh = document.getElementById('tagihanKwh');
    var pesan = document.getElementById('tagihanPesan');
    var tombolBatal = document.getElementById('btnBatalTagihan');
    var tombolSimpan = form.querySelector('button[type="submit"]');
    var tahun = new Date().getFullYear();

    selBulan.innerHTML = '<option value="">Pilih bulan</option>' +
        NAMA_BULAN.map(function (nama, i) {
            return '<option value="' + (i + 1) + '">' + nama + ' ' + tahun + '</option>';
        }).join('');

    function tampilkanPesan(teks) {
        pesan.textContent = teks;
        pesan.hidden = teks === '';
    }

    function buka() {
        form.reset();
        tampilkanPesan('');
        modal.hidden = false;
        selRuangan.focus();
    }

    function tutup() {
        modal.hidden = true;
    }

    async function kirim(event) {
        event.preventDefault();

        var kwh = inKwh.value.trim();

        if (selRuangan.value === '') return tampilkanPesan('Ruangan wajib dipilih.');
        if (selBulan.value === '') return tampilkanPesan('Bulan wajib dipilih.');
        if (kwh === '') return tampilkanPesan('Pemakaian wajib diisi.');
        if (!/^[0-9]+$/.test(kwh)) return tampilkanPesan('Pemakaian harus berupa angka bulat, minimal 0.');

        var formData = new FormData();
        formData.append('aksi', 'tambah');
        formData.append('ruangan', selRuangan.value);
        formData.append('bulan', selBulan.value);
        formData.append('tahun', String(tahun));
        formData.append('kwh', kwh);

        tombolSimpan.disabled = true;
        try {
            var res = await fetch(ENDPOINT, { method: 'POST', body: formData });
            var json = await res.json();

            if (!res.ok || json.status !== 'sukses') {
                tampilkanPesan(json.pesan || 'Gagal menyimpan tagihan.');
                return;
            }

            tutup();
            location.reload(); // muat ulang agar tabel menampilkan data dan status terbaru
        } catch (error) {
            tampilkanPesan('Gagal terhubung ke server.');
        } finally {
            tombolSimpan.disabled = false;
        }
    }

    tombolBuka.addEventListener('click', buka);
    tombolBatal.addEventListener('click', tutup);
    form.addEventListener('submit', kirim);

    modal.addEventListener('click', function (e) {
        if (e.target === modal) tutup();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) tutup();
    });
})();