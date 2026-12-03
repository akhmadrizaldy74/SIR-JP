@extends('layouts.app')

@section('title', 'Data Penyelenggara')
@section('page_title', 'Data Penyelenggara')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Data Penyelenggara</li>
@endsection

@section('page_actions')
    <button type="button" class="btn btn-navy d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalTambahPenyelenggara">
        <i class="bi bi-plus-circle"></i>
        <span>Tambah Penyelenggara</span>
    </button>
@endsection

@section('content')
<div class="card-custom">
    <div class="card-custom-header">
        <h5 class="card-custom-title">
            <i class="bi bi-people-fill text-primary"></i> Daftar Penyelenggara
        </h5>
        <form method="GET" action="{{ route('penyelenggara.index') }}" class="d-flex flex-wrap gap-2">
            <select name="status" class="form-select form-select-sm" style="width: 140px;" onchange="this.form.submit()">
                <option value="">-- Semua Status --</option>
                <option value="Aktif" {{ $status == 'Aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="Nonaktif" {{ $status == 'Nonaktif' ? 'selected' : '' }}>Nonaktif</option>
            </select>
            <div class="input-group input-group-sm" style="width: 240px;">
                <input type="text" name="search" class="form-control" placeholder="Cari nama, NIP, instansi..." value="{{ $search }}">
                <button class="btn btn-navy" type="submit"><i class="bi bi-search"></i></button>
                @if($search || $status)
                    <a href="{{ route('penyelenggara.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th style="width: 50px;">No.</th>
                    <th>Nama &amp; NIP</th>
                    <th>Jabatan</th>
                    <th>Instansi / Unit Kerja</th>
                    <th>Kontak</th>
                    <th class="text-center">Status</th>
                    <th class="text-center" style="width: 120px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($penyelenggaras as $index => $item)
                    <tr>
                        <td>{{ $penyelenggaras->firstItem() + $index }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $item->nama }}</div>
                            <div class="text-muted small">NIP. {{ $item->nip ?: '-' }}</div>
                        </td>
                        <td>{{ $item->jabatan ?: '-' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $item->instansi ?: '-' }}</span></td>
                        <td>
                            <div class="small">
                                <div><i class="bi bi-telephone me-1 text-primary"></i>{{ $item->nomor_telepon ?: '-' }}</div>
                                @if($item->email)
                                    <div><i class="bi bi-envelope me-1 text-secondary"></i>{{ $item->email }}</div>
                                @endif
                            </div>
                        </td>
                        <td class="text-center">
                            @php $isActive = $item->status === 'Aktif'; @endphp
                            <div class="form-check form-switch d-inline-flex align-items-center gap-2 m-0 p-0">
                                <input class="form-check-input ms-0 js-status-toggle" type="checkbox" role="switch"
                                       style="cursor: pointer; width: 2.5rem; height: 1.25rem;"
                                       data-toggle-url="{{ route('penyelenggara.toggle', $item->id) }}"
                                       data-label-selector=".status-label-pen-{{ $item->id }}"
                                       data-success-message="Status Penyelenggara berhasil diperbarui"
                                       {{ $isActive ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold text-dark mb-0 status-label-pen-{{ $item->id }}">
                                    {{ $isActive ? 'Active' : 'Nonaktif' }}
                                </label>
                            </div>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-outline-warning edit-penyelenggara-btn"
                                        title="Edit Data"
                                        data-id="{{ $item->id }}"
                                        data-nama="{{ $item->nama }}"
                                        data-nip="{{ $item->nip }}"
                                        data-jabatan="{{ $item->jabatan }}"
                                        data-instansi="{{ $item->instansi }}"
                                        data-telepon="{{ $item->nomor_telepon }}"
                                        data-email="{{ $item->email }}"
                                        data-status="{{ $item->status }}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button type="button" class="btn btn-outline-danger" title="Hapus Data"
                                        onclick="confirmDelete('delete-pen-{{ $item->id }}', 'Hapus data Penyelenggara {{ $item->nama }}?')">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                            <form id="delete-pen-{{ $item->id }}" action="{{ route('penyelenggara.destroy', $item->id) }}" method="POST" class="d-none">
                                @csrf
                                @method('DELETE')
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                            Belum ada data Penyelenggara.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($penyelenggaras->hasPages())
        <div class="table-pagination-footer">
            <span class="text-muted small">
                Menampilkan {{ $penyelenggaras->firstItem() }} - {{ $penyelenggaras->lastItem() }} dari {{ $penyelenggaras->total() }} data
            </span>
            <div>{{ $penyelenggaras->links() }}</div>
        </div>
    @endif
</div>

<!-- Modal Tambah Penyelenggara -->
<div class="modal fade" id="modalTambahPenyelenggara" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('penyelenggara.store') }}" method="POST">
                @csrf
                <div class="modal-header text-white" style="background-color: #0B1727;">
                    <h5 class="modal-title fw-semibold fs-6"><i class="bi bi-plus-circle me-1"></i> Tambah Data Penyelenggara</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Penyelenggara <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">NIP</label>
                            <input type="text" name="nip" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Jabatan</label>
                            <input type="text" name="jabatan" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Instansi / Unit Kerja</label>
                        <input type="text" name="instansi" class="form-control" value="PPSDMK">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">No. Telepon</label>
                            <input type="text" name="nomor_telepon" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control">
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <option value="Aktif" selected>Aktif</option>
                            <option value="Nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Penyelenggara -->
<div class="modal fade" id="modalEditPenyelenggara" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="formEditPenyelenggara" method="POST" data-base-url="{{ url('penyelenggara') }}">
                @csrf
                @method('PUT')
                <div class="modal-header text-white" style="background-color: #0B1727;">
                    <h5 class="modal-title fw-semibold fs-6"><i class="bi bi-pencil-square me-1"></i> Edit Data Penyelenggara</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Penyelenggara <span class="text-danger">*</span></label>
                        <input type="text" name="nama" id="editPenNama" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">NIP</label>
                            <input type="text" name="nip" id="editPenNip" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Jabatan</label>
                            <input type="text" name="jabatan" id="editPenJabatan" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Instansi / Unit Kerja</label>
                        <input type="text" name="instansi" id="editPenInstansi" class="form-control">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">No. Telepon</label>
                            <input type="text" name="nomor_telepon" id="editPenTelepon" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" name="email" id="editPenEmail" class="form-control">
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" id="editPenStatus" class="form-select">
                            <option value="Aktif">Aktif</option>
                            <option value="Nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">Update Data</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/pages/penyelenggara-index.js') }}?v={{ time() }}"></script>
@endpush
