function showJadwalDetail(el) {
    document.getElementById('detailTanggal').textContent = el.dataset.tanggal || '-';
    document.getElementById('detailJam').textContent = el.dataset.jam || '-';
    document.getElementById('detailPelatihan').textContent = el.dataset.pelatihan || '-';
    document.getElementById('detailAngkatan').textContent = el.dataset.angkatan || '-';
    document.getElementById('detailMapel').textContent = el.dataset.mapel || '-';
    document.getElementById('detailJp').textContent = el.dataset.jp || '-';
    document.getElementById('detailPengajar').textContent = el.dataset.pengajar || '-';
    document.getElementById('detailMetode').textContent = el.dataset.metode || '-';
    document.getElementById('detailLokasi').textContent = el.dataset.lokasi || '-';

    const statusEl = document.getElementById('detailStatus');
    const status = el.dataset.status || '-';
    statusEl.textContent = status;
    statusEl.className = 'badge ' + (status === 'Terlaksana' ? 'bg-success' : (status === 'Terjadwal' ? 'bg-primary' : 'bg-danger'));

    document.getElementById('detailCatatan').textContent = el.dataset.catatan || '-';

    const modal = new bootstrap.Modal(document.getElementById('modalDetailJadwal'));
    modal.show();
}
