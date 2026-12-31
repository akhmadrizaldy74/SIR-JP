<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\WidyaiswaraController;
use App\Http\Controllers\NarasumberController;
use App\Http\Controllers\PenyelenggaraController;
use App\Http\Controllers\PelatihanController;
use App\Http\Controllers\AngkatanController;
use App\Http\Controllers\MataPelatihanController;
use App\Http\Controllers\PenugasanPengajarController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\RealisasiController;
use App\Http\Controllers\KonversiJpController;
use App\Http\Controllers\RekapitulasiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RuanganController;
use App\Http\Controllers\KelasMapelController;
use App\Http\Controllers\PesertaController;
use App\Http\Controllers\AspekPenilaianSikapController;
use App\Http\Controllers\FormEvaluasiController;
use App\Http\Controllers\ParticipantAuthController;
use App\Http\Controllers\ParticipantPortalController;
use App\Http\Controllers\ParticipantTugasController;
use App\Http\Controllers\AttendanceSessionController;
use App\Http\Controllers\AttendanceManualController;
use App\Http\Controllers\AttendanceRequestController;
use App\Http\Controllers\ClassDocumentationController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\ParticipantAccessController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\MoocController;
use App\Http\Controllers\JenisPelatihanController;
use App\Http\Controllers\MetodePembelajaranController;
use App\Http\Controllers\TahunKurikulumController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\WidyaiswaraPortalController;
use App\Http\Controllers\SanggahanJpController;
use App\Http\Controllers\LearningJourneyController;

/*
|--------------------------------------------------------------------------
| Web Routes - SIR-JP (Sistem Informasi Rekapitulasi Jam Pelajaran)
|--------------------------------------------------------------------------
*/

// Authentication (Admin Penyelenggara)
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:15,1')->name('login.post');
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ==============================================================
// PORTAL PRESENSI PESERTA DIKLAT (SEPARATE & MOBILE-OPTIMIZED)
// ==============================================================
Route::get('/presensi/login', [ParticipantAuthController::class, 'showLoginForm'])->name('portal.login');
Route::post('/presensi/login', [ParticipantAuthController::class, 'login'])->middleware('throttle:15,1')->name('portal.login.post');
Route::post('/presensi/logout', [ParticipantAuthController::class, 'logout'])->name('portal.logout');
Route::get('/presensi/bukti/{id}', [ParticipantPortalController::class, 'viewBukti'])->name('portal.presensi.bukti');

Route::middleware(\App\Http\Middleware\EnsureParticipantAuth::class)->prefix('presensi')->name('portal.')->group(function () {
    Route::get('/', [ParticipantPortalController::class, 'dashboard'])->name('dashboard');
    Route::post('/pilih-pelatihan', [ParticipantPortalController::class, 'selectAngkatan'])->name('pilih-pelatihan');
    Route::post('/ganti-pelatihan', [ParticipantPortalController::class, 'resetAngkatan'])->name('ganti-pelatihan');
    Route::get('/scan', [ParticipantPortalController::class, 'scan'])->name('scan');
    Route::post('/scan', [ParticipantPortalController::class, 'submitScan'])->name('scan.post');
    Route::get('/riwayat', [ParticipantPortalController::class, 'riwayat'])->name('riwayat');
    Route::get('/pengajuan', [ParticipantPortalController::class, 'pengajuan'])->name('pengajuan');
    Route::post('/pengajuan', [ParticipantPortalController::class, 'submitPengajuan'])->name('pengajuan.post');
    Route::post('/presensi-mandiri/{sessionId}', [ParticipantPortalController::class, 'submitDirectPresensi'])->name('presensi.direct.post');

    // Modul Tugas Peserta
    Route::get('/tugas', [ParticipantTugasController::class, 'index'])->name('tugas.index');
    Route::post('/tugas/{id}/upload', [ParticipantTugasController::class, 'upload'])->name('tugas.upload');
    Route::get('/tugas/{id}/download', [ParticipantTugasController::class, 'download'])->name('tugas.download');
});

