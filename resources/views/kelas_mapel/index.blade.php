@extends('layouts.app')

@section('title', 'Kelas Mapel')
@section('page_title', 'KELAS MAPEL')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-muted">kelasmapel</a></li>
    <li class="breadcrumb-item active text-dark fw-semibold" aria-current="page">Kelas mapel</li>
@endsection

@section('content')
<div class="container-fluid p-0">
    <div class="card border-0 shadow-sm" style="border-radius: 10px;">
        <div class="card-body p-4">
            <!-- Top Filter Angkatan & Tambah Data Row -->
            <form method="GET" action="{{ route('kelas-mapel.index') }}" id="filterKelasMapelForm" class="row g-3 align-items-center mb-4">
                <div class="col-12 col-md-5 d-flex gap-2 align-items-center">
                    <select name="angkatan_id" class="form-select" style="font-size: 0.9rem;">
                        <option value="">~~ Semua Angkatan ~~</option>
                        @foreach($angkatans as $ang)
                            <option value="{{ $ang->id }}" {{ $angkatanId == $ang->id ? 'selected' : '' }}>
                                {{ $ang->nomor_angkatan }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-primary px-3 fw-semibold" style="background-color: #2563EB; height: 38px;">
                        Go
                    </button>
                    @if($angkatanId || $search)
                        <a href="{{ route('kelas-mapel.index') }}" class="btn btn-light border d-inline-flex align-items-center" style="height: 38px;" title="Reset Filter">
                            <i class="bi bi-x-circle"></i>
                        </a>
                    @endif
                </div>
                <div class="col-12 col-md-auto ms-md-auto d-flex flex-wrap gap-2">
                    <button type="button"
                            class="btn btn-success fw-semibold px-3 py-2 d-inline-flex align-items-center gap-2"
                            style="border-radius: 6px; font-size: 0.85rem;"
                            data-bs-toggle="modal" data-bs-target="#importKelasModal">
                        <i class="bi bi-file-earmark-excel"></i>
                        <span>Import Excel (s.d Pengajar)</span>
                    </button>
                    <a href="{{ route('kelas-mapel.create') }}"
                       class="btn text-white fw-semibold px-3 py-2 d-inline-flex align-items-center gap-2"
                       style="background-color: #0B1727; border-radius: 6px; font-size: 0.85rem;">
                        <span>Tambah Data</span>
                    </a>
                </div>
            </form>

            <!-- Secondary Controls (Per Page & Pencarian) -->
            <div class="row g-3 align-items-center mb-3">
                <div class="col-12 col-md-auto d-flex align-items-center gap-2">
                    <select name="per_page" class="form-select form-select-sm" style="width: 80px;" onchange="updateKelasPerPage(this.value)">
                        <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                        <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25</option>
                        <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                        <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                    </select>
                    <span class="text-muted small fw-medium text-nowrap">Data Per Halaman</span>
                </div>
                <div class="col-12 col-md-auto ms-md-auto d-flex align-items-center gap-2">
                    <label class="text-muted small fw-medium mb-0 text-nowrap">Pencarian :</label>
                    <div class="input-group input-group-sm" style="width: 240px;">
                        <input type="text" id="searchKelasInput" class="form-control" placeholder="Cari..." value="{{ $search }}">
                        @if($search)
                            <a href="{{ route('kelas-mapel.index', ['angkatan_id' => $angkatanId]) }}" class="btn btn-outline-secondary">
                                <i class="bi bi-x"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="table-responsive">
                <table class="table align-middle mb-0" style="border-collapse: separate; border-spacing: 0;">
                    <thead>
                        <tr style="background-color: #3B5998; color: #FFFFFF;">
                            <th class="py-3 px-3 fw-semibold text-center" style="width: 60px; border-top-left-radius: 4px;">No</th>
                            <th class="py-3 px-3 fw-semibold">Nama kelas</th>
                            <th class="py-3 px-3 fw-semibold" style="width: 110px;">Kurikulum</th>
                            <th class="py-3 px-3 fw-semibold">Nama Pelatihan</th>
                            <th class="py-3 px-3 fw-semibold">Mata Pelatihan</th>
                            <th class="py-3 px-3 fw-semibold text-center" style="width: 110px; border-top-right-radius: 4px;">Tools</th>
                        </tr>
                    </thead>
                    <tbody class="border-top-0">
                        @forelse($kelasMapels as $index => $km)
                            <tr class="border-bottom">
                                <td class="text-center text-muted fw-medium py-3">
                                    {{ $kelasMapels->firstItem() + $index }}
                                </td>
                                <td class="py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="d-flex align-items-center justify-content-center"
                                             style="width: 40px; height: 40px; background-color: #E0F2FE; border-radius: 6px; flex-shrink: 0; color: #0284C7;">
                                            <i class="bi bi-grid-fill fs-5"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.92rem;">
                                                {{ $km->nama_kelas }}
                                            </div>
                                            <div class="text-muted small">
                                                {{ $km->angkatan->nomor_angkatan ?? '-' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 text-dark fw-medium">
                                    {{ $km->kurikulum }}
                                </td>
                                <td class="py-3 text-dark small">
                                    {{ $km->pelatihan->nama_pelatihan ?? '-' }}
                                </td>
                                <td class="py-3 text-dark small">
                                    {{ $km->mataPelatihan->nama_mata_pelatihan ?? '-' }}
                                </td>
                                <td class="py-3 text-center">
                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                        <a href="{{ route('kelas-mapel.show', ['kelas_mapel' => $km->id, 'tab' => 'detail']) }}"
                                           class="btn btn-sm d-inline-flex align-items-center justify-content-center"
                                           style="width: 32px; height: 32px; background-color: #F1F5F9; border: none; border-radius: 6px; color: #475569;"
                                           title="Edit / Kelola Kelas">
                                            <i class="bi bi-pencil-square fs-6"></i>
                                        </a>
                                        <button type="button"
                                                class="btn btn-sm d-inline-flex align-items-center justify-content-center"
                                                style="width: 32px; height: 32px; background-color: #FEE2E2; border: none; border-radius: 6px; color: #DC2626;"
                                                title="Hapus Data"
                                                onclick="confirmDelete('del-km-{{ $km->id }}', 'Hapus kelas {{ addslashes($km->nama_kelas) }}?')">
                                            <i class="bi bi-trash3 fs-6"></i>
                                        </button>
                                        <form id="del-km-{{ $km->id }}" action="{{ route('kelas-mapel.destroy', $km->id) }}" method="POST" class="d-none">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                    Belum ada data Kelas Mapel.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($kelasMapels->hasPages())
                <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
                    <div class="text-muted small">
                        Menampilkan {{ $kelasMapels->firstItem() ?? 0 }} s/d {{ $kelasMapels->lastItem() ?? 0 }} dari <strong>{{ $kelasMapels->total() }}</strong> data
                    </div>
                    <div>
                        {{ $kelasMapels->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal Import Excel Kelas & Pengajar -->
<div class="modal fade" id="importKelasModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-file-earmark-excel text-success me-2"></i>Import Kelas &amp; Pengajar (Excel)
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('kelas-mapel.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <p class="text-muted small mb-3">
                        Unggah file Excel untuk mengimpor data <strong>Pelatihan, Angkatan, Mata Pelatihan, Kelas, Penyelenggara</strong> sekaligus menugaskan <strong>Pengajar &amp; Perannya</strong> langsung ke sistem.
                    </p>
                    <div class="mb-3">
                        <a href="{{ route('kelas-mapel.template') }}" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-download me-1"></i> Unduh Template Excel (.xlsx)
                        </a>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Pilih File Excel (.xlsx / .xls / .csv) <span class="text-danger">*</span></label>
                        <input type="file" name="file" class="form-control form-control-sm" accept=".xlsx,.xls,.csv" required>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm px-3">
                        <i class="bi bi-upload me-1"></i> Import Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function updateKelasPerPage(val) {
        const url = new URL(window.location.href);
        url.searchParams.set('per_page', val);
        window.location.href = url.toString();
    }

    document.getElementById('searchKelasInput')?.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const url = new URL(window.location.href);
            if (this.value) {
                url.searchParams.set('search', this.value);
            } else {
                url.searchParams.delete('search');
            }
            window.location.href = url.toString();
        }
    });
</script>
@endpush
@endsection
