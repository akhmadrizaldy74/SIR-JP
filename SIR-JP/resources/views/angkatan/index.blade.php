@extends('layouts.app')

@section('title', 'Angkatan')
@section('page_title', 'ANGKATAN')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-muted">Data Kelas</a></li>
    <li class="breadcrumb-item active text-dark fw-semibold" aria-current="page">Angkatan</li>
@endsection

@section('content')
<div class="container-fluid p-0">
    <div class="card border-0 shadow-sm" style="border-radius: 10px;">
        <div class="card-body p-4">
            <!-- Header Row with Tambah Data Button -->
            <div class="d-flex justify-content-end align-items-center mb-3">
                <button type="button" class="btn text-white fw-semibold px-3 py-2 d-inline-flex align-items-center gap-2"
                        style="background-color: #0B1727; border-radius: 6px; font-size: 0.85rem;"
                        data-bs-toggle="modal" data-bs-target="#modalTambahAngkatan">
                    <span>Tambah Data</span>
                </button>
            </div>

            <!-- Filter & Search Row -->
            <form method="GET" action="{{ route('angkatan.index') }}" id="filterAngkatanForm" class="row g-3 align-items-center mb-3">
                <div class="col-12 col-md-auto d-flex align-items-center gap-2">
                    <select name="per_page" class="form-select form-select-sm" style="width: 80px;" onchange="document.getElementById('filterAngkatanForm').submit()">
                        <option value="10" {{ ($perPage ?? 10) == 10 ? 'selected' : '' }}>10</option>
                        <option value="25" {{ ($perPage ?? 10) == 25 ? 'selected' : '' }}>25</option>
                        <option value="50" {{ ($perPage ?? 10) == 50 ? 'selected' : '' }}>50</option>
                        <option value="100" {{ ($perPage ?? 10) == 100 ? 'selected' : '' }}>100</option>
                    </select>
                    <span class="text-muted small fw-medium text-nowrap">Data Per Halaman</span>
                </div>
                <div class="col-12 col-md-auto ms-md-auto d-flex align-items-center gap-2">
                    <label class="text-muted small fw-medium mb-0 text-nowrap">Pencarian :</label>
                    <div class="input-group input-group-sm" style="width: 240px;">
                        <input type="text" name="search" class="form-control" placeholder="Cari..." value="{{ $search }}">
                        @if($search)
                            <a href="{{ route('angkatan.index') }}" class="btn btn-outline-secondary">
                                <i class="bi bi-x"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            <!-- Table -->
            <div class="table-responsive">
                <table class="table align-middle mb-0" style="border-collapse: separate; border-spacing: 0;">
                    <thead>
                        <tr style="background-color: #3B5998; color: #FFFFFF;">
                            <th class="py-3 px-3 fw-semibold text-center" style="width: 60px; border-top-left-radius: 4px;">No</th>
                            <th class="py-3 px-3 fw-semibold">Angkatan</th>
                            <th class="py-3 px-3 fw-semibold">Nama Pelatihan</th>
                            <th class="py-3 px-3 fw-semibold text-center" style="width: 140px; border-top-right-radius: 4px;">Tools</th>
                        </tr>
                    </thead>
                    <tbody class="border-top-0">
                        @forelse($angkatans as $index => $ang)
                            <tr class="border-bottom">
                                <td class="text-center text-muted fw-medium py-3">
                                    {{ $angkatans->firstItem() + $index }}
                                </td>
                                <td class="py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="d-flex align-items-center justify-content-center"
                                             style="width: 40px; height: 40px; background-color: #E0F2FE; border-radius: 6px; flex-shrink: 0; color: #0284C7;">
                                            <i class="bi bi-grid-fill fs-5"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.92rem;">
                                                {{ $ang->nomor_angkatan }}
                                            </div>
                                            <div class="text-muted small">
                                                {{ $ang->tanggal_mulai?->format('d/m/Y') ?? '-' }} s.d {{ $ang->tanggal_selesai?->format('d/m/Y') ?? '-' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 text-dark small">
                                    {{ $ang->pelatihan->nama_pelatihan ?? '-' }}
                                </td>
                                <td class="py-3 text-center">
                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                        <!-- Edit Button -->
                                        <button type="button"
                                                class="btn btn-sm d-inline-flex align-items-center justify-content-center edit-angkatan-btn"
                                                style="width: 32px; height: 32px; background-color: #F1F5F9; border: none; border-radius: 6px; color: #475569;"
                                                data-id="{{ $ang->id }}"
                                                data-nama="{{ $ang->nomor_angkatan }}"
                                                data-pelatihan="{{ $ang->pelatihan_id }}"
                                                data-mulai="{{ $ang->tanggal_mulai?->format('Y-m-d') }}"
                                                data-selesai="{{ $ang->tanggal_selesai?->format('Y-m-d') }}"
                                                data-keterangan="{{ $ang->keterangan }}"
                                                title="Edit Data">
                                            <i class="bi bi-pencil-square fs-6"></i>
                                        </button>

                                        <!-- Delete Button -->
                                        <button type="button"
                                                class="btn btn-sm d-inline-flex align-items-center justify-content-center"
                                                style="width: 32px; height: 32px; background-color: #FEE2E2; border: none; border-radius: 6px; color: #DC2626;"
                                                onclick="confirmDelete('delete-ang-{{ $ang->id }}', 'Hapus angkatan {{ addslashes($ang->nomor_angkatan) }}?')"
                                                title="Hapus Data">
                                            <i class="bi bi-trash3 fs-6"></i>
                                        </button>
                                        <form id="delete-ang-{{ $ang->id }}" action="{{ route('angkatan.destroy', $ang) }}" method="POST" class="d-none">
                                            @csrf
                                            @method('DELETE')
                                        </form>

                                        <!-- Detail Button -->
                                        <a href="{{ route('angkatan.show', $ang) }}"
                                           class="btn btn-sm d-inline-flex align-items-center justify-content-center"
                                           style="width: 32px; height: 32px; background-color: #E0F2FE; border: none; border-radius: 6px; color: #0284C7;"
                                           title="Detail Angkatan">
                                            <i class="bi bi-search fs-6"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                    Belum ada data Angkatan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($angkatans->hasPages())
                <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
                    <div class="text-muted small">
                        Menampilkan {{ $angkatans->firstItem() ?? 0 }} s/d {{ $angkatans->lastItem() ?? 0 }} dari <strong>{{ $angkatans->total() }}</strong> data
                    </div>
                    <div>
                        {{ $angkatans->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal Tambah Data (Sesuai Gambar Referensi) -->
<div class="modal fade" id="modalTambahAngkatan" tabindex="-1" aria-labelledby="modalTambahAngkatanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('angkatan.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom py-3 px-4">
                    <h5 class="modal-title fw-bold text-dark fs-6" id="modalTambahAngkatanLabel">Tambah Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row mb-3 align-items-center">
                        <label class="col-sm-3 col-form-label fw-semibold small text-dark">
                            Nama Angkatan <span class="text-danger">*</span>
                        </label>
                        <div class="col-sm-9">
                            <input type="text" name="nomor_angkatan" class="form-control" required>
                        </div>
                    </div>

                    <div class="row mb-3 align-items-center">
                        <label class="col-sm-3 col-form-label fw-semibold small text-dark">
                            Nama Pelatihan <span class="text-danger">*</span>
                        </label>
                        <div class="col-sm-9">
                            <select name="pelatihan_id" class="form-select" required>
                                <option value="">~~ Pilih ~~</option>
                                @foreach($pelatihans as $p)
                                    <option value="{{ $p->id }}">{{ $p->nama_pelatihan }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3 align-items-center">
                        <label class="col-sm-3 col-form-label fw-semibold small text-dark">Tgl Awal Pelatihan</label>
                        <div class="col-sm-9">
                            <input type="date" name="tanggal_mulai" class="form-control">
                        </div>
                    </div>

                    <div class="row mb-3 align-items-center">
                        <label class="col-sm-3 col-form-label fw-semibold small text-dark">Tgl Akhir Pelatihan</label>
                        <div class="col-sm-9">
                            <input type="date" name="tanggal_selesai" class="form-control">
                        </div>
                    </div>

                    <div class="row mb-4">
                        <label class="col-sm-3 col-form-label fw-semibold small text-dark">Keterangan</label>
                        <div class="col-sm-9">
                            <textarea name="keterangan" class="form-control" rows="3" placeholder="Keterangan"></textarea>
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
<div class="modal fade" id="modalEditAngkatan" tabindex="-1" aria-labelledby="modalEditAngkatanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <form id="formEditAngkatan" method="POST" data-base-url="{{ url('angkatan') }}">
                @csrf
                @method('PUT')
                <div class="modal-header border-bottom py-3 px-4">
                    <h5 class="modal-title fw-bold text-dark fs-6" id="modalEditAngkatanLabel">Edit Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row mb-3 align-items-center">
                        <label class="col-sm-3 col-form-label fw-semibold small text-dark">
                            Nama Angkatan <span class="text-danger">*</span>
                        </label>
                        <div class="col-sm-9">
                            <input type="text" name="nomor_angkatan" id="editAngNama" class="form-control" required>
                        </div>
                    </div>

                    <div class="row mb-3 align-items-center">
                        <label class="col-sm-3 col-form-label fw-semibold small text-dark">
                            Nama Pelatihan <span class="text-danger">*</span>
                        </label>
                        <div class="col-sm-9">
                            <select name="pelatihan_id" id="editAngPelatihan" class="form-select" required>
                                <option value="">~~ Pilih ~~</option>
                                @foreach($pelatihans as $p)
                                    <option value="{{ $p->id }}">{{ $p->nama_pelatihan }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3 align-items-center">
                        <label class="col-sm-3 col-form-label fw-semibold small text-dark">Tgl Awal Pelatihan</label>
                        <div class="col-sm-9">
                            <input type="date" name="tanggal_mulai" id="editAngMulai" class="form-control">
                        </div>
                    </div>

                    <div class="row mb-3 align-items-center">
                        <label class="col-sm-3 col-form-label fw-semibold small text-dark">Tgl Akhir Pelatihan</label>
                        <div class="col-sm-9">
                            <input type="date" name="tanggal_selesai" id="editAngSelesai" class="form-control">
                        </div>
                    </div>

                    <div class="row mb-4">
                        <label class="col-sm-3 col-form-label fw-semibold small text-dark">Keterangan</label>
                        <div class="col-sm-9">
                            <textarea name="keterangan" id="editAngKeterangan" class="form-control" rows="3" placeholder="Keterangan"></textarea>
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
<script src="{{ asset('assets/js/pages/angkatan-index.js') }}?v={{ time() }}"></script>
@endpush
@endsection
