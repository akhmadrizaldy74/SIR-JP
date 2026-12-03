<?php

namespace App\Http\Controllers;

use App\Models\KelasMapel;
use App\Models\KelasMapelPengajar;
use App\Models\Pelatihan;
use App\Models\Angkatan;
use App\Models\MataPelatihan;
use App\Models\Ruangan;
use App\Models\Widyaiswara;
use App\Models\Narasumber;
use App\Models\Peserta;
use App\Models\Jadwal;
use App\Models\PenugasanPengajar;
use App\Models\RealisasiPengajar;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class KelasMapelController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');
        $angkatanId = $request->get('angkatan_id');
        $perPage = (int) $request->get('per_page', 10);

        $query = KelasMapel::with(['pelatihan', 'angkatan', 'mataPelatihan', 'ruangan', 'pesertas']);

        if ($angkatanId) {
            $query->where('angkatan_id', $angkatanId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_kelas', 'like', "%{$search}%")
                  ->orWhere('kurikulum', 'like', "%{$search}%")
                  ->orWhereHas('pelatihan', fn($p) => $p->where('nama_pelatihan', 'like', "%{$search}%"))
                  ->orWhereHas('mataPelatihan', fn($m) => $m->where('nama_mata_pelatihan', 'like', "%{$search}%"))
                  ->orWhereHas('angkatan', fn($a) => $a->where('nomor_angkatan', 'like', "%{$search}%"));
            });
        }

        $kelasMapels = $query->latest()->paginate($perPage)->withQueryString();
        $angkatans = Angkatan::orderBy('nomor_angkatan')->get();

        return view('kelas_mapel.index', compact('kelasMapels', 'angkatans', 'angkatanId', 'search', 'perPage'));
    }

    public function create()
    {
        $pelatihans = Pelatihan::orderBy('nama_pelatihan')->get();
        $angkatans = Angkatan::orderBy('nomor_angkatan')->get();
        $ruangans = Ruangan::where('is_aktif', true)->orderBy('nama_ruangan')->get();
        $mataPelatihans = MataPelatihan::orderBy('nama_mata_pelatihan')->get();
        $tahunKurikulums = \App\Models\TahunKurikulum::where('status', true)->orderBy('tahun', 'desc')->get();
        $metodePembelajarans = \App\Models\MetodePembelajaran::where('status', true)->orderBy('id')->get();
        $widyaiswaras = Widyaiswara::where('status', '!=', 'Nonaktif')->orderBy('nama_lengkap')->get();
        $narasumbers = Narasumber::where('status', 'Aktif')->orderBy('nama_lengkap')->get();
        $penyelenggaras = \App\Models\Penyelenggara::where('status', 'Aktif')->orderBy('nama')->get();
        $penyelenggaras = \App\Models\Penyelenggara::where('status', 'Aktif')->orderBy('nama')->get();

        return view('kelas_mapel.create', compact(
            'pelatihans',
            'angkatans',
            'ruangans',
            'mataPelatihans',
            'tahunKurikulums',
            'metodePembelajarans',
            'widyaiswaras',
            'narasumbers',
            'penyelenggaras'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pelatihan_id' => 'required|exists:pelatihans,id',
            'angkatan_id' => 'required|exists:angkatans,id',
            'mata_pelatihan_id' => 'nullable|exists:mata_pelatihans,id',
            'ruangan_id' => 'nullable|exists:ruangans,id',
            'nama_kelas' => 'required|string|max:255',
            'kapasitas' => 'required|integer|min:1',
            'kurikulum' => 'required|string|max:50',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date',
            'jp' => 'required|numeric|min:0',
            'ada_kelompok' => 'nullable|in:ya,tidak',
            'penyelenggara_id' => 'nullable|exists:penyelenggaras,id',
            'penyelenggara_nama' => 'nullable|string|max:255',
            'penyelenggaras' => 'nullable|array',
            'hari' => 'nullable|string',
            'jam_mulai' => 'nullable',
            'jam_selesai' => 'nullable',
            'metode_pembelajaran' => 'nullable|string',
            'jadwal_mingguan' => 'nullable|array',
            'pengajars' => 'nullable|array',
        ]);

        // Ekstrak jadwal_mingguan multi-baris jika dikirim dari form
        $jadwalRows = $this->normalizeJadwalMingguan($request);
        if (!empty($jadwalRows)) {
            $first = $jadwalRows[0];
            $validated['hari'] = $first['hari'] ?? ($validated['hari'] ?? null);
            $validated['jam_mulai'] = $first['jam_mulai'] ?? ($validated['jam_mulai'] ?? null);
            $validated['jam_selesai'] = $first['jam_selesai'] ?? ($validated['jam_selesai'] ?? null);
            $validated['metode_pembelajaran'] = $first['metode_pembelajaran'] ?? ($validated['metode_pembelajaran'] ?? 'Synchronous');
            $validated['ruangan_id'] = $first['ruangan_id'] ?? ($validated['ruangan_id'] ?? null);
            $validated['jadwal_mingguan'] = $jadwalRows;
        } else {
            $validated['metode_pembelajaran'] = $validated['metode_pembelajaran'] ?? 'Synchronous';
        }

        $penList = collect($request->input('penyelenggaras', []))
            ->filter(fn ($row) => !empty(trim($row['nama'] ?? '')))
            ->values()
            ->all();

        if (!empty($penList)) {
            $validated['penyelenggara_list'] = $penList;
            $validated['penyelenggara_nama'] = $penList[0]['nama'];
        } elseif (!empty($validated['penyelenggara_id']) && empty($validated['penyelenggara_nama'])) {
            $validated['penyelenggara_nama'] = \App\Models\Penyelenggara::find($validated['penyelenggara_id'])?->nama;
        }

        $kelasMapel = KelasMapel::create($validated);

        // Simpan daftar pengajar bila ikut diisi pada tab Pengajar saat pembuatan kelas
        if ($request->filled('pengajars') && is_array($request->input('pengajars'))) {
            foreach ($request->input('pengajars') as $pItem) {
                if (empty($pItem['pengajar_combo']) || !str_contains($pItem['pengajar_combo'], ':')) {
                    continue;
                }
                [$type, $id] = explode(':', $pItem['pengajar_combo']);
                $modelClass = $type === 'Widyaiswara' ? Widyaiswara::class : Narasumber::class;
                $tglMulai = $pItem['tanggal_mulai'] ?? ($kelasMapel->tanggal_mulai?->format('Y-m-d'));
                $tglSelesai = $pItem['tanggal_selesai'] ?? ($kelasMapel->tanggal_selesai?->format('Y-m-d'));
                $jam = $pItem['jam'] ?? null;
                $jadwalKet = $pItem['jadwal_keterangan'] ?? trim(
                    ($tglMulai && $tglSelesai ? \Carbon\Carbon::parse($tglMulai)->format('d/m/Y') . ' s.d ' . \Carbon\Carbon::parse($tglSelesai)->format('d/m/Y') : '')
                    . ($jam ? ' (' . $jam . ')' : '')
                );

                KelasMapelPengajar::create([
                    'kelas_mapel_id' => $kelasMapel->id,
                    'pengajar_type' => $modelClass,
                    'pengajar_id' => $id,
                    'jp' => (float) ($pItem['jp'] ?? $kelasMapel->jp),
                    'jadwal_keterangan' => $jadwalKet ?: null,
                    'tanggal_mulai' => $tglMulai ?: null,
                    'tanggal_selesai' => $tglSelesai ?: null,
                    'jam' => $jam ?: null,
                    'peran' => $pItem['peran'] ?? 'widyaiswara',
                    'kelompok' => $pItem['kelompok'] ?? null,
                ]);
            }
        }

        return redirect()->route('kelas-mapel.show', ['kelas_mapel' => $kelasMapel->id, 'tab' => 'pengajar'])
            ->with('success', 'Data Kelas Mapel berhasil dibuat!');
    }

    public function show(KelasMapel $kelasMapel, Request $request)
    {
        $kelasMapel->load(['pelatihan', 'angkatan', 'mataPelatihan', 'ruangan', 'pengajars', 'pesertas']);
        $tab = $request->get('tab', 'detail');

        $pelatihans = Pelatihan::orderBy('nama_pelatihan')->get();
        $angkatans = Angkatan::orderBy('nomor_angkatan')->get();
        $ruangans = Ruangan::where('is_aktif', true)->orderBy('nama_ruangan')->get();
        $mataPelatihans = MataPelatihan::where(function ($q) use ($kelasMapel) {
            $q->where('pelatihan_id', $kelasMapel->pelatihan_id)
              ->orWhere('angkatan_id', $kelasMapel->angkatan_id);
        })->orderBy('nama_mata_pelatihan')->get();
        if ($mataPelatihans->isEmpty()) {
            $mataPelatihans = MataPelatihan::orderBy('nama_mata_pelatihan')->get();
        }
        $tahunKurikulums = \App\Models\TahunKurikulum::where('status', true)->orderBy('tahun', 'desc')->get();

        $widyaiswaras = Widyaiswara::where('status', '!=', 'Nonaktif')->orderBy('nama_lengkap')->get();
        $narasumbers = Narasumber::where('status', 'Aktif')->orderBy('nama_lengkap')->get();
        $penyelenggaras = \App\Models\Penyelenggara::where('status', 'Aktif')->orderBy('nama')->get();

        // Linked Jadwal in SIR-JP via Mata Pelatihan
        $jadwals = Jadwal::whereHas('mataPelatihan', fn($q) => $q->where('angkatan_id', $kelasMapel->angkatan_id))
            ->orderBy('tanggal')
            ->get();

        // Peserta Diklat (baik yang langsung terhubung ke kelas mapel ini atau angkatan yang sama)
        $pesertas = Peserta::where(function($q) use ($kelasMapel) {
            $q->where('kelas_mapel_id', $kelasMapel->id)
              ->orWhere('angkatan_id', $kelasMapel->angkatan_id);
        })->orderBy('id')->get();
        $metodePembelajarans = \App\Models\MetodePembelajaran::where('status', true)->orderBy('id')->get();

        return view('kelas_mapel.show', compact(
            'kelasMapel',
            'tab',
            'pelatihans',
            'angkatans',
            'ruangans',
            'mataPelatihans',
            'tahunKurikulums',
            'widyaiswaras',
            'narasumbers',
            'penyelenggaras',
            'jadwals',
            'pesertas',
            'metodePembelajarans'
        ));
    }

    public function edit(KelasMapel $kelasMapel)
    {
        return redirect()->route('kelas-mapel.show', ['kelas_mapel' => $kelasMapel->id, 'tab' => 'detail']);
    }

    public function update(Request $request, KelasMapel $kelasMapel)
    {
        $validated = $request->validate([
            'pelatihan_id' => 'required|exists:pelatihans,id',
            'angkatan_id' => 'required|exists:angkatans,id',
            'mata_pelatihan_id' => 'nullable|exists:mata_pelatihans,id',
            'ruangan_id' => 'nullable|exists:ruangans,id',
            'nama_kelas' => 'required|string|max:255',
            'kapasitas' => 'required|integer|min:1',
            'kurikulum' => 'required|string|max:50',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date',
            'jp' => 'required|numeric|min:0',
            'ada_kelompok' => 'nullable|in:ya,tidak',
            'penyelenggara_id' => 'nullable|exists:penyelenggaras,id',
            'penyelenggara_nama' => 'nullable|string|max:255',
            'penyelenggaras' => 'nullable|array',
            'hari' => 'nullable|string',
            'jam_mulai' => 'nullable',
            'jam_selesai' => 'nullable',
            'metode_pembelajaran' => 'nullable|string',
            'jadwal_mingguan' => 'nullable|array',
        ]);

        $jadwalRows = $this->normalizeJadwalMingguan($request);
        if (!empty($jadwalRows)) {
            $first = $jadwalRows[0];
            $validated['hari'] = $first['hari'] ?? ($validated['hari'] ?? null);
            $validated['jam_mulai'] = $first['jam_mulai'] ?? ($validated['jam_mulai'] ?? null);
            $validated['jam_selesai'] = $first['jam_selesai'] ?? ($validated['jam_selesai'] ?? null);
            $validated['metode_pembelajaran'] = $first['metode_pembelajaran'] ?? ($validated['metode_pembelajaran'] ?? $kelasMapel->metode_pembelajaran);
            $validated['ruangan_id'] = $first['ruangan_id'] ?? ($validated['ruangan_id'] ?? null);
            $validated['jadwal_mingguan'] = $jadwalRows;
        } else {
            $validated['metode_pembelajaran'] = $validated['metode_pembelajaran'] ?? $kelasMapel->metode_pembelajaran;
        }

        $kelasMapel->update($validated);

        return redirect()->route('kelas-mapel.show', ['kelas_mapel' => $kelasMapel->id, 'tab' => 'detail'])
            ->with('success', 'Detail Kelas berhasil diperbarui !');
    }

    protected function normalizeJadwalMingguan(Request $request): array
    {
        $raw = $request->input('jadwal_mingguan', []);
        if (!is_array($raw)) {
            return [];
        }

        $rows = [];
        foreach ($raw as $item) {
            if (!is_array($item)) continue;
            $hari = $item['hari'] ?? null;
            $mulai = $item['jam_mulai'] ?? null;
            $selesai = $item['jam_selesai'] ?? null;
            $metode = $item['metode_pembelajaran'] ?? null;
            $ruanganId = !empty($item['ruangan_id']) ? (int) $item['ruangan_id'] : null;

            if (!$hari && !$mulai && !$selesai && !$metode && !$ruanganId) {
                continue;
            }

            $rows[] = [
                'hari' => $hari,
                'jam_mulai' => $mulai,
                'jam_selesai' => $selesai,
                'metode_pembelajaran' => $metode ?: 'Synchronous',
                'ruangan_id' => $ruanganId,
            ];
        }

        return $rows;
    }

    public function destroy(KelasMapel $kelasMapel)
    {
        $kelasMapel->delete();
        return redirect()->route('kelas-mapel.index')->with('success', 'Data Kelas Mapel berhasil dihapus !');
    }

    // Add Pengajar to Kelas Mapel (Tab 2)
    public function storePengajar(Request $request, KelasMapel $kelasMapel)
    {
        $validated = $request->validate([
            'pengajar_combo' => 'required|string', // format: "Widyaiswara:id" or "Narasumber:id"
            'jp' => 'required|numeric|min:0',
            'jadwal_keterangan' => 'nullable|string|max:255',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'jam' => 'nullable|string|max:50',
            'peran' => 'required|in:widyaiswara,narasumber,coach,mentor,evaluator',
            'kelompok' => 'nullable|string|max:100',
        ]);

        [$type, $id] = explode(':', $validated['pengajar_combo']);
        $modelClass = $type === 'Widyaiswara' ? Widyaiswara::class : Narasumber::class;

        $tglMulai = $validated['tanggal_mulai'] ?? ($kelasMapel->tanggal_mulai?->format('Y-m-d'));
        $tglSelesai = $validated['tanggal_selesai'] ?? ($kelasMapel->tanggal_selesai?->format('Y-m-d'));
        $jam = $validated['jam'] ?? null;

        $jadwalKet = $validated['jadwal_keterangan'] ?? trim(
            ($tglMulai && $tglSelesai ? \Carbon\Carbon::parse($tglMulai)->format('d/m/Y') . ' s.d ' . \Carbon\Carbon::parse($tglSelesai)->format('d/m/Y') : '')
            . ($jam ? ' (' . $jam . ')' : '')
        );
        if (empty($jadwalKet)) {
            $jadwalKet = trim(($kelasMapel->hari ?? '') . ' ' . ($kelasMapel->jam_mulai ?? '') . '-' . ($kelasMapel->jam_selesai ?? ''));
        }

        KelasMapelPengajar::create([
            'kelas_mapel_id' => $kelasMapel->id,
            'pengajar_type' => $modelClass,
            'pengajar_id' => $id,
            'jp' => $validated['jp'],
            'jadwal_keterangan' => $jadwalKet,
            'tanggal_mulai' => $tglMulai ?: null,
            'tanggal_selesai' => $tglSelesai ?: null,
            'jam' => $jam ?: null,
            'peran' => $validated['peran'],
            'kelompok' => $validated['kelompok'] ?? null,
        ]);

        // Otomatis sinkronkan ke Penugasan Pengajar SIR-JP jika mata pelatihan ada
        if ($kelasMapel->mata_pelatihan_id) {
            $isWi = ($type === 'Widyaiswara');
            PenugasanPengajar::firstOrCreate([
                'mata_pelatihan_id' => $kelasMapel->mata_pelatihan_id,
                'jenis_pengajar' => $type,
                'widyaiswara_id' => $isWi ? $id : null,
                'narasumber_id' => $isWi ? null : $id,
            ], [
                'peran' => 'Pengampu Utama',
                'keterangan' => 'Penugasan terintegrasi KCLC Kelas ' . $kelasMapel->nama_kelas . ' (' . ucfirst($validated['peran']) . ')',
            ]);
        }

        return redirect()->route('kelas-mapel.show', ['kelas_mapel' => $kelasMapel->id, 'tab' => 'pengajar'])
            ->with('success', 'Pengajar berhasil ditambahkan ke kelas ini !');
    }

    public function updatePenyelenggara(Request $request, KelasMapel $kelasMapel)
    {
        $validated = $request->validate([
            'penyelenggara_id' => 'nullable|exists:penyelenggaras,id',
            'penyelenggara_nama' => 'nullable|string|max:255',
            'penyelenggaras' => 'nullable|array',
        ]);

        $penList = collect($request->input('penyelenggaras', []))
            ->filter(fn ($row) => !empty(trim($row['nama'] ?? '')))
            ->values()
            ->all();

        if (!empty($penList)) {
            $validated['penyelenggara_list'] = $penList;
            $validated['penyelenggara_nama'] = $penList[0]['nama'];
        } elseif (!empty($validated['penyelenggara_id']) && empty($validated['penyelenggara_nama'])) {
            $validated['penyelenggara_nama'] = \App\Models\Penyelenggara::find($validated['penyelenggara_id'])?->nama;
        }

        $kelasMapel->update([
            'penyelenggara_id' => $validated['penyelenggara_id'] ?? null,
            'penyelenggara_nama' => $validated['penyelenggara_nama'] ?? null,
            'penyelenggara_list' => $validated['penyelenggara_list'] ?? null,
        ]);

        return redirect()->route('kelas-mapel.show', ['kelas_mapel' => $kelasMapel->id, 'tab' => 'pengajar'])
            ->with('success', 'Data Penyelenggara kelas berhasil disimpan !');
    }

    public function sinkronJadwal(KelasMapel $kelasMapel)
    {
        if (!$kelasMapel->mata_pelatihan_id) {
            return redirect()->back()->with('error', 'Kelas Mapel belum memiliki Mata Pelatihan terkait !');
        }

        $primaryPengajar = $kelasMapel->pengajars()->first();
        $penugasan = null;
        if ($primaryPengajar) {
            $isWi = ($primaryPengajar->pengajar_type === Widyaiswara::class);
            $penugasan = PenugasanPengajar::where('mata_pelatihan_id', $kelasMapel->mata_pelatihan_id)
                ->where('jenis_pengajar', $isWi ? 'Widyaiswara' : 'Narasumber')
                ->where($isWi ? 'widyaiswara_id' : 'narasumber_id', $primaryPengajar->pengajar_id)
                ->first();
        }

        $tanggal = $kelasMapel->tanggal_mulai ? $kelasMapel->tanggal_mulai->format('Y-m-d') : date('Y-m-d');
        $ruanganNama = $kelasMapel->ruangan ? $kelasMapel->ruangan->nama_ruangan : 'Ruang Kelas Online';
        $metode = $kelasMapel->metode_pembelajaran === 'Klasikal' ? 'Tatap Muka / Klasikal' : 'Daring / Online';
        $jamMulai = $kelasMapel->jam_mulai ?? '08:00:00';
        $jamSelesai = $kelasMapel->jam_selesai ?? '12:00:00';
        $keterangan = 'Sesi KCLC ' . $kelasMapel->nama_kelas . ' (' . ($kelasMapel->hari ?? 'Jadwal Mingguan') . ')';

        $jadwal = Jadwal::where('kelas_mapel_id', $kelasMapel->id)->first();

        if (!$jadwal) {
            $jadwal = Jadwal::where('mata_pelatihan_id', $kelasMapel->mata_pelatihan_id)
                ->whereNull('kelas_mapel_id')
                ->whereDate('tanggal', $tanggal)
                ->where('jam_mulai', $jamMulai)
                ->where('jam_selesai', $jamSelesai)
                ->where('keterangan', $keterangan)
                ->first();
        }

        if ($jadwal) {
            if (!$jadwal->kelas_mapel_id) {
                $jadwal->update(['kelas_mapel_id' => $kelasMapel->id]);
            }

            return redirect()->route('kelas-mapel.show', ['kelas_mapel' => $kelasMapel->id, 'tab' => 'jadwal'])
                ->with('success', 'Sesi Jadwal KCLC ini sudah tersinkron ke SIR-JP.');
        }

        $existingCount = Jadwal::where('mata_pelatihan_id', $kelasMapel->mata_pelatihan_id)->count();

        Jadwal::create([
            'mata_pelatihan_id' => $kelasMapel->mata_pelatihan_id,
            'kelas_mapel_id' => $kelasMapel->id,
            'penugasan_pengajar_id' => $penugasan?->id,
            'tanggal' => $tanggal,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'sesi_ke' => $existingCount + 1,
            'jp_rencana' => $kelasMapel->jp > 0 ? $kelasMapel->jp : 4,
            'ruangan' => $ruanganNama,
            'metode' => $metode,
            'status' => 'Terjadwal',
            'keterangan' => $keterangan,
        ]);

        return redirect()->route('kelas-mapel.show', ['kelas_mapel' => $kelasMapel->id, 'tab' => 'jadwal'])
            ->with('success', 'Sesi Jadwal KCLC berhasil dibuat dan terhubung ke SIR-JP !');
    }

    public function destroyPengajar(KelasMapel $kelasMapel, KelasMapelPengajar $pengajar)
    {
        abort_unless($pengajar->kelas_mapel_id === $kelasMapel->id, 404);

        DB::transaction(function () use ($kelasMapel, $pengajar) {
            $pengajar->delete();

            if (!$kelasMapel->mata_pelatihan_id) {
                return;
            }

            $jenisPengajar = $pengajar->pengajar_type === Widyaiswara::class ? 'Widyaiswara' : 'Narasumber';
            $isWidyaiswara = $jenisPengajar === 'Widyaiswara';
            $pengajarIdColumn = $isWidyaiswara ? 'widyaiswara_id' : 'narasumber_id';

            $stillAssignedInKclc = KelasMapelPengajar::where('pengajar_type', $pengajar->pengajar_type)
                ->where('pengajar_id', $pengajar->pengajar_id)
                ->whereHas('kelasMapel', fn($query) => $query->where('mata_pelatihan_id', $kelasMapel->mata_pelatihan_id))
                ->exists();

            if ($stillAssignedInKclc) {
                return;
            }

            $penugasan = PenugasanPengajar::where('mata_pelatihan_id', $kelasMapel->mata_pelatihan_id)
                ->where('jenis_pengajar', $jenisPengajar)
                ->where($pengajarIdColumn, $pengajar->pengajar_id)
                ->where('keterangan', 'like', 'Penugasan terintegrasi KCLC Kelas %')
                ->first();

            if (!$penugasan) {
                return;
            }

            $hasScheduleHistory = Jadwal::withTrashed()
                ->where('penugasan_pengajar_id', $penugasan->id)
                ->exists();
            $hasRealizationHistory = RealisasiPengajar::withTrashed()
                ->where('penugasan_pengajar_id', $penugasan->id)
                ->exists();

            if (!$hasScheduleHistory && !$hasRealizationHistory) {
                $penugasan->delete();
            }
        });

        return redirect()->route('kelas-mapel.show', ['kelas_mapel' => $kelasMapel->id, 'tab' => 'pengajar'])
            ->with('success', 'Pengajar berhasil dihapus dari kelas ini !');
    }
}
