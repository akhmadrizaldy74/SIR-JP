@extends('layouts.app')

@section('title', 'Rekapitulasi Jam Pelajaran (JP)')
@section('page_title', 'Rekapitulasi Jam Pelajaran (JP)')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Rekapitulasi JP</li>
@endsection

@section('page_actions')
    <div class="d-flex gap-2">
        <a href="{{ route('rekapitulasi.tahunan', ['tahun' => $tahun]) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-calendar-range me-1"></i> Rekap Tahunan
        </a>
        <a href="{{ route('laporan.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="btn btn-navy btn-sm">
            <i class="bi bi-file-earmark-arrow-down me-1"></i> Ekspor Laporan
        </a>
    </div>
@endsection

@section('content')
@if(auth()->user()?->isKeuangan())
    @php
        $verifiedCount = isset($verifikasis) ? $verifikasis->whereIn('status', ['Disetujui', 'Ditolak'])->count() : 0;
    @endphp
    @if($verifiedCount > 0)
        <div class="alert alert-success border-0 shadow-sm rounded-3 d-flex align-items-center justify-content-between p-3 mb-4">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                    <i class="bi bi-patch-check-fill fs-5"></i>
                </div>
                <div>
                    <strong class="d-block">Notifikasi Keuangan: {{ $verifiedCount }} Data JP Sudah Diverifikasi Kepala Pusat</strong>
                    <span class="small">Anda sekarang dapat membuka Detail untuk melihat hasil JP dan mengedit JP pada periode {{ $namaBulan }} {{ $tahun }}.</span>
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-warning border-0 shadow-sm rounded-3 d-flex align-items-center gap-3 p-3 mb-4">
            <i class="bi bi-hourglass-split fs-4 text-warning"></i>
            <div>
                <strong class="d-block">Menunggu Verifikasi Kepala Pusat</strong>
                <span class="small">Detail hasil JP dan fitur Edit JP baru dapat dibuka setelah Kepala Pusat melakukan verifikasi pada periode {{ $namaBulan }} {{ $tahun }}.</span>
            </div>
        </div>
    @endif
@endif