// Protected Routes (Penyelenggara)
Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    // 1. Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/guest', [GuestController::class, 'index'])->name('guest.dashboard');

    // 2-9. Modul Master Data, Kurikulum, Kelas & Jadwal (Khusus Administrator / Penyelenggara)
    Route::middleware(\App\Http\Middleware\EnsureAdminOnly::class)->group(function () {
        // 2. Data Widyaiswara
        Route::patch('widyaiswara/{widyaiswara}/toggle', [WidyaiswaraController::class, 'toggle'])->name('widyaiswara.toggle');
        Route::resource('widyaiswara', WidyaiswaraController::class);

        // 3. Data Narasumber (Tabel terpisah dari Widyaiswara)
        Route::patch('narasumber/{narasumber}/toggle', [NarasumberController::class, 'toggle'])->name('narasumber.toggle');
        Route::resource('narasumber', NarasumberController::class);

        // 3b. Data Penyelenggara
        Route::patch('penyelenggara/{penyelenggara}/toggle', [PenyelenggaraController::class, 'toggle'])->name('penyelenggara.toggle');
        Route::resource('penyelenggara', PenyelenggaraController::class)->except(['create', 'edit', 'show']);
    });

    // 4. Data Pelatihan & Kurikulum KCLC (Master Data)
    Route::resource('jenis-pelatihan', JenisPelatihanController::class);
    Route::patch('jenis-pelatihan/{jenis_pelatihan}/toggle', [JenisPelatihanController::class, 'toggle'])->name('jenis-pelatihan.toggle');
    Route::resource('pelatihan', PelatihanController::class);
    Route::patch('pelatihan/{pelatihan}/toggle', [PelatihanController::class, 'toggle'])->name('pelatihan.toggle');
    Route::resource('tahun-kurikulum', TahunKurikulumController::class);
    Route::resource('metode-pembelajaran', MetodePembelajaranController::class);
    Route::patch('metode-pembelajaran/{metode_pembelajaran}/toggle', [MetodePembelajaranController::class, 'toggle'])->name('metode-pembelajaran.toggle');

    // 5. Data Angkatan
    Route::resource('angkatan', AngkatanController::class);

    // KCLC LMS Diklat Modules (Terintegrasi)
    Route::resource('ruangan', RuanganController::class);
    Route::patch('ruangan/{ruangan}/toggle', [RuanganController::class, 'toggle'])->name('ruangan.toggle');
    Route::get('kelas-mapel/template', [KelasMapelController::class, 'downloadTemplate'])->name('kelas-mapel.template');
    Route::post('kelas-mapel/import', [KelasMapelController::class, 'import'])->name('kelas-mapel.import');
    Route::resource('kelas-mapel', KelasMapelController::class);
    Route::post('kelas-mapel/{kelas_mapel}/pengajar', [KelasMapelController::class, 'storePengajar'])->name('kelas-mapel.pengajar.store');
    Route::post('kelas-mapel/{kelas_mapel}/penyelenggara', [KelasMapelController::class, 'updatePenyelenggara'])->name('kelas-mapel.penyelenggara.update');
    Route::delete('kelas-mapel/{kelas_mapel}/pengajar/{pengajar}', [KelasMapelController::class, 'destroyPengajar'])->name('kelas-mapel.pengajar.destroy');
    Route::post('kelas-mapel/{kelas_mapel}/sinkron-jadwal', [KelasMapelController::class, 'sinkronJadwal'])->name('kelas-mapel.sinkron_jadwal');
    Route::resource('peserta', PesertaController::class);
    Route::resource('sikap-form', AspekPenilaianSikapController::class);
    Route::patch('sikap-form/{sikap_form}/toggle', [AspekPenilaianSikapController::class, 'toggle'])->name('sikap-form.toggle');
    Route::resource('evaluasi-form', FormEvaluasiController::class);

    // ==============================================================
    // MODUL PRESENSI HYBRID KCLC (SESI, QR, MANUAL, IZIN, DOKUMENTASI)
    // ==============================================================
    Route::prefix('presensi-admin')->name('presensi.')->group(function () {
        Route::get('/dashboard', [AttendanceReportController::class, 'index'])->name('dashboard');
        Route::get('/rekap', [AttendanceReportController::class, 'rekap'])->name('rekap');
        Route::get('/export/excel', [AttendanceReportController::class, 'exportExcel'])->name('export.excel');
        Route::get('/export/pdf', [AttendanceReportController::class, 'exportPdf'])->name('export.pdf');
    });

    // Sesi Presensi & QR Code
    Route::resource('attendance-sessions', AttendanceSessionController::class);
    Route::post('attendance-sessions/{attendance_session}/activate', [AttendanceSessionController::class, 'activate'])->name('attendance-sessions.activate');
    Route::post('attendance-sessions/{attendance_session}/close', [AttendanceSessionController::class, 'close'])->name('attendance-sessions.close');
    Route::post('attendance-sessions/{attendance_session}/verify-presensi/{presensi}', [AttendanceSessionController::class, 'verifyPresensi'])->name('attendance-sessions.verify_presensi');
    Route::get('attendance-sessions/{attendance_session}/bap-pdf', [AttendanceSessionController::class, 'exportBapPdf'])->name('attendance-sessions.bap_pdf');
    Route::patch('attendance-sessions/{attendance_session}/meeting-link', [AttendanceSessionController::class, 'updateMeetingLink'])->name('attendance-sessions.update_meeting_link');
    Route::get('attendance-sessions/{attendance_session}/qr-display', [AttendanceSessionController::class, 'qrDisplay'])->name('attendance-sessions.qr_display');
    Route::get('attendance-sessions/{attendance_session}/qr-token', [AttendanceSessionController::class, 'getLatestQrToken'])->name('attendance-sessions.qr_token');

    // Presensi Manual Admin
    Route::get('attendance-sessions/{attendance_session}/manual', [AttendanceManualController::class, 'index'])->name('attendance-manual.index');
    Route::post('attendance-sessions/{attendance_session}/manual', [AttendanceManualController::class, 'updateSingle'])->name('attendance-manual.update');
    Route::post('attendance-sessions/{attendance_session}/manual-bulk', [AttendanceManualController::class, 'bulkUpdate'])->name('attendance-manual.bulk');
    Route::get('attendance-sessions/{attendance_session}/logs/{peserta}', [AttendanceManualController::class, 'getLogs'])->name('attendance-manual.logs');

    // Pengajuan Izin / Sakit / Dispensasi & Bukti
    Route::get('attendance-requests', [AttendanceRequestController::class, 'index'])->name('attendance-requests.index');
    Route::post('attendance-requests/{attendance_request}/verify', [AttendanceRequestController::class, 'verify'])->name('attendance-requests.verify');
    Route::get('attendance-evidences/{evidence}', [AttendanceRequestController::class, 'downloadEvidence'])->name('attendance-evidences.download');

    // Dokumentasi Foto Kegiatan
    Route::get('class-documentations', [ClassDocumentationController::class, 'index'])->name('class-documentations.index');
    Route::post('class-documentations', [ClassDocumentationController::class, 'store'])->name('class-documentations.store');
    Route::get('class-documentations/{class_documentation}/view', [ClassDocumentationController::class, 'viewFile'])->name('class-documentations.view');
    Route::delete('class-documentations/{class_documentation}', [ClassDocumentationController::class, 'destroy'])->name('class-documentations.destroy');

    // Manajemen Kode Akses & PIN Peserta
    Route::get('participant-access-codes', [ParticipantAccessController::class, 'index'])->name('participant-access.index');
    Route::post('participant-access-codes/massal', [ParticipantAccessController::class, 'generateMassal'])->name('participant-access.massal');
    Route::post('participant-access-codes/{peserta}/reset', [ParticipantAccessController::class, 'resetPin'])->name('participant-access.reset');
    Route::post('participant-access-codes/modules', [ParticipantAccessController::class, 'updateModules'])->name('participant-access.modules');

    // 6. Mata Pelatihan
    Route::get('mata-pelatihan/template', [MataPelatihanController::class, 'downloadTemplate'])->name('mata-pelatihan.template');
    Route::post('mata-pelatihan/import', [MataPelatihanController::class, 'import'])->name('mata-pelatihan.import');
    Route::resource('mata-pelatihan', MataPelatihanController::class);

    // 7. Penugasan Pengajar
    Route::resource('penugasan', PenugasanPengajarController::class);

    // 8. Jadwal Pelatihan
    Route::resource('jadwal', JadwalController::class);

    // 9. Realisasi Kegiatan
    Route::post('realisasi/{realisasi}/approve', [RealisasiController::class, 'approve'])->name('realisasi.approve');
    Route::resource('realisasi', RealisasiController::class);

    // 10. Konversi JP
    Route::post('konversi/{konversi}/verifikasi', [KonversiJpController::class, 'verifikasi'])->name('konversi.verifikasi');
    Route::resource('konversi', KonversiJpController::class);

    // 10b. Workspace Widyaiswara (Absen Mengajar, Isi Data Diri, Bahan Ajar Konversi)
    Route::prefix('portal-wi')->name('portal-wi.')->group(function () {
        Route::get('/', [WidyaiswaraPortalController::class, 'index'])->name('index');
        Route::get('/profil', [WidyaiswaraPortalController::class, 'profil'])->name('profil');
        Route::put('/profil', [WidyaiswaraPortalController::class, 'updateProfil'])->name('profil.update');
        Route::get('/bahan-ajar', [WidyaiswaraPortalController::class, 'bahanAjar'])->name('bahan_ajar');
        Route::post('/absen-mengajar', [WidyaiswaraPortalController::class, 'storeAbsenMengajar'])->name('absen_mengajar');
        Route::post('/konversi-bahan-ajar', [WidyaiswaraPortalController::class, 'storeKonversiBahanAjar'])->name('konversi_bahan_ajar');
    });

    // 10c. Alur Sanggahan JP (WI -> Admin -> Bu Kapus -> Admin -> WI)
    Route::prefix('sanggahan')->name('sanggahan.')->group(function () {
        Route::get('/', [SanggahanJpController::class, 'index'])->name('index');
        Route::post('/', [SanggahanJpController::class, 'store'])->name('store');
        Route::post('/{sanggahan}/admin-verify', [SanggahanJpController::class, 'adminVerify'])->name('admin_verify');
        Route::post('/{sanggahan}/kapus-verify', [SanggahanJpController::class, 'kapusVerify'])->name('kapus_verify');
        Route::post('/{sanggahan}/notify-wi', [SanggahanJpController::class, 'notifyWi'])->name('notify_wi');
    });

    // 10d. Learning Journey & Lemari Arsip Google Drive
    Route::prefix('learning-journey')->name('learning-journey.')->group(function () {
        Route::get('/', [LearningJourneyController::class, 'index'])->name('index');
        Route::post('/arsip/{angkatan}', [LearningJourneyController::class, 'updateArsip'])->name('arsip.update');
    });

    // 11. Rekapitulasi JP
    Route::prefix('rekapitulasi')->name('rekapitulasi.')->group(function () {
        Route::get('/', [RekapitulasiController::class, 'index'])->name('index');
        Route::get('/detail/{id}', [RekapitulasiController::class, 'detail'])->name('detail');
        Route::get('/detail-narasumber/{id}', [RekapitulasiController::class, 'detailNarasumber'])->name('detail_narasumber');
        Route::get('/tahunan', [RekapitulasiController::class, 'tahunan'])->name('tahunan');
        Route::post('/verifikasi/{widyaiswara}', [RekapitulasiController::class, 'verifikasi'])->name('verifikasi');
        Route::post('/pembayaran/{widyaiswara}', [RekapitulasiController::class, 'verifikasiPembayaran'])->name('pembayaran');
        Route::post('/update-jp-tatap-muka/{id}', [RekapitulasiController::class, 'updateJpTatapMuka'])->name('update_jp_tatap_muka');
        Route::post('/update-jp-konversi/{id}', [RekapitulasiController::class, 'updateJpKonversi'])->name('update_jp_konversi');
    });

    // 12. Laporan & Ekspor
    Route::prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/', [LaporanController::class, 'index'])->name('index');

        // Ekspor Excel
        Route::get('/export/excel-individu/{id}', [LaporanController::class, 'exportExcelIndividu'])->name('export.excel_individu');
        Route::get('/export/excel-semua', [LaporanController::class, 'exportExcelSemua'])->name('export.excel_semua');
        Route::get('/export/excel-tahunan', [LaporanController::class, 'exportExcelTahunan'])->name('export.excel_tahunan');
        Route::get('/export/excel-pelatihan', [LaporanController::class, 'exportExcelPelatihan'])->name('export.excel_pelatihan');

        // Ekspor PDF
        Route::get('/export/pdf-individu/{id}', [LaporanController::class, 'exportPdfIndividu'])->name('export.pdf_individu');
        Route::get('/export/pdf-semua', [LaporanController::class, 'exportPdfSemua'])->name('export.pdf_semua');
        Route::get('/export/pdf-tahunan', [LaporanController::class, 'exportPdfTahunan'])->name('export.pdf_tahunan');
        Route::get('/export/pdf-narasumber/{id}', [LaporanController::class, 'exportPdfNarasumber'])->name('export.pdf_narasumber');
    });

    // 13. Pengaturan
    Route::prefix('pengaturan')->name('pengaturan.')->group(function () {
        Route::get('/', [PengaturanController::class, 'index'])->name('index');
        Route::put('/umum', [PengaturanController::class, 'updateUmum'])->name('update.umum');
        Route::put('/sesi/{sesi}', [PengaturanController::class, 'updateSesi'])->name('update.sesi');
    });

    // Profil & Password
    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'index'])->name('index');
        Route::put('/', [ProfileController::class, 'update'])->name('update');
        Route::get('/password', [ProfileController::class, 'password'])->name('password');
        Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password.update');
    });

    // 14. Manajemen Pengguna Sistem & Peran (Role)
    Route::middleware(\App\Http\Middleware\EnsureAdminOnly::class)->group(function () {
        Route::patch('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
        Route::resource('users', UserController::class);
    });

    // 15. LMS MOOC (Modul Pengajar & Administrator)
    Route::prefix('mooc')->name('mooc.')->group(function () {
        Route::get('/pelatihan', [MoocController::class, 'pelatihan'])->name('pelatihan');
        Route::get('/bank-soal', [MoocController::class, 'bankSoal'])->name('bank-soal');
        Route::post('/bank-soal', [MoocController::class, 'storeBankSoal'])->name('bank-soal.store');
        Route::put('/bank-soal/{id}', [MoocController::class, 'updateBankSoal'])->name('bank-soal.update');
        Route::delete('/bank-soal/{id}', [MoocController::class, 'destroyBankSoal'])->name('bank-soal.destroy');
        Route::post('/bank-soal/{id}/butir', [MoocController::class, 'saveButirSoal'])->name('bank-soal.butir.save');
        Route::post('/bank-soal/{id}/butir/add', [MoocController::class, 'addButirSoal'])->name('bank-soal.butir.add');
        Route::put('/bank-soal/{id}/butir/{soalId}', [MoocController::class, 'updateButirSoal'])->name('bank-soal.butir.update');
        Route::delete('/bank-soal/{id}/butir/{soalId}', [MoocController::class, 'deleteButirSoal'])->name('bank-soal.butir.delete');
        Route::get('/riwayat', [MoocController::class, 'riwayat'])->name('riwayat');
        Route::get('/komentar', [MoocController::class, 'komentar'])->name('komentar');
        Route::get('/nilai-ujian', [MoocController::class, 'nilaiUjian'])->name('nilai-ujian');
    });

    // 16. Ganti Mode Peran / Swipe Role Dinamis Sesuai KCLC
    Route::get('/switch-role/{role}', [AuthController::class, 'switchRole'])->name('switch-role');

    // JSON API Endpoints untuk Interaktivitas Dinamis Form & Sinkronisasi Akun WI
    Route::get('/api/angkatans-by-pelatihan/{pelatihanId}', [PenugasanPengajarController::class, 'getAngkatansByPelatihan']);
    Route::get('/api/mata-pelatihans-by-angkatan/{angkatanId}', [PenugasanPengajarController::class, 'getMataPelatihansByAngkatan']);
    Route::get('/api/pengajars-by-mata-pelatihan/{mataPelatihanId}', [JadwalController::class, 'getPengajarsByMataPelatihan']);
    Route::post('/api/pengajar-quick-store', [JadwalController::class, 'quickStorePengajar'])->name('api.pengajar.quick_store');

    Route::post('/api/widyaiswara/akun', [WidyaiswaraController::class, 'storeWithAccountApi'])
        ->middleware(\App\Http\Middleware\EnsureAdminOnly::class)
        ->name('api.widyaiswara.akun.store');
    Route::get('/api/widyaiswara/profil-saya', [WidyaiswaraPortalController::class, 'apiShowProfil'])->name('api.widyaiswara.profil.show');
    Route::put('/api/widyaiswara/profil-saya', [WidyaiswaraPortalController::class, 'apiUpdateProfil'])->name('api.widyaiswara.profil.update');
});

// 17. Fitur Notifikasi Pintar Berbasis Peran & Sesi (Universal Admin, Guest & Portal Peserta)
Route::get('/notifications/live', [\App\Http\Controllers\NotificationController::class, 'live'])->name('notifications.live');
Route::post('/notifications/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
Route::get('/notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markSingleRead'])->name('notifications.read');

// 18. Layanan File Upload dari Database (TiDB Cloud / Local Fallback)
Route::get('/storage/{path}', function (string $path) {
    $localPath = storage_path('app/public/' . $path);
    if (is_file($localPath)) {
        return response()->file($localPath);
    }

    $record = \Illuminate\Support\Facades\DB::table('file_uploads')
        ->where('path', $path)
        ->first();

    if (!$record) {
        abort(404);
    }

    return response(base64_decode($record->content), 200, [
        'Content-Type' => $record->mime_type,
        'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('path', '.*');
