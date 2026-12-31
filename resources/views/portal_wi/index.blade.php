@extends('layouts.app')

@section('title', 'Workspace Widyaiswara')
@section('page_title', 'Workspace Widyaiswara')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Widyaiswara</li>
@endsection

@section('content')
<div class="container-fluid p-0">
    <!-- Ringkasan Profil & Capaian JP Pribadi -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                    <i class="bi bi-person-badge-fill fs-4"></i>
                </div>
                <div>
                    <div class="fw-bold text-dark fs-6">Halo, {{ $activeWi?->nama_gelar ?? auth()->user()?->name ?? 'Widyaiswara' }}</div>
                    @if($activeWi && $rekap)
                        <div class="text-muted small">
                            {{ $activeWi->jabatan ?? '-' }} &bull;
                            Total JP Bulan Ini:
                            <strong class="text-primary">{{ $rekap['total_ab'] ?? 0 }} JP</strong>
                            / Min {{ $rekap['minimum_jp'] ?? 32 }} JP
                            @if(($rekap['kekurangan_jp'] ?? 0) > 0)
                                <span class="badge bg-danger ms-1">Kurang {{ $rekap['kekurangan_jp'] }} JP</span>
                            @else
                                <span class="badge bg-success ms-1">Memenuhi</span>
                            @endif
                        </div>
                    @else
                        <div class="text-warning-emphasis small fw-semibold">
                            Data diri Widyaiswara Anda belum terhubung/diisi. Silakan lengkapi di menu <strong>Isi Data Diri</strong>.
                        </div>
                    @endif
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                @if(!empty($isAdmin))
                    <form method="GET" action="{{ route('portal-wi.index') }}" class="d-flex align-items-center gap-2">
                        <label class="small text-muted fw-semibold text-nowrap mb-0">Lihat Akun WI:</label>
                        <select name="widyaiswara_id" class="form-select form-select-sm" style="min-width: 240px;" onchange="this.form.submit()">
                            @foreach($widyaiswaras as $wi)
                                <option value="{{ $wi->id }}" {{ $activeWi?->id == $wi->id ? 'selected' : '' }}>
                                    {{ $wi->nama_gelar }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @else
                    <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">
                        <i class="bi bi-person-check-fill me-1"></i> Akun Pribadi Widyaiswara
                    </span>
                @endif
                <a href="{{ route('portal-wi.profil') }}" class="btn btn-sm btn-outline-primary fw-semibold">
                    <i class="bi bi-person-vcard me-1"></i> Isi Data Diri
                </a>
            </div>
        </div>
    </div>

    @if(!$activeWi || !empty($missingProfilFields))
        <div class="alert alert-warning border-0 shadow-sm rounded-4 d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div class="small">
                <i class="bi bi-exclamation-circle-fill me-1"></i>
                @if(!$activeWi)
                    <strong>Data Diri Belum Diisi:</strong> Lengkapi data diri Anda (Gelar, NIK, NPWP, PTKP, Bank, No. Rekening, dll) agar terdaftar di sistem Admin &amp; bisa mengisi absen.
                @else
                    <strong>Data Diri Belum Lengkap:</strong> {{ implode(', ', $missingProfilFields) }} masih kosong. Lengkapi agar muncul di Admin &amp; Keuangan.
                @endif
            </div>
            <a href="{{ route('portal-wi.profil') }}" class="btn btn-sm btn-warning fw-semibold text-dark">
                Isi Data Diri Sekarang
            </a>
        </div>
    @endif

    <!-- JADWAL MENGAJAR & ABSENSI HARIAN SESUAI TANGGAL -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
        <div class="card-header bg-white border-bottom p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold text-dark mb-1">
                    <i class="bi bi-calendar-check-fill text-primary me-2"></i>Jadwal Mengajar &amp; Absensi Anda
                </h5>
                <p class="text-muted small mb-0">
                    Pilih tanggal mengajar untuk melihat jadwal khusus milik Anda pada hari tersebut dan langsung mengisi absen.
                </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge bg-dark text-white px-3 py-2 font-monospace" id="liveClockBadge">
                    <i class="bi bi-clock-fill text-warning me-1"></i> <span id="liveClockText">--:--:--</span> WIB
                </span>
                <label for="filterTanggalAbsen" class="small fw-semibold text-secondary mb-0 text-nowrap ms-1">Tanggal:</label>
                <input type="date" id="filterTanggalAbsen" class="form-control form-control-sm" value="{{ $selectedTanggal }}" style="width: 165px;">
                <span id="labelHariTanggal" class="badge bg-primary-subtle text-primary px-3 py-2"></span>
            </div>
        </div>

        <div class="card-body p-4">
            <!-- Quick jump chips ke tanggal yang benar-benar ada jadwal WI ini -->
            @php
                $scheduledDates = $jadwalItems->pluck('tanggal')->filter()->unique()->values();
            @endphp
            @if($scheduledDates->isNotEmpty())
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <span class="small text-muted fw-semibold"><i class="bi bi-clock-history me-1"></i>Tanggal Terjadwal Anda:</span>
                    @foreach($scheduledDates->take(6) as $tglChip)
                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-3 py-1 quick-date-chip" data-date="{{ $tglChip }}" style="font-size: 0.78rem;">
                            {{ \Carbon\Carbon::parse($tglChip)->locale('id')->translatedFormat('D, d M Y') }}
                        </button>
                    @endforeach
                </div>
            @endif

            <!-- List Pengingat 15 Menit Sebelum Jam Mulai -->
            <div id="absenReminderContainer" class="mb-3 d-none"></div>

            <!-- List Jadwal Terfilter Pada Tanggal Dipilih -->
            <div id="jadwalListContainer" class="row g-3"></div>
        </div>
    </div>

    <!-- INFORMASI PEMBAYARAN & BUKTI TRANSFER DARI KEUANGAN -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
        <div class="card-header bg-white border-bottom p-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold text-dark mb-0 fs-6">
                    <i class="bi bi-cash-coin text-success me-2"></i>Informasi Pembayaran &amp; Bukti Transfer (Keuangan)
                </h5>
                <div class="text-muted small">Daftar mata pelatihan yang telah dibayarkan beserta tanggal transfer dan bukti resmi dari Keuangan.</div>
            </div>
            @if(isset($pembayaranRiwayat) && $pembayaranRiwayat->isNotEmpty())
                <span class="badge bg-success-subtle text-success px-3 py-2">{{ $pembayaranRiwayat->count() }} Pembayaran Terkonfirmasi</span>
            @endif
        </div>
        <div class="card-body p-4">
            @if(isset($pembayaranRiwayat) && $pembayaranRiwayat->isNotEmpty())
                <div class="row g-3">
                    @foreach($pembayaranRiwayat as $pb)
                        <div class="col-md-6">
                            <div class="border rounded-3 p-3 h-100 bg-success bg-opacity-10 border-success-subtle d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div>
                                            <div class="fw-bold text-dark">{{ $pb['periode'] }}</div>
                                            <div class="text-muted small">
                                                <i class="bi bi-calendar-check me-1 text-success"></i>Tanggal Transfer: <strong>{{ $pb['tanggal_transfer'] }}</strong>
                                            </div>
                                        </div>
                                        <span class="badge bg-success">Sudah Dibayarkan</span>
                                    </div>

                                    <div class="mb-2">
                                        <div class="small fw-semibold text-secondary mb-1">Mata Pelatihan yang Diajar:</div>
                                        @if($pb['mapel_list']->isNotEmpty())
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach($pb['mapel_list'] as $mpName)
                                                    <span class="badge bg-white text-dark border">{{ $mpName }}</span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-muted small">Tidak ada catatan tatap muka</span>
                                        @endif
                                        @if($pb['konv_list']->isNotEmpty())
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                @foreach($pb['konv_list'] as $kvName)
                                                    <span class="badge bg-light text-primary border">{{ $kvName }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    @if($pb['nama_bank'] || $pb['nomor_rekening'])
                                        <div class="text-muted small mb-2">
                                            <i class="bi bi-bank2 me-1"></i> {{ $pb['nama_bank'] ?: '-' }} &bull; <span class="font-monospace">{{ $pb['nomor_rekening'] ?: '-' }}</span>
                                        </div>
                                    @endif
                                </div>

                                @if($pb['bukti_url'])
                                    <div class="pt-2 border-top border-success-subtle mt-2">
                                        <a href="{{ $pb['bukti_url'] }}" target="_blank" class="btn btn-sm btn-success fw-semibold w-100">
                                            <i class="bi bi-file-earmark-check me-1"></i> Lihat Bukti
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-3 text-muted small">
                    <i class="bi bi-wallet2 fs-3 d-block mb-1 text-secondary"></i>
                    Belum ada status pembayaran <strong>Sudah Dibayarkan</strong> dari Keuangan.
                </div>
            @endif
        </div>
    </div>

    <!-- 2. UNGGAH BAHAN AJAR (KONVERSI JP) & SANGGAHAN JP -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h5 class="fw-bold text-dark mb-0">
                                <i class="bi bi-file-earmark-richtext-fill text-success me-2"></i>Konversi Bahan Ajar (Internal)
                            </h5>
                            <span class="badge bg-success-subtle text-success">JPEG / PNG / PDF</span>
                        </div>
                        <p class="text-muted small mb-3">
                            Unggah modul atau bahan ajar yang telah disusun agar diverifikasi oleh Admin menjadi tambahan Konversi JP.
                        </p>
                    </div>
                    <button type="button" class="btn btn-success w-100 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalKonversiBahanAjar" {{ !$activeWi ? 'disabled' : '' }}>
                        <i class="bi bi-cloud-upload me-2"></i> Unggah Bahan Ajar untuk Konversi JP
                    </button>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-warning bg-opacity-10">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h5 class="fw-bold text-dark mb-0">
                                <i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Sanggahan JP
                            </h5>
                            <span class="badge bg-warning text-dark">Verifikasi Admin &amp; Bu Kapus</span>
                        </div>
                        <p class="text-muted small mb-3">
                            Jika total JP Anda masih kurang atau belum sesuai catatan, ajukan sanggahan dengan lampiran bukti untuk diperiksa Admin dan disetujui Kepala Pusat.
                        </p>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-warning fw-semibold text-dark flex-grow-1" data-bs-toggle="modal" data-bs-target="#modalAjukanSanggahan" {{ !$activeWi ? 'disabled' : '' }}>
                            <i class="bi bi-send-exclamation me-1"></i> Ajukan Sanggahan JP
                        </button>
                        <a href="{{ route('sanggahan.index') }}" class="btn btn-outline-dark fw-semibold">
                            Riwayat &amp; Komentar
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. RIWAYAT PENGAJUAN KONVERSI & SANGGAHAN PRIBADI -->
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card-custom h-100">
                <div class="card-custom-header">
                    <h5 class="card-custom-title">
                        <i class="bi bi-arrow-left-right text-success"></i> Status Pengajuan Konversi Bahan Ajar
                    </h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Bahan Ajar / Kegiatan</th>
                                <th class="text-center">JP</th>
                                <th class="text-center">Bukti</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($konversiRiwayat as $kv)
                                <tr>
                                    <td class="small">{{ $kv->tanggal_kegiatan?->format('d/m/Y') }}</td>
                                    <td>
                                        <div class="fw-semibold text-dark small">{{ $kv->nama_kegiatan }}</div>
                                        <div class="text-muted" style="font-size: 0.75rem;">{{ $kv->kategori_konversi }}</div>
                                    </td>
                                    <td class="text-center fw-bold">{{ $kv->jumlah_jp }}</td>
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
                                    <td colspan="5" class="text-center text-muted py-4 small">Belum ada pengajuan konversi bahan ajar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card-custom h-100">
                <div class="card-custom-header">
                    <h5 class="card-custom-title">
                        <i class="bi bi-chat-square-text-fill text-warning"></i> Status Sanggahan &amp; Komentar Bu Kapus
                    </h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th>Periode</th>
                                <th>Usulan JP</th>
                                <th>Status Proses</th>
                                <th>Catatan / Komentar Bu Kapus</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($sanggahanRiwayat as $sg)
                                <tr>
                                    <td class="small fw-semibold">{{ $sg->bulan }}/{{ $sg->tahun }}</td>
                                    <td class="small">{{ $sg->jp_tercatat }} &rarr; <strong>{{ $sg->jp_usulan }} JP</strong></td>
                                    <td>
                                        <span class="badge bg-info text-dark">{{ $sg->status }}</span>
                                    </td>
                                    <td class="small text-muted">{{ $sg->komentar_kapus ?: ($sg->catatan_admin ?: '-') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4 small">Belum ada pengajuan sanggahan JP.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL ABSEN MENGAJAR (OTOMATIS TERKUNCI KE JADWAL & TANGGAL TERPILIH) -->
<div class="modal fade" id="modalAbsenMengajar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-calendar-check me-2"></i>Konfirmasi Absen Mengajar JP</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('portal-wi.absen_mengajar') }}" method="POST">
                @csrf
                <input type="hidden" name="widyaiswara_id" value="{{ $activeWi?->id }}">
                <input type="hidden" name="jadwal_id" id="absenJadwalId">
                <div class="modal-body p-4">
                    <div class="p-3 rounded-3 bg-primary bg-opacity-10 border border-primary-subtle mb-3">
                        <div class="fw-bold text-dark small" id="absenInfoMapel">-</div>
                        <div class="text-muted small" id="absenInfoPelatihan">-</div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Tanggal Jadwal</label>
                            <input type="text" id="absenTanggalDisplay" class="form-control form-control-sm bg-light" readonly>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Jam Jadwal</label>
                            <input type="text" id="absenJamJadwalDisplay" class="form-control form-control-sm bg-light" readonly>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Jam Absen Real-Time</label>
                            <input type="text" id="absenJamRealtimeDisplay" class="form-control form-control-sm bg-light fw-bold text-primary font-monospace" readonly>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jumlah JP <span class="text-danger">*</span></label>
                        <input type="number" step="0.5" min="0.5" name="jp_aktual" id="absenJpAktual" class="form-control form-control-sm" readonly required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Pokok Bahasan / Catatan Mengajar</label>
                        <textarea name="catatan" class="form-control form-control-sm" rows="2" placeholder="Ringkasan materi yang disampaikan pada sesi ini..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold">Simpan &amp; Kirim ke Admin PPSDMK</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL KONVERSI BAHAN AJAR (INTERNAL) -->
<div class="modal fade" id="modalKonversiBahanAjar" tabindex="-1" aria-hidden="true">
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
                        <label class="form-label small fw-semibold">Judul Bahan Ajar / Kegiatan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_kegiatan" class="form-control form-control-sm" placeholder="Contoh: Modul Pelatihan Instruktur Dasar" required>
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
                        <label class="form-label small fw-semibold">Unggah Bahan Ajar (JPEG, PNG, PDF) <span class="text-danger">*</span></label>
                        <input type="file" name="file_bukti" class="form-control form-control-sm" accept=".jpeg,.jpg,.png,.pdf" required>
                        <div class="form-text small">Maksimal 5 MB. Akan diverifikasi oleh Admin menjadi Konversi JP.</div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Keterangan Tambahan</label>
                        <textarea name="keterangan" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-success fw-semibold">Kirim untuk Verifikasi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL AJUKAN SANGGAHAN JP -->
<div class="modal fade" id="modalAjukanSanggahan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-send-exclamation me-2"></i>Ajukan Sanggahan JP</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('sanggahan.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="widyaiswara_id" value="{{ $activeWi?->id }}">
                <div class="modal-body p-4">
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Bulan</label>
                            <input type="number" name="bulan" min="1" max="12" class="form-control form-control-sm" value="{{ $bulan }}" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Tahun</label>
                            <input type="number" name="tahun" class="form-control form-control-sm" value="{{ $tahun }}" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">JP Seharusnya <span class="text-danger">*</span></label>
                            <input type="number" step="0.5" min="0.5" name="jp_usulan" class="form-control form-control-sm" placeholder="Contoh: 36" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alasan Sanggahan <span class="text-danger">*</span></label>
                        <textarea name="alasan" class="form-control form-control-sm" rows="3" placeholder="Jelaskan sesi mengajar / bahan ajar yang belum masuk atau kurang..." required></textarea>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Upload Bukti Pendukung (JPEG, PNG, PDF) <span class="text-danger">*</span></label>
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
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const allJadwals = @json($jadwalItems);
    const dateInput = document.getElementById('filterTanggalAbsen');
    const dayLabel = document.getElementById('labelHariTanggal');
    const container = document.getElementById('jadwalListContainer');

    const hariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const bulanIndo = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    function formatIndoDate(ymd) {
        if (!ymd) return '-';
        const parts = ymd.split('-');
        if (parts.length !== 3) return ymd;
        const d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
        return hariIndo[d.getDay()] + ', ' + parts[2] + ' ' + bulanIndo[d.getMonth()] + ' ' + parts[0];
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
    }

    let activeModalJadwal = null;
    const serverTimeOffsetMs = {{ now()->timestamp * 1000 }} - Date.now();

    function getRealtimeNow() {
        return new Date(Date.now() + serverTimeOffsetMs);
    }

    function updateRealtimeClock() {
        const now = getRealtimeNow();
        const pad = n => String(n).padStart(2, '0');
        const hms = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;

        const clockText = document.getElementById('liveClockText');
        if (clockText) clockText.textContent = hms;

        const modalClock = document.getElementById('absenJamRealtimeDisplay');
        if (modalClock) modalClock.value = hms + ' WIB';

        // Cek pengingat 15 menit sebelum jam mulai untuk jadwal hari ini yang belum absen
        const reminderBox = document.getElementById('absenReminderContainer');
        if (reminderBox) {
            const todayStr = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
            const alerts = [];
            allJadwals.forEach(j => {
                if (j.sudah_absen || j.tanggal !== todayStr) return;
                const [y, m, d] = j.tanggal.split('-').map(Number);
                const [hh, mm] = (j.jam_mulai || '08:00').split(':').map(Number);
                const schedStart = new Date(y, m - 1, d, hh, mm, 0);
                const diffMinutes = Math.ceil((schedStart.getTime() - now.getTime()) / 60000);

                if (diffMinutes >= 0 && diffMinutes <= 15) {
                    alerts.push(`<strong>Pengingat Absen:</strong> Kelas <strong>${escapeHtml(j.mata_pelatihan)}</strong> dimulai dalam <strong>${diffMinutes} menit</strong> (pukul ${escapeHtml(j.jam_mulai)} WIB). Segera isi absen sebelum jam mulai!`);
                } else if (diffMinutes < 0) {
                    alerts.push(`<strong>Perhatian:</strong> Jadwal <strong>${escapeHtml(j.mata_pelatihan)}</strong> sudah dimulai sejak pukul ${escapeHtml(j.jam_mulai)} WIB. Segera isi absen sekarang.`);
                }
            });

            if (alerts.length > 0) {
                reminderBox.classList.remove('d-none');
                reminderBox.innerHTML = alerts.map(msg => `
                    <div class="alert alert-warning border-warning shadow-sm py-2 px-3 mb-2 small d-flex align-items-center gap-2">
                        <i class="bi bi-alarm-fill text-danger fs-5"></i>
                        <div>${msg}</div>
                    </div>
                `).join('');
            } else {
                reminderBox.classList.add('d-none');
                reminderBox.innerHTML = '';
            }
        }
    }

    setInterval(updateRealtimeClock, 1000);
    updateRealtimeClock();

    function renderJadwalsForDate(ymd) {
        dayLabel.textContent = formatIndoDate(ymd);

        document.querySelectorAll('.quick-date-chip').forEach(btn => {
            if (btn.dataset.date === ymd) {
                btn.classList.remove('btn-outline-primary');
                btn.classList.add('btn-primary');
            } else {
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-outline-primary');
            }
        });

        const matched = allJadwals.filter(j => j.tanggal === ymd);

        if (matched.length === 0) {
            container.innerHTML = `
                <div class="col-12">
                    <div class="text-center py-4 px-3 border rounded-3 bg-light">
                        <i class="bi bi-calendar-x fs-2 text-muted d-block mb-2"></i>
                        <div class="fw-semibold text-dark mb-1">Tidak ada jadwal mengajar Anda pada ${escapeHtml(formatIndoDate(ymd))}</div>
                        <div class="text-muted small">Silakan pilih tanggal lain atau klik salah satu tanggal terjadwal Anda di atas.</div>
                    </div>
                </div>
            `;
            return;
        }

        container.innerHTML = matched.map(j => `
            <div class="col-md-6">
                <div class="border rounded-3 p-3 h-100 d-flex flex-column justify-content-between ${j.sudah_absen ? 'bg-success bg-opacity-10 border-success-subtle' : 'bg-white shadow-sm'}">
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="badge bg-primary-subtle text-primary">
                                <i class="bi bi-clock me-1"></i>${escapeHtml(j.jam_mulai)} - ${escapeHtml(j.jam_selesai)} WIB
                            </span>
                            ${j.sudah_absen
                                ? `<div class="d-flex gap-1">
                                     <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Sudah Absen</span>
                                     ${j.ketepatan === 'Telat'
                                        ? '<span class="badge bg-danger">Telat</span>'
                                        : (j.ketepatan === 'Tepat Waktu' ? '<span class="badge bg-primary">Tepat Waktu</span>' : '')}
                                   </div>`
                                : '<span class="badge bg-warning text-dark">Belum Absen</span>'}
                        </div>
                        <h6 class="fw-bold text-dark mb-1">${escapeHtml(j.mata_pelatihan)}</h6>
                        <div class="text-muted small mb-2">${escapeHtml(j.pelatihan)} &bull; ${escapeHtml(j.angkatan)}</div>
                        <div class="d-flex flex-wrap gap-2 small text-secondary mb-3">
                            <span><i class="bi bi-geo-alt me-1"></i>${escapeHtml(j.ruangan)}</span>
                            <span>&bull;</span>
                            <span><i class="bi bi-award me-1"></i><strong>${j.jp_rencana} JP</strong></span>
                        </div>
                    </div>
                    <div>
                        ${j.sudah_absen
                            ? '<button type="button" class="btn btn-sm btn-outline-success w-100" disabled><i class="bi bi-check2-all me-1"></i>Absensi Sudah Tercatat</button>'
                            : `<button type="button" class="btn btn-sm btn-primary w-100 fw-semibold btn-open-absen" data-id="${j.id}">
                                <i class="bi bi-check2-circle me-1"></i>Isi Absen Mengajar Sekarang
                               </button>`}
                    </div>
                </div>
            </div>
        `).join('');

        container.querySelectorAll('.btn-open-absen').forEach(btn => {
            btn.addEventListener('click', function() {
                const j = allJadwals.find(item => String(item.id) === String(this.dataset.id));
                if (!j) return;
                activeModalJadwal = j;
                document.getElementById('absenJadwalId').value = j.id;
                document.getElementById('absenInfoMapel').textContent = j.mata_pelatihan;
                document.getElementById('absenInfoPelatihan').textContent = j.pelatihan + ' • ' + j.angkatan + ' (' + formatIndoDate(j.tanggal) + ')';
                document.getElementById('absenTanggalDisplay').value = formatIndoDate(j.tanggal);
                document.getElementById('absenJamJadwalDisplay').value = j.jam_mulai + ' - ' + j.jam_selesai + ' WIB';
                document.getElementById('absenJpAktual').value = j.jp_rencana;
                updateRealtimeClock();
                new bootstrap.Modal(document.getElementById('modalAbsenMengajar')).show();
            });
        });
    }

    dateInput?.addEventListener('change', function() {
        renderJadwalsForDate(this.value);
    });

    document.querySelectorAll('.quick-date-chip').forEach(btn => {
        btn.addEventListener('click', function() {
            dateInput.value = this.dataset.date;
            renderJadwalsForDate(this.dataset.date);
        });
    });

    renderJadwalsForDate(dateInput?.value);
});
</script>
@endpush
