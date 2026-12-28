document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formEditRuangan');
    const baseUrl = form?.dataset.baseUrl || '/ruangan';

    document.querySelectorAll('.edit-ruangan-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            const nama = this.getAttribute('data-nama');
            const status = this.getAttribute('data-status') === '1';

            document.getElementById('editRuanganNama').value = nama;
            document.getElementById('editRuanganStatus').checked = status;
            if (form) {
                form.action = `${baseUrl}/${id}`;
            }

            const modal = new bootstrap.Modal(document.getElementById('modalEditRuangan'));
            modal.show();
        });
    });
});
