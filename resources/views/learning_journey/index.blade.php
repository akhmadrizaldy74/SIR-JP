@extends('layouts.app')

@section('title', 'Learning Journey & Lemari Arsip')
@section('page_title', 'Learning Journey & Lemari Arsip')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Learning Journey</li>
@endsection

@section('content')
<div class="container-fluid p-0">
    <!-- Filter Learning Journey Pelatihan -> Langsung Keluar Jadwal -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div>
                    <h5 class="fw-bold text-dark mb-1">
                        <i class="bi bi-diagram-3-fill text-primary me-2"></i>Learning Journey Pelatihan (Jadwal Otomatis)
                    </h5>
                    <p class="text-muted small mb-0">
                        Pilih Pelatihan dan Angkatan untuk langsung menampilkan jadwal, lalu unggah 1 link Google Drive untuk seluruh jadwal angkatan tersebut.
                    </p>
                </div>
            </div>

            <form method="GET" action="{{ route('learning-journey.index') }}" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Pilih Pelatihan</label>
                    <select name="pelatihan_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach($pelatihans as $pel)
                            <option value="{{ $pel->id }}" {{ $selectedPelatihanId == $pel->id ? 'selected' : '' }}>
                                {{ $pel->nama_pelatihan }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Pilih Angkatan</label>
                    <select name="angkatan_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">-- Semua Angkatan di Pelatihan Ini --</option>
                        @foreach($angkatans as $ang)
                            <option value="{{ $ang->id }}" {{ $selectedAngkatanId == $ang->id ? 'selected' : '' }}>
                                {{ $ang->nomor_angkatan }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                        <i class="bi bi-funnel me-1"></i> Tampilkan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- JADWAL PELATIHAN + KOLOM LINK GDRIVE DI SAMPING STATUS -->
    <div class="card-custom mb-4">
        <div class="card-custom-header flex-wrap gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h5 class="card-custom-title mb-0">
                    <i class="bi bi-calendar2-week-fill text-primary"></i>
                    Jadwal Pelatihan: {{ $activePelatihan?->nama_pelatihan ?? 'Pilih Pelatihan' }}
                </h5>
                @if($activeAngkatan)
                    <span class="badge bg-primary-subtle text-primary">{{ $activeAngkatan->nomor_angkatan }}</span>
                    @if($activeAngkatan->is_lengkap)
                        <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Link GDrive Tersedia</span>
                    @else
                        <span class="badge bg-warning text-dark">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>Belum Ada Link GDrive
                        </span>
                    @endif
                @endif
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-dark border">{{ $jadwals->count() }} Sesi Jadwal</span>
                @if($activeAngkatan)
                    @if($activeAngkatan->gdrive_link)
                        <a href="{{ $activeAngkatan->gdrive_link }}" target="_blank" class="btn btn-sm btn-outline-success fw-semibold">
                            <i class="bi bi-google me-1"></i> Buka GDrive
                        </a>
                    @endif
                    <button type="button"
                        class="btn btn-sm btn-primary fw-semibold btn-open-arsip-modal"
                        data-angkatan-id="{{ $activeAngkatan->id }}"
                        data-label="{{ $activePelatihan?->nama_pelatihan }} - {{ $activeAngkatan->nomor_angkatan }}"
                        data-link="{{ $activeAngkatan->gdrive_link ?? '' }}">
                        <i class="bi bi-cloud-upload me-1"></i> Upload Link Journey
                    </button>
                @endif
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th style="width: 45px;">No.</th>
                        <th>Tanggal &amp; Jam</th>
                        <th>Mata Pelatihan</th>
                        <th>Pengajar</th>
                        <th>Ruangan &amp; Metode</th>
                        <th class="text-center">JP</th>
                        <th class="text-center">Status</th>
                        <th class="text-center" style="min-width: 170px;">Link Journey (GDrive)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jadwals as $i => $jd)
                        @php
                            $rowAng = $jd->resolved_angkatan ?? $activeAngkatan;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $i + 1 }}</td>
                            <td class="small">
                                <div class="fw-bold text-dark">{{ $jd->tanggal?->format('d/m/Y') ?? '-' }}</div>
                                <div class="text-muted">{{ substr((string)$jd->jam_mulai, 0, 5) }} - {{ substr((string)$jd->jam_selesai, 0, 5) }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $jd->mataPelatihan?->nama_mata_pelatihan ?? '-' }}</div>
                                <div class="text-muted small">{{ $rowAng?->nomor_angkatan ?? '-' }}</div>
                            </td>
                            <td class="small">
                                {{ $jd->penugasanPengajar?->widyaiswara?->nama_gelar ?? $jd->penugasanPengajar?->narasumber?->nama_gelar ?? '-' }}
                            </td>
                            <td class="small">
                                <div>{{ $jd->ruangan ?? '-' }}</div>
                                <span class="badge bg-light text-secondary border">{{ $jd->metode ?? '-' }}</span>
                            </td>
                            <td class="text-center fw-bold">{{ $jd->jp_rencana }} JP</td>
                            <td class="text-center">
                                <span class="badge bg-{{ $jd->status === 'Terlaksana' ? 'success' : 'primary' }}">{{ $jd->status }}</span>
                            </td>
                            <td class="text-center">
                                @if($rowAng && $rowAng->gdrive_link)
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            <i class="bi bi-check-circle-fill me-1"></i>Lengkap
                                        </span>
                                        <a href="{{ $rowAng->gdrive_link }}" target="_blank" class="btn btn-xs btn-outline-success px-2 py-0" style="font-size: 0.74rem;">
                                            <i class="bi bi-box-arrow-up-right"></i> Buka
                                        </a>
                                    </div>
                                @else
                                    <span class="badge bg-warning text-dark">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>Belum Ada Link
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted small">
                                Belum ada jadwal terdaftar pada pelatihan/angkatan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- POP UP UPLOAD LINK JOURNEY (GOOGLE DRIVE) -->
