@extends('layouts.app')

@section('title', 'Data Diri Widyaiswara')
@section('page_title', 'Data Diri Widyaiswara')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('portal-wi.index') }}">Workspace WI</a></li>
    <li class="breadcrumb-item active" aria-current="page">Data Diri Saya</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white border-bottom p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="fw-bold text-dark mb-1">
                        <i class="bi bi-person-vcard-fill text-primary me-2"></i>Lengkapi Data Diri Widyaiswara
                    </h5>
                    <p class="text-muted small mb-0">
                        Data yang Anda isi di sini akan langsung muncul dan tersinkron di sistem Admin PPSDMK.
                    </p>
                </div>
                <a href="{{ route('portal-wi.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Absen
                </a>
            </div>
            <div class="p-4">
                <form action="{{ route('portal-wi.profil.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="nik" class="form-label fw-semibold small">NIK <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('nik') is-invalid @enderror" id="nik" name="nik" value="{{ old('nik', $activeWi?->nik ?? auth()->user()?->nik) }}" required>
                            @error('nik') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="nip" class="form-label fw-semibold small">NIP</label>
                            <input type="text" class="form-control @error('nip') is-invalid @enderror" id="nip" name="nip" value="{{ old('nip', $activeWi?->nip) }}" placeholder="Opsional">
                            @error('nip') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="pangkat_golongan" class="form-label fw-semibold small">Pangkat / Golongan Ruang <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('pangkat_golongan') is-invalid @enderror" id="pangkat_golongan" name="pangkat_golongan" value="{{ old('pangkat_golongan', $activeWi?->pangkat_golongan) }}" placeholder="Contoh: Pembina Utama Muda / IV.c" required>
                            @error('pangkat_golongan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="gelar_depan" class="form-label fw-semibold small">Gelar Depan</label>
                            <input type="text" class="form-control" id="gelar_depan" name="gelar_depan" value="{{ old('gelar_depan', $activeWi?->gelar_depan) }}" placeholder="Dr. / Drs.">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="nama_lengkap" class="form-label fw-semibold small">Nama Lengkap (Tanpa Gelar) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('nama_lengkap') is-invalid @enderror" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $activeWi?->nama_lengkap ?? auth()->user()?->name) }}" required>
                            @error('nama_lengkap') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="gelar_belakang" class="form-label fw-semibold small">Gelar Belakang</label>
                            <input type="text" class="form-control" id="gelar_belakang" name="gelar_belakang" value="{{ old('gelar_belakang', $activeWi?->gelar_belakang) }}" placeholder="M.Si. / M.Pd.">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="jabatanSelectWi" class="form-label fw-semibold small">Jabatan Fungsional <span class="text-danger">*</span></label>
                            @php
                                $curJab = old('jabatan', $activeWi?->jabatan ?? 'Widyaiswara Ahli Pertama');
                                $isManualJab = $curJab !== '' && !in_array($curJab, $jabatanOptions);
                            @endphp
                            <select class="form-select @error('jabatan') is-invalid @enderror {{ $isManualJab ? 'd-none' : '' }}" id="jabatanSelectWi" name="{{ $isManualJab ? '' : 'jabatan' }}" {{ $isManualJab ? 'disabled' : 'required' }}>
                                <option value="">-- Pilih Jabatan Fungsional --</option>
                                @foreach($jabatanOptions as $jab)
                                    <option value="{{ $jab }}" {{ $curJab == $jab ? 'selected' : '' }}>{{ $jab }}</option>
                                @endforeach
                                <option value="__MANUAL__">+ Ketik Manual (Jabatan Fungsional)...</option>
                            </select>
                            <div class="input-group {{ $isManualJab ? '' : 'd-none' }}" id="jabatanManualWrapWi">
                                <input type="text" class="form-control @error('jabatan') is-invalid @enderror" id="jabatanManualInputWi" name="{{ $isManualJab ? 'jabatan' : '' }}" value="{{ $isManualJab ? $curJab : '' }}" placeholder="Ketik Jabatan Fungsional..." {{ $isManualJab ? 'required' : 'disabled' }}>
                                <button type="button" class="btn btn-outline-secondary" id="jabatanBackBtnWi" title="Pilih dari Daftar">
                                    <i class="bi bi-list-ul"></i>
                                </button>
                            </div>
                            @error('jabatan') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="instansi" class="form-label fw-semibold small">Instansi Asal <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('instansi') is-invalid @enderror" id="instansi" name="instansi" value="{{ old('instansi', $activeWi?->instansi ?? 'PPSDM Kemnaker') }}" required>
                            @error('instansi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="npwp" class="form-label fw-semibold small">NPWP <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('npwp') is-invalid @enderror" id="npwp" name="npwp" value="{{ old('npwp', $activeWi?->npwp) }}" placeholder="Nomor NPWP" required>
                            @error('npwp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="ptkp" class="form-label fw-semibold small">PTKP <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('ptkp') is-invalid @enderror" id="ptkp" name="ptkp" value="{{ old('ptkp', $activeWi?->ptkp) }}" placeholder="TK/0, K/1" required>
                            @error('ptkp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="nama_bank" class="form-label fw-semibold small">Nama / Nomor Bank <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('nama_bank') is-invalid @enderror" id="nama_bank" name="nama_bank" value="{{ old('nama_bank', $activeWi?->nama_bank) }}" placeholder="BRI / Mandiri / BNI" required>
                            @error('nama_bank') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="nomor_rekening" class="form-label fw-semibold small">Nomor Rekening <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('nomor_rekening') is-invalid @enderror" id="nomor_rekening" name="nomor_rekening" value="{{ old('nomor_rekening', $activeWi?->nomor_rekening) }}" required>
                            @error('nomor_rekening') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="nomor_telepon" class="form-label fw-semibold small">Nomor Telepon / WhatsApp</label>
                            <input type="text" class="form-control" id="nomor_telepon" name="nomor_telepon" value="{{ old('nomor_telepon', $activeWi?->nomor_telepon ?? auth()->user()?->phone) }}">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label fw-semibold small">Email / Gmail</label>
                            <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $activeWi?->email ?? auth()->user()?->email) }}">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="keterangan" class="form-label fw-semibold small">Keterangan / Bidang Kepakaran</label>
                        <textarea class="form-control" id="keterangan" name="keterangan" rows="2">{{ old('keterangan', $activeWi?->keterangan) }}</textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <button type="submit" class="btn btn-primary fw-semibold px-4">
                            <i class="bi bi-save me-1"></i> Simpan Data Diri &amp; Kirim ke Admin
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
    const sel = document.getElementById('jabatanSelectWi');
    const wrap = document.getElementById('jabatanManualWrapWi');
    const inp = document.getElementById('jabatanManualInputWi');
    const backBtn = document.getElementById('jabatanBackBtnWi');

    sel?.addEventListener('change', function() {
        if (this.value === '__MANUAL__') {
            sel.classList.add('d-none'); sel.disabled = true; sel.removeAttribute('name'); sel.required = false;
            wrap.classList.remove('d-none'); inp.disabled = false; inp.name = 'jabatan'; inp.required = true; inp.focus();
        }
    });
    backBtn?.addEventListener('click', function() {
        wrap.classList.add('d-none'); inp.disabled = true; inp.removeAttribute('name'); inp.required = false;
        sel.classList.remove('d-none'); sel.disabled = false; sel.name = 'jabatan'; sel.required = true; sel.value = '';
    });
});
</script>
@endpush
