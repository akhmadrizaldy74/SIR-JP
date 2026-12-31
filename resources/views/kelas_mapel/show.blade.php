@extends('layouts.app')

@section('title', 'Kelas Mapel - ' . $kelasMapel->nama_kelas)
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
    $curMulai = $kelasMapel->jam_mulai ? substr($kelasMapel->jam_mulai, 0, 5) : '08:00';
    $curSelesai = $kelasMapel->jam_selesai ? substr($kelasMapel->jam_selesai, 0, 5) : '12:00';
    $kurikulumList = isset($tahunKurikulums) && $tahunKurikulums->isNotEmpty()
        ? $tahunKurikulums->pluck('tahun')
        : collect([date('Y')]);
    $metodeList = isset($metodePembelajarans) && $metodePembelajarans->isNotEmpty()
        ? $metodePembelajarans->pluck('nama_metode')
        : collect(['Synchronous', 'Asynchronous', 'Klasikal', 'MOOC']);
    $jadwalSlotLabel = trim(($kelasMapel->hari ?? '') . ' ' . $curMulai . '-' . $curSelesai);
@endphp

<div class="card border-0 shadow-sm mb-4" style="border-radius: 10px; overflow: hidden;">
    <!-- 2-Tab Stepper Header (Detail Kelas & Pengajar) -->
    <div class="d-flex border-bottom" style="background-color: #F8FAFC;">
        <a href="{{ route('kelas-mapel.show', ['kelas_mapel' => $kelasMapel->id, 'tab' => 'detail']) }}"
           class="flex-fill text-center py-3 px-3 text-decoration-none border-end d-flex align-items-center justify-content-center gap-2 {{ $tab == 'detail' ? 'bg-white fw-semibold text-dark' : 'text-muted' }}">
            <span class="rounded-circle d-inline-flex align-items-center justify-content-center bg-light border {{ $tab == 'detail' ? 'text-primary' : 'text-secondary' }}" style="width: 30px; height: 30px;">
                <i class="bi bi-card-text"></i>
            </span>
            <span>Detail Kelas</span>
        </a>
        <a href="{{ route('kelas-mapel.show', ['kelas_mapel' => $kelasMapel->id, 'tab' => 'pengajar']) }}"
           class="flex-fill text-center py-3 px-3 text-decoration-none d-flex align-items-center justify-content-center gap-2 {{ $tab == 'pengajar' ? 'bg-white fw-semibold text-dark' : 'text-muted' }}">
            <span class="rounded-circle d-inline-flex align-items-center justify-content-center bg-light border {{ $tab == 'pengajar' ? 'text-primary' : 'text-secondary' }}" style="width: 30px; height: 30px;">
                <i class="bi bi-person"></i>
            </span>
            <span>Pengajar</span>
            @if($kelasMapel->pengajars->count() > 0)
                <span class="badge bg-primary-subtle text-primary">{{ $kelasMapel->pengajars->count() }}</span>
            @endif
        </a>
    </div>

    <div class="card-body p-4">
        <!-- ========================================== -->
        <!-- TAB 1: DETAIL KELAS                        -->
        <!-- ========================================== -->
        @if($tab == 'detail')
            <form action="{{ route('kelas-mapel.update', $kelasMapel->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-4">
                    <!-- Left Column -->
                    <div class="col-lg-6">
                        <div class="row mb-3 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Angkatan<span class="text-danger">*</span></label>
                            <div class="col-sm-8">
                                <select name="angkatan_id" class="form-select" required>
                                    @foreach($angkatans as $a)
                                        <option value="{{ $a->id }}" {{ $kelasMapel->angkatan_id == $a->id ? 'selected' : '' }}>
                                            {{ $a->nomor_angkatan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Kurikulum<span class="text-danger">*</span></label>
                            <div class="col-sm-8">
                                <select name="kurikulum" class="form-select" required>
                                    <option value="">~~ Pilih ~~</option>
                                    @foreach($kurikulumList as $tk)
                                        <option value="{{ $tk }}" {{ $kelasMapel->kurikulum == $tk ? 'selected' : '' }}>{{ $tk }}</option>
                                    @endforeach
                                    @if($kelasMapel->kurikulum && !$kurikulumList->contains($kelasMapel->kurikulum))
                                        <option value="{{ $kelasMapel->kurikulum }}" selected>{{ $kelasMapel->kurikulum }}</option>
                                    @endif
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Nama Pelatihan<span class="text-danger">*</span></label>
                            <div class="col-sm-8">
                                <select name="pelatihan_id" class="form-select" required>
                                    @foreach($pelatihans as $p)
                                        <option value="{{ $p->id }}" {{ $kelasMapel->pelatihan_id == $p->id ? 'selected' : '' }}>
                                            {{ $p->nama_pelatihan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Mata Pelatihan<span class="text-danger">*</span></label>
                            <div class="col-sm-8">
                                <select name="mata_pelatihan_id" class="form-select">
                                    <option value="">-- Pilih --</option>
                                    @foreach($mataPelatihans as $mp)
                                        <option value="{{ $mp->id }}" {{ $kelasMapel->mata_pelatihan_id == $mp->id ? 'selected' : '' }}>
                                            {{ $mp->nama_mata_pelatihan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">JP</label>
                            <div class="col-sm-8">
                                <input type="number" step="any" name="jp" class="form-control" value="{{ $kelasMapel->jp }}" required>
                            </div>
                        </div>

                        <div class="row mb-0 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Nama kelas <span class="text-danger">*</span></label>
                            <div class="col-sm-8">
                                <input type="text" name="nama_kelas" class="form-control" placeholder="Nama kelas" value="{{ $kelasMapel->nama_kelas }}" required>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="col-lg-6">
                        <div class="row mb-3 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Kapasitas <span class="text-danger">*</span></label>
                            <div class="col-sm-8">
                                <input type="number" name="kapasitas" class="form-control" placeholder="Kapasitas" value="{{ $kelasMapel->kapasitas }}" required>
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Tgl. Mulai</label>
                            <div class="col-sm-8">
                                <input type="date" name="tanggal_mulai" class="form-control" value="{{ $kelasMapel->tanggal_mulai ? $kelasMapel->tanggal_mulai->format('Y-m-d') : '' }}">
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-sm-4 col-form-label small fw-semibold text-dark">Tgl. Selesai</label>
                            <div class="col-sm-8">
                                <input type="date" name="tanggal_selesai" class="form-control" value="{{ $kelasMapel->tanggal_selesai ? $kelasMapel->tanggal_selesai->format('Y-m-d') : '' }}">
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
                        <table class="table table-bordered align-middle mb-0">
                            <thead>
                                <tr style="background-color: #3B5998; color: #FFFFFF; font-size: 0.78rem;">
                                    <th class="py-2 text-center" style="width: 45px;">#</th>
                                    <th class="py-2">HARI</th>
                                    <th class="py-2">JAM MULAI</th>
                                    <th class="py-2">JAM SELESAI</th>
                                    <th class="py-2">METODE PEMBELAJARAN</th>
                                    <th class="py-2">RUANGAN</th>
                                    <th class="py-2 text-center" style="width: 50px;"></th>
                                </tr>
                            </thead>
                            @php
                                $savedJadwals = is_array($kelasMapel->jadwal_mingguan) && count($kelasMapel->jadwal_mingguan) > 0
                                    ? $kelasMapel->jadwal_mingguan
                                    : [[
                                        'hari' => $kelasMapel->hari,
                                        'jam_mulai' => $curMulai,
                                        'jam_selesai' => $curSelesai,
                                        'metode_pembelajaran' => $kelasMapel->metode_pembelajaran,
                                        'ruangan_id' => $kelasMapel->ruangan_id,
                                    ]];
                            @endphp
                            <tbody id="showJadwalBody">
                                @foreach($savedJadwals as $jIdx => $jRow)
                                    @php
                                        $rowHari = $jRow['hari'] ?? '';
                                        $rowMulai = !empty($jRow['jam_mulai']) ? substr($jRow['jam_mulai'], 0, 5) : '';
                                        $rowSelesai = !empty($jRow['jam_selesai']) ? substr($jRow['jam_selesai'], 0, 5) : '';
                                        $rowMetode = $jRow['metode_pembelajaran'] ?? $kelasMapel->metode_pembelajaran;
                                        $rowRuangan = $jRow['ruangan_id'] ?? null;
                                    @endphp
                                    <tr class="show-jadwal-row">
                                        <td class="text-center fw-bold text-muted show-row-num">{{ $jIdx + 1 }}</td>
                                        <td>
                                            <select name="jadwal_mingguan[{{ $jIdx }}][hari]" class="form-select form-select-sm">
                                                <option value="">~~ Pilih ~~</option>
                                                @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $h)
                                                    <option value="{{ $h }}" {{ $rowHari == $h ? 'selected' : '' }}>{{ $h }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <select name="jadwal_mingguan[{{ $jIdx }}][jam_mulai]" class="form-select form-select-sm">
                                                <option value="">~~ Pilih ~~</option>
                                                @foreach($timeSlots as $slot)
                                                    <option value="{{ $slot }}" {{ $rowMulai == $slot ? 'selected' : '' }}>{{ $slot }}</option>
                                                @endforeach
                                                @if($rowMulai && !in_array($rowMulai, $timeSlots))
                                                    <option value="{{ $rowMulai }}" selected>{{ $rowMulai }}</option>
                                                @endif
                                            </select>
                                        </td>
                                        <td>
                                            <select name="jadwal_mingguan[{{ $jIdx }}][jam_selesai]" class="form-select form-select-sm">
                                                <option value="">~~ Pilih ~~</option>
                                                @foreach($timeSlots as $slot)
                                                    <option value="{{ $slot }}" {{ $rowSelesai == $slot ? 'selected' : '' }}>{{ $slot }}</option>
                                                @endforeach
                                                @if($rowSelesai && !in_array($rowSelesai, $timeSlots))
                                                    <option value="{{ $rowSelesai }}" selected>{{ $rowSelesai }}</option>
                                                @endif
                                            </select>
                                        </td>
                                        <td>
                                            <select name="jadwal_mingguan[{{ $jIdx }}][metode_pembelajaran]" class="form-select form-select-sm">
                                                <option value="">~~ Pilih ~~</option>
                                                @foreach($metodeList as $m)
                                                    <option value="{{ $m }}" {{ $rowMetode == $m ? 'selected' : '' }}>{{ $m }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <select name="jadwal_mingguan[{{ $jIdx }}][ruangan_id]" class="form-select form-select-sm">
                                                <option value="">~~ Pilih ~~</option>
                                                @foreach($ruangans as $r)
                                                    <option value="{{ $r->id }}" {{ $rowRuangan == $r->id ? 'selected' : '' }}>
                                                        {{ $r->nama_ruangan }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            @if($jIdx === 0)
                                                <button type="button" id="addShowJadwalBtn" class="btn btn-sm btn-outline-success" title="Tambah Baris Jadwal">
                                                    <i class="bi bi-plus-lg"></i>
                                                </button>
                                            @else
                                                <button type="button" class="btn btn-sm btn-outline-danger remove-show-jadwal-row" title="Hapus Baris">
                                                    <i class="bi bi-dash-lg"></i>
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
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
        @endif

        <!-- ========================================== -->
        <!-- TAB 2: PENGAJAR                            -->
        <!-- ========================================== -->
        @if($tab == 'pengajar')
            <div class="mb-3">
                <h5 class="fw-bold text-dark mb-1">Informasi Daftar Pengajar</h5>
                <p class="text-muted small mb-0">Masukkan daftar pengajar yang mengajar</p>
            </div>

            <form action="{{ route('kelas-mapel.pengajar.store', $kelasMapel->id) }}" method="POST" id="formTambahPengajarInline">
                @csrf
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
                                <th class="py-2 text-center" style="width: 60px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($kelasMapel->pengajars as $idx => $kmp)
                                <tr>
                                    <td class="text-center fw-bold text-muted">{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="fw-semibold text-dark small">{{ $kmp->pengajar->nama_lengkap ?? $kmp->pengajar->nama ?? '-' }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ class_basename($kmp->pengajar_type) }}</div>
                                    </td>
                                    <td class="text-center fw-bold text-primary">{{ $kmp->jp }}</td>
                                    <td class="small">
                                        @if($kmp->tanggal_mulai && $kmp->tanggal_selesai)
                                            {{ $kmp->tanggal_mulai->format('d/m/Y') }} s.d {{ $kmp->tanggal_selesai->format('d/m/Y') }}
                                        @elseif($kelasMapel->tanggal_mulai && $kelasMapel->tanggal_selesai)
                                            {{ $kelasMapel->tanggal_mulai->format('d/m/Y') }} s.d {{ $kelasMapel->tanggal_selesai->format('d/m/Y') }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="small">
                                        {{ $kmp->jam ?? ($curMulai . ' - ' . $curSelesai) }}
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary text-capitalize">{{ $kmp->peran }}</span>
                                    </td>
                                    <td class="text-center">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger py-0 px-2"
                                                title="Hapus Pengajar"
                                                onclick="confirmDelete('del-kmp-{{ $kmp->id }}', 'Hapus penugasan pengajar ini?')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach

                            <!-- Inline Input Row (Sesuai Gambar 3) -->
                            <tr>
                                <td class="text-center fw-bold text-muted">{{ $kelasMapel->pengajars->count() + 1 }}</td>
                                <td>
                                    <select name="pengajar_combo" class="form-select form-select-sm" required>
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
                                    <input type="number" step="any" name="jp" class="form-control form-control-sm text-center" value="{{ $kelasMapel->jp }}" required>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-1">
                                        <input type="date" name="tanggal_mulai" class="form-control form-control-sm" value="{{ $kelasMapel->tanggal_mulai?->format('Y-m-d') }}">
                                        <span class="small text-muted">s.d</span>
                                        <input type="date" name="tanggal_selesai" class="form-control form-control-sm" value="{{ $kelasMapel->tanggal_selesai?->format('Y-m-d') }}">
                                    </div>
                                </td>
                                <td>
                                    @php
                                        $jamOptions = [];
                                        if (is_array($kelasMapel->jadwal_mingguan) && count($kelasMapel->jadwal_mingguan) > 0) {
                                            foreach ($kelasMapel->jadwal_mingguan as $jm) {
                                                $jStr = trim((!empty($jm['jam_mulai']) ? substr($jm['jam_mulai'], 0, 5) : '') . ' - ' . (!empty($jm['jam_selesai']) ? substr($jm['jam_selesai'], 0, 5) : ''));
                                                if ($jStr && $jStr !== '-') $jamOptions[] = $jStr;
                                            }
                                        }
                                        if (empty($jamOptions) && ($curMulai || $curSelesai)) {
                                            $jamOptions[] = $curMulai . ' - ' . $curSelesai;
                                        }
                                        $jamOptions = array_unique($jamOptions);
                                    @endphp
                                    <select name="jam" class="form-select form-select-sm" style="min-width: 155px;">
                                        <option value="">-- Pilih --</option>
                                        @foreach($jamOptions as $idxOpt => $jOpt)
                                            <option value="{{ $jOpt }}" {{ $idxOpt === 0 ? 'selected' : '' }}>{{ $jOpt }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <select name="peran" class="form-select form-select-sm" required>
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
                                    <button type="submit" class="btn btn-sm btn-success fw-semibold text-nowrap" title="Tambah Pengajar">
                                        <i class="bi bi-plus-lg"></i> Tambah
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="small text-muted mb-3">
                    <i class="bi bi-info-circle text-primary me-1"></i>
                    Klik tombol <strong>+ Tambah</strong> di sebelah kanan baris pengajar agar pengajar tersimpan &amp; otomatis masuk ke <strong>Kalender Jadwal</strong> serta <strong>Absen Mengajar WI</strong>.
                </div>
            </form>

            @foreach($kelasMapel->pengajars as $kmp)
                <form id="del-kmp-{{ $kmp->id }}" action="{{ route('kelas-mapel.pengajar.destroy', ['kelas_mapel' => $kelasMapel->id, 'pengajar' => $kmp->id]) }}" method="POST" class="d-none">
                    @csrf
                    @method('DELETE')
                </form>
            @endforeach

            <!-- Informasi Daftar Penyelenggara (Mirip Pengajar, 1 kolom dropdown/ketik manual) -->
            <form action="{{ route('kelas-mapel.penyelenggara.update', $kelasMapel->id) }}" method="POST" class="mt-4 pt-3 border-top">
                @csrf
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Informasi Daftar Penyelenggara</h6>
                        <small class="text-muted">Pilih dari Data Penyelenggara atau ketik langsung nama penyelenggara</small>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary px-3">
                        <i class="bi bi-floppy me-1"></i> Simpan Penyelenggara
                    </button>
                </div>

                @php
                    $masterPenNames = collect($penyelenggaras ?? [])->pluck('nama')->all();
                    $existingPenRows = is_array($kelasMapel->penyelenggara_list) && count($kelasMapel->penyelenggara_list) > 0
                        ? $kelasMapel->penyelenggara_list
                        : [[
                            'nama' => $kelasMapel->penyelenggara_nama ?? $kelasMapel->penyelenggara?->nama ?? '',
                            'jp' => $kelasMapel->jp ?? 4,
                            'tanggal_mulai' => $kelasMapel->tanggal_mulai?->format('Y-m-d') ?? '',
                            'tanggal_selesai' => $kelasMapel->tanggal_selesai?->format('Y-m-d') ?? '',
                            'jam' => $jamOptions[0] ?? '',
                            'peran' => 'penyelenggara',
                        ]];
                @endphp

                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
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
                        <tbody id="penyelenggaraShowBody">
                            @foreach($existingPenRows as $pIdx => $penRow)
                                @php
                                    $curPenName = $penRow['nama'] ?? '';
                                    $isManualPen = $curPenName !== '' && !in_array($curPenName, $masterPenNames, true);
                                @endphp
                                <tr class="penyelenggara-show-row">
                                    <td class="text-center fw-bold text-muted pen-show-num">{{ $pIdx + 1 }}</td>
                                    <td>
                                        <div class="penyelenggara-combo-wrap">
                                            <select name="penyelenggaras[{{ $pIdx }}][nama]" class="form-select form-select-sm penyelenggara-select {{ $isManualPen ? 'd-none' : '' }}" {{ $isManualPen ? 'disabled' : '' }}>
                                                <option value="">~~ Pilih ~~</option>
                                                @foreach($penyelenggaras ?? [] as $pen)
                                                    <option value="{{ $pen->nama }}" {{ $curPenName === $pen->nama ? 'selected' : '' }}>
                                                        {{ $pen->nama }}{{ $pen->jabatan ? ' (' . $pen->jabatan . ')' : '' }}
                                                    </option>
                                                @endforeach
                                                <option value="__MANUAL__">+ Ketik Manual...</option>
                                            </select>
                                            <div class="input-group input-group-sm penyelenggara-manual-wrap {{ $isManualPen ? '' : 'd-none' }}">
                                                <input type="text" name="penyelenggaras[{{ $pIdx }}][nama]" class="form-control form-control-sm penyelenggara-manual-input" value="{{ $isManualPen ? $curPenName : '' }}" placeholder="Ketik nama penyelenggara..." {{ $isManualPen ? '' : 'disabled' }}>
                                                <button type="button" class="btn btn-outline-secondary penyelenggara-back-btn" title="Pilih dari Daftar">
                                                    <i class="bi bi-list-ul"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="penyelenggaras[{{ $pIdx }}][jp]" class="form-control form-control-sm text-center" value="{{ $penRow['jp'] ?? 4 }}">
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            <input type="date" name="penyelenggaras[{{ $pIdx }}][tanggal_mulai]" class="form-control form-control-sm" value="{{ $penRow['tanggal_mulai'] ?? '' }}">
                                            <span class="small text-muted">s.d</span>
                                            <input type="date" name="penyelenggaras[{{ $pIdx }}][tanggal_selesai]" class="form-control form-control-sm" value="{{ $penRow['tanggal_selesai'] ?? '' }}">
                                        </div>
                                    </td>
                                    <td>
                                        <select name="penyelenggaras[{{ $pIdx }}][jam]" class="form-select form-select-sm" style="min-width: 155px;">
                                            <option value="">-- Pilih --</option>
                                            @foreach($jamOptions as $jOpt)
                                                <option value="{{ $jOpt }}" {{ ($penRow['jam'] ?? '') == $jOpt ? 'selected' : '' }}>{{ $jOpt }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <select name="penyelenggaras[{{ $pIdx }}][peran]" class="form-select form-select-sm">
                                            <option value="">-- Pilih --</option>
                                            @foreach(['penyelenggara', 'koordinator', 'panitia', 'host'] as $pr)
                                                <option value="{{ $pr }}" {{ ($penRow['peran'] ?? '') == $pr ? 'selected' : '' }}>{{ $pr }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </form>

            <div class="d-flex justify-content-between pt-3">
                <a href="{{ route('kelas-mapel.index') }}" class="btn btn-light border text-secondary px-3">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
                </a>
            </div>
        @endif

        <!-- ========================================== -->
        <!-- TAB 3: JADWAL PELAKSANAAN                  -->
        <!-- ========================================== -->
        @if($tab == 'jadwal')
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
                <div>
                    <h5 class="fw-bold text-dark mb-1">Jadwal Pelaksanaan Sesi (Terkoneksi ke SIR-JP)</h5>
                    <p class="text-muted small mb-0">Jadwal pembelajaran yang tercatat pada sistem SIR-JP untuk angkatan ini.</p>
                </div>
                <div class="d-flex gap-2">
                    <form action="{{ route('kelas-mapel.sinkron_jadwal', $kelasMapel->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-success">
                            <i class="bi bi-arrow-repeat me-1"></i> Buat Sesi Jadwal ke SIR-JP
                        </button>
                    </form>
                    <a href="{{ route('jadwal.create') }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-plus-lg me-1"></i> Jadwal Manual
                    </a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>Tanggal & Sesi</th>
                            <th>Mata Pelatihan</th>
                            <th>Pengajar & Peran</th>
                            <th>Ruangan</th>
                            <th class="text-center">JP</th>
                            <th class="text-center">Status Sesi</th>
                            <th class="text-center">Aksi SIR-JP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jadwals as $i => $j)
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $j->tanggal->format('d/m/Y') }}</div>
                                    <span class="badge bg-light text-secondary border">
                                        {{ $j->waktu_mulai }} - {{ $j->waktu_selesai }}
                                    </span>
                                </td>
                                <td>{{ $j->mataPelatihan->nama_mata_pelatihan ?? '-' }}</td>
                                <td>
                                    @forelse($j->pengajars as $pengajar)
                                        <div class="small fw-semibold text-dark">
                                            &bull; {{ $pengajar->nama_gelar }}
                                            <span class="badge bg-secondary-subtle text-secondary small">{{ $pengajar->peran_mengajar }}</span>
                                        </div>
                                    @empty
                                        <span class="text-muted small">Belum ada pengajar</span>
                                    @endforelse
                                </td>
                                <td>{{ $j->ruangan ?? $kelasMapel->ruangan->nama_ruangan ?? 'Online' }}</td>
                                <td class="text-center fw-bold text-primary">{{ $j->jp_rencana }}</td>
                                <td class="text-center">
                                    @if($j->status == 'Terlaksana')
                                        <span class="badge bg-success">Terlaksana</span>
                                    @elseif($j->status == 'Terjadwal')
                                        <span class="badge bg-info">Terjadwal</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $j->status }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($j->status == 'Terjadwal')
                                        <a href="{{ route('realisasi.create', ['jadwal_id' => $j->id]) }}" class="btn btn-sm btn-success" title="Konfirmasi Realisasi">
                                            <i class="bi bi-check-circle"></i> Realisasi
                                        </a>
                                    @else
                                        <span class="text-success small fw-semibold"><i class="bi bi-check2-all"></i> Masuk Rekap</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    Belum ada jadwal pelaksanaan sesi untuk angkatan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                <a href="{{ route('kelas-mapel.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
                </a>
            </div>
        @endif

        <!-- ========================================== -->
        <!-- TAB 4: PESERTA KELAS                       -->
        <!-- ========================================== -->
        @if($tab == 'peserta')
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h5 class="fw-bold text-dark mb-1">Daftar Peserta Pelatihan</h5>
                    <p class="text-muted small">Data peserta diklat yang terdaftar pada angkatan dan kelas ini.</p>
                </div>
                <a href="{{ route('peserta.create') }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-person-plus me-1"></i> Tambah Peserta
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th style="width: 40px;">No</th>
                            <th>NIP</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Jenis Kelamin</th>
                            <th>Instansi</th>
                            <th>Jabatan</th>
                            <th class="text-center">Golongan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pesertas ?? $kelasMapel->pesertas as $i => $pst)
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td class="fw-semibold text-dark">{{ $pst->nip }}</td>
                                <td class="fw-bold text-primary">{{ $pst->nama }}</td>
                                <td>{{ $pst->email ?? '-' }}</td>
                                <td>{{ $pst->jenis_kelamin }}</td>
                                <td>{{ $pst->instansi ?? '-' }}</td>
                                <td>{{ $pst->jabatan ?? '-' }}</td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">{{ $pst->golongan ?? '-' }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    Belum ada peserta yang didaftarkan ke kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                <a href="{{ route('kelas-mapel.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
                </a>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/pages/kelas-mapel-show.js') }}?v={{ time() }}"></script>
@endpush
