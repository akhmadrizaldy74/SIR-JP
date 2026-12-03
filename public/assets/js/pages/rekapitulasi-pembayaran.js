document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formUploadBuktiPembayaran');
    const wiNameEl = document.getElementById('buktiPembayaranWiName');
    const fileInput = document.getElementById('inputBuktiPembayaran');
    const modalEl = document.getElementById('modalUploadBuktiPembayaran');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    document.addEventListener('click', function (e) {
        const btnIya = e.target.closest('.btn-pay-iya');
        if (btnIya) {
            if (form) form.action = btnIya.dataset.url;
            if (wiNameEl) wiNameEl.textContent = btnIya.dataset.nama || 'Widyaiswara';
            if (fileInput) fileInput.value = '';
            new bootstrap.Modal(modalEl).show();
            return;
        }

        const btnTidak = e.target.closest('.btn-pay-tidak');
        if (btnTidak) {
            const fd = new FormData();
            fd.append('_token', csrfToken);
            fd.append('bulan', btnTidak.dataset.bulan);
            fd.append('tahun', btnTidak.dataset.tahun);
            fd.append('status_pembayaran', 'Belum Terbayarkan');

            fetch(btnTidak.dataset.url, { method: 'POST', body: fd })
                .then(() => window.location.reload());
        }
    });
});
