document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formEditAngkatan');
    const baseUrl = form?.dataset.baseUrl || '/angkatan';

    document.querySelectorAll('.edit-angkatan-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            document.getElementById('editAngNama').value = this.getAttribute('data-nama') || '';
            document.getElementById('editAngPelatihan').value = this.getAttribute('data-pelatihan') || '';
            document.getElementById('editAngMulai').value = this.getAttribute('data-mulai') || '';
            document.getElementById('editAngSelesai').value = this.getAttribute('data-selesai') || '';
            document.getElementById('editAngKeterangan').value = this.getAttribute('data-keterangan') || '';
            if (form) {
                form.action = `${baseUrl}/${id}`;
            }

            const modal = new bootstrap.Modal(document.getElementById('modalEditAngkatan'));
            modal.show();
        });
    });
});
