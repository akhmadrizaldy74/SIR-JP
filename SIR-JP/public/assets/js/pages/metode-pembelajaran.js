document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formEditMetode');
    const baseUrl = form?.dataset.baseUrl || '/metode-pembelajaran';

    document.querySelectorAll('.edit-metode-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            const nama = this.getAttribute('data-nama');
            const keterangan = this.getAttribute('data-keterangan') || '';

            document.getElementById('editMetodeNama').value = nama;
            document.getElementById('editMetodeKeterangan').value = keterangan;
            if (form) {
                form.action = `${baseUrl}/${id}`;
            }

            const modal = new bootstrap.Modal(document.getElementById('modalEditMetode'));
            modal.show();
        });
    });
});
