<!-- Modal Detail Jadwal Kalender (View Only) -->
<div class="modal fade" id="modalDetailJadwal" tabindex="-1" aria-labelledby="modalDetailJadwalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header bg-light border-bottom">
                <h5 class="modal-title fw-bold text-dark" id="modalDetailJadwalLabel">
                    <i class="bi bi-calendar-event text-primary me-2"></i>Detail Jadwal Pembelajaran
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <table class="table table-sm table-borderless mb-0">
                    <tbody>
                        <tr>
                            <td class="text-muted fw-semibold" style="width: 38%;">Tanggal</td>
                            <td class="text-dark fw-semibold" id="detailTanggal">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-semibold">Waktu</td>
                            <td class="text-dark" id="detailJam">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-semibold">Nama Pelatihan</td>
                            <td class="text-dark fw-semibold" id="detailPelatihan">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-semibold">Angkatan</td>
                            <td class="text-dark" id="detailAngkatan">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-semibold">Mata Pelatihan</td>
                            <td class="text-dark fw-semibold" id="detailMapel">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-semibold">Jumlah JP</td>
                            <td><span class="badge bg-primary" id="detailJp">-</span></td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-semibold">Pengajar</td>
                            <td class="text-dark" id="detailPengajar">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-semibold">Metode</td>
                            <td class="text-dark" id="detailMetode">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-semibold">Ruangan / Link</td>
                            <td class="text-dark" id="detailLokasi">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-semibold">Status</td>
                            <td><span class="badge bg-secondary" id="detailStatus">-</span></td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-semibold">Catatan</td>
                            <td class="text-muted" id="detailCatatan">-</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer border-top bg-light">
                <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
