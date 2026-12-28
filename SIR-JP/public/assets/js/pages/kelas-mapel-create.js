    document.getElementById('selectPenyelenggaraMaster')?.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        const inp = document.getElementById('inputPenyelenggaraNama');
        if (inp && opt && opt.dataset.nama) {
            inp.value = opt.dataset.nama;
        }
    });

    // 1. Tambah / Hapus baris Buat Jadwal Mingguan secara dinamis tanpa submit form
    const jadwalBody = document.getElementById('jadwalMingguanBody');
    document.getElementById('addJadwalRowBtn')?.addEventListener('click', function () {
        const rows = jadwalBody.querySelectorAll('.jadwal-row');
        const newIdx = rows.length;
        const clone = rows[0].cloneNode(true);

        clone.querySelector('.row-num').textContent = newIdx + 1;
        clone.querySelectorAll('select').forEach(sel => {
            sel.name = sel.name.replace(/\[\d+\]/, `[${newIdx}]`);
            sel.selectedIndex = 0;
        });

        const actionCell = clone.querySelector('td:last-child');
        actionCell.innerHTML = `<button type="button" class="btn btn-sm btn-outline-danger remove-jadwal-row" title="Hapus Baris"><i class="bi bi-dash-lg"></i></button>`;
        jadwalBody.appendChild(clone);
    });

    jadwalBody?.addEventListener('click', function (e) {
        const removeBtn = e.target.closest('.remove-jadwal-row');
        if (!removeBtn) return;
        removeBtn.closest('.jadwal-row').remove();
        jadwalBody.querySelectorAll('.jadwal-row').forEach((tr, idx) => {
            tr.querySelector('.row-num').textContent = idx + 1;
            tr.querySelectorAll('select').forEach(sel => {
                sel.name = sel.name.replace(/\[\d+\]/, `[${idx}]`);
            });
        });
    });

    // 2. Tambah / Hapus baris Pengajar secara dinamis
    const pengajarBody = document.getElementById('pengajarCreateBody');
    document.getElementById('addPengajarRowBtn')?.addEventListener('click', function () {
        const rows = pengajarBody.querySelectorAll('.pengajar-row');
        const newIdx = rows.length;
        const clone = rows[0].cloneNode(true);

        clone.querySelector('.p-row-num').textContent = newIdx + 1;
        clone.querySelectorAll('select, input').forEach(el => {
            el.name = el.name.replace(/\[\d+\]/, `[${newIdx}]`);
            if (el.tagName === 'SELECT') el.selectedIndex = 0;
            if (el.classList.contains('pengajar-jp-input')) {
                el.value = document.getElementById('inputJp')?.value || 4;
            }
        });

        const actionCell = clone.querySelector('td:last-child');
        actionCell.innerHTML = `<button type="button" class="btn btn-sm btn-outline-danger remove-pengajar-row" title="Hapus Baris"><i class="bi bi-dash-lg"></i></button>`;
        pengajarBody.appendChild(clone);
    });

    pengajarBody?.addEventListener('click', function (e) {
        const removeBtn = e.target.closest('.remove-pengajar-row');
        if (!removeBtn) return;
        removeBtn.closest('.pengajar-row').remove();
        pengajarBody.querySelectorAll('.pengajar-row').forEach((tr, idx) => {
            tr.querySelector('.p-row-num').textContent = idx + 1;
            tr.querySelectorAll('select, input').forEach(el => {
                el.name = el.name.replace(/\[\d+\]/, `[${idx}]`);
            });
        });
    });

    // 2b. Tambah / Hapus baris Penyelenggara secara dinamis + toggle dropdown/manual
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
        if (!backBtn) return;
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
    });

    const penyelenggaraBody = document.getElementById('penyelenggaraCreateBody');
    document.addEventListener('click', function (e) {
        if (!e.target.closest('#addPenyelenggaraRowBtn') || !penyelenggaraBody) return;
        const rows = penyelenggaraBody.querySelectorAll('.penyelenggara-row');
        if (!rows.length) return;
        const newIdx = rows.length;
        const clone = rows[0].cloneNode(true);

        clone.querySelector('.pen-row-num').textContent = newIdx + 1;
        clone.querySelectorAll('select, input').forEach(el => {
            el.name = el.name.replace(/\[\d+\]/, `[${newIdx}]`);
            if (el.tagName === 'SELECT') el.selectedIndex = 0;
            else if (!el.classList.contains('penyelenggara-jp-input')) el.value = '';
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

        const btnCell = clone.querySelector('td:last-child');
        btnCell.innerHTML = '<button type="button" class="btn btn-sm btn-outline-danger remove-penyelenggara-row" title="Hapus Baris"><i class="bi bi-dash-lg"></i></button>';
        penyelenggaraBody.appendChild(clone);
        syncJadwalToPengajarDropdowns();
    });

    penyelenggaraBody?.addEventListener('click', function (e) {
        const removeBtn = e.target.closest('.remove-penyelenggara-row');
        if (!removeBtn) return;
        removeBtn.closest('.penyelenggara-row').remove();
        penyelenggaraBody.querySelectorAll('.penyelenggara-row').forEach((tr, idx) => {
            tr.querySelector('.pen-row-num').textContent = idx + 1;
            tr.querySelectorAll('select, input').forEach(el => {
                el.name = el.name.replace(/\[\d+\]/, `[${idx}]`);
            });
        });
    });

    // 3. Validasi Detail Kelas sebelum pindah ke tab Pengajar
    const btnDetail = document.getElementById('btnTabDetail');
    const btnPengajar = document.getElementById('btnTabPengajar');
    const paneDetail = document.getElementById('tabDetailPane');
    const panePengajar = document.getElementById('tabPengajarPane');

    function syncJadwalToPengajarDropdowns() {
        const jamSlots = [];
        jadwalBody.querySelectorAll('.jadwal-row').forEach(tr => {
            const mulai = tr.querySelector('.jadwal-mulai')?.value;
            const selesai = tr.querySelector('.jadwal-selesai')?.value;
            if (mulai || selesai) {
                jamSlots.push(`${mulai || ''} - ${selesai || ''}`.trim());
            }
        });

        pengajarBody.querySelectorAll('.pengajar-jam-select').forEach(sel => {
            const prev = sel.value;
            sel.innerHTML = '<option value="">-- Pilih --</option>';
            jamSlots.forEach(s => {
                const opt = document.createElement('option');
                opt.value = s;
                opt.textContent = s;
                if (prev === s) opt.selected = true;
                sel.appendChild(opt);
            });
        });

        penyelenggaraBody?.querySelectorAll('.penyelenggara-jam-select').forEach(sel => {
            const prev = sel.value;
            sel.innerHTML = '<option value="">-- Pilih --</option>';
            jamSlots.forEach(s => {
                const opt = document.createElement('option');
                opt.value = s;
                opt.textContent = s;
                if (prev === s) opt.selected = true;
                sel.appendChild(opt);
            });
        });

        const tglMulai = document.querySelector('input[name="tanggal_mulai"]')?.value || '';
        const tglSelesai = document.querySelector('input[name="tanggal_selesai"]')?.value || '';
        pengajarBody.querySelectorAll('.pengajar-tgl-mulai').forEach(inp => {
            if (!inp.value && tglMulai) inp.value = tglMulai;
        });
        pengajarBody.querySelectorAll('.pengajar-tgl-selesai').forEach(inp => {
            if (!inp.value && tglSelesai) inp.value = tglSelesai;
        });
        penyelenggaraBody?.querySelectorAll('.penyelenggara-tgl-mulai').forEach(inp => {
            if (!inp.value && tglMulai) inp.value = tglMulai;
        });
        penyelenggaraBody?.querySelectorAll('.penyelenggara-tgl-selesai').forEach(inp => {
            if (!inp.value && tglSelesai) inp.value = tglSelesai;
        });

        const defaultJp = document.getElementById('inputJp')?.value;
        if (defaultJp) {
            pengajarBody.querySelectorAll('.pengajar-jp-input').forEach(inp => {
                if (!inp.value) inp.value = defaultJp;
            });
            penyelenggaraBody?.querySelectorAll('.penyelenggara-jp-input').forEach(inp => {
                if (!inp.value) inp.value = defaultJp;
            });
        }
    }

    btnDetail?.addEventListener('click', function () {
        panePengajar.classList.add('d-none');
        paneDetail.classList.remove('d-none');
        btnDetail.classList.add('bg-white', 'text-dark', 'fw-semibold');
        btnDetail.classList.remove('bg-transparent', 'text-muted');
        btnPengajar.classList.remove('bg-white', 'text-dark', 'fw-semibold');
        btnPengajar.classList.add('bg-transparent', 'text-muted');
    });

    btnPengajar?.addEventListener('click', function () {
        syncJadwalToPengajarDropdowns();
        paneDetail.classList.add('d-none');
        panePengajar.classList.remove('d-none');
        btnPengajar.classList.add('bg-white', 'text-dark', 'fw-semibold');
        btnPengajar.classList.remove('bg-transparent', 'text-muted');
        btnDetail.classList.remove('bg-white', 'text-dark', 'fw-semibold');
        btnDetail.classList.add('bg-transparent', 'text-muted');
    });
