@extends('layouts.app')

@section('title', 'Nama Pelatihan')
@section('page_title', 'NAMA PELATIHAN')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-muted">Master Data</a></li>
    <li class="breadcrumb-item active text-dark fw-semibold" aria-current="page">Nama Pelatihan</li>
@endsection

@section('content')
<div class="container-fluid p-0">
    <div class="card border-0 shadow-sm" style="border-radius: 10px;">
        <div class="card-body p-4">
            <!-- Filter Jenis Pelatihan & Tambah Data Button Row -->
            <form method="GET" action="{{ route('pelatihan.index') }}" id="filterPelatihanForm" class="row g-3 align-items-center mb-4">
                <div class="col-12 col-md-5 d-flex gap-2 align-items-center">
                    <select name="kategori" class="form-select" style="font-size: 0.9rem;">
                        <option value="">Semua Jenis Pelatihan</option>
                        @foreach($kategoriOptions as $kat)
                            <option value="{{ $kat }}" {{ $kategori == $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-primary px-3 fw-semibold" style="background-color: #2563EB; height: 38px;">
                        Go
                    </button>
                    @if($kategori || $search || $status)
                        <a href="{{ route('pelatihan.index') }}" class="btn btn-light border d-inline-flex align-items-center" style="height: 38px;" title="Reset Filter">
                            <i class="bi bi-x-circle"></i>
                        </a>
                    @endif
                </div>
                <div class="col-12 col-md-auto ms-md-auto">
                    <button type="button"
                            class="btn text-white fw-semibold px-3 py-2 d-inline-flex align-items-center gap-2"
                            style="background-color: #0B1727; border-radius: 6px; font-size: 0.85rem;"
                            data-bs-toggle="modal" data-bs-target="#modalTambahPelatihan">
                        <i class="bi bi-plus-lg"></i>
                        <span>Tambah Data</span>
                    </button>
                </div>
            </form>

            <!-- Table Secondary Controls (Per Page & Search) -->
            <div class="row g-3 align-items-center mb-3">
                <div class="col-12 col-md-auto d-flex align-items-center gap-2">
                    <select name="per_page" class="form-select form-select-sm" style="width: 80px;" onchange="updatePelatihanPerPage(this.value)">
                        <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                        <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25</option>
                        <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                        <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                    </select>
                    <span class="text-muted small fw-medium text-nowrap">Data Per Halaman</span>
                </div>
                <div class="col-12 col-md-auto ms-md-auto d-flex align-items-center gap-2">
                    <label class="text-muted small fw-medium mb-0 text-nowrap">Pencarian :</label>
                    <div class="input-group input-group-sm" style="width: 250px;">
                        <input type="text" name="search" id="searchPelatihanInput" class="form-control" placeholder="Cari..." value="{{ $search }}">
                        @if($search)
                            <a href="{{ route('pelatihan.index', ['kategori' => $kategori]) }}" class="btn btn-outline-secondary">
                                <i class="bi bi-x"></i>
                            </a>
                        @endif
                        <button class="btn btn-outline-secondary" type="button" onclick="submitPelatihanSearch()">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="table-responsive">
                <table class="table align-middle mb-0" style="border-collapse: separate; border-spacing: 0;">
                    <thead>
                        <tr style="background-color: #3B5998; color: #FFFFFF;">
                            <th class="py-3 px-3 fw-semibold text-center" style="width: 60px; border-top-left-radius: 4px;">No</th>
                            <th class="py-3 px-3 fw-semibold">Nama Pelatihan</th>
                            <th class="py-3 px-3 fw-semibold" style="width: 180px;">Status</th>
                            <th class="py-3 px-3 fw-semibold text-center" style="width: 140px; border-top-right-radius: 4px;">Tools</th>
                        </tr>
                    </thead>
                    <tbody class="border-top-0">
                        @forelse($pelatihans as $index => $pel)
                            @php
                                $isActive = in_array($pel->status, ['Berjalan', 'Direncanakan']);
                            @endphp
                            <tr class="border-bottom">
                                <td class="text-center text-muted fw-medium py-3">
                                    {{ $pelatihans->firstItem() + $index }}
                                </td>
                                <td class="py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="d-flex align-items-center justify-content-center"
                                             style="width: 40px; height: 40px; background-color: #E0F2FE; border-radius: 6px; flex-shrink: 0; color: #0284C7;">
                                            <i class="bi bi-grid-fill fs-5"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.95rem;">
                                                {{ $pel->nama_pelatihan }}
                                            </div>
                                            <div class="text-muted small">
                                                {{ $pel->kategori ?? 'Pelatihan Fungsional' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3">
                                    <div class="form-check form-switch d-inline-flex align-items-center gap-2 m-0 p-0">
                                        <input class="form-check-input ms-0 js-status-toggle" type="checkbox" role="switch"
                                               style="cursor: pointer; width: 2.5rem; height: 1.25rem;"
                                               data-toggle-url="{{ url('pelatihan') }}/{{ $pel->id }}/toggle"
                                               data-label-selector=".status-label-pel-{{ $pel->id }}"
                                               data-success-message="Status pelatihan berhasil diperbarui"
                                               {{ $isActive ? 'checked' : '' }}>
                                        <label class="form-check-label small fw-semibold text-dark mb-0 status-label-pel-{{ $pel->id }}">
                                            {{ $isActive ? 'Active' : 'Nonaktif' }}
                                        </label>
                                    </div>
                                </td>
                                <td class="py-3 text-center">
                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                        <!-- Edit Button -->
                                        <button type="button"
                                                class="btn btn-sm d-inline-flex align-items-center justify-content-center edit-pelatihan-btn"
                                                style="width: 32px; height: 32px; background-color: #E0F2FE; border: none; border-radius: 6px; color: #0284C7;"
                                                data-id="{{ $pel->id }}"
                                                data-nama="{{ $pel->nama_pelatihan }}"
                                                data-kategori="{{ $pel->kategori }}"
                                                title="Edit Data">
                                            <i class="bi bi-pencil-square fs-6"></i>
                                        </button>

                                        <!-- View / Detail Button -->
                                        <a href="{{ route('pelatihan.show', $pel) }}"
                                           class="btn btn-sm d-inline-flex align-items-center justify-content-center"
                                           style="width: 32px; height: 32px; background-color: #E0F2FE; border: none; border-radius: 6px; color: #0284C7;"
                                           title="Detail Pelatihan">
                                            <i class="bi bi-search fs-6"></i>
                                        </a>

                                        <!-- Delete / Tong Sampah Button -->
                                        <button type="button" class="btn btn-sm d-inline-flex align-items-center justify-content-center"
                                                style="width: 32px; height: 32px; background-color: #FEE2E2; border: none; border-radius: 6px; color: #DC2626;"
                                                onclick="confirmDelete('delete-pel-form-{{ $pel->id }}', 'Hapus pelatihan {{ addslashes($pel->nama_pelatihan) }}?')"
                                                title="Hapus Data">
                                            <i class="bi bi-trash3 fs-6"></i>
                                        </button>
                                        <form id="delete-pel-form-{{ $pel->id }}" action="{{ route('pelatihan.destroy', $pel) }}" method="POST" class="d-none">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                    Tidak ada data pelatihan yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Footer Pagination -->
            <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
                <div class="text-muted small">
                    Menampilkan {{ $pelatihans->firstItem() ?? 0 }} s/d {{ $pelatihans->lastItem() ?? 0 }} dari <strong>{{ $pelatihans->total() }}</strong> data
                </div>
                <div>
                    {{ $pelatihans->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Data (Sesuai Template Simple) -->
<div class="modal fade" id="modalTambahPelatihan" tabindex="-1" aria-labelledby="modalTambahPelatihanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('pelatihan.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom py-3 px-4">
                    <h5 class="modal-title fw-bold text-dark fs-6" id="modalTambahPelatihanLabel">Tambah Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row mb-3 align-items-center">
                        <label for="tambahNamaPelatihan" class="col-sm-3 col-form-label fw-semibold small text-dark">Nama Pelatihan</label>
                        <div class="col-sm-9">
                            <input type="text" name="nama_pelatihan" id="tambahNamaPelatihan" class="form-control" placeholder="Nama Pelatihan" required>
                        </div>
                    </div>
                    <div class="row mb-4 align-items-center">
                        <label for="tambahJenisPelatihan" class="col-sm-3 col-form-label fw-semibold small text-dark">
                            Jenis Pelatihan <span class="text-danger">*</span>
                        </label>
                        <div class="col-sm-9">
                            <select name="kategori" id="tambahJenisPelatihan" class="form-select" required>
                                <option value="">~~ Pilih ~~</option>
                                @foreach($kategoriOptions as $kat)
                                    <option value="{{ $kat }}">{{ $kat }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="text-center d-flex justify-content-center gap-1">
                        <button type="submit" class="btn text-white fw-semibold px-4" style="background-color: #0B1727;">Save</button>
                        <button type="button" class="btn btn-primary fw-semibold px-4" style="background-color: #2563EB;" data-bs-dismiss="modal">Cancel</button>
                    </div>
                    <div class="mt-3 small text-muted">
                        <span class="text-danger">*</span> Harus diisi
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Data -->
<div class="modal fade" id="modalEditPelatihan" tabindex="-1" aria-labelledby="modalEditPelatihanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <form id="formEditPelatihan" method="POST" data-base-url="{{ url('pelatihan') }}">
                @csrf
                @method('PUT')
                <div class="modal-header border-bottom py-3 px-4">
                    <h5 class="modal-title fw-bold text-dark fs-6" id="modalEditPelatihanLabel">Edit Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row mb-3 align-items-center">
                        <label for="editNamaPelatihan" class="col-sm-3 col-form-label fw-semibold small text-dark">Nama Pelatihan</label>
                        <div class="col-sm-9">
                            <input type="text" name="nama_pelatihan" id="editNamaPelatihan" class="form-control" placeholder="Nama Pelatihan" required>
                        </div>
                    </div>
                    <div class="row mb-4 align-items-center">
                        <label for="editJenisPelatihan" class="col-sm-3 col-form-label fw-semibold small text-dark">
                            Jenis Pelatihan <span class="text-danger">*</span>
                        </label>
                        <div class="col-sm-9">
                            <select name="kategori" id="editJenisPelatihan" class="form-select" required>
                                <option value="">~~ Pilih ~~</option>
                                @foreach($kategoriOptions as $kat)
                                    <option value="{{ $kat }}">{{ $kat }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="text-center d-flex justify-content-center gap-1">
                        <button type="submit" class="btn text-white fw-semibold px-4" style="background-color: #0B1727;">Save</button>
                        <button type="button" class="btn btn-primary fw-semibold px-4" style="background-color: #2563EB;" data-bs-dismiss="modal">Cancel</button>
                    </div>
                    <div class="mt-3 small text-muted">
                        <span class="text-danger">*</span> Harus diisi
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ asset('assets/js/pages/pelatihan-index.js') }}?v={{ time() }}"></script>
@endpush
@endsection
