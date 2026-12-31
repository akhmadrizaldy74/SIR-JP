@extends('layouts.app')

@section('title', 'Sanggahan JP Widyaiswara')
@section('page_title', 'Sanggahan JP')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Sanggahan JP</li>
@endsection

@section('content')
@php
    $user = auth()->user();
    $isKapus = $user && $user->isKepalaPusat();
    $isAdmin = $user && ($user->isAdministrator() || $user->isPenyelenggara());
@endphp

<div class="card-custom mb-4">
    <div class="card-custom-header flex-column flex-md-row gap-3">
        <div>
            <h5 class="card-custom-title mb-1">
                <i class="bi bi-chat-square-text-fill text-warning"></i> Alur Verifikasi Sanggahan JP
            </h5>
            <div class="text-muted small">
                Kronologi: <strong>1. WI Ajukan Sanggahan</strong> &rarr; <strong>2. Verifikasi Admin</strong> &rarr; <strong>3. Persetujuan &amp; Komentar Bu Kapus</strong> &rarr; <strong>4. Admin Beritahu WI</strong>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            @if(!$isKapus)
                <button type="button" class="btn btn-warning btn-sm fw-semibold text-dark" data-bs-toggle="modal" data-bs-target="#modalTambahSanggahan">
                    <i class="bi bi-plus-circle me-1"></i> Ajukan Sanggahan Baru
                </button>
            @endif
            <form method="GET" action="{{ route('sanggahan.index') }}" class="d-flex gap-2">
                <select name="status" class="form-select form-select-sm" style="width: 190px;" onchange="this.form.submit()">
                    <option value="">-- Semua Status --</option>
                    @foreach(['Menunggu Admin', 'Diteruskan ke Kapus', 'Ditolak Admin', 'Disetujui Kapus', 'Ditolak Kapus', 'Selesai Diberitahukan'] as $st)
                        <option value="{{ $st }}" {{ $statusFilter == $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th style="width: 45px;">No.</th>
                    <th>Widyaiswara &amp; Periode</th>
                    <th class="text-center">JP Tercatat &rarr; Usulan</th>
                    <th>Alasan &amp; Bukti</th>
                    <th>Catatan Admin &amp; Komentar Bu Kapus</th>
                    <th class="text-center">Status Alur</th>
                    <th class="text-center" style="width: 210px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sanggahans as $idx => $sg)
                    <tr>
                        <td class="text-center">{{ $sanggahans->firstItem() + $idx }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $sg->widyaiswara?->nama_gelar ?? '-' }}</div>
                            <div class="text-muted small">Periode: {{ $sg->bulan }}/{{ $sg->tahun }} &bull; {{ $sg->created_at?->format('d/m/Y H:i') }}</div>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-secondary">{{ $sg->jp_tercatat }} JP</span>
                            <i class="bi bi-arrow-right mx-1 text-muted"></i>
                            <span class="badge bg-primary">{{ $sg->jp_usulan }} JP</span>
                        </td>
                        <td>
                            <div class="small text-dark mb-1">{{ $sg->alasan }}</div>
                            @if($sg->file_bukti)
                                <a href="{{ asset('storage/' . $sg->file_bukti) }}" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size: 0.75rem;">
                                    <i class="bi bi-paperclip me-1"></i> Lihat Bukti (PDF/Foto)
                                </a>
                            @endif
                        </td>
                        <td class="small">
                            @if($sg->catatan_admin)
                                <div class="mb-1"><span class="badge bg-light text-dark border">Admin:</span> {{ $sg->catatan_admin }}</div>
                            @endif
                            @if($sg->komentar_kapus)
                                <div class="p-2 rounded bg-info bg-opacity-10 border border-info-subtle">
                                    <strong class="text-primary">Komentar Bu Kapus:</strong><br>
                                    {{ $sg->komentar_kapus }}
                                </div>
                            @endif
                            @if(!$sg->catatan_admin && !$sg->komentar_kapus)
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @php
                                $badgeClass = match($sg->status) {
                                    'Menunggu Admin' => 'bg-warning text-dark',
                                    'Diteruskan ke Kapus' => 'bg-info text-dark',
                                    'Disetujui Kapus' => 'bg-success',
                                    'Selesai Diberitahukan' => 'bg-primary',
                                    'Ditolak Admin', 'Ditolak Kapus' => 'bg-danger',
                                    default => 'bg-secondary',
                                };
                            @endphp
                            <span class="badge {{ $badgeClass }}">{{ $sg->status }}</span>
                        </td>
                        <td class="text-center">
                            <div class="d-inline-flex flex-wrap justify-content-center gap-1">
                                @if($isAdmin && $sg->status === 'Menunggu Admin')
                                    <button type="button" class="btn btn-sm btn-primary" onclick="openAdminVerifyModal({{ $sg->id }}, '{{ addslashes($sg->widyaiswara?->nama_gelar ?? '') }}')">
                                        <i class="bi bi-shield-check me-1"></i> Verifikasi &amp; Teruskan
                                    </button>
                                @elseif($isKapus && $sg->status === 'Diteruskan ke Kapus')
                                    <button type="button" class="btn btn-sm btn-success" onclick="openKapusVerifyModal({{ $sg->id }}, '{{ addslashes($sg->widyaiswara?->nama_gelar ?? '') }}')">
                                        <i class="bi bi-chat-dots me-1"></i> Putuskan &amp; Komen
                                    </button>
                                @elseif($isAdmin && in_array($sg->status, ['Disetujui Kapus', 'Ditolak Kapus']))
                                    @if($sg->status === 'Disetujui Kapus')
                                        <a href="{{ route('rekapitulasi.detail', ['id' => $sg->widyaiswara_id, 'bulan' => $sg->bulan, 'tahun' => $sg->tahun]) }}" class="btn btn-sm btn-outline-success" title="Sesuaikan JP di Rekap">
                                            <i class="bi bi-pencil-square me-1"></i> Sesuaikan JP
                                        </a>
                                    @endif
                                    <form action="{{ route('sanggahan.notify_wi', $sg) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-bell-fill me-1"></i> Beritahu WI (Selesai)
                                        </button>
                                    </form>
                                @elseif($sg->status === 'Selesai Diberitahukan')
                                    <span class="text-success small fw-semibold"><i class="bi bi-check-all"></i> Sudah Diberitahukan</span>
                                @else
                                    <span class="text-muted small">Menunggu tahap berikutnya</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                            Belum ada data sanggahan JP.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($sanggahans->hasPages())
        <div class="table-pagination-footer">
            {{ $sanggahans->links() }}
        </div>
    @endif
</div>

<!-- Modal Tambah Sanggahan -->
<div class="modal fade" id="modalTambahSanggahan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-send-exclamation me-2"></i>Ajukan Sanggahan JP</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('sanggahan.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Widyaiswara <span class="text-danger">*</span></label>
                        <select name="widyaiswara_id" class="form-select form-select-sm" required>
                            @foreach($widyaiswaras as $wi)
                                <option value="{{ $wi->id }}">{{ $wi->nama_gelar }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Bulan</label>
                            <input type="number" name="bulan" min="1" max="12" class="form-control form-control-sm" value="{{ date('n') }}" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Tahun</label>
                            <input type="number" name="tahun" class="form-control form-control-sm" value="{{ date('Y') }}" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Usulan JP <span class="text-danger">*</span></label>
                            <input type="number" step="0.5" min="0.5" name="jp_usulan" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alasan Sanggahan <span class="text-danger">*</span></label>
                        <textarea name="alasan" class="form-control form-control-sm" rows="3" required></textarea>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Bukti Pendukung (JPEG, PNG, PDF) <span class="text-danger">*</span></label>
                        <input type="file" name="file_bukti" class="form-control form-control-sm" accept=".jpeg,.jpg,.png,.pdf" required>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-warning fw-semibold text-dark">Kirim Sanggahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Verifikasi Admin -->
<div class="modal fade" id="modalAdminVerify" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-shield-check me-2"></i>Verifikasi Awal Admin</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formAdminVerify" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <p class="small text-muted mb-3">Sanggahan untuk: <strong id="adminVerifyNama" class="text-dark"></strong></p>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Keputusan Verifikasi Admin</label>
                        <select name="aksi" class="form-select form-select-sm" required>
                            <option value="teruskan">Valid &amp; Teruskan ke Kepala Pusat</option>
                            <option value="tolak">Tolak Sanggahan (Tidak Valid)</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Catatan Pemeriksaan Admin</label>
                        <textarea name="catatan_admin" class="form-control form-control-sm" rows="3" placeholder="Tuliskan hasil pengecekan jadwal / berkas oleh Admin..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold">Simpan Verifikasi Admin</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Persetujuan & Komentar Bu Kapus -->
<div class="modal fade" id="modalKapusVerify" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-patch-check me-2"></i>Persetujuan &amp; Komentar Kepala Pusat</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formKapusVerify" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <p class="small text-muted mb-3">Sanggahan dari: <strong id="kapusVerifyNama" class="text-dark"></strong></p>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Keputusan Kepala Pusat <span class="text-danger">*</span></label>
                        <select name="aksi" class="form-select form-select-sm" required>
                            <option value="setujui">Setujui Sanggahan JP</option>
                            <option value="tolak">Tolak Sanggahan JP</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Komentar Bu Kapus <span class="text-danger">*</span></label>
                        <textarea name="komentar_kapus" class="form-control form-control-sm" rows="3" placeholder="Tuliskan komentar atau arahan dari Kepala Pusat terkait sanggahan ini..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-success fw-semibold">Simpan Keputusan &amp; Komentar</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function openAdminVerifyModal(id, nama) {
    document.getElementById('adminVerifyNama').textContent = nama;
    document.getElementById('formAdminVerify').action = '{{ url("sanggahan") }}/' + id + '/admin-verify';
    new bootstrap.Modal(document.getElementById('modalAdminVerify')).show();
}

function openKapusVerifyModal(id, nama) {
    document.getElementById('kapusVerifyNama').textContent = nama;
    document.getElementById('formKapusVerify').action = '{{ url("sanggahan") }}/' + id + '/kapus-verify';
    new bootstrap.Modal(document.getElementById('modalKapusVerify')).show();
}
</script>
@endpush
@endsection
