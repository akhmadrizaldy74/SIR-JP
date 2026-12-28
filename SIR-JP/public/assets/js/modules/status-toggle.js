/**
 * Global Status Toggle Switch Handler
 * Usage on any <input type="checkbox" class="form-check-input js-status-toggle">:
 *   data-toggle-url="/resource/{id}/toggle"
 *   data-label-selector=".status-label-{id}" (optional)
 *   data-success-message="Status berhasil diperbarui" (optional)
 */
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    document.querySelectorAll('.js-status-toggle').forEach(function (toggle) {
        toggle.addEventListener('change', function () {
            const url = this.dataset.toggleUrl;
            if (!url) return;

            const checked = this.checked;
            const labelSelector = this.dataset.labelSelector;
            const labelEl = labelSelector ? document.querySelector(labelSelector) : null;
            const defaultMsg = this.dataset.successMessage || 'Status berhasil diperbarui';

            fetch(url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            })
            .then(function (res) {
                return res.json();
            })
            .then(function (data) {
                if (data.success) {
                    const active = typeof data.is_active !== 'undefined'
                        ? Boolean(data.is_active)
                        : (typeof data.is_aktif !== 'undefined' ? Boolean(data.is_aktif) : checked);

                    if (labelEl) {
                        labelEl.textContent = active ? 'Active' : 'Nonaktif';
                    }

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Informasi !',
                            text: data.message || defaultMsg,
                            showCloseButton: true,
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#183B65',
                        });
                    }
                } else {
                    toggle.checked = !checked;
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Error', data.message || 'Gagal memperbarui status', 'error');
                    }
                }
            })
            .catch(function () {
                toggle.checked = !checked;
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Error', 'Gagal memperbarui status', 'error');
                }
            });
        });
    });
});
