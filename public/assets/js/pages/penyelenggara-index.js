document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formEditPenyelenggara');
    const baseUrl = form?.dataset.baseUrl || '/penyelenggara';

    document.querySelectorAll('.edit-penyelenggara-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;
            document.getElementById('editPenNama').value = this.dataset.nama || '';
            document.getElementById('editPenNip').value = this.dataset.nip || '';
            const pangkatEl = document.getElementById('editPenPangkat');
            if (pangkatEl) pangkatEl.value = this.dataset.pangkat || '';
            document.getElementById('editPenJabatan').value = this.dataset.jabatan || '';
            document.getElementById('editPenInstansi').value = this.dataset.instansi || '';
            document.getElementById('editPenTelepon').value = this.dataset.telepon || '';
            document.getElementById('editPenEmail').value = this.dataset.email || '';

            if (form) {
                form.action = `${baseUrl}/${id}`;
            }

            const modal = new bootstrap.Modal(document.getElementById('modalEditPenyelenggara'));
            modal.show();
        });
    });
});
