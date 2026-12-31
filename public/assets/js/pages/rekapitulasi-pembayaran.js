window.openBayarModal = function (wiId, nama, buktiUrl, bank, rekening, npwp, ptkp) {
    const form = document.getElementById('formUploadBuktiPembayaran');
    const modalEl = document.getElementById('modalUploadBuktiPembayaran');
    if (!form || !modalEl) return;

    const template = form.dataset.actionTemplate || '/rekapitulasi/pembayaran/__ID__';
    form.action = template.replace('__ID__', wiId);

    document.getElementById('buktiPembayaranWiName').textContent = nama || 'Widyaiswara';
    document.getElementById('buktiPembayaranBank').textContent = bank || '-';
    document.getElementById('buktiPembayaranRekening').textContent = rekening || '-';
    const npwpText = [npwp || '-', ptkp || '-'].join(' / ');
    document.getElementById('buktiPembayaranNpwpPtkp').textContent = npwpText;

    const warningEl = document.getElementById('buktiRekeningWarning');
    if (warningEl) {
        if (!bank || !rekening) {
            warningEl.classList.remove('d-none');
        } else {
            warningEl.classList.add('d-none');
        }
    }

    const existingWrap = document.getElementById('buktiExistingWrap');
    const existingLink = document.getElementById('buktiExistingLink');
    if (existingWrap && existingLink) {
        if (buktiUrl) {
            existingLink.href = buktiUrl;
            existingWrap.classList.remove('d-none');
        } else {
            existingWrap.classList.add('d-none');
        }
    }

    const fileInput = document.getElementById('inputBuktiPembayaran');
    if (fileInput) fileInput.value = '';

    new bootstrap.Modal(modalEl).show();
};

window.setBelumTerbayarkan = function (wiId, nama, bulan, tahun) {
    const form = document.getElementById('formUploadBuktiPembayaran');
    const template = form?.dataset.actionTemplate || '/rekapitulasi/pembayaran/__ID__';
    const url = template.replace('__ID__', wiId);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const submitCancel = () => {
        const fd = new FormData();
        fd.append('_token', csrfToken);
        fd.append('bulan', bulan);
        fd.append('tahun', tahun);
        fd.append('status_pembayaran', 'Belum Terbayarkan');

        fetch(url, { method: 'POST', body: fd })
            .then(() => window.location.reload());
    };

    if (typeof SirAlert !== 'undefined' && SirAlert.confirm) {
        SirAlert.confirm({
            title: 'Ubah Status Pembayaran?',
            text: `Tandai pembayaran ${nama} menjadi Belum Terbayarkan?`,
            confirmButtonText: 'Ya, Ubah',
            isDanger: true,
            onConfirm: submitCancel
        });
    } else {
        submitCancel();
    }
};
