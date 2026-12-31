@extends('layouts.app')

@section('title', 'Data Narasumber')
@section('page_title', 'Data Narasumber')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Narasumber</li>
@endsection

@section('page_actions')
    <a href="{{ route('narasumber.create') }}" class="btn btn-navy d-flex align-items-center gap-2">
        <i class="bi bi-plus-lg"></i>
        <span>Tambah Narasumber</span>
    </a>
@endsection

@section('content')
<div class="card-custom">
    <div class="card-custom-header flex-column flex-md-row gap-3">
        <h5 class="card-custom-title">
            <i class="bi bi-person-lines-fill text-primary"></i> Daftar Pengajar Eksternal (Narasumber)
        </h5>

        <form method="GET" action="{{ route('narasumber.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari nama, NIK, NPWP, instansi..." value="{{ $search }}" style="width: 240px;">
            <button type="submit" class="btn btn-sm btn-primary">
                <i class="bi bi-search"></i>
            </button>
            @if($search)
                <a href="{{ route('narasumber.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
                    <i class="bi bi-x-circle"></i>
                </a>
            @endif
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th style="width: 50px;">No.</th>
                    <th>NIK / NIP</th>
                    <th>Nama Lengkap &amp; Jabatan</th>
                    <th>NPWP / PTKP / Bank</th>
                    <th>Instansi &amp; Kontak</th>
                    <th class="text-center" style="width: 130px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($narasumbers as $index => $ns)
                    <tr>
                        <td class="text-center">{{ $narasumbers->firstItem() + $index }}</td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $ns->nik }}</div>
                            <div class="text-muted small">NIP. {{ $ns->nip ?: '-' }}</div>
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ $ns->nama_gelar }}</div>
                            <div class="text-muted small">{{ $ns->jabatan ?: '-' }} &bull; {{ $ns->pangkat_golongan ?: '-' }}</div>
                        </td>
                        <td class="small">
                            <div>NPWP: <span class="fw-semibold">{{ $ns->npwp ?: '-' }}</span> &bull; PTKP: <span class="fw-semibold">{{ $ns->ptkp ?: '-' }}</span></div>
                            <div class="text-muted">{{ $ns->nama_bank ?: '-' }} - {{ $ns->nomor_rekening ?: '-' }}</div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border mb-1">{{ $ns->instansi }}</span>
                            <div class="small text-muted">
                                <i class="bi bi-telephone me-1 text-primary"></i>{{ $ns->nomor_telepon ?? '-' }}
                                @if($ns->email) &bull; <i class="bi bi-envelope me-1"></i>{{ $ns->email }} @endif
                            </div>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm" role="group">
                                <a href="{{ route('narasumber.show', $ns) }}" class="btn btn-outline-info" title="Detail Data">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="{{ route('narasumber.edit', $ns) }}" class="btn btn-outline-warning" title="Edit Data">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button" class="btn btn-outline-danger" title="Hapus Data" onclick="confirmDelete('delete-ns-{{ $ns->id }}', 'Hapus data Narasumber {{ $ns->nama_gelar }}?')">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                            <form id="delete-ns-{{ $ns->id }}" action="{{ route('narasumber.destroy', $ns) }}" method="POST" class="d-none">
                                @csrf
                                @method('DELETE')
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                            Tidak ada data Narasumber yang ditemukan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($narasumbers->hasPages())
        <div class="table-pagination-footer">
            <span class="text-muted small">
                Menampilkan {{ $narasumbers->firstItem() }} - {{ $narasumbers->lastItem() }} dari {{ $narasumbers->total() }} data
            </span>
            <div>
                {{ $narasumbers->links() }}
            </div>
        </div>
    @endif
</div>
@endsection