<!-- Filter Box -->
<div class="card-custom mb-4">
    <div class="p-3">
        <form method="GET" action="{{ route('rekapitulasi.index') }}" class="row g-2 align-items-center">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Bulan</label>
                <select name="bulan" class="form-select form-select-sm">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $bulan == $m ? 'selected' : '' }}>
                            {{ (new \App\Services\JPRecapitulationService)->getNamaBulan($m) }}
                        </option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Tahun</label>
                <select name="tahun" class="form-select form-select-sm">
                    @for($y = date('Y') - 3; $y <= date('Y') + 1; $y++)
                        <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Jabatan Widyaiswara</label>
                <select name="jabatan" class="form-select form-select-sm">
                    <option value="">-- Semua Jabatan --</option>
                    @foreach($jabatanOptions as $jab)
                        <option value="{{ $jab }}" {{ $jabatan == $jab ? 'selected' : '' }}>{{ $jab }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Pencarian Nama / NIP</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Ketik nama atau NIP..." value="{{ $search }}">
            </div>
            <div class="col-md-1 d-flex align-items-end pt-3">
                <button type="submit" class="btn btn-sm btn-primary w-100" title="Terapkan Filter">
                    <i class="bi bi-filter"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Nav Tabs: Widyaiswara vs Narasumber -->
<ul class="nav nav-pills mb-3" id="rekapTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link {{ $jenisPengajar == 'Widyaiswara' ? 'active' : '' }}" id="wi-tab" data-bs-toggle="tab" data-bs-target="#tab-wi" type="button" role="tab">
            <i class="bi bi-person-badge me-1"></i> Rekapitulasi Widyaiswara (Batas Minimum: {{ $minimumJp }} JP)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link {{ $jenisPengajar == 'Narasumber' ? 'active' : '' }}" id="ns-tab" data-bs-toggle="tab" data-bs-target="#tab-ns" type="button" role="tab">
            <i class="bi bi-person-lines-fill me-1"></i> Rekapitulasi Narasumber (Non-Batas JP)
        </button>
    </li>
</ul>

<div class="tab-content" id="rekapTabContent">
    <!-- TAB WIDYAISWARA -->
    <div class="tab-pane fade {{ $jenisPengajar == 'Widyaiswara' ? 'show active' : '' }}" id="tab-wi" role="tabpanel">
        <div class="card-custom">
            <div class="card-custom-header">
                <h5 class="card-custom-title">
                    <i class="bi bi-table text-primary"></i> Rekapitulasi Jam Pelajaran Seluruh Widyaiswara &bull; Periode {{ $namaBulan }} {{ $tahun }}
                </h5>
                <span class="badge bg-light text-secondary border">Standar Minimum: {{ $minimumJp }} JP/Bulan</span>
            </div>
            <div class="table-responsive">
                <table class="table table-custom table-bordered align-middle mb-0">
                    <thead class="text-center align-middle">
                        <tr>
                            <th rowspan="2" style="width: 45px;">No.</th>
                            <th rowspan="2" class="text-start">Nama Widyaiswara & Jabatan</th>
                            <th colspan="3" class="bg-light-blue text-primary border-bottom-0">Perhitungan Jam Pelajaran (JP)</th>
                            <th rowspan="2" class="text-center">JP Dibayarkan</th>
                            <th rowspan="2" class="text-center">Batas Min</th>
                            <th rowspan="2" class="text-center">Kekurangan</th>
                            <th rowspan="2" class="text-center">Status Pencapaian</th>
                            <th rowspan="2" class="text-center">Verifikasi Kapus</th>
                            <th rowspan="2" class="text-center">Status Pembayaran</th>
                            <th rowspan="2" style="min-width: 210px; white-space: nowrap;">Aksi</th>
                        </tr>
                        <tr>
                            <th class="text-center bg-light" style="width: 95px;">Tatap Muka (A)</th>
                            <th class="text-center bg-light" style="width: 95px;">Konversi (B)</th>
                            <th class="text-center bg-light text-primary" style="width: 105px;">Total (A+B)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rekapWidyaiswara as $idx => $r)
                            <tr>
                                <td class="text-center">{{ $idx + 1 }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $r['nama_gelar'] }}</div>
                                    <div class="text-muted small">NIP. {{ $r['nip'] ?? '-' }} &bull; <span class="badge bg-light text-dark border">{{ $r['jabatan'] }}</span></div>
                                </td>
                                <td class="text-center fw-semibold text-secondary">{{ $r['total_a'] }} JP</td>
                                <td class="text-center fw-semibold text-secondary">{{ $r['total_b'] }} JP</td>
                                <td class="text-center fw-bold text-primary fs-6">{{ $r['total_ab'] }} JP</td>
                                <td class="text-center fw-semibold text-dark">{{ $r['total_dibayarkan'] }} JP</td>
                                <td class="text-center text-muted">{{ $r['minimum_jp'] }} JP</td>
                                <td class="text-center fw-semibold {{ $r['kekurangan_jp'] > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ $r['kekurangan_jp'] > 0 ? $r['kekurangan_jp'] . ' JP' : '-' }}
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-{{ $r['badge_class'] }} badge-custom">
                                        {{ $r['status_pencapaian'] }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    @php
                                        $verif = $verifikasis[$r['id']] ?? null;
                                        $verifStatus = $verif?->status ?? 'Menunggu';
                                        $verifBadge = $verifStatus === 'Disetujui' ? 'bg-success' : ($verifStatus === 'Ditolak' ? 'bg-danger' : 'bg-warning text-dark');
                                        $payStatus = $verif?->status_pembayaran ?? 'Belum Terbayarkan';
                                        $isPaid = $payStatus === 'Sudah Dibayarkan';
                                        $buktiUrl = $verif?->bukti_pembayaran ? asset('storage/' . $verif->bukti_pembayaran) : null;
                                    @endphp
                                    <span class="badge {{ $verifBadge }} badge-custom">{{ $verifStatus }}</span>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex flex-column align-items-center gap-1">
                                        <span class="badge {{ $isPaid ? 'bg-success' : 'bg-secondary' }} badge-custom">
                                            {{ $isPaid ? 'Sudah Dibayarkan' : 'Belum Terbayarkan' }}
                                        </span>
                                        @if($isPaid && $buktiUrl && (auth()->user()?->isKepalaPusat() || auth()->user()?->isKeuangan() || auth()->user()?->isAdministrator()))
                                            <a href="{{ $buktiUrl }}" target="_blank" class="btn btn-xs btn-outline-primary px-2 py-0" style="font-size: 0.72rem;">
                                                <i class="bi bi-file-earmark-check me-1"></i>Lihat Bukti
                                            </a>
                                        @endif
                                        @if(auth()->user()?->isKeuangan())
                                            <div class="d-inline-flex gap-1">
                                                <button type="button"
                                                    class="btn btn-xs {{ $isPaid ? 'btn-success' : 'btn-outline-success' }} px-2 py-0"
                                                    style="font-size: 0.72rem;"
                                                    onclick="openBayarModal({{ $r['id'] }}, '{{ addslashes($r['nama_gelar']) }}', '{{ $buktiUrl }}', '{{ addslashes($r['nama_bank'] ?? '') }}', '{{ addslashes($r['nomor_rekening'] ?? '') }}', '{{ addslashes($r['npwp'] ?? '') }}', '{{ addslashes($r['ptkp'] ?? '') }}')">
                                                    Iya
                                                </button>
                                                <button type="button"
                                                    class="btn btn-xs {{ !$isPaid ? 'btn-danger' : 'btn-outline-danger' }} px-2 py-0"
                                                    style="font-size: 0.72rem;"
                                                    onclick="setBelumTerbayarkan({{ $r['id'] }}, '{{ addslashes($r['nama_gelar']) }}', {{ $bulan }}, {{ $tahun }})">
                                                    Tidak
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center" style="white-space: nowrap;">
                                    <div class="d-inline-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        @if(auth()->user()?->isKeuangan() && $verifStatus === 'Menunggu')
                                            <span class="badge bg-light text-muted border py-1 px-2">
                                                <i class="bi bi-lock-fill me-1"></i>Belum Diverif Kapus
                                            </span>
                                        @else
                                            <a href="{{ route('rekapitulasi.detail', ['id' => $r['id'], 'bulan' => $bulan, 'tahun' => $tahun]) }}" class="btn btn-sm btn-outline-primary" title="{{ auth()->user()?->isKeuangan() ? 'Lihat & Edit JP' : 'Lihat Rekap Individual' }}">
                                                <i class="bi {{ auth()->user()?->isKeuangan() ? 'bi-pencil-square' : 'bi-file-earmark-spreadsheet' }}"></i>
                                                {{ auth()->user()?->isKeuangan() ? 'Edit JP' : 'Detail' }}
                                            </a>
                                            <a href="{{ route('laporan.export.excel_individu', ['id' => $r['id'], 'bulan' => $bulan, 'tahun' => $tahun]) }}" class="btn btn-sm btn-outline-success" title="Unduh Excel Format Rekap JP">
                                                <i class="bi bi-file-earmark-excel"></i> Excel
                                            </a>
                                        @endif
                                        @if(($verifStatus === 'Menunggu') && (auth()->user()?->isKepalaPusat() || auth()->user()?->isAdministrator()))
                                            <form id="verif-ok-{{ $r['id'] }}" action="{{ route('rekapitulasi.verifikasi', $r['id']) }}" method="POST" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="bulan" value="{{ $bulan }}">
                                                <input type="hidden" name="tahun" value="{{ $tahun }}">
                                                <input type="hidden" name="status" value="Disetujui">
                                                <button type="button" class="btn btn-sm btn-success" title="Setujui JP"
                                                        onclick="SirAlert.confirm({ title: 'Konfirmasi Verifikasi', text: 'Setujui hasil JP {{ addslashes($r['nama_gelar']) }}?', confirmButtonText: 'Ya, Setujui', isDanger: false, onConfirm: () => document.getElementById('verif-ok-{{ $r['id'] }}').submit() })">
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                            </form>
                                            <form id="verif-no-{{ $r['id'] }}" action="{{ route('rekapitulasi.verifikasi', $r['id']) }}" method="POST" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="bulan" value="{{ $bulan }}">
                                                <input type="hidden" name="tahun" value="{{ $tahun }}">
                                                <input type="hidden" name="status" value="Ditolak">
                                                <button type="button" class="btn btn-sm btn-danger" title="Tolak JP"
                                                        onclick="SirAlert.confirm({ title: 'Tolak Verifikasi JP', text: 'Tolak hasil JP {{ addslashes($r['nama_gelar']) }}?', confirmButtonText: 'Ya, Tolak', isDanger: true, onConfirm: () => document.getElementById('verif-no-{{ $r['id'] }}').submit() })">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                    Tidak ada data Widyaiswara yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB NARASUMBER -->
    <div class="tab-pane fade {{ $jenisPengajar == 'Narasumber' ? 'show active' : '' }}" id="tab-ns" role="tabpanel">
        <div class="card-custom">
            <div class="card-custom-header">
                <h5 class="card-custom-title">
                    <i class="bi bi-person-lines-fill text-primary"></i> Rekapitulasi Jam Mengajar Narasumber &bull; Periode {{ $namaBulan }} {{ $tahun }}
                </h5>
                <span class="badge bg-light text-secondary border">Non-Batas 32 JP</span>
            </div>
            <div class="table-responsive">
                <table class="table table-custom table-bordered align-middle mb-0">
                    <thead class="text-center align-middle">
                        <tr>
                            <th style="width: 45px;">No.</th>
                            <th class="text-start">Nama Narasumber</th>
                            <th>Instansi Asal</th>
                            <th class="text-center">Jumlah Sesi</th>
                            <th class="text-center">Total JP Terlaksana</th>
                            <th class="text-center">Total JP Dibayarkan</th>
                            <th class="text-center" style="width: 110px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rekapNarasumber as $idx => $r)
                            <tr>
                                <td class="text-center">{{ $idx + 1 }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $r['nama_gelar'] }}</div>
                                    <div class="text-muted small">NIK: {{ $r['nik'] }}</div>
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $r['instansi'] }}</span></td>
                                <td class="text-center">{{ $r['jumlah_kegiatan'] }} Sesi</td>
                                <td class="text-center fw-bold text-primary fs-6">{{ $r['total_jp'] }} JP</td>
                                <td class="text-center fw-semibold text-dark">{{ $r['total_dibayarkan'] }} JP</td>
                                <td class="text-center">
                                    <a href="{{ route('rekapitulasi.detail_narasumber', ['id' => $r['id'], 'bulan' => $bulan, 'tahun' => $tahun]) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye me-1"></i> Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                    Tidak ada data aktivitas narasumber pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Upload Bukti Pembayaran (Keuangan: Pilih Iya) -->
