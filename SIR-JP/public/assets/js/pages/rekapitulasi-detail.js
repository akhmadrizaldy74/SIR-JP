document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formEditJp');
    const inputJp = document.getElementById('editJpValue');
    const inputDibayarkan = document.getElementById('editJpDibayarkan');
    const inputKeterangan = document.getElementById('editJpKeterangan');
    const modalTitle = document.getElementById('modalEditJpLabel');

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-edit-jp');
        if (!btn || !form) return;

        const jenis = btn.dataset.jenis;
        const url = btn.dataset.url;
        form.action = url;

        if (jenis === 'tm') {
            modalTitle.textContent = 'Edit JP Tatap Muka';
            inputJp.name = 'jp_aktual';
        } else {
            modalTitle.textContent = 'Edit JP Konversi';
            inputJp.name = 'jumlah_jp';
        }

        inputJp.value = btn.dataset.jp || 0;
        inputDibayarkan.value = btn.dataset.dibayarkan || 0;
        inputKeterangan.value = btn.dataset.keterangan && btn.dataset.keterangan !== '-' ? btn.dataset.keterangan : '';

        const modal = new bootstrap.Modal(document.getElementById('modalEditJp'));
        modal.show();
    });
});
