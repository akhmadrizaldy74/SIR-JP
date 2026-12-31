<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\KonversiJp;
use App\Models\LogAktivitas;
use App\Models\MataPelatihan;
use App\Models\PenugasanPengajar;
use App\Models\RealisasiJadwal;
use App\Models\RealisasiPengajar;
use App\Models\RekapVerifikasi;
use App\Models\SanggahanJp;
use App\Models\Widyaiswara;
use App\Services\JPRecapitulationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WidyaiswaraPortalController extends Controller
{
    protected function isAdminOrPenyelenggara(): bool
    {
        $user = auth()->user();
        return $user && ($user->isAdministrator() || $user->isPenyelenggara());
    }

    protected function resolveWidyaiswara(Request $request): ?Widyaiswara
    {
        $user = auth()->user();
        $isAdmin = $this->isAdminOrPenyelenggara();

        if ($isAdmin && $request->filled('widyaiswara_id')) {
            $wi = Widyaiswara::find($request->integer('widyaiswara_id'));
            if ($wi) {
                session(['portal_wi_id' => $wi->id]);
                return $wi;
            }
        }

        if ($user) {
            $matched = Widyaiswara::where(function ($q) use ($user) {
                if ($user->nik) {
                    $q->orWhere('nik', $user->nik);
                }
                if ($user->email) {
                    $q->orWhere('email', $user->email);
                }
                if ($user->name) {
                    $q->orWhere('nama_lengkap', 'like', '%' . $user->name . '%');
                }
            })->first();

            if ($matched) {
                return $matched;
            }
        }

        if (!$isAdmin) {
            return null;
        }

        if (session('portal_wi_id')) {
            $wi = Widyaiswara::find(session('portal_wi_id'));
            if ($wi) {
                return $wi;
            }
        }

        return Widyaiswara::orderBy('nama_lengkap', 'asc')->first();
    }

    protected function jadwalQueryForWidyaiswara(int $widyaiswaraId)
    {
        return Jadwal::with([
            'mataPelatihan.angkatan.pelatihan',
            'kelasMapel.pelatihan',
            'kelasMapel.angkatan',
            'realisasi.pengajarRealisasis',
        ])->where(function ($q) use ($widyaiswaraId) {
            $q->whereHas('penugasanPengajar', fn ($p) => $p->where('widyaiswara_id', $widyaiswaraId))
              ->orWhereHas('kelasMapel.pengajars', fn ($kp) => $kp
                  ->where('pengajar_type', Widyaiswara::class)
                  ->where('pengajar_id', $widyaiswaraId))
              ->orWhereHas('mataPelatihan.penugasans', fn ($mp) => $mp->where('widyaiswara_id', $widyaiswaraId));
        });
    }

    public function index(Request $request)
    {
        $isAdmin = $this->isAdminOrPenyelenggara();
        $widyaiswaras = $isAdmin ? Widyaiswara::orderBy('nama_lengkap', 'asc')->get() : collect();
        $activeWi = $this->resolveWidyaiswara($request);

        $bulan = (int) $request->get('bulan', Carbon::now()->month);
        $tahun = (int) $request->get('tahun', Carbon::now()->year);
        $selectedTanggal = $request->get('tanggal', Carbon::now()->toDateString());

        $rekap = null;
        if ($activeWi) {
            $rekap = app(JPRecapitulationService::class)->hitungWidyaiswara($activeWi->id, $bulan, $tahun);
        }

        // Ambil hanya jadwal milik WI yang aktif
        $jadwals = collect();
        $jadwalItems = collect();
        $mataPelatihans = collect();

        if ($activeWi) {
            $jadwals = $this->jadwalQueryForWidyaiswara($activeWi->id)
                ->orderBy('tanggal', 'asc')
                ->orderBy('jam_mulai', 'asc')
                ->get();

            $jadwalItems = $jadwals->map(function ($jd) use ($activeWi) {
                $tglYmd = $jd->tanggal ? $jd->tanggal->format('Y-m-d') : null;
                $rpWi = $jd->realisasi
                    ? $jd->realisasi->pengajarRealisasis->where('widyaiswara_id', $activeWi->id)->first()
                    : null;
                $sudahAbsen = (bool) $rpWi;
                $ketepatan = null;
                if ($sudahAbsen) {
                    $ketStr = (string) ($rpWi->keterangan ?? '');
                    if (str_contains($ketStr, 'TELAT')) {
                        $ketepatan = 'Telat';
                    } elseif (str_contains($ketStr, 'TEPAT WAKTU')) {
                        $ketepatan = 'Tepat Waktu';
                    }
                }

                return [
                    'id' => $jd->id,
                    'tanggal' => $tglYmd,
                    'tanggal_label' => $jd->tanggal ? $jd->tanggal->locale('id')->translatedFormat('l, d F Y') : '-',
                    'jam_mulai' => substr((string) ($jd->jam_mulai ?? '08:00'), 0, 5),
                    'jam_selesai' => substr((string) ($jd->jam_selesai ?? '11:00'), 0, 5),
                    'jp_rencana' => (float) ($jd->jp_rencana ?? 4),
                    'mata_pelatihan' => $jd->mataPelatihan?->nama_mata_pelatihan ?? '-',
                    'pelatihan' => $jd->mataPelatihan?->angkatan?->pelatihan?->nama_pelatihan ?? $jd->kelasMapel?->pelatihan?->nama_pelatihan ?? '-',
                    'angkatan' => $jd->mataPelatihan?->angkatan?->nomor_angkatan ?? $jd->kelasMapel?->angkatan?->nomor_angkatan ?? '-',
                    'ruangan' => $jd->ruangan ?? '-',
                    'metode' => $jd->metode ?? '-',
                    'sudah_absen' => $sudahAbsen,
                    'ketepatan' => $ketepatan,
                ];
            })->values();

            $mataPelatihans = MataPelatihan::with(['angkatan.pelatihan'])
                ->whereHas('penugasans', fn ($p) => $p->where('widyaiswara_id', $activeWi->id))
                ->orderBy('nama_mata_pelatihan', 'asc')
                ->get();
        }

        $konversiRiwayat = $activeWi
            ? KonversiJp::where('widyaiswara_id', $activeWi->id)->latest()->take(15)->get()
            : collect();

        $sanggahanRiwayat = $activeWi
            ? SanggahanJp::where('widyaiswara_id', $activeWi->id)->latest()->take(10)->get()
            : collect();

        $pembayaranRiwayat = collect();
        if ($activeWi) {
            $jpSvc = app(JPRecapitulationService::class);
            $paidRecords = RekapVerifikasi::where('widyaiswara_id', $activeWi->id)
                ->where('status_pembayaran', 'Sudah Dibayarkan')
                ->orderByDesc('tahun')
                ->orderByDesc('bulan')
                ->take(5)
                ->get();

            foreach ($paidRecords as $pr) {
                $rBulan = $jpSvc->hitungWidyaiswara($activeWi->id, (int) $pr->bulan, (int) $pr->tahun);
                $mapelList = collect($rBulan['detail_a'] ?? [])->pluck('mata_pelatihan')->filter()->unique()->values();
                $konvList = collect($rBulan['detail_b'] ?? [])->pluck('nama_kegiatan')->filter()->unique()->values();

                $pembayaranRiwayat->push([
                    'periode' => $jpSvc->getNamaBulan((int) $pr->bulan) . ' ' . $pr->tahun,
                    'tanggal_transfer' => $pr->paid_at
                        ? Carbon::parse($pr->paid_at)->locale('id')->translatedFormat('d F Y, H:i') . ' WIB'
                        : '-',
                    'bukti_url' => $pr->bukti_pembayaran ? asset('storage/' . $pr->bukti_pembayaran) : null,
                    'mapel_list' => $mapelList,
                    'konv_list' => $konvList,
                    'total_jp' => $rBulan['total_ab'] ?? 0,
                    'nama_bank' => $activeWi->nama_bank,
                    'nomor_rekening' => $activeWi->nomor_rekening,
                ]);
            }
        }

        $missingProfilFields = [];
        if ($activeWi) {
            foreach (['nik' => 'NIK', 'pangkat_golongan' => 'Pangkat/Golongan', 'npwp' => 'NPWP', 'ptkp' => 'PTKP', 'nama_bank' => 'Nama Bank', 'nomor_rekening' => 'No. Rekening'] as $col => $lbl) {
                if (empty(trim((string) ($activeWi->{$col} ?? '')))) {
                    $missingProfilFields[] = $lbl;
                }
            }
        }

        return view('portal_wi.index', compact(
            'widyaiswaras',
            'activeWi',
            'isAdmin',
            'bulan',
            'tahun',
            'selectedTanggal',
            'rekap',
            'jadwals',
            'jadwalItems',
            'mataPelatihans',
            'konversiRiwayat',
            'sanggahanRiwayat',
            'pembayaranRiwayat',
            'missingProfilFields'
        ));
    }

    public function profil(Request $request)
    {
        $activeWi = $this->resolveWidyaiswara($request);
        $jabatanOptions = [
            'Widyaiswara Ahli Pertama',
            'Widyaiswara Ahli Muda',
            'Widyaiswara Ahli Madya',
            'Widyaiswara Ahli Utama',
        ];
        return view('portal_wi.profil', compact('activeWi', 'jabatanOptions'));
    }

    public function bahanAjar(Request $request)
    {
        $activeWi = $this->resolveWidyaiswara($request);
        $konversiRiwayat = $activeWi
            ? KonversiJp::where('widyaiswara_id', $activeWi->id)->latest()->paginate(15)
            : collect();
        $jadwals = $activeWi
            ? $this->jadwalQueryForWidyaiswara($activeWi->id)->orderBy('tanggal', 'asc')->get()
            : collect();

        return view('portal_wi.bahan_ajar', compact('activeWi', 'konversiRiwayat', 'jadwals'));
    }

    protected function saveProfilData(Request $request, ?Widyaiswara $activeWi): Widyaiswara
    {
        $ignoreId = $activeWi?->id;
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:30', Rule::unique('widyaiswaras', 'nik')->ignore($ignoreId)],
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('widyaiswaras', 'nip')->ignore($ignoreId)],
            'npwp' => ['required', 'string', 'max:50'],
            'ptkp' => ['required', 'string', 'max:30'],
            'nama_bank' => ['required', 'string', 'max:100'],
            'nomor_rekening' => ['required', 'string', 'max:60'],
            'pangkat_golongan' => ['required', 'string', 'max:100'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'gelar_depan' => ['nullable', 'string', 'max:50'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'jabatan' => ['required', 'string', 'max:255'],
            'instansi' => ['required', 'string', 'max:255'],
            'nomor_telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'keterangan' => ['nullable', 'string'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'npwp.required' => 'NPWP wajib diisi.',
            'ptkp.required' => 'PTKP wajib diisi.',
            'nama_bank.required' => 'Nama/Nomor Bank wajib diisi.',
            'nomor_rekening.required' => 'Nomor Rekening wajib diisi.',
            'pangkat_golongan.required' => 'Pangkat/Golongan Ruang wajib diisi.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'jabatan.required' => 'Jabatan Fungsional wajib diisi.',
            'instansi.required' => 'Instansi wajib diisi.',
        ]);

        $user = auth()->user();

        return DB::transaction(function () use ($validated, $activeWi, $user) {
            if ($activeWi) {
                $activeWi->update($validated);
                $wi = $activeWi->fresh();
            } else {
                $validated['status'] = 'Aktif';
                $validated['email'] = $validated['email'] ?: $user?->email;
                $wi = Widyaiswara::create($validated);
            }

            if ($user && !$this->isAdminOrPenyelenggara()) {
                $user->update([
                    'nik' => $wi->nik,
                    'name' => $wi->nama_lengkap,
                    'phone' => $wi->nomor_telepon ?: $user->phone,
                    'email' => $wi->email ?: $user->email,
                ]);
            }

            LogAktivitas::catat('Portal WI', 'Update Data Diri', "{$wi->nama_gelar} melengkapi/memperbarui data diri Widyaiswara.");

            return $wi;
        });
    }

    public function updateProfil(Request $request)
    {
        $activeWi = $this->resolveWidyaiswara($request);
        $this->saveProfilData($request, $activeWi);

        return redirect()->route('portal-wi.profil')
            ->with('success', 'Data diri Widyaiswara Anda berhasil disimpan dan langsung tersinkron ke Admin PPSDMK!');
    }

    public function apiShowProfil(Request $request)
    {
        $activeWi = $this->resolveWidyaiswara($request);
        return response()->json([
            'success' => true,
            'widyaiswara' => $activeWi,
        ]);
    }

    public function apiUpdateProfil(Request $request)
    {
        $activeWi = $this->resolveWidyaiswara($request);
        $wi = $this->saveProfilData($request, $activeWi);

        return response()->json([
            'success' => true,
            'message' => 'Data Widyaiswara berhasil disimpan dan disinkronkan ke Admin.',
            'widyaiswara' => $wi,
        ]);
    }

    public function storeAbsenMengajar(Request $request)
    {
        $validated = $request->validate([
            'widyaiswara_id' => ['required', 'exists:widyaiswaras,id'],
            'jadwal_id' => ['required', 'exists:jadwals,id'],
            'jp_aktual' => ['required', 'numeric', 'min:0.5'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'widyaiswara_id.required' => 'Profil Widyaiswara wajib dipilih.',
            'jadwal_id.required' => 'Pilih Jadwal mengajar Anda terlebih dahulu.',
            'jp_aktual.required' => 'Jumlah JP wajib diisi.',
        ]);

        $wi = Widyaiswara::findOrFail($validated['widyaiswara_id']);
        $isAdmin = $this->isAdminOrPenyelenggara();

        if (!$isAdmin) {
            $ownWi = $this->resolveWidyaiswara($request);
            if (!$ownWi || $ownWi->id !== $wi->id) {
                abort(403, 'Anda hanya dapat mengisi absen untuk akun Widyaiswara Anda sendiri.');
            }
        }

        $ownedJadwal = $this->jadwalQueryForWidyaiswara($wi->id)
            ->where('jadwals.id', $validated['jadwal_id'])
            ->first();

        if (!$ownedJadwal && !$isAdmin) {
            abort(403, 'Jadwal tersebut bukan jadwal mengajar Anda.');
        }

        $jadwalRef = $ownedJadwal ?? Jadwal::findOrFail($validated['jadwal_id']);

        $alreadyAbsen = RealisasiPengajar::where('widyaiswara_id', $wi->id)
            ->whereHas('realisasiJadwal', fn ($q) => $q->where('jadwal_id', $jadwalRef->id))
            ->exists();

        if ($alreadyAbsen) {
            return back()->with('error', 'Anda sudah mengisi absen untuk jadwal ini sebelumnya.');
        }

        // Gunakan jam real-time server (tidak bisa diubah manual oleh WI)
        $now = Carbon::now();
        $tanggalReal = $jadwalRef->tanggal ? $jadwalRef->tanggal->format('Y-m-d') : $now->toDateString();
        $jamAbsenRealTime = $now->format('H:i:s');
        $jamSelesaiJadwal = $jadwalRef->jam_selesai ?: $jamAbsenRealTime;

        $jadwalMulai = Carbon::parse($tanggalReal . ' ' . substr((string) ($jadwalRef->jam_mulai ?? '08:00:00'), 0, 8));
        $isTelat = $now->gt($jadwalMulai);
        $menitTelat = $isTelat ? (int) $jadwalMulai->diffInMinutes($now) : 0;
        $statusKetepatan = $isTelat
            ? "TELAT ({$menitTelat} menit)"
            : 'TEPAT WAKTU';

        DB::transaction(function () use ($validated, $wi, $jadwalRef, $tanggalReal, $jamAbsenRealTime, $jamSelesaiJadwal, $statusKetepatan) {
            $penugasan = PenugasanPengajar::firstOrCreate([
                'mata_pelatihan_id' => $jadwalRef->mata_pelatihan_id,
                'jenis_pengajar' => 'Widyaiswara',
                'widyaiswara_id' => $wi->id,
                'narasumber_id' => null,
            ], [
                'peran' => 'Pengampu Utama',
                'keterangan' => 'Absen Mandiri WI',
            ]);

            $jadwalRef->update(['status' => 'Terlaksana']);

            $rj = RealisasiJadwal::firstOrNew(['jadwal_id' => $jadwalRef->id]);
            $rj->tanggal_realisasi = $tanggalReal;
            $rj->jam_mulai_aktual = $jamAbsenRealTime;
            $rj->jam_selesai_aktual = $jamSelesaiJadwal;
            $rj->status = 'Terlaksana';
            $rj->jp_aktual = ($rj->exists ? (float) $rj->jp_aktual : 0) + (float) $validated['jp_aktual'];
            $rj->jp_dibayarkan = $rj->jp_aktual;
            $rj->catatan = $validated['catatan'] ?? $rj->catatan;
            $rj->diverifikasi_oleh = null;
            $rj->diverifikasi_pada = null;
            $rj->save();

            $jamShort = substr($jamAbsenRealTime, 0, 5);
            $ketCatatan = "Absen WI [{$statusKetepatan} | Jam Absen: {$jamShort}]";
            if (!empty($validated['catatan'])) {
                $ketCatatan .= ' - ' . $validated['catatan'];
            }

            RealisasiPengajar::create([
                'realisasi_jadwal_id' => $rj->id,
                'penugasan_pengajar_id' => $penugasan->id,
                'jenis_pengajar' => 'Widyaiswara',
                'widyaiswara_id' => $wi->id,
                'status_kehadiran' => 'Hadir',
                'jp_aktual' => $validated['jp_aktual'],
                'jp_dibayarkan' => $validated['jp_aktual'],
                'keterangan' => $ketCatatan,
            ]);
        });

        $jamShort = substr($jamAbsenRealTime, 0, 5);
        LogAktivitas::catat(
            'Portal WI',
            'Absen Mengajar JP',
            "{$wi->nama_gelar} absen {$statusKetepatan} pada pukul {$jamShort} WIB ({$validated['jp_aktual']} JP)"
        );

        return redirect()->route('portal-wi.index', ['widyaiswara_id' => $wi->id, 'tanggal' => $tanggalReal])
            ->with('success', "Absen tercatat pada pukul {$jamShort} WIB ({$statusKetepatan}) dan notifikasi telah dikirim ke Admin PPSDMK!");
    }

    public function storeKonversiBahanAjar(Request $request)
    {
        $validated = $request->validate([
            'widyaiswara_id' => ['required', 'exists:widyaiswaras,id'],
            'tanggal_kegiatan' => ['required', 'date'],
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'kategori_konversi' => ['required', 'string', 'max:100'],
            'jumlah_jp' => ['required', 'numeric', 'min:0.5'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'file_bukti' => ['required', 'file', 'mimes:jpeg,jpg,png,pdf', 'max:5120'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'file_bukti.required' => 'File bukti bahan ajar (JPEG, PNG, atau PDF) wajib diunggah.',
            'file_bukti.mimes' => 'Format file harus JPEG, JPG, PNG, atau PDF.',
            'file_bukti.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $wi = Widyaiswara::findOrFail($validated['widyaiswara_id']);
        if (!$this->isAdminOrPenyelenggara()) {
            $ownWi = $this->resolveWidyaiswara($request);
            if (!$ownWi || $ownWi->id !== $wi->id) {
                abort(403, 'Anda hanya dapat mengajukan konversi bahan ajar untuk akun Widyaiswara Anda sendiri.');
            }
        }
        $filePath = \App\Support\DbFileStorage::store($request->file('file_bukti'), 'konversi_bahan_ajar');

        $konversi = KonversiJp::create([
            'widyaiswara_id' => $wi->id,
            'tanggal_kegiatan' => $validated['tanggal_kegiatan'],
            'nama_kegiatan' => $validated['nama_kegiatan'],
            'kategori_konversi' => $validated['kategori_konversi'],
            'jumlah_jp' => $validated['jumlah_jp'],
            'jp_dibayarkan' => $validated['jumlah_jp'],
            'nomor_sk' => $validated['nomor_sk'] ?? null,
            'file_bukti' => $filePath,
            'status_validasi' => 'Menunggu',
            'keterangan' => $validated['keterangan'] ?? 'Unggahan Bahan Ajar Internal oleh WI',
        ]);

        LogAktivitas::catat('Portal WI', 'Konversi Bahan Ajar', "{$wi->nama_gelar} mengunggah bahan ajar \"{$konversi->nama_kegiatan}\" ({$konversi->jumlah_jp} JP) - Menunggu Verifikasi.");

        return back()
            ->with('success', 'Konversi Bahan Ajar berhasil dikirim dan menunggu verifikasi Admin!');
    }
}
