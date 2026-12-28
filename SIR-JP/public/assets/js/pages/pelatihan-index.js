function updatePelatihanPerPage(val) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', val);
    window.location.href = url.toString();
}

function submitPelatihanSearch() {
    const val = document.getElementById('searchPelatihanInput')?.value || '';
    const url = new URL(window.location.href);
    if (val) {
        url.searchParams.set('search', val);
    } else {
        url.searchParams.delete('search');
    }
    window.location.href = url.toString();
}

document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('searchPelatihanInput')?.addEventListener('keypress', function (e) {
        if (e.key === 'Enter') {
            submitPelatihanSearch();
        }
    });

    const form = document.getElementById('formEditPelatihan');
    const baseUrl = form?.dataset.baseUrl || '/pelatihan';

    document.querySelectorAll('.edit-pelatihan-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            const nama = this.getAttribute('data-nama');
            const kategori = this.getAttribute('data-kategori') || '';

            document.getElementById('editNamaPelatihan').value = nama;
            document.getElementById('editJenisPelatihan').value = kategori;
            if (form) {
                form.action = `${baseUrl}/${id}`;
            }

            const modal = new bootstrap.Modal(document.getElementById('modalEditPelatihan'));
            modal.show();
        });
    });
});
