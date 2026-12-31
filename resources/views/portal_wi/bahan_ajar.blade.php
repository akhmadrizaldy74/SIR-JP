@extends('layouts.app')

@section('title', 'Jadwal Pelajaran & Konversi Bahan Ajar')
@section('page_title', 'Jadwal Pelajaran & Konversi Bahan Ajar')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('portal-wi.index') }}">Widyaiswara</a></li>
    <li class="breadcrumb-item active" aria-current="page">Bahan Ajar (Konversi)</li>
@endsection

@section('content')
<div class="container-fluid p-0">
    <!-- Ringkasan & Tombol Unggah Bahan Ajar -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold text-dark mb-1">
                    <i class="bi bi-file-earmark-richtext-fill text-success me-2"></i>Konversi Bahan Ajar (Internal)
                </h5>
                <p class="text-muted small mb-0">
                    Unggah bahan ajar / modul pelatihan Anda (format <strong>JPEG, PNG, atau PDF</strong>) untuk diverifikasi Admin menjadi tambahan Konversi JP.
                </p>
            </div>
            <button type="button" class="btn btn-success fw-semibold px-4" data-bs-toggle="modal" data-bs-target="#modalKonversiBahanAjarPage" {{ !$activeWi ? 'disabled' : '' }}>
                <i class="bi bi-cloud-upload me-2"></i> Unggah Bahan Ajar
            </button>
        </div>
    </div>

    <!-- Jadwal Mata Pelatihan Terkait -->
    <div class="card-custom mb-4">
        <div class="card-custom-header">
            <h5 class="card-custom-title">
                <i class="bi bi-calendar3 text-primary"></i> Daftar Jadwal Mengajar Anda ({{ $activeWi?->nama_gelar ?? '-' }})
            </h5>
        </div>
        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th>Tanggal &amp; Jam</th>
                        <th>Mata Pelatihan</th>
                        <th>Pelatihan &amp; Angkatan</th>
                        <th class="text-center">JP</th>
                        <th>Ruangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jadwals as $jd)
                        <tr>
                            <td class="small">
                                <div class="fw-bold text-dark">{{ $jd->tanggal?->format('d/m/Y') ?? '-' }}</div>
                                <div class="text-muted">{{ substr((string)$jd->jam_mulai, 0, 5) }} - {{ substr((string)$jd->jam_selesai, 0, 5) }}</div>
                            </td>
                            <td class="fw-semibold text-dark small">{{ $jd->mataPelatihan?->nama_mata_pelatihan ?? '-' }}</td>
                            <td class="small text-muted">
                                {{ $jd->mataPelatihan?->angkatan?->pelatihan?->nama_pelatihan ?? '-' }}
                                ({{ $jd->mataPelatihan?->angkatan?->nomor_angkatan ?? '-' }})
                            </td>
                            <td class="text-center fw-bold">{{ $jd->jp_rencana }} JP</td>
                            <td class="small">{{ $jd->ruangan ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted small">Belum ada jadwal mengajar yang ditugaskan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat Pengajuan Konversi Bahan Ajar -->
    <div class="card-custom">
        <div class="card-custom-header">
            <h5 class="card-custom-title">
                <i class="bi bi-arrow-left-right text-success"></i> Riwayat Unggahan Bahan Ajar (Konversi JP)
            </h5>
        </div>
        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Judul Bahan Ajar / Kegiatan</th>
                        <th>Kategori</th>
                        <th class="text-center">Jumlah JP</th>
                        <th class="text-center">Bukti</th>
                        <th class="text-center">Status Verifikasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($konversiRiwayat as $kv)
                        <tr>
                            <td class="small fw-semibold">{{ $kv->tanggal_kegiatan?->format('d/m/Y') }}</td>
                            <td>
                                <div class="fw-semibold text-dark small">{{ $kv->nama_kegiatan }}</div>
                                <div class="text-muted small">{{ $kv->keterangan ?? '-' }}</div>
                            </td>
                            <td><span class="badge bg-light text-secondary border">{{ $kv->kategori_konversi }}</span></td>
                            <td class="text-center fw-bold text-primary">{{ $kv->jumlah_jp }} JP</td>
                            <td class="text-center">
                                @if($kv->file_bukti)
                                    <a href="{{ asset('storage/' . $kv->file_bukti) }}" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size: 0.75rem;">
                                        <i class="bi bi-file-earmark-text"></i> Lihat
                                    </a>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @php
                                    $badge = match($kv->status_validasi) {
                                        'Disetujui' => 'bg-success',
                                        'Ditolak' => 'bg-danger',
                                        default => 'bg-warning text-dark',
                                    };
                                @endphp
                                <span class="badge {{ $badge }}">{{ $kv->status_validasi }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted small">Belum ada unggahan konversi bahan ajar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($konversiRiwayat, 'hasPages') && $konversiRiwayat->hasPages())
            <div class="table-pagination-footer">
                {{ $konversiRiwayat->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal Unggah Bahan Ajar -->
<div class="modal fade" id="modalKonversiBahanAjarPage" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-cloud-upload me-2"></i>Unggah Konversi Bahan Ajar</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('portal-wi.konversi_bahan_ajar') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="widyaiswara_id" value="{{ $activeWi?->id }}">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Judul Bahan Ajar / Materi <span class="text-danger">*</span></label>
                        <input type="text" name="nama_kegiatan" class="form-control form-control-sm" placeholder="Contoh: Modul Pelatihan Instruktur" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Kategori Konversi <span class="text-danger">*</span></label>
                            <select name="kategori_konversi" class="form-select form-select-sm" required>
                                <option value="Bahan Ajar">Bahan Ajar</option>
                                <option value="Penyusunan Modul">Penyusunan Modul</option>
                                <option value="Pengembangan Kurikulum">Pengembangan Kurikulum</option>
                                <option value="Karya Tulis Ilmiah">Karya Tulis Ilmiah</option>
                                <option value="Evaluasi / Penguji">Evaluasi / Penguji</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_kegiatan" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Usulan Jumlah JP <span class="text-danger">*</span></label>
                            <input type="number" step="0.5" min="0.5" name="jumlah_jp" class="form-control form-control-sm" value="4" required>
                        </div>
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Nomor SK / Surat Tugas</label>
                            <input type="text" name="nomor_sk" class="form-control form-control-sm" placeholder="Opsional">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">File Bahan Ajar (JPEG, PNG, PDF) <span class="text-danger">*</span></label>
                        <input type="file" name="file_bukti" class="form-control form-control-sm" accept=".jpeg,.jpg,.png,.pdf" required>
                        <div class="form-text small">Maksimal 5 MB. Akan diverifikasi Admin menjadi nilai Konversi JP.</div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Keterangan Tambahan</label>
                        <textarea name="keterangan" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-success fw-semibold">Kirim ke Admin untuk Verifikasi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
