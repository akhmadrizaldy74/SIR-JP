document.addEventListener('DOMContentLoaded', function () {
    const showJadwalBody = document.getElementById('showJadwalBody');
    const penShowBody = document.getElementById('penyelenggaraShowBody');

    document.addEventListener('change', function (e) {
        const sel = e.target.closest('.penyelenggara-select');
        if (!sel || sel.value !== '__MANUAL__') return;
        const wrap = sel.closest('.penyelenggara-combo-wrap');
        const manualWrap = wrap?.querySelector('.penyelenggara-manual-wrap');
        const manualInp = wrap?.querySelector('.penyelenggara-manual-input');
        if (manualWrap && manualInp) {
            sel.classList.add('d-none');
            sel.disabled = true;
            manualWrap.classList.remove('d-none');
            manualInp.disabled = false;
            manualInp.focus();
        }
    });

    document.addEventListener('click', function (e) {
        const backBtn = e.target.closest('.penyelenggara-back-btn');
        if (backBtn) {
            const wrap = backBtn.closest('.penyelenggara-combo-wrap');
            const sel = wrap?.querySelector('.penyelenggara-select');
            const manualWrap = wrap?.querySelector('.penyelenggara-manual-wrap');
            const manualInp = wrap?.querySelector('.penyelenggara-manual-input');
            if (sel && manualWrap && manualInp) {
                manualWrap.classList.add('d-none');
                manualInp.disabled = true;
                manualInp.value = '';
                sel.classList.remove('d-none');
                sel.disabled = false;
                sel.selectedIndex = 0;
            }
            return;
        }

        if (e.target.closest('#addPenyelenggaraShowRowBtn')) {
            if (!penShowBody) return;
            const rows = penShowBody.querySelectorAll('.penyelenggara-show-row');
            if (!rows.length) return;
            const newIdx = rows.length;
            const clone = rows[0].cloneNode(true);
            clone.querySelector('.pen-show-num').textContent = newIdx + 1;
            clone.querySelectorAll('select, input').forEach(function (el) {
                el.name = el.name.replace(/\[\d+\]/, `[${newIdx}]`);
                if (el.tagName === 'SELECT') el.selectedIndex = 0;
                else if (el.type !== 'number') el.value = '';
            });
            const sel = clone.querySelector('.penyelenggara-select');
            const manualWrap = clone.querySelector('.penyelenggara-manual-wrap');
            const manualInp = clone.querySelector('.penyelenggara-manual-input');
            if (sel && manualWrap && manualInp) {
                sel.classList.remove('d-none');
                sel.disabled = false;
                manualWrap.classList.add('d-none');
                manualInp.disabled = true;
            }
            clone.querySelector('td:last-child').innerHTML = '<button type="button" class="btn btn-sm btn-outline-danger remove-penyelenggara-show-row" title="Hapus Baris"><i class="bi bi-dash-lg"></i></button>';
            penShowBody.appendChild(clone);
            return;
        }

        const removePenBtn = e.target.closest('.remove-penyelenggara-show-row');
        if (removePenBtn && penShowBody) {
            removePenBtn.closest('.penyelenggara-show-row').remove();
            penShowBody.querySelectorAll('.penyelenggara-show-row').forEach(function (tr, idx) {
                tr.querySelector('.pen-show-num').textContent = idx + 1;
                tr.querySelectorAll('select, input').forEach(function (el) {
                    el.name = el.name.replace(/\[\d+\]/, `[${idx}]`);
                });
            });
            return;
        }

        if (e.target.closest('#addShowJadwalBtn') && showJadwalBody) {
            const rows = showJadwalBody.querySelectorAll('.show-jadwal-row');
            if (!rows.length) return;
            const newIdx = rows.length;
            const clone = rows[0].cloneNode(true);
            clone.querySelector('.show-row-num').textContent = newIdx + 1;
            clone.querySelectorAll('select').forEach(function (sel) {
                sel.name = sel.name.replace(/\[\d+\]/, `[${newIdx}]`);
                sel.selectedIndex = 0;
            });
            clone.querySelector('td:last-child').innerHTML = '<button type="button" class="btn btn-sm btn-outline-danger remove-show-jadwal-row" title="Hapus Baris"><i class="bi bi-dash-lg"></i></button>';
            showJadwalBody.appendChild(clone);
            return;
        }

        const removeJadwalBtn = e.target.closest('.remove-show-jadwal-row');
        if (removeJadwalBtn && showJadwalBody) {
            removeJadwalBtn.closest('.show-jadwal-row').remove();
            showJadwalBody.querySelectorAll('.show-jadwal-row').forEach(function (tr, idx) {
                tr.querySelector('.show-row-num').textContent = idx + 1;
                tr.querySelectorAll('select').forEach(function (sel) {
                    sel.name = sel.name.replace(/\[\d+\]/, `[${idx}]`);
                });
            });
        }
    });
});
