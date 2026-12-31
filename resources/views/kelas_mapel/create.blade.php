@extends('layouts.app')

@section('title', 'Tambah Kelas Mapel')
@section('page_title', 'KELAS MAPEL')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('kelas-mapel.index') }}" class="text-decoration-none text-muted">kelasmapel</a></li>
    <li class="breadcrumb-item active text-dark fw-semibold" aria-current="page">Kelas mapel</li>
@endsection

@section('content')
@php
    $timeSlots = [];
    for ($h = 6; $h <= 22; $h++) {
        foreach ([0, 15, 30, 45] as $m) {
            if ($h === 22 && $m > 0) continue;
            $timeSlots[] = sprintf('%02d:%02d', $h, $m);
        }
    }
    $kurikulumList = isset($tahunKurikulums) && $tahunKurikulums->isNotEmpty()
        ? $tahunKurikulums->pluck('tahun')
        : collect([date('Y')]);
    $metodeList = isset($metodePembelajarans) && $metodePembelajarans->isNotEmpty()
        ? $metodePembelajarans->pluck('nama_metode')
        : collect(['Synchronous', 'Asynchronous', 'Klasikal', 'MOOC']);
@endphp

<div class="card border-0 shadow-sm" style="border-radius: 10px; overflow: hidden;">
    <!-- 2-Tab Stepper Header -->
    <div class="d-flex border-bottom" style="background-color: #F8FAFC;">
        <button type="button" id="btnTabDetail"
                class="flex-fill text-center py-3 px-3 border-0 border-end fw-semibold d-flex align-items-center justify-content-center gap-2 bg-white text-dark">
            <span class="rounded-circle d-inline-flex align-items-center justify-content-center bg-light border text-primary" style="width: 30px; height: 30px;">
                <i class="bi bi-card-text"></i>
            </span>
            <span>Detail Kelas</span>
        </button>
        <button type="button" id="btnTabPengajar"
                class="flex-fill text-center py-3 px-3 border-0 d-flex align-items-center justify-content-center gap-2 bg-transparent text-muted">
            <span class="rounded-circle d-inline-flex align-items-center justify-content-center bg-light border text-secondary" style="width: 30px; height: 30px;">
                <i class="bi bi-person"></i>
            </span>
            <span>Pengajar</span>
        </button>
    </div>

    <div class="card-body p-4">
        <form action="{{ route('kelas-mapel.store') }}" method="POST" id="formCreateKelasMapel">
            @csrf

            <!-- ========================================== -->
            <!-- PANE 1: DETAIL KELAS                       -->
            <!-- ========================================== -->
            <div id="tabDetailPane">
                <div class="row g-4">
                    <!-- Left Column -->
                    <div class="col-lg-6">
                        <div class="row mb-3 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Angkatan<span class="text-danger">*</span></label>
                            <div class="col-sm-8">
                                <select name="angkatan_id" id="inputAngkatan" class="form-select detail-required" required>
                                    <option value="">~~ Pilih ~~</option>
                                    @foreach($angkatans as $a)
                                        <option value="{{ $a->id }}" {{ old('angkatan_id') == $a->id ? 'selected' : '' }}>
                                            {{ $a->nomor_angkatan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Kurikulum<span class="text-danger">*</span></label>
                            <div class="col-sm-8">
                                <select name="kurikulum" id="inputKurikulum" class="form-select detail-required" required>
                                    <option value="">~~ Pilih ~~</option>
                                    @foreach($kurikulumList as $tk)
                                        <option value="{{ $tk }}" {{ old('kurikulum', $kurikulumList->first()) == $tk ? 'selected' : '' }}>{{ $tk }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Nama Pelatihan<span class="text-danger">*</span></label>
                            <div class="col-sm-8">
                                <select name="pelatihan_id" id="inputPelatihan" class="form-select detail-required" required>
                                    <option value="">-- Pilih --</option>
                                    @foreach($pelatihans as $p)
                                        <option value="{{ $p->id }}" {{ old('pelatihan_id') == $p->id ? 'selected' : '' }}>{{ $p->nama_pelatihan }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Mata Pelatihan<span class="text-danger">*</span></label>
                            <div class="col-sm-8">
                                <select name="mata_pelatihan_id" id="inputMapel" class="form-select">
                                    <option value="">-- Pilih --</option>
                                    @foreach($mataPelatihans as $mp)
                                        <option value="{{ $mp->id }}" {{ old('mata_pelatihan_id') == $mp->id ? 'selected' : '' }}>{{ $mp->nama_mata_pelatihan }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">JP</label>
                            <div class="col-sm-8">
                                <input type="number" step="any" name="jp" id="inputJp" class="form-control detail-required" value="{{ old('jp', 4) }}" required>
                            </div>
                        </div>

                        <div class="row mb-0 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Nama kelas <span class="text-danger">*</span></label>
                            <div class="col-sm-8">
                                <input type="text" name="nama_kelas" id="inputNamaKelas" class="form-control detail-required" placeholder="Nama kelas" value="{{ old('nama_kelas') }}" required>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="col-lg-6">
                        <div class="row mb-3 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Kapasitas <span class="text-danger">*</span></label>
                            <div class="col-sm-8">
                                <input type="number" name="kapasitas" id="inputKapasitas" class="form-control detail-required" placeholder="Kapasitas" value="{{ old('kapasitas', 30) }}" required>
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Tgl. Mulai</label>
                            <div class="col-sm-8">
                                <input type="date" name="tanggal_mulai" class="form-control" value="{{ old('tanggal_mulai') }}">
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Tgl. Selesai</label>
                            <div class="col-sm-8">
                                <input type="date" name="tanggal_selesai" class="form-control" value="{{ old('tanggal_selesai') }}">
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Sub-bagian Buat Jadwal Mingguan -->
                <div class="mt-4">
                    <div class="px-3 py-2 rounded mb-3 fw-semibold small" style="background-color: #DBEAFE; color: #1D4ED8; border: 1px solid #BFDBFE;">
                        Buat Jadwal Mingguan
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0" id="jadwalMingguanTable">
                            <thead>
                                <tr style="background-color: #3B5998; color: #FFFFFF; font-size: 0.78rem;">
                                    <th class="py-2 text-center" style="width: 45px;">#</th>
                                    <th class="py-2">HARI</th>
                                    <th class="py-2">JAM MULAI</th>
                                    <th class="py-2">JAM SELESAI</th>
                                    <th class="py-2">METODE PEMBELAJARAN</th>
                                    <th class="py-2">RUANGAN</th>
                                    <th class="py-2 text-center" style="width: 55px;"></th>
                                </tr>
                            </thead>
                            <tbody id="jadwalMingguanBody">
                                <tr class="jadwal-row">
                                    <td class="text-center fw-bold text-muted row-num">1</td>
                                    <td>
                                        <select name="jadwal_mingguan[0][hari]" class="form-select form-select-sm jadwal-hari">
                                            <option value="">~~ Pilih ~~</option>
                                            @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $h)
                                                <option value="{{ $h }}">{{ $h }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <select name="jadwal_mingguan[0][jam_mulai]" class="form-select form-select-sm jadwal-mulai">
                                            <option value="">~~ Pilih ~~</option>
                                            @foreach($timeSlots as $slot)
                                                <option value="{{ $slot }}">{{ $slot }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <select name="jadwal_mingguan[0][jam_selesai]" class="form-select form-select-sm jadwal-selesai">
                                            <option value="">~~ Pilih ~~</option>
                                            @foreach($timeSlots as $slot)
                                                <option value="{{ $slot }}">{{ $slot }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <select name="jadwal_mingguan[0][metode_pembelajaran]" class="form-select form-select-sm jadwal-metode">
                                            <option value="">~~ Pilih ~~</option>
                                            @foreach($metodeList as $m)
                                                <option value="{{ $m }}">{{ $m }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <select name="jadwal_mingguan[0][ruangan_id]" class="form-select form-select-sm jadwal-ruangan">
                                            <option value="">~~ Pilih ~~</option>
                                            @foreach($ruangans as $r)
                                                <option value="{{ $r->id }}">{{ $r->nama_ruangan }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" id="addJadwalRowBtn" class="btn btn-sm btn-outline-success" title="Tambah Baris Jadwal">
                                            <i class="bi bi-plus-lg"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- PANE 2: PENGAJAR                           -->
            <!-- ========================================== -->
            <div id="tabPengajarPane" class="d-none">
                <div class="mb-3">
                    <h5 class="fw-bold text-dark mb-1">Informasi Daftar Pengajar</h5>
                    <p class="text-muted small mb-0">Masukkan daftar pengajar yang mengajar</p>
                </div>

                <div class="table-responsive mb-4">
                    <table class="table table-bordered align-middle mb-0">
                        <thead>
                            <tr style="background-color: #3B5998; color: #FFFFFF; font-size: 0.78rem;">
                                <th class="py-2 text-center" style="width: 45px;">#</th>
                                <th class="py-2">PENGAJAR</th>
                                <th class="py-2 text-center" style="width: 80px;">JP</th>
                                <th class="py-2">TANGGAL MULAI S.D SELESAI</th>
                                <th class="py-2" style="min-width: 165px;">JAM</th>
                                <th class="py-2">PERAN</th>
                                <th class="py-2 text-center" style="width: 55px;"></th>
                            </tr>
                        </thead>
                        <tbody id="pengajarCreateBody">
                            <tr class="pengajar-row">
                                <td class="text-center fw-bold text-muted p-row-num">1</td>
                                <td>
                                    <select name="pengajars[0][pengajar_combo]" class="form-select form-select-sm">
                                        <option value="">~~ Pilih ~~</option>
                                        <optgroup label="Widyaiswara (Internal)">
                                            @foreach($widyaiswaras as $wi)
                                                <option value="Widyaiswara:{{ $wi->id }}">{{ $wi->nama_gelar }} ({{ $wi->jabatan }})</option>
                                            @endforeach
                                        </optgroup>
                                        <optgroup label="Narasumber (Eksternal)">
                                            @foreach($narasumbers as $ns)
                                                <option value="Narasumber:{{ $ns->id }}">{{ $ns->nama_gelar }} ({{ $ns->instansi }})</option>
                                            @endforeach
                                        </optgroup>
                                    </select>
                                </td>
                                <td>
                                    <input type="number" step="any" name="pengajars[0][jp]" class="form-control form-control-sm text-center pengajar-jp-input" value="4">
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-1">
                                        <input type="date" name="pengajars[0][tanggal_mulai]" class="form-control form-control-sm pengajar-tgl-mulai">
                                        <span class="small text-muted">s.d</span>
                                        <input type="date" name="pengajars[0][tanggal_selesai]" class="form-control form-control-sm pengajar-tgl-selesai">
                                    </div>
                                </td>
                                <td>
                                    <select name="pengajars[0][jam]" class="form-select form-select-sm pengajar-jam-select" style="min-width: 155px;">
                                        <option value="">-- Pilih --</option>
                                    </select>
                                </td>
                                <td>
                                    <select name="pengajars[0][peran]" class="form-select form-select-sm">
                                        <option value="">-- Pilih --</option>
                                        <option value="widyaiswara">widyaiswara</option>
                                        <option value="narasumber">narasumber</option>
                                        <option value="fasilitator">fasilitator</option>
                                        <option value="coach">coach</option>
                                        <option value="mentor">mentor</option>
                                        <option value="evaluator">evaluator</option>
                                    </select>
                                </td>
                                <td class="text-center">
                                    <button type="button" id="addPengajarRowBtn" class="btn btn-sm btn-outline-success" title="Tambah Baris Pengajar">
                                        <i class="bi bi-plus-lg"></i>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Informasi Daftar Penyelenggara (Mirip Pengajar, 1 kolom dropdown/ketik manual) -->
                <div class="mt-4 pt-3 border-top">
                    <div class="mb-2">
                        <h6 class="fw-bold text-dark mb-0">Informasi Daftar Penyelenggara</h6>
                        <p class="text-muted small mb-0">Pilih dari Data Penyelenggara atau ketik langsung nama penyelenggara</p>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0" id="penyelenggaraCreateTable">
                            <thead>
                                <tr style="background-color: #3B5998; color: #FFFFFF; font-size: 0.78rem;">
                                    <th class="py-2 text-center" style="width: 45px;">#</th>
                                    <th class="py-2">PENYELENGGARA</th>
                                    <th class="py-2 text-center" style="width: 80px;">JP</th>
                                    <th class="py-2">TANGGAL MULAI S.D SELESAI</th>
                                    <th class="py-2" style="min-width: 165px;">JAM</th>
                                    <th class="py-2">PERAN</th>
                                </tr>
                            </thead>
                            <tbody id="penyelenggaraCreateBody">
                                <tr class="penyelenggara-row">
                                    <td class="text-center fw-bold text-muted pen-row-num">1</td>
                                    <td>
                                        <div class="penyelenggara-combo-wrap">
                                            <select name="penyelenggaras[0][nama]" class="form-select form-select-sm penyelenggara-select">
                                                <option value="">~~ Pilih ~~</option>
                                                @foreach($penyelenggaras ?? [] as $pen)
                                                    <option value="{{ $pen->nama }}">{{ $pen->nama }}{{ $pen->jabatan ? ' (' . $pen->jabatan . ')' : '' }}</option>
                                                @endforeach
                                                <option value="__MANUAL__">+ Ketik Manual...</option>
                                            </select>
                                            <div class="input-group input-group-sm d-none penyelenggara-manual-wrap">
                                                <input type="text" name="penyelenggaras[0][nama]" class="form-control form-control-sm penyelenggara-manual-input" placeholder="Ketik nama penyelenggara..." disabled>
                                                <button type="button" class="btn btn-outline-secondary penyelenggara-back-btn" title="Pilih dari Daftar">
                                                    <i class="bi bi-list-ul"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="penyelenggaras[0][jp]" class="form-control form-control-sm text-center penyelenggara-jp-input" value="4">
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            <input type="date" name="penyelenggaras[0][tanggal_mulai]" class="form-control form-control-sm penyelenggara-tgl-mulai">
                                            <span class="small text-muted">s.d</span>
                                            <input type="date" name="penyelenggaras[0][tanggal_selesai]" class="form-control form-control-sm penyelenggara-tgl-selesai">
                                        </div>
                                    </td>
                                    <td>
                                        <select name="penyelenggaras[0][jam]" class="form-select form-select-sm penyelenggara-jam-select" style="min-width: 155px;">
                                            <option value="">-- Pilih --</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="penyelenggaras[0][peran]" class="form-select form-select-sm">
                                            <option value="">-- Pilih --</option>
                                            <option value="penyelenggara">penyelenggara</option>
                                            <option value="koordinator">koordinator</option>
                                            <option value="panitia">panitia</option>
                                            <option value="host">host</option>
                                        </select>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                <a href="{{ route('kelas-mapel.index') }}" class="btn btn-light border text-secondary px-3">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
                </a>
                <button type="submit" class="btn text-white fw-semibold px-4 d-inline-flex align-items-center gap-2" style="background-color: #0B1727;">
                    <span>Save</span>
                    <i class="bi bi-floppy"></i>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/pages/kelas-mapel-create.js') }}?v={{ time() }}"></script>
@endpush