<div class="modal fade" id="modalUploadBuktiPembayaran" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
            <form id="formUploadBuktiPembayaran" method="POST" data-action-template="{{ route('rekapitulasi.pembayaran', ['widyaiswara' => '__ID__']) }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="bulan" value="{{ $bulan }}">
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="status_pembayaran" value="Sudah Dibayarkan">
                <div class="modal-header text-white" style="background-color: #0B1727;">
                    <h5 class="modal-title fw-semibold fs-6">
                        <i class="bi bi-file-earmark-arrow-up me-1"></i> Konfirmasi &amp; Upload Bukti Pembayaran
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="p-3 rounded-3 bg-primary bg-opacity-10 border border-primary-subtle mb-3 small">
                        <div class="fw-bold text-primary mb-2">
                            <i class="bi bi-bank2 me-1"></i> Data Rekening Bank Widyaiswara (Tujuan Transfer)
                        </div>
                        <div class="row g-1">
                            <div class="col-5 text-muted">Nama Penerima</div>
                            <div class="col-7 fw-bold text-dark">: <span id="buktiPembayaranWiName">-</span></div>
                            <div class="col-5 text-muted">Nama / Kode Bank</div>
                            <div class="col-7 fw-semibold text-dark">: <span id="buktiPembayaranBank">-</span></div>
                            <div class="col-5 text-muted">Nomor Rekening</div>
                            <div class="col-7 fw-bold text-primary font-monospace">: <span id="buktiPembayaranRekening">-</span></div>
                            <div class="col-5 text-muted">NPWP / PTKP</div>
                            <div class="col-7 text-dark">: <span id="buktiPembayaranNpwpPtkp">-</span></div>
                        </div>
                        <div id="buktiRekeningWarning" class="mt-2 text-danger fw-semibold d-none">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> Nama bank / nomor rekening belum diisi oleh Widyaiswara atau Admin.
                        </div>
                    </div>

                    <div id="buktiExistingWrap" class="mb-3 d-none">
                        <a href="#" target="_blank" id="buktiExistingLink" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-file-earmark-check me-1"></i> Lihat Bukti Sebelumnya
                        </a>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Upload Bukti Transfer (PDF / Foto) <span class="text-danger">*</span></label>
                        <input type="file" name="bukti_pembayaran" id="inputBuktiPembayaran" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="form-text">Maksimal 5 MB (PDF, JPG, JPEG, PNG).</div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-success fw-semibold">
                        <i class="bi bi-check-circle me-1"></i> Simpan &amp; Tandai Sudah Dibayarkan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/pages/rekapitulasi-pembayaran.js') }}?v={{ time() }}"></script>
@endpush
