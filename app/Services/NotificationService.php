<?php

namespace App\Services;

use App\Models\User;
use App\Models\Peserta;
use App\Models\AttendanceRequest;
use App\Models\AttendanceSession;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Models\Jadwal;
use App\Models\RekapVerifikasi;
use App\Models\KonversiJp;
use App\Models\SanggahanJp;
use App\Models\RealisasiPengajar;
use Carbon\Carbon;

class NotificationService
{
    /**
     * Dapatkan daftar notifikasi cerdas berbasis peran pengguna aktif (Role-based).
     */
    public function getNotificationsForUser($user = null): array
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            // Jika login sebagai peserta portal (via session participant_id)
            if (session()->has('participant_id')) {
                $pesertaId = session('participant_id');
                $peserta = Peserta::find($pesertaId);
                return $this->getPesertaNotifications($peserta);
            }
            return [];
        }

        // 1. Role: GUEST
        if ($user->isGuest()) {
            return $this->getGuestNotifications($user);
        }

        $activeRole = strtolower($user->getActiveRole());

        // 2. Role: PESERTA
        if ($user->isPeserta() || $activeRole === 'peserta' || $activeRole === 'peserta diklat') {
            $peserta = Peserta::where('email', $user->email)->orWhere('nip', $user->nik)->first();
            return $this->getPesertaNotifications($peserta);
        }

        // 3. Role: PENGAJAR / WIDYAISWARA
        if ($user->isPengajar() || $activeRole === 'pengajar' || $user->role === 'widyaiswara') {
            return $this->getPengajarNotifications($user);
        }

        // 3b. Role: KEUANGAN (Notifikasi hasil verifikasi JP oleh Kepala Pusat)
        if ($user->isKeuangan() || $activeRole === 'keuangan') {
            return $this->getKeuanganNotifications($user);
        }

        // 3c. Role: KEPALA PUSAT (Sanggahan JP yang diteruskan ke Kapus)
        if ($user->isKepalaPusat() || $activeRole === 'kepala pusat') {
            return $this->getKepalaPusatNotifications($user);
        }

        // 4. Role: ADMINISTRATOR / PENYELENGGARA
        return $this->getAdminNotifications($user);
    }

    /**
     * Notifikasi untuk Role Keuangan: hasil verifikasi JP oleh Kepala Pusat.
     */
    protected function getKeuanganNotifications(User $user): array
    {
        $notifications = [];

        $verifikasis = RekapVerifikasi::with(['widyaiswara', 'verifier'])
            ->whereIn('status', ['Disetujui', 'Ditolak'])
            ->orderByDesc('verified_at')
            ->take(15)
            ->get();

        foreach ($verifikasis as $v) {
            $isApproved = $v->status === 'Disetujui';
            $wiNama = $v->widyaiswara?->nama_gelar ?? 'Widyaiswara';
            $kapusNama = $v->verifier?->name ?? 'Kepala Pusat';
            $ts = $v->verified_at ?? $v->updated_at ?? now();

            $notifications[] = [
                'id' => 'verif_rekap_' . $v->id . '_' . $v->status,
                'title' => "JP {$v->status} oleh Kepala Pusat",
                'message' => "{$wiNama} (Periode {$v->bulan}/{$v->tahun}) telah {$v->status} oleh {$kapusNama}.",
                'badge' => $v->status,
                'icon' => $isApproved ? 'bi-patch-check-fill' : 'bi-x-circle-fill',
                'bg_color' => $isApproved ? '#DCFCE7' : '#FEE2E2',
                'text_color' => $isApproved ? '#15803D' : '#B91C1C',
                'url' => route('rekapitulasi.detail', ['id' => $v->widyaiswara_id, 'bulan' => $v->bulan, 'tahun' => $v->tahun]),
                'created_at' => $ts->timestamp,
                'time_formatted' => $ts->diffForHumans(),
            ];
        }

        $konversis = KonversiJp::with('widyaiswara')
            ->whereIn('status_validasi', ['Disetujui', 'Ditolak'])
            ->orderByDesc('updated_at')
            ->take(10)
            ->get();

        foreach ($konversis as $kv) {
            $isApproved = $kv->status_validasi === 'Disetujui';
            $wiNama = $kv->widyaiswara?->nama_gelar ?? 'Widyaiswara';
            $ts = $kv->updated_at ?? now();

            $notifications[] = [
                'id' => 'verif_konversi_' . $kv->id . '_' . $kv->status_validasi,
                'title' => "Konversi JP {$kv->status_validasi}",
                'message' => "{$kv->nama_kegiatan} ({$wiNama}, {$kv->jumlah_jp} JP) {$kv->status_validasi}.",
                'badge' => $kv->status_validasi,
                'icon' => $isApproved ? 'bi-check-circle-fill' : 'bi-x-octagon-fill',
                'bg_color' => $isApproved ? '#DBEAFE' : '#FEE2E2',
                'text_color' => $isApproved ? '#1D4ED8' : '#B91C1C',
                'url' => route('rekapitulasi.detail', [
                    'id' => $kv->widyaiswara_id,
                    'bulan' => $kv->tanggal_kegiatan ? Carbon::parse($kv->tanggal_kegiatan)->month : now()->month,
                    'tahun' => $kv->tanggal_kegiatan ? Carbon::parse($kv->tanggal_kegiatan)->year : now()->year,
                ]),
                'created_at' => $ts->timestamp,
                'time_formatted' => $ts->diffForHumans(),
            ];
        }

        usort($notifications, fn ($a, $b) => ($b['created_at'] ?? 0) <=> ($a['created_at'] ?? 0));

        return array_slice($notifications, 0, 15);
    }

    /**
     * Hitung jumlah notifikasi yang belum dibaca.
     */
    public function getUnreadCount($user = null): int
    {
        $notifications = $this->getNotificationsForUser($user);
        $readIds = session('read_notifications', []);
        $readAt = session('notifications_read_at');
        $readTs = $readAt instanceof Carbon
            ? $readAt->timestamp
            : (is_numeric($readAt) ? (int) $readAt : ($readAt ? strtotime((string) $readAt) : null));

        $unread = 0;
        foreach ($notifications as $notif) {
            if (in_array($notif['id'], $readIds)) {
                continue;
            }
            if ($readTs && isset($notif['created_at'])) {
                $notifTs = $notif['created_at'] instanceof Carbon
                    ? $notif['created_at']->timestamp
                    : (is_numeric($notif['created_at']) ? (int) $notif['created_at'] : strtotime((string) $notif['created_at']));
                if ($notifTs <= $readTs) {
                    continue;
                }
            }
            $unread++;
        }

        return $unread;
    }

    /**
     * Notifikasi untuk Administrator & Penyelenggara.
     */
    protected function getAdminNotifications(User $user): array
    {
        $notifications = [];

        // A. Akun Guest Baru Menunggu Penetapan Peran (Ambil ID terbaru)
        $guestUsers = User::where(function ($q) {
            $q->where('role', 'guest')
              ->orWhereJsonContains('roles', 'Guest')
              ->orWhereJsonContains('roles', 'guest');
        })
        ->orderByDesc('id')
        ->take(25)
        ->get()
        ->filter(function ($u) {
            return $u->isGuest();
        });

        foreach ($guestUsers as $guest) {
            $notifications[] = [
                'id' => 'guest_' . $guest->id,
                'title' => 'Akun Guest Baru Terdaftar',
                'message' => "{$guest->name} mendaftar sebagai Guest & menunggu penetapan peran hak akses.",
                'url' => route('users.index', ['role' => 'guest']),
                'time_formatted' => $this->formatDiffForHumans($guest->created_at),
                'created_at' => $guest->created_at,
                'icon' => 'bi-person-plus-fill',
                'bg_color' => '#FEF3C7',
                'text_color' => '#B45309',
                'badge' => 'Guest Baru',
            ];
        }

        // B. Permohonan Izin / Sakit Presensi Menunggu Verifikasi
        try {
            $pendingRequests = AttendanceRequest::where('status', 'Pending')
                ->with(['peserta', 'session'])
                ->latest()
                ->take(5)
                ->get();

            foreach ($pendingRequests as $req) {
                $namaPeserta = $req->peserta->nama ?? 'Peserta Diklat';
                $jenis = $req->jenis_pengajuan;
                $notifications[] = [
                    'id' => 'att_req_' . $req->id,
                    'title' => "Permohonan {$jenis} Presensi",
                    'message' => "{$namaPeserta} mengajukan {$jenis}: \"" . \Illuminate\Support\Str::limit($req->alasan, 35) . "\"",
                    'url' => route('presensi.index'),
                    'time_formatted' => $this->formatDiffForHumans($req->created_at),
                    'created_at' => $req->created_at,
                    'icon' => 'bi-envelope-exclamation-fill',
                    'bg_color' => '#EDE9FE',
                    'text_color' => '#6D28D9',
                    'badge' => "Izin {$jenis}",
                ];
            }
        } catch (\Throwable $e) {
            // Fail-safe jika tabel hybrid attendance belum terisi
        }

        // C. Sanggahan JP Masuk / Diputus Kapus & Konversi Bahan Ajar Menunggu
        try {
            $sanggahans = SanggahanJp::with('widyaiswara')
                ->whereIn('status', ['Menunggu Admin', 'Disetujui Kapus', 'Ditolak Kapus'])
                ->latest()
                ->take(5)
                ->get();

            foreach ($sanggahans as $sg) {
                $isFromKapus = in_array($sg->status, ['Disetujui Kapus', 'Ditolak Kapus']);
                $notifications[] = [
                    'id' => 'admin_sanggah_' . $sg->id . '_' . str_replace(' ', '_', $sg->status),
                    'title' => $isFromKapus ? "Keputusan Kapus: {$sg->status}" : 'Sanggahan JP Baru dari WI',
                    'message' => ($sg->widyaiswara?->nama_gelar ?? 'Widyaiswara') . ($isFromKapus ? ' siap diberitahukan.' : " mengusulkan {$sg->jp_usulan} JP."),
                    'url' => route('sanggahan.index'),
                    'time_formatted' => $this->formatDiffForHumans($sg->updated_at),
                    'created_at' => $sg->updated_at,
                    'icon' => 'bi-chat-square-text-fill',
                    'bg_color' => $isFromKapus ? '#DCFCE7' : '#FEF3C7',
                    'text_color' => $isFromKapus ? '#15803D' : '#B45309',
                    'badge' => 'Sanggahan',
                ];
            }

            $konversiPending = KonversiJp::with('widyaiswara')
                ->where('status_validasi', 'Menunggu')
                ->latest()
                ->take(5)
                ->get();

            foreach ($konversiPending as $kv) {
                $notifications[] = [
                    'id' => 'admin_konv_' . $kv->id,
                    'title' => 'Konversi Bahan Ajar Menunggu Verifikasi',
                    'message' => ($kv->widyaiswara?->nama_gelar ?? 'Widyaiswara') . " mengunggah \"{$kv->nama_kegiatan}\" ({$kv->jumlah_jp} JP).",
                    'url' => route('konversi.index'),
                    'time_formatted' => $this->formatDiffForHumans($kv->created_at),
                    'created_at' => $kv->created_at,
                    'icon' => 'bi-file-earmark-check-fill',
                    'bg_color' => '#E0F2FE',
                    'text_color' => '#0369A1',
                    'badge' => 'Konversi',
                ];
            }

            // D. Absen Mengajar Baru dari Widyaiswara
            $absenWiList = RealisasiPengajar::with(['widyaiswara', 'realisasiJadwal.jadwal.mataPelatihan'])
                ->where('jenis_pengajar', 'Widyaiswara')
                ->where('keterangan', 'like', 'Absen WI%')
                ->latest()
                ->take(5)
                ->get();

            foreach ($absenWiList as $abs) {
                $mapel = $abs->realisasiJadwal?->jadwal?->mataPelatihan?->nama_mata_pelatihan ?? 'Mengajar';
                $ket = (string) ($abs->keterangan ?? '');
                $isTelat = str_contains($ket, 'TELAT');
                $jamAbs = $abs->realisasiJadwal?->jam_mulai_aktual ? substr((string) $abs->realisasiJadwal->jam_mulai_aktual, 0, 5) : '-';

                $notifications[] = [
                    'id' => 'admin_absen_wi_' . $abs->id,
                    'title' => $isTelat ? 'Absen WI TELAT' : 'Absen WI Tepat Waktu',
                    'message' => ($abs->widyaiswara?->nama_gelar ?? 'Widyaiswara') . " absen {$mapel} pukul {$jamAbs} WIB ({$abs->jp_aktual} JP)" . ($isTelat ? ' - TELAT.' : ' - TEPAT WAKTU.'),
                    'url' => route('realisasi.index'),
                    'time_formatted' => $this->formatDiffForHumans($abs->created_at),
                    'created_at' => $abs->created_at,
                    'icon' => $isTelat ? 'bi-exclamation-triangle-fill' : 'bi-person-check-fill',
                    'bg_color' => $isTelat ? '#FEE2E2' : '#DCFCE7',
                    'text_color' => $isTelat ? '#B91C1C' : '#15803D',
                    'badge' => $isTelat ? 'Telat' : 'Tepat Waktu',
                ];
            }

            // E. Pembayaran Diselesaikan oleh Keuangan & Rekap Diverifikasi Kapus
            $paidUpdates = RekapVerifikasi::with('widyaiswara')
                ->where('status_pembayaran', 'Sudah Dibayarkan')
                ->orderByDesc('paid_at')
                ->take(5)
                ->get();

            foreach ($paidUpdates as $pv) {
                $notifications[] = [
                    'id' => 'admin_paid_' . $pv->id,
                    'title' => 'Pembayaran JP oleh Keuangan',
                    'message' => "Pembayaran JP " . ($pv->widyaiswara?->nama_gelar ?? 'Widyaiswara') . " ({$pv->bulan}/{$pv->tahun}) telah ditandai Sudah Dibayarkan.",
                    'url' => route('rekapitulasi.index', ['bulan' => $pv->bulan, 'tahun' => $pv->tahun]),
                    'time_formatted' => $this->formatDiffForHumans($pv->paid_at ?? $pv->updated_at),
                    'created_at' => $pv->paid_at ?? $pv->updated_at,
                    'icon' => 'bi-cash-coin',
                    'bg_color' => '#DCFCE7',
                    'text_color' => '#15803D',
                    'badge' => 'Keuangan',
                ];
            }

            // F. Widyaiswara Melengkapi / Memperbarui Data Dirinya Sendiri
            $wiProfileLogs = \App\Models\LogAktivitas::where('modul', 'Portal WI')
                ->where('aktivitas', 'Update Data Diri')
                ->latest()
                ->take(5)
                ->get();

            foreach ($wiProfileLogs as $log) {
                $notifications[] = [
                    'id' => 'admin_wi_profil_' . $log->id,
                    'title' => 'Data Diri Widyaiswara Diperbarui',
                    'message' => $log->detail,
                    'url' => route('widyaiswara.index'),
                    'time_formatted' => $this->formatDiffForHumans($log->created_at),
                    'created_at' => $log->created_at,
                    'icon' => 'bi-person-vcard-fill',
                    'bg_color' => '#E0F2FE',
                    'text_color' => '#0369A1',
                    'badge' => 'Data WI',
                ];
            }
        } catch (\Throwable $e) {
        }

        return $this->sortByLatest($notifications);
    }

    /**
     * Notifikasi untuk Kepala Pusat (Sanggahan JP yang diteruskan Admin).
     */
    protected function getKepalaPusatNotifications(User $user): array
    {
        $notifications = [];
        try {
            $sanggahans = SanggahanJp::with('widyaiswara')
                ->where('status', 'Diteruskan ke Kapus')
                ->latest()
                ->take(10)
                ->get();

            foreach ($sanggahans as $sg) {
                $notifications[] = [
                    'id' => 'kapus_sanggah_' . $sg->id,
                    'title' => 'Sanggahan JP Menunggu Persetujuan',
                    'message' => ($sg->widyaiswara?->nama_gelar ?? 'Widyaiswara') . " (Periode {$sg->bulan}/{$sg->tahun}) - Usulan {$sg->jp_usulan} JP.",
                    'url' => route('sanggahan.index'),
                    'time_formatted' => $this->formatDiffForHumans($sg->verified_admin_at ?? $sg->created_at),
                    'created_at' => $sg->verified_admin_at ?? $sg->created_at,
                    'icon' => 'bi-patch-exclamation-fill',
                    'bg_color' => '#FEF3C7',
                    'text_color' => '#B45309',
                    'badge' => 'Perlu Keputusan',
                ];
            }
        } catch (\Throwable $e) {
        }

        try {
            $konversiApproved = KonversiJp::with('widyaiswara')
                ->where('status_validasi', 'Disetujui')
                ->orderByDesc('updated_at')
                ->take(10)
                ->get();

            foreach ($konversiApproved as $kv) {
                $wiNama = $kv->widyaiswara?->nama_gelar ?? 'Widyaiswara';
                $ts = $kv->updated_at ?? $kv->created_at ?? now();
                $notifications[] = [
                    'id' => 'kapus_konversi_' . $kv->id,
                    'title' => 'Konversi Bahan Ajar Disetujui Admin',
                    'message' => "{$wiNama}: {$kv->nama_kegiatan} ({$kv->jumlah_jp} JP) siap diverifikasi pada Rekapitulasi.",
                    'url' => route('rekapitulasi.index', [
                        'bulan' => $kv->tanggal_kegiatan ? Carbon::parse($kv->tanggal_kegiatan)->month : now()->month,
                        'tahun' => $kv->tanggal_kegiatan ? Carbon::parse($kv->tanggal_kegiatan)->year : now()->year,
                    ]),
                    'time_formatted' => $this->formatDiffForHumans($ts),
                    'created_at' => $ts,
                    'icon' => 'bi-journal-check',
                    'bg_color' => '#DBEAFE',
                    'text_color' => '#1D4ED8',
                    'badge' => 'Konversi JP',
                ];
            }
        } catch (\Throwable $e) {
        }

        return $this->sortByLatest($notifications);
    }

    /**
     * Notifikasi untuk Pengajar / Widyaiswara.
     */
    protected function getPengajarNotifications(User $user): array
    {
        $notifications = [];

        // A. Pengumpulan tugas oleh peserta yang perlu diperiksa
        try {
            $submissions = PengumpulanTugas::with(['peserta', 'tugas'])
                ->latest()
                ->take(5)
                ->get();

            foreach ($submissions as $sub) {
                $nama = $sub->peserta->nama ?? 'Peserta';
                $judul = $sub->tugas->judul ?? 'Tugas Pembelajaran';
                $notifications[] = [
                    'id' => 'pengajar_tugas_' . $sub->id,
                    'title' => 'Tugas Masuk untuk Diperiksa',
                    'message' => "{$nama} telah mengumpulkan tugas \"{$judul}\".",
                    'url' => route('portal.tugas.index'),
                    'time_formatted' => $this->formatDiffForHumans($sub->waktu_upload ?? $sub->created_at),
                    'created_at' => $sub->waktu_upload ?? $sub->created_at,
                    'icon' => 'bi-clipboard-check-fill',
                    'bg_color' => '#E0F2FE',
                    'text_color' => '#0284C7',
                    'badge' => 'Perlu Dinilai',
                ];
            }
        } catch (\Throwable $e) {
        }

        // B. Jadwal sesi mengajar terdekat (khusus jadwal yang diampu oleh pengajar ini)
        try {
            $jadwalQuery = Jadwal::with(['mataPelatihan', 'realisasi'])
                ->whereDate('tanggal', '>=', now()->toDateString());

            $wiIds = \App\Models\Widyaiswara::where(function ($sub) use ($user) {
                if (!empty($user->nik)) $sub->orWhere('nik', $user->nik)->orWhere('nip', $user->nik);
                if (!empty($user->email)) $sub->orWhere('email', $user->email);
                if (!empty($user->name)) $sub->orWhere('nama_lengkap', 'like', "%{$user->name}%");
            })->pluck('id')->all();

            $jadwalQuery->where(function ($outer) use ($user, $wiIds) {
                $outer->whereHas('penugasanPengajar', function ($p) use ($wiIds, $user) {
                    $p->whereIn('widyaiswara_id', $wiIds)
                      ->orWhereHas('narasumber', function ($n) use ($user) {
                          $n->where(function ($sub) use ($user) {
                              if (!empty($user->nik)) $sub->orWhere('nik', $user->nik);
                              if (!empty($user->email)) $sub->orWhere('email', $user->email);
                              if (!empty($user->name)) $sub->orWhere('nama_lengkap', 'like', "%{$user->name}%");
                          });
                      });
                })
                ->orWhereHas('kelasMapel.pengajars', fn ($kp) => $kp
                    ->where('pengajar_type', \App\Models\Widyaiswara::class)
                    ->whereIn('pengajar_id', $wiIds))
                ->orWhereHas('mataPelatihan.penugasans', fn ($mp) => $mp->whereIn('widyaiswara_id', $wiIds));
            });

            $jadwalMendatang = $jadwalQuery->orderBy('tanggal')->orderBy('jam_mulai')->take(10)->get();

            $now = Carbon::now();
            foreach ($jadwalMendatang as $jdw) {
                $mapel = $jdw->mataPelatihan->nama_mata_pelatihan ?? 'Mata Pelatihan';
                $tgl = date('d/m/Y', strtotime($jdw->tanggal));
                $jamMulaiStr = substr((string) $jdw->jam_mulai, 0, 5);
                $jam = $jamMulaiStr . ' - ' . substr((string) $jdw->jam_selesai, 0, 5);

                $isToday = $jdw->tanggal && $jdw->tanggal->format('Y-m-d') === $now->toDateString();
                $sudahAbsen = $jdw->realisasi && $jdw->realisasi->pengajarRealisasis()->whereIn('widyaiswara_id', $wiIds)->exists();

                if ($isToday && !$sudahAbsen) {
                    $schedStart = Carbon::parse($jdw->tanggal->format('Y-m-d') . ' ' . substr((string) $jdw->jam_mulai, 0, 8));
                    $minsToStart = $now->diffInMinutes($schedStart, false);

                    if ($minsToStart >= 0 && $minsToStart <= 15) {
                        $minsRounded = (int) ceil($minsToStart);
                        $notifications[] = [
                            'id' => 'jdw_reminder_15_' . $jdw->id,
                            'title' => 'Pengingat Absen (15 Menit Sebelum Mulai)',
                            'message' => "Kelas {$mapel} dimulai {$minsRounded} menit lagi ({$jamMulaiStr} WIB). Segera isi absen!",
                            'url' => route('portal-wi.index'),
                            'time_formatted' => 'Sekarang',
                            'created_at' => $now,
                            'icon' => 'bi-alarm-fill',
                            'bg_color' => '#FEF3C7',
                            'text_color' => '#B45309',
                            'badge' => 'Segera Absen',
                        ];
                        continue;
                    }
                }

                $notifications[] = [
                    'id' => 'jdw_' . $jdw->id,
                    'title' => 'Jadwal Mengajar Mendatang',
                    'message' => "{$mapel} ({$tgl}, {$jam} WIB)",
                    'url' => route('portal-wi.index'),
                    'time_formatted' => $this->formatDiffForHumans($jdw->created_at),
                    'created_at' => $jdw->created_at,
                    'icon' => 'bi-calendar-event-fill',
                    'bg_color' => '#DCFCE7',
                    'text_color' => '#15803D',
                    'badge' => 'Jadwal',
                ];
            }
        } catch (\Throwable $e) {
        }

        // C. Hasil Sanggahan JP untuk Widyaiswara (Sudah Diberitahukan / Ditolak Admin)
        try {
            $ownWi = \App\Models\Widyaiswara::where(function ($q) use ($user) {
                if (!empty($user->nik)) $q->orWhere('nik', $user->nik);
                if (!empty($user->email)) $q->orWhere('email', $user->email);
                if (!empty($user->name)) $q->orWhere('nama_lengkap', 'like', "%{$user->name}%");
            })->first();

            $sanggahans = SanggahanJp::with('widyaiswara')
                ->whereIn('status', ['Selesai Diberitahukan', 'Ditolak Admin'])
                ->when($ownWi, fn ($q) => $q->where('widyaiswara_id', $ownWi->id))
                ->latest()
                ->take(5)
                ->get();

            foreach ($sanggahans as $sg) {
                $komentar = $sg->komentar_kapus ?: $sg->catatan_admin;
                $notifications[] = [
                    'id' => 'wi_sanggah_' . $sg->id . '_' . str_replace(' ', '_', $sg->status),
                    'title' => "Hasil Sanggahan JP: {$sg->status}",
                    'message' => ($sg->widyaiswara?->nama_gelar ?? 'WI') . ($komentar ? " — Komentar: \"{$komentar}\"" : ''),
                    'url' => route('sanggahan.index'),
                    'time_formatted' => $this->formatDiffForHumans($sg->notified_wi_at ?? $sg->updated_at),
                    'created_at' => $sg->notified_wi_at ?? $sg->updated_at,
                    'icon' => 'bi-bell-fill',
                    'bg_color' => '#E0F2FE',
                    'text_color' => '#0284C7',
                    'badge' => 'Sanggahan JP',
                ];
            }

            // D. Status Verifikasi Bahan Ajar & Pembayaran JP untuk WI bersangkutan
            if ($ownWi) {
                $konvResults = KonversiJp::where('widyaiswara_id', $ownWi->id)
                    ->whereIn('status_validasi', ['Disetujui', 'Ditolak'])
                    ->latest('updated_at')
                    ->take(3)
                    ->get();

                foreach ($konvResults as $kr) {
                    $notifications[] = [
                        'id' => 'wi_konv_' . $kr->id . '_' . $kr->status_validasi,
                        'title' => "Konversi Bahan Ajar {$kr->status_validasi}",
                        'message' => "\"{$kr->nama_kegiatan}\" ({$kr->jumlah_jp} JP) telah {$kr->status_validasi} Admin.",
                        'url' => route('portal-wi.index'),
                        'time_formatted' => $this->formatDiffForHumans($kr->updated_at),
                        'created_at' => $kr->updated_at,
                        'icon' => 'bi-file-earmark-check-fill',
                        'bg_color' => $kr->status_validasi === 'Disetujui' ? '#DCFCE7' : '#FEE2E2',
                        'text_color' => $kr->status_validasi === 'Disetujui' ? '#15803D' : '#B91C1C',
                        'badge' => 'Konversi',
                    ];
                }

                $paidResults = RekapVerifikasi::where('widyaiswara_id', $ownWi->id)
                    ->where('status_pembayaran', 'Sudah Dibayarkan')
                    ->latest('paid_at')
                    ->take(3)
                    ->get();

                foreach ($paidResults as $pr) {
                    $notifications[] = [
                        'id' => 'wi_paid_' . $pr->id,
                        'title' => 'Honor JP Sudah Dibayarkan',
                        'message' => "Rekap JP periode {$pr->bulan}/{$pr->tahun} Anda sudah ditandai Sudah Dibayarkan oleh Keuangan.",
                        'url' => route('portal-wi.index'),
                        'time_formatted' => $this->formatDiffForHumans($pr->paid_at ?? $pr->updated_at),
                        'created_at' => $pr->paid_at ?? $pr->updated_at,
                        'icon' => 'bi-cash-coin',
                        'bg_color' => '#DCFCE7',
                        'text_color' => '#15803D',
                        'badge' => 'Pembayaran',
                    ];
                }
            }
        } catch (\Throwable $e) {
        }

        return $this->sortByLatest($notifications);
    }

    /**
     * Notifikasi untuk Peserta Pelatihan.
     */
    protected function getPesertaNotifications(?Peserta $peserta): array
    {
        $notifications = [];

        // A. Sesi Presensi Aktif Terbuka & Link Zoom
        try {
            $activeSessionsQuery = AttendanceSession::with('jadwal.mataPelatihan')
                ->where('status', 'Aktif');

            if ($peserta && $peserta->angkatan_id) {
                $activeSessionsQuery->where(function($q) use ($peserta) {
                    $q->whereHas('kelasMapel', fn($k) => $k->where('angkatan_id', $peserta->angkatan_id))
                      ->orWhereHas('jadwal.mataPelatihan', fn($m) => $m->where('angkatan_id', $peserta->angkatan_id));
                });
            }

            $activeSessions = $activeSessionsQuery->latest()->take(3)->get();
            foreach ($activeSessions as $as) {
                $judul = $as->judul_sesi;
                $hasZoom = !empty($as->link_meeting);
                $notifications[] = [
                    'id' => 'sesi_pres_' . $as->id,
                    'title' => $hasZoom ? 'Tautan Zoom & Presensi Dibuka!' : 'Sesi Presensi Aktif Dibuka!',
                    'message' => $hasZoom 
                        ? "Pengajar telah membagikan tautan Zoom untuk {$judul}. Silakan masuk ke kelas daring dan lakukan presensi."
                        : "Sesi presensi {$judul} sedang dibuka. Silakan lakukan absensi sekarang.",
                    'url' => route('portal.dashboard'),
                    'time_formatted' => $this->formatDiffForHumans($as->waktu_buka_presensi ?? $as->created_at),
                    'created_at' => $as->waktu_buka_presensi ?? $as->created_at,
                    'icon' => $hasZoom ? 'bi-camera-video-fill' : 'bi-person-check',
                    'bg_color' => '#DCFCE7',
                    'text_color' => '#15803D',
                    'badge' => $hasZoom ? 'Zoom & Presensi' : 'Presensi Dibuka',
                ];
            }
        } catch (\Throwable $e) {
        }

        // B. Status Pengajuan Izin / Sakit Peserta
        if ($peserta) {
            try {
                $myRequests = AttendanceRequest::where('peserta_id', $peserta->id)->latest()->take(3)->get();
                foreach ($myRequests as $req) {
                    $statusText = $req->status === 'Approved' ? 'Disetujui' : ($req->status === 'Rejected' ? 'Ditolak' : 'Sedang Diproses');
                    $bg = $req->status === 'Approved' ? '#DCFCE7' : ($req->status === 'Rejected' ? '#FEE2E2' : '#FEF3C7');
                    $tc = $req->status === 'Approved' ? '#15803D' : ($req->status === 'Rejected' ? '#B91C1C' : '#B45309');
                    $icon = $req->status === 'Approved' ? 'bi-check-circle-fill' : ($req->status === 'Rejected' ? 'bi-x-circle-fill' : 'bi-hourglass-split');

                    $notifications[] = [
                        'id' => 'my_req_' . $req->id,
                        'title' => "Status Izin: {$statusText}",
                        'message' => "Pengajuan {$req->jenis_pengajuan} Anda telah {$statusText}." . ($req->catatan_admin ? " Catatan: {$req->catatan_admin}" : ''),
                        'url' => route('portal.dashboard'),
                        'time_formatted' => $this->formatDiffForHumans($req->diverifikasi_pada ?? $req->created_at),
                        'created_at' => $req->diverifikasi_pada ?? $req->created_at,
                        'icon' => $icon,
                        'bg_color' => $bg,
                        'text_color' => $tc,
                        'badge' => $req->status,
                    ];
                }
            } catch (\Throwable $e) {
            }
        }

        // C. Tugas Baru Tersedia
        try {
            $tugasList = Tugas::latest()->take(3)->get();
            foreach ($tugasList as $t) {
                $deadline = $t->batas_waktu ? date('d/m/Y H:i', strtotime($t->batas_waktu)) : 'Tidak ada batas';
                $notifications[] = [
                    'id' => 'new_tugas_' . $t->id,
                    'title' => 'Tugas Pembelajaran Baru',
                    'message' => "Tugas: {$t->judul}. Batas pengumpulan: {$deadline} WIB.",
                    'url' => route('portal.tugas.index'),
                    'time_formatted' => $this->formatDiffForHumans($t->created_at),
                    'created_at' => $t->created_at,
                    'icon' => 'bi-journal-check',
                    'bg_color' => '#E0F2FE',
                    'text_color' => '#0369A1',
                    'badge' => 'Tugas Baru',
                ];
            }
        } catch (\Throwable $e) {
        }

        return $this->sortByLatest($notifications);
    }

    /**
     * Notifikasi untuk Akun Guest.
     */
    protected function getGuestNotifications(User $user): array
    {
        return [
            [
                'id' => 'guest_welcome',
                'title' => 'Menunggu Penetapan Hak Akses',
                'message' => 'Pendaftaran akun Anda berhasil. Administrator sedang meninjau dan menetapkan hak akses peran untuk akun Anda.',
                'url' => route('guest.dashboard'),
                'time_formatted' => $this->formatDiffForHumans($user->created_at),
                'created_at' => $user->created_at,
                'icon' => 'bi-hourglass-split',
                'bg_color' => '#FEF3C7',
                'text_color' => '#B45309',
                'badge' => 'Guest Pending',
            ]
        ];
    }

    /**
     * Helper sortir data notifikasi terbaru di atas.
     */
    protected function sortByLatest(array $items): array
    {
        usort($items, function ($a, $b) {
            $tA = isset($a['created_at']) ? Carbon::parse($a['created_at'])->timestamp : 0;
            $tB = isset($b['created_at']) ? Carbon::parse($b['created_at'])->timestamp : 0;
            if ($tA === $tB) {
                return strnatcmp($b['id'] ?? '', $a['id'] ?? '');
            }
            return $tB <=> $tA;
        });

        return array_slice($items, 0, 20);
    }

    /**
     * Format waktu dalam bahasa Indonesia.
     */
    protected function formatDiffForHumans($dateTime): string
    {
        if (!$dateTime) {
            return 'Baru saja';
        }
        $c = Carbon::parse($dateTime);
        if (abs(now()->diffInSeconds($c)) < 45) {
            return 'Baru saja';
        }
        return $c->diffForHumans();
    }
}
