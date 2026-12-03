@extends('layouts.app')

@section('title', 'Edit Mata Pelatihan')
@section('page_title', 'Edit Mata Pelatihan')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('mata-pelatihan.index') }}">Mata Pelatihan</a></li>
    <li class="breadcrumb-item active" aria-current="page">Edit Data</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm" style="border-radius: 10px;">
            <div class="card-header bg-white py-3 px-4 border-bottom">
                <h5 class="fw-bold text-dark mb-0 fs-6">
                    <i class="bi bi-pencil-square text-primary me-1"></i> Edit Mata Pelatihan
                </h5>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('mata-pelatihan.update', $mataPelatihan) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="tahun_kurikulum" class="form-label fw-semibold small text-dark">
                                Kurikulum (Tahun) <span class="text-danger">*</span>
                            </label>
                            <select class="form-select @error('tahun_kurikulum') is-invalid @enderror" id="tahun_kurikulum" name="tahun_kurikulum" required>
                                <option value="">~ Pilih Tahun ~</option>
                                @foreach($tahuns as $t)
                                    <option value="{{ $t->tahun }}" {{ old('tahun_kurikulum', $mataPelatihan->tahun_kurikulum) == $t->tahun ? 'selected' : '' }}>
                                        {{ $t->tahun }}
                                    </option>
                                @endforeach
                                @if($mataPelatihan->tahun_kurikulum && !$tahuns->contains('tahun', $mataPelatihan->tahun_kurikulum))
                                    <option value="{{ $mataPelatihan->tahun_kurikulum }}" selected>{{ $mataPelatihan->tahun_kurikulum }}</option>
                                @endif
                            </select>
                        </div>

                        <div class="col-md-8">
                            <label for="pelatihan_id" class="form-label fw-semibold small text-dark">
                                Nama Pelatihan <span class="text-danger">*</span>
                            </label>
                            <select class="form-select @error('pelatihan_id') is-invalid @enderror" id="pelatihan_id" name="pelatihan_id" required>
                                <option value="">~ Pilih Pelatihan ~</option>
                                @foreach($pelatihans as $p)
                                    <option value="{{ $p->id }}" {{ old('pelatihan_id', $mataPelatihan->pelatihan_id ?? $mataPelatihan->angkatan?->pelatihan_id) == $p->id ? 'selected' : '' }}>
                                        {{ $p->nama_pelatihan }} ({{ $p->kategori }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-8">
                            <label for="nama_mata_pelatihan" class="form-label fw-semibold small text-dark">
                                Mata Pelatihan <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control @error('nama_mata_pelatihan') is-invalid @enderror" id="nama_mata_pelatihan" name="nama_mata_pelatihan" value="{{ old('nama_mata_pelatihan', $mataPelatihan->nama_mata_pelatihan) }}" required>
                        </div>

                        <div class="col-md-4">
                            <label for="rencana_jp" class="form-label fw-semibold small text-dark">
                                JP <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="number" step="0.5" class="form-control @error('rencana_jp') is-invalid @enderror" id="rencana_jp" name="rencana_jp" value="{{ old('rencana_jp', $mataPelatihan->rencana_jp) }}" min="0.5" required>
                                <span class="input-group-text bg-light">JP</span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between pt-2 border-top">
                        <a href="{{ route('mata-pelatihan.index') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i> Batal
                        </a>
                        <button type="submit" class="btn text-white fw-semibold px-4" style="background-color: #0B1727;">
                            <i class="bi bi-check-circle me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
