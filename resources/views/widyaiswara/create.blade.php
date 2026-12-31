@extends('layouts.app')

@section('title', 'Tambah Widyaiswara')
@section('page_title', 'Tambah Widyaiswara')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('widyaiswara.index') }}">Widyaiswara</a></li>
    <li class="breadcrumb-item active" aria-current="page">Tambah Data</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card-custom">
            <div class="card-custom-header">
                <h5 class="card-custom-title">
                    <i class="bi bi-person-plus-fill text-primary"></i> Formulir Tambah Data Widyaiswara
                </h5>
            </div>
            <div class="p-4">
                <form action="{{ route('widyaiswara.store') }}" method="POST">
                    @csrf

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="nik" class="form-label fw-semibold small">NIK <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('nik') is-invalid @enderror" id="nik" name="nik" value="{{ old('nik') }}" placeholder="16 digit NIK" required>
                            @error('nik') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="nip" class="form-label fw-semibold small">NIP</label>
                            <input type="text" class="form-control @error('nip') is-invalid @enderror" id="nip" name="nip" value="{{ old('nip') }}" placeholder="Opsional">
                            @error('nip') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="pangkat_golongan" class="form-label fw-semibold small">Pangkat / Golongan Ruang <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('pangkat_golongan') is-invalid @enderror" id="pangkat_golongan" name="pangkat_golongan" value="{{ old('pangkat_golongan') }}" placeholder="Contoh: Pembina Utama Muda / IV.c" required>
                            @error('pangkat_golongan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="gelar_depan" class="form-label fw-semibold small">Gelar Depan</label>
                            <input type="text" class="form-control" id="gelar_depan" name="gelar_depan" value="{{ old('gelar_depan') }}" placeholder="Dr. / Drs. / Ir.">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="nama_lengkap" class="form-label fw-semibold small">Nama Lengkap (Tanpa Gelar) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('nama_lengkap') is-invalid @enderror" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required placeholder="Masukkan nama lengkap">
                            @error('nama_lengkap') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="gelar_belakang" class="form-label fw-semibold small">Gelar Belakang</label>
                            <input type="text" class="form-control" id="gelar_belakang" name="gelar_belakang" value="{{ old('gelar_belakang') }}" placeholder="M.Pd / M.Si / Ph.D">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="jabatanSelect" class="form-label fw-semibold small">Jabatan Fungsional <span class="text-danger">*</span></label>
                            @php
                                $oldJab = old('jabatan', '');
                                $isManualJab = $oldJab !== '' && !in_array($oldJab, $jabatanOptions);
                            @endphp
                            <select class="form-select @error('jabatan') is-invalid @enderror {{ $isManualJab ? 'd-none' : '' }}" id="jabatanSelect" name="{{ $isManualJab ? '' : 'jabatan' }}" {{ $isManualJab ? 'disabled' : 'required' }}>
                                <option value="">-- Pilih Jabatan Fungsional --</option>
                                @foreach($jabatanOptions as $jab)
                                    <option value="{{ $jab }}" {{ $oldJab == $jab ? 'selected' : '' }}>{{ $jab }}</option>
                                @endforeach
                                <option value="__MANUAL__">+ Ketik Manual (Jabatan Fungsional)...</option>
                            </select>
                            <div class="input-group {{ $isManualJab ? '' : 'd-none' }}" id="jabatanManualWrap">
                                <input type="text" class="form-control @error('jabatan') is-invalid @enderror" id="jabatanManualInput" name="{{ $isManualJab ? 'jabatan' : '' }}" value="{{ $isManualJab ? $oldJab : '' }}" placeholder="Ketik Jabatan Fungsional..." {{ $isManualJab ? 'required' : 'disabled' }}>
                                <button type="button" class="btn btn-outline-secondary" id="jabatanBackBtn" title="Pilih dari Daftar">
                                    <i class="bi bi-list-ul"></i>
                                </button>
                            </div>
                            @error('jabatan') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="instansi" class="form-label fw-semibold small">Instansi Asal <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('instansi') is-invalid @enderror" id="instansi" name="instansi" value="{{ old('instansi', 'PPSDM Kemnaker') }}" required>
                            @error('instansi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="npwp" class="form-label fw-semibold small">NPWP <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('npwp') is-invalid @enderror" id="npwp" name="npwp" value="{{ old('npwp') }}" placeholder="Nomor NPWP" required>
                            @error('npwp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="ptkp" class="form-label fw-semibold small">PTKP <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('ptkp') is-invalid @enderror" id="ptkp" name="ptkp" value="{{ old('ptkp') }}" placeholder="Contoh: TK/0, K/1" required>
                            @error('ptkp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="nama_bank" class="form-label fw-semibold small">Nama / Nomor Bank <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('nama_bank') is-invalid @enderror" id="nama_bank" name="nama_bank" value="{{ old('nama_bank') }}" placeholder="Contoh: BRI / Mandiri" required>
                            @error('nama_bank') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="nomor_rekening" class="form-label fw-semibold small">Nomor Rekening <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('nomor_rekening') is-invalid @enderror" id="nomor_rekening" name="nomor_rekening" value="{{ old('nomor_rekening') }}" placeholder="Nomor Rekening" required>
                            @error('nomor_rekening') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="nomor_telepon" class="form-label fw-semibold small">Nomor Telepon / WhatsApp</label>
                            <input type="text" class="form-control" id="nomor_telepon" name="nomor_telepon" value="{{ old('nomor_telepon') }}" placeholder="08xxxxxxxxxx">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label fw-semibold small">Alamat Email / Gmail</label>
                            <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" placeholder="nama@gmail.com">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="keterangan" class="form-label fw-semibold small">Keterangan / Keahlian Khusus</label>
                        <textarea class="form-control" id="keterangan" name="keterangan" rows="2" placeholder="Bidang kepakaran atau catatan khusus">{{ old('keterangan') }}</textarea>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('widyaiswara.index') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-navy">
                            <i class="bi bi-save me-1"></i> Simpan Widyaiswara
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const sel = document.getElementById('jabatanSelect');
    const wrap = document.getElementById('jabatanManualWrap');
    const inp = document.getElementById('jabatanManualInput');
    const backBtn = document.getElementById('jabatanBackBtn');

    sel?.addEventListener('change', function() {
        if (this.value === '__MANUAL__') {
            sel.classList.add('d-none');
            sel.disabled = true;
            sel.removeAttribute('name');
            sel.required = false;

            wrap.classList.remove('d-none');
            inp.disabled = false;
            inp.name = 'jabatan';
            inp.required = true;
            inp.focus();
        }
    });

    backBtn?.addEventListener('click', function() {
        wrap.classList.add('d-none');
        inp.disabled = true;
        inp.removeAttribute('name');
        inp.required = false;

        sel.classList.remove('d-none');
        sel.disabled = false;
        sel.name = 'jabatan';
        sel.required = true;
        sel.value = '';
    });
});
</script>
@endpush