<div class="modal fade" id="modalUploadLinkJourney" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
            <div class="modal-header text-white" style="background-color: #0B1727;">
                <h5 class="modal-title fw-bold fs-6">
                    <i class="bi bi-folder-symlink-fill text-warning me-2"></i>Upload Link Journey (Google Drive)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="formUploadLinkJourney" method="POST" data-action-template="{{ route('learning-journey.arsip.update', ['angkatan' => '__ID__']) }}">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <div class="small text-muted">Pelatihan &amp; Angkatan:</div>
                        <div class="fw-bold text-dark" id="modalJourneyLabel">-</div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Link Google Drive (Satu Lemari Arsip) <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="bi bi-google text-success"></i></span>
                            <input type="url" name="gdrive_link" id="modalJourneyGdriveLink" class="form-control" placeholder="https://drive.google.com/drive/folders/..." required>
                        </div>
                        <div class="form-text small">Satu link Google Drive ini otomatis berlaku untuk semua sesi jadwal pada angkatan tersebut.</div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold">
                        <i class="bi bi-save me-1"></i> Simpan Link Journey
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById('modalUploadLinkJourney');
    const form = document.getElementById('formUploadLinkJourney');
    const template = form?.dataset.actionTemplate || '/learning-journey/arsip/__ID__';

    document.querySelectorAll('.btn-open-arsip-modal').forEach(btn => {
        btn.addEventListener('click', function() {
            const angId = this.dataset.angkatanId;
            const label = this.dataset.label || '-';
            const link = this.dataset.link || '';

            form.action = template.replace('__ID__', angId);
            document.getElementById('modalJourneyLabel').textContent = label;
            document.getElementById('modalJourneyGdriveLink').value = link;

            new bootstrap.Modal(modalEl).show();
        });
    });
});
</script>
@endpush
