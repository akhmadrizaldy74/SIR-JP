document.addEventListener('DOMContentLoaded', function () {
    // 0. Chart Pengajar (LMS MOOC)
    const ctxPesertaLms = document.getElementById('chartJumlahPesertaLms');
    if (ctxPesertaLms) {
        new Chart(ctxPesertaLms, {
            type: 'bar',
            data: {
                labels: ['Pengantar Kerja PPPK', 'Pengawas Naker', 'Mediator HI', 'Instruktur', 'K3 Listrik'],
                datasets: [{
                    label: 'Jumlah Peserta',
                    data: [143, 112, 104, 98, 76],
                    backgroundColor: '#0284C7',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 50 }
                    }
                }
            }
        });
    }

    const ctxProsentaseLms = document.getElementById('chartProsentasePesertaLms');
    if (ctxProsentaseLms) {
        new Chart(ctxProsentaseLms, {
            type: 'doughnut',
            data: {
                labels: ['Pengantar Kerja', 'Pengawas Naker', 'Mediator HI', 'Instruktur', 'Lainnya'],
                datasets: [{
                    data: [35, 25, 20, 12, 8],
                    backgroundColor: ['#0284C7', '#10B981', '#F59E0B', '#6366F1', '#94A3B8'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                },
                cutout: '65%'
            }
        });
    }
    // 0.B Admin KMS & LMS Charts (Sesuai Gambar 2)
    const ctxViewKms = document.getElementById('chartJumlahViewKms');
    if (ctxViewKms) {
        new Chart(ctxViewKms, {
            type: 'bar',
            data: {
                labels: [
                    'Pelatihan Kepemimpinan Struktural',
                    'Pelatihan Dasar CPNS/PPPK',
                    'Pelatihan Vokasi & Produktivitas',
                    'Penempatan & Perluasan Naker',
                    'Pengawasan Ketenagakerjaan',
                    'Pengujian K3',
                    'Hubungan Industrial & Jamsos',
                    'Pelatihan SDM Aparatur',
                    'Pelatihan Teknis'
                ],
                datasets: [{
                    label: 'Total View KMS',
                    data: [445, 177, 3041, 2837, 5505, 2301, 5053, 7674, 1730],
                    backgroundColor: ['#2563EB', '#38BDF8', '#10B981', '#F97316', '#4F46E5', '#A855F7', '#06B6D4', '#EF4444', '#F59E0B'],
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value >= 1000 ? (value / 1000) + 'k' : value;
                            }
                        }
                    },
                    x: {
                        ticks: {
                            font: { size: 9 },
                            maxRotation: 45,
                            minRotation: 25
                        }
                    }
                }
            }
        });
    }

    const ctxPctViewKms = document.getElementById('chartProsentaseViewKms');
    if (ctxPctViewKms) {
        new Chart(ctxPctViewKms, {
            type: 'pie',
            data: {
                labels: [
                    'Pelatihan SDM Aparatur: 26.3 %',
                    'Pengawasan Ketenagakerjaan: 19.0 %',
                    'Hubungan Industrial & Jamsos: 17.5 %',
                    'Vokasi & Produktivitas: 10.5 %',
                    'Penempatan & Perluasan Naker: 10.2 %',
                    'Pengujian K3: 8.0 %',
                    'Pelatihan Teknis: 6.0 %',
                    'Kepemimpinan Struktural: 1.5 %',
                    'Dasar CPNS/PPPK: 0.6 %'
                ],
                datasets: [{
                    data: [26.3, 19.0, 17.5, 10.5, 10.2, 8.0, 6.0, 1.5, 0.6],
                    backgroundColor: ['#EF4444', '#4F46E5', '#06B6D4', '#10B981', '#F97316', '#A855F7', '#F59E0B', '#2563EB', '#38BDF8'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            font: { size: 9 },
                            boxWidth: 12
                        }
                    }
                }
            }
        });
    }

    const ctxPctPesertaLms = document.getElementById('chartProsentasePesertaLmsAdmin');
    if (ctxPctPesertaLms) {
        new Chart(ctxPctPesertaLms, {
            type: 'pie',
            data: {
                labels: [
                    'Hubungan Industrial & Jamsos: 33.1 %',
                    'Penempatan & Perluasan Naker: 26.5 %',
                    'Pengawasan Ketenagakerjaan: 21.1 %',
                    'Pengujian K3: 12.2 %',
                    'Vokasi & Produktivitas: 2.8 %',
                    'Instruktur: 2.5 %',
                    'SDM Aparatur: 1.4 %',
                    'Dasar CPNS/PPPK: 0.5 %'
                ],
                datasets: [{
                    data: [33.1, 26.5, 21.1, 12.2, 2.8, 2.5, 1.4, 0.5],
                    backgroundColor: ['#A855F7', '#10B981', '#F97316', '#2563EB', '#06B6D4', '#6366F1', '#EAB308', '#38BDF8'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            font: { size: 9 },
                            boxWidth: 12
                        }
                    }
                }
            }
        });
    }

    const ctxJmlPesertaLms = document.getElementById('chartJumlahPesertaLmsAdmin');
    if (ctxJmlPesertaLms) {
        new Chart(ctxJmlPesertaLms, {
            type: 'bar',
            data: {
                labels: [
                    'Dasar CPNS/PPPK',
                    'Vokasi & Produktivitas',
                    'Penempatan & Perluasan Naker',
                    'Pengawasan Ketenagakerjaan',
                    'Pengujian K3',
                    'Hubungan Industrial & Jamsos',
                    'SDM Aparatur',
                    'Pelatihan Teknis'
                ],
                datasets: [{
                    label: 'Total Peserta',
                    data: [23, 101, 1020, 810, 468, 1274, 55, 95],
                    backgroundColor: ['#2563EB', '#4F46E5', '#10B981', '#F97316', '#0284C7', '#A855F7', '#06B6D4', '#EF4444'],
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 500 }
                    },
                    x: {
                        ticks: {
                            font: { size: 9 },
                            maxRotation: 45,
                            minRotation: 25
                        }
                    }
                }
            }
        });
    }

    // 1. Chart Bar/Line Bulanan
    const ctxMonthly = document.getElementById('jpMonthlyChart');
    if (ctxMonthly) {
        new Chart(ctxMonthly, {
            type: 'bar',
            data: {
                labels: window.DashboardConfig?.chartLabels || [],
                datasets: [
                    {
                        label: 'JP Tatap Muka (A)',
                        data: window.DashboardConfig?.chartTatapMuka || [],
                        backgroundColor: '#2563EB',
                        borderRadius: 4,
                    },
                    {
                        label: 'JP Konversi (B)',
                        data: window.DashboardConfig?.chartKonversi || [],
                        backgroundColor: '#60A5FA',
                        borderRadius: 4,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + context.parsed.y + ' JP';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 10
                        }
                    }
                }
            }
        });
    }

    // 2. Donut Chart Status WI
    const ctxStatus = document.getElementById('wiStatusChart');
    if (ctxStatus) {
        new Chart(ctxStatus, {
            type: 'doughnut',
            data: {
                labels: ['Melebihi', 'Memenuhi', 'Belum Memenuhi'],
                datasets: [{
                    data: window.DashboardConfig?.wiStatusData || [0, 0, 0],
                    backgroundColor: ['#2563EB', '#16A34A', '#DC2626'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                cutout: '70%'
            }
        });
    }

    // ==============================================================
    // PAGINATION INTERAKTIF: STATISTIK PELATIHAN (DROPDOWN 5 / 10 / DLL)
    // ==============================================================
    const rows = Array.from(document.querySelectorAll('.pelatihan-stat-row'));
    const selectPerPage = document.getElementById('selectPelatihanPerPage');
    const tableInfo = document.getElementById('pelatihanTableInfo');
    const paginationList = document.getElementById('pelatihanPaginationList');

    if (rows.length > 0 && selectPerPage && paginationList) {
        let currentPage = 1;
        // Default 5 baris sesuai permintaan user
        let perPageSetting = localStorage.getItem('kclc_pelatihan_per_page');
        let perPage = 5;
        if (['5', '10', '25', '50'].includes(String(perPageSetting))) {
            perPage = parseInt(perPageSetting);
            selectPerPage.value = String(perPage);
        } else {
            perPage = 5;
            selectPerPage.value = '5';
        }

        function renderPelatihanTable() {
            const totalRows = rows.length;
            const effectivePerPage = perPage;
            const totalPages = effectivePerPage > 0 ? Math.ceil(totalRows / effectivePerPage) : 1;

            if (currentPage > totalPages) {
                currentPage = totalPages;
            }
            if (currentPage < 1) {
                currentPage = 1;
            }

            const startIdx = (currentPage - 1) * effectivePerPage;
            const endIdx = effectivePerPage === totalRows ? totalRows : Math.min(startIdx + effectivePerPage, totalRows);

            // Tampilkan / Sembunyikan baris
            rows.forEach((row, index) => {
                if (index >= startIdx && index < endIdx) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });

            // Update keterangan info
            if (tableInfo) {
                if (totalRows === 0) {
                    tableInfo.textContent = 'Tidak ada data';
                } else {
                    tableInfo.textContent = `Menampilkan ${startIdx + 1} s/d ${endIdx} dari ${totalRows} data`;
                }
            }

            // Render tombol navigasi pagination (dengan windowing ellipsis agar rapi & tidak meluber)
            paginationList.innerHTML = '';
            if (totalPages <= 1) {
                return;
            }

            // Tombol Prev
            const prevLi = document.createElement('li');
            prevLi.className = `page-item ${currentPage === 1 ? 'disabled' : ''}`;
            prevLi.innerHTML = `<button type="button" class="page-link py-1 px-2.5 text-dark small" style="border-radius: 4px; border: 1px solid #E2E8F0; min-height: 28px;" ${currentPage === 1 ? 'disabled' : ''}>Prev</button>`;
            prevLi.addEventListener('click', (e) => {
                e.preventDefault();
                if (currentPage > 1) {
                    currentPage--;
                    renderPelatihanTable();
                }
            });
            paginationList.appendChild(prevLi);

            // Algoritma Range Windowing (Maksimal 7-8 tombol agar tidak meluber)
            function getPaginationRange(current, total) {
                if (total <= 7) {
                    return Array.from({ length: total }, (_, i) => i + 1);
                }
                if (current <= 4) {
                    return [1, 2, 3, 4, 5, '...', total];
                }
                if (current >= total - 3) {
                    return [1, '...', total - 4, total - 3, total - 2, total - 1, total];
                }
                return [1, '...', current - 1, current, current + 1, '...', total];
            }

            const range = getPaginationRange(currentPage, totalPages);

            range.forEach(item => {
                const pageLi = document.createElement('li');
                if (item === '...') {
                    pageLi.className = 'page-item disabled';
                    pageLi.innerHTML = `<span class="page-link py-1 px-2 text-muted border-0 bg-transparent small fw-bold">...</span>`;
                } else {
                    const isActive = (item === currentPage);
                    pageLi.className = `page-item ${isActive ? 'active' : ''}`;
                    pageLi.innerHTML = `<button type="button" class="page-link py-1 px-2.5 small fw-semibold" style="border-radius: 4px; min-width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; ${isActive ? 'background-color: #0B1727; border-color: #0B1727; color: #FFFFFF;' : 'border: 1px solid #E2E8F0; color: #1E293B;'}">${item}</button>`;
                    pageLi.addEventListener('click', (e) => {
                        e.preventDefault();
                        if (currentPage !== item) {
                            currentPage = item;
                            renderPelatihanTable();
                        }
                    });
                }
                paginationList.appendChild(pageLi);
            });

            // Tombol Next
            const nextLi = document.createElement('li');
            nextLi.className = `page-item ${currentPage === totalPages ? 'disabled' : ''}`;
            nextLi.innerHTML = `<button type="button" class="page-link py-1 px-2.5 text-dark small" style="border-radius: 4px; border: 1px solid #E2E8F0; min-height: 28px;" ${currentPage === totalPages ? 'disabled' : ''}>Next</button>`;
            nextLi.addEventListener('click', (e) => {
                e.preventDefault();
                if (currentPage < totalPages) {
                    currentPage++;
                    renderPelatihanTable();
                }
            });
            paginationList.appendChild(nextLi);
        }

        selectPerPage.addEventListener('change', function() {
            perPage = parseInt(this.value) || 5;
            localStorage.setItem('kclc_pelatihan_per_page', String(perPage));
            currentPage = 1;
            renderPelatihanTable();
        });

        // Inisialisasi awal
        renderPelatihanTable();
    }
});
