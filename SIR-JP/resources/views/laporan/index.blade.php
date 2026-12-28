@extends('layouts.app')

@section('title', 'Pusat Ekspor Laporan')
@section('page_title', 'Pusat Ekspor Laporan')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Laporan</li>
@endsection

@section('content')
<div class="row justify-content-center mt-2">
    <div class="col-lg-8 col-xl-7">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="p-4 border-bottom bg-white d-flex align-items-center gap-3">
                <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; flex-shrink: 0;">
                    <i class="bi bi-file-earmark-bar-graph fs-4"></i>
                </div>
                <div>
                    <h5 class="fw-bold text-dark mb-1">Ekspor Laporan Rekapitulasi JP</h5>
                    <p class="text-muted small mb-0">Unduh laporan rekapitulasi jam pelajaran seluruh Widyaiswara dalam format Excel atau PDF.</p>
                </div>
            </div>

            <div class="p-4 bg-light bg-opacity-50">
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">
                            <i class="bi bi-calendar-month me-1"></i> Bulan Periode
                        </label>
                        <select id="global_bulan" class="form-select shadow-none border-secondary-subtle">
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ $bulan == $m ? 'selected' : '' }}>
                                    {{ (new \App\Services\JPRecapitulationService)->getNamaBulan($m) }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">
                            <i class="bi bi-calendar-event me-1"></i> Tahun
                        </label>
                        <select id="global_tahun" class="form-select shadow-none border-secondary-subtle">
                            @for($y = date('Y') - 3; $y <= date('Y') + 1; $y++)
                                <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-sm-6">
                        <button type="button" class="btn btn-success w-100 py-2 fw-semibold shadow-sm" onclick="exportLaporan('excel')">
                            <i class="bi bi-file-earmark-excel me-2"></i> Unduh Excel (.xlsx)
                        </button>
                    </div>
                    <div class="col-sm-6">
                        <button type="button" class="btn btn-danger w-100 py-2 fw-semibold shadow-sm" onclick="exportLaporan('pdf')">
                            <i class="bi bi-file-earmark-pdf me-2"></i> Unduh PDF (.pdf)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function exportLaporan(type) {
    const bulan = document.getElementById('global_bulan').value;
    const tahun = document.getElementById('global_tahun').value;
    const baseUrl = type === 'excel'
        ? '{{ route("laporan.export.excel_semua") }}'
        : '{{ route("laporan.export.pdf_semua") }}';
    window.open(`${baseUrl}?bulan=${bulan}&tahun=${tahun}`, '_blank');
}
</script>
@endpush
