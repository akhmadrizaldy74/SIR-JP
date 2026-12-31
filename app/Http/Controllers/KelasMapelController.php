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
use App\Models\JenisPelatihan;
use App\Models\Pengaturan;
use App\Models\LogAktivitas;
use App\Exports\KelasMapelTemplateExport;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Str;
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

                $kmp = KelasMapelPengajar::create([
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

                $this->syncPengajarToJadwal($kelasMapel, $kmp);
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
        $kelasMapel->refresh();

        foreach ($kelasMapel->pengajars as $kmp) {
            $this->syncPengajarToJadwal($kelasMapel, $kmp);
        }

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
            'peran' => 'required|in:widyaiswara,narasumber,fasilitator,coach,mentor,evaluator',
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

        $kmp = KelasMapelPengajar::create([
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

        $this->syncPengajarToJadwal($kelasMapel, $kmp);

        return redirect()->route('kelas-mapel.show', ['kelas_mapel' => $kelasMapel->id, 'tab' => 'pengajar'])
            ->with('success', 'Pengajar berhasil ditambahkan dan otomatis tersinkron ke Jadwal Mengajar WI!');
    }

    /**
     * Otomatis sinkronkan penugasan pengajar pada KelasMapel menjadi entri Jadwal
     * agar langsung tampil pada Kalender Jadwal Admin dan Absen Mengajar Widyaiswara.
     */
    protected function syncPengajarToJadwal(KelasMapel $kelasMapel, KelasMapelPengajar $kmp): void
    {
        $mapelId = $kelasMapel->mata_pelatihan_id
            ?? MataPelatihan::where('angkatan_id', $kelasMapel->angkatan_id)->value('id')
            ?? MataPelatihan::where('pelatihan_id', $kelasMapel->pelatihan_id)->value('id');

        if (!$mapelId) {
            return;
        }

        $isWi = ($kmp->pengajar_type === Widyaiswara::class);
        $penugasan = PenugasanPengajar::firstOrCreate([
            'mata_pelatihan_id' => $mapelId,
            'jenis_pengajar' => $isWi ? 'Widyaiswara' : 'Narasumber',
            'widyaiswara_id' => $isWi ? $kmp->pengajar_id : null,
            'narasumber_id' => $isWi ? null : $kmp->pengajar_id,
        ], [
            'peran' => 'Pengampu Utama',
            'keterangan' => 'Penugasan terintegrasi KCLC Kelas ' . $kelasMapel->nama_kelas . ' (' . ucfirst($kmp->peran ?? 'widyaiswara') . ')',
        ]);

        $startDate = $kmp->tanggal_mulai ?? $kelasMapel->tanggal_mulai;
        if (!$startDate) {
            return;
        }
        $endDate = $kmp->tanggal_selesai ?? $kelasMapel->tanggal_selesai ?? $startDate;

        $start = \Carbon\Carbon::parse($startDate)->startOfDay();
        $end = \Carbon\Carbon::parse($endDate)->startOfDay();
        if ($end->lt($start)) {
            $end = $start->copy();
        }
        if ($start->diffInDays($end) > 30) {
            $end = $start->copy()->addDays(30);
        }

        $jamMulai = $kelasMapel->jam_mulai ?? '08:00:00';
        $jamSelesai = $kelasMapel->jam_selesai ?? '12:00:00';
        if (!empty($kmp->jam) && str_contains($kmp->jam, '-')) {
            [$jm1, $jm2] = array_map('trim', explode('-', $kmp->jam, 2));
            if (preg_match('/^\d{2}:\d{2}/', $jm1)) {
                $jamMulai = strlen($jm1) === 5 ? $jm1 . ':00' : $jm1;
            }
            if (preg_match('/^\d{2}:\d{2}/', $jm2)) {
                $jamSelesai = strlen($jm2) === 5 ? $jm2 . ':00' : $jm2;
            }
        }

        $ruanganNama = $kelasMapel->ruangan?->nama_ruangan ?? 'Ruang Kelas';
        $metode = $kelasMapel->metode_pembelajaran === 'Klasikal' ? 'Tatap Muka / Klasikal' : 'Daring / Online';
        $jp = (float) ($kmp->jp > 0 ? $kmp->jp : ($kelasMapel->jp > 0 ? $kelasMapel->jp : 4));

        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $tglStr = $d->format('Y-m-d');
            $existing = Jadwal::where('kelas_mapel_id', $kelasMapel->id)
                ->where('penugasan_pengajar_id', $penugasan->id)
                ->whereDate('tanggal', $tglStr)
                ->first();

            if (!$existing) {
                $sesiCount = Jadwal::where('mata_pelatihan_id', $mapelId)->count();
                Jadwal::create([
                    'mata_pelatihan_id' => $mapelId,
                    'kelas_mapel_id' => $kelasMapel->id,
                    'penugasan_pengajar_id' => $penugasan->id,
                    'tanggal' => $tglStr,
                    'jam_mulai' => $jamMulai,
                    'jam_selesai' => $jamSelesai,
                    'sesi_ke' => $sesiCount + 1,
                    'jp_rencana' => $jp,
                    'ruangan' => $ruanganNama,
                    'metode' => $metode,
                    'status' => 'Terjadwal',
                    'keterangan' => 'Jadwal Kelas ' . $kelasMapel->nama_kelas,
                ]);
            }
        }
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

    public function downloadTemplate()
    {
        return Excel::download(new KelasMapelTemplateExport(), 'Template_Import_Kelas_Pengajar.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file.required' => 'Pilih berkas Excel terlebih dahulu.',
            'file.mimes' => 'Format berkas harus berupa Excel (.xlsx, .xls) atau CSV.',
        ]);

        $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestDataRow();

        $importedCount = 0;
        $defaultKategori = JenisPelatihan::where('status', true)->value('nama_jenis') ?? 'Pelatihan Teknis';
        $defaultPenyelenggara = Pengaturan::get('instansi_nama', 'PPSDM');

        $lastPelatihan = null;
        $lastAngkatan = null;
        $lastMapel = null;
        $lastNamaKelas = null;

        DB::transaction(function () use (
            $sheet,
            $highestRow,
            &$importedCount,
            &$lastPelatihan,
            &$lastAngkatan,
            &$lastMapel,
            &$lastNamaKelas,
            $defaultKategori,
            $defaultPenyelenggara
        ) {
            for ($row = 2; $row <= $highestRow; $row++) {
                $pelNama = trim((string) $sheet->getCell("A{$row}")->getFormattedValue());
                $angNama = trim((string) $sheet->getCell("B{$row}")->getFormattedValue());
                $mapelNama = trim((string) $sheet->getCell("C{$row}")->getFormattedValue());
                $kelasNama = trim((string) $sheet->getCell("D{$row}")->getFormattedValue());
                $jpVal = trim((string) $sheet->getCell("E{$row}")->getFormattedValue());
                $kurikulum = trim((string) $sheet->getCell("F{$row}")->getFormattedValue()) ?: date('Y');
                $tglMulaiRaw = trim((string) $sheet->getCell("G{$row}")->getFormattedValue());
                $tglSelesaiRaw = trim((string) $sheet->getCell("H{$row}")->getFormattedValue());
                $jamVal = trim((string) $sheet->getCell("I{$row}")->getFormattedValue());
                $ruanganNama = trim((string) $sheet->getCell("J{$row}")->getFormattedValue());
                $penyelenggaraNama = trim((string) $sheet->getCell("K{$row}")->getFormattedValue());
                $pengajarNama = trim((string) $sheet->getCell("L{$row}")->getFormattedValue());
                $peran = strtolower(trim((string) $sheet->getCell("M{$row}")->getFormattedValue())) ?: 'fasilitator';

                if ($pelNama === '' && $angNama === '' && $mapelNama === '' && $kelasNama === '' && $pengajarNama === '') {
                    continue;
                }

                if ($pelNama !== '') $lastPelatihan = $pelNama;
                if ($angNama !== '') $lastAngkatan = $angNama;
                if ($mapelNama !== '') $lastMapel = $mapelNama;
                if ($kelasNama !== '') $lastNamaKelas = $kelasNama;

                if (!$lastPelatihan || !$lastNamaKelas) {
                    continue;
                }

                $tglMulai = $tglMulaiRaw ? date('Y-m-d', strtotime($tglMulaiRaw)) : now()->toDateString();
                $tglSelesai = $tglSelesaiRaw ? date('Y-m-d', strtotime($tglSelesaiRaw)) : $tglMulai;
                $jp = is_numeric($jpVal) && (float) $jpVal > 0 ? (float) $jpVal : 4.0;

                $pelatihan = Pelatihan::whereRaw('LOWER(nama_pelatihan) = ?', [mb_strtolower($lastPelatihan)])->first();
                if (!$pelatihan) {
                    $pelatihan = Pelatihan::create([
                        'kode_pelatihan' => 'PEL-' . strtoupper(Str::random(6)),
                        'nama_pelatihan' => $lastPelatihan,
                        'kategori' => $defaultKategori,
                        'penyelenggara' => $penyelenggaraNama ?: $defaultPenyelenggara,
                        'tanggal_mulai' => $tglMulai,
                        'tanggal_selesai' => $tglSelesai,
                        'status' => 'Berjalan',
                    ]);
                }

                $angkatan = Angkatan::where('pelatihan_id', $pelatihan->id)
                    ->whereRaw('LOWER(nomor_angkatan) = ?', [mb_strtolower($lastAngkatan ?: 'Angkatan I')])
                    ->first();
                if (!$angkatan) {
                    $angkatan = Angkatan::create([
                        'pelatihan_id' => $pelatihan->id,
                        'nomor_angkatan' => $lastAngkatan ?: 'Angkatan I',
                        'tanggal_mulai' => $tglMulai,
                        'tanggal_selesai' => $tglSelesai,
                        'status' => 'Berjalan',
                    ]);
                }

                $mataPelatihan = null;
                if ($lastMapel) {
                    $mataPelatihan = MataPelatihan::where('pelatihan_id', $pelatihan->id)
                        ->whereRaw('LOWER(nama_mata_pelatihan) = ?', [mb_strtolower($lastMapel)])
                        ->first();
                    if (!$mataPelatihan) {
                        $mataPelatihan = MataPelatihan::create([
                            'pelatihan_id' => $pelatihan->id,
                            'angkatan_id' => $angkatan->id,
                            'nama_mata_pelatihan' => $lastMapel,
                            'rencana_jp' => $jp,
                            'tahun_kurikulum' => $kurikulum,
                        ]);
                    }
                }

                $ruanganId = null;
                if ($ruanganNama !== '') {
                    $ruangan = Ruangan::firstOrCreate(
                        ['nama_ruangan' => $ruanganNama],
                        ['kapasitas' => 40, 'is_aktif' => true]
                    );
                    $ruanganId = $ruangan->id;
                }

                $kelasMapel = KelasMapel::firstOrCreate(
                    [
                        'pelatihan_id' => $pelatihan->id,
                        'angkatan_id' => $angkatan->id,
                        'nama_kelas' => $lastNamaKelas,
                    ],
                    [
                        'mata_pelatihan_id' => $mataPelatihan?->id,
                        'ruangan_id' => $ruanganId,
                        'kapasitas' => 40,
                        'kurikulum' => $kurikulum,
                        'tanggal_mulai' => $tglMulai,
                        'tanggal_selesai' => $tglSelesai,
                        'jp' => $jp,
                        'penyelenggara_nama' => $penyelenggaraNama ?: null,
                        'metode_pembelajaran' => 'Synchronous',
                    ]
                );

                // Kaitkan Pengajar hingga level KelasMapelPengajar & PenugasanPengajar
                if ($pengajarNama !== '') {
                    $wi = Widyaiswara::whereRaw('LOWER(nama_lengkap) LIKE ?', ['%' . mb_strtolower($pengajarNama) . '%'])->first();
                    $pengajarType = null;
                    $pengajarId = null;

                    if ($wi) {
                        $pengajarType = Widyaiswara::class;
                        $pengajarId = $wi->id;
                    } else {
                        $ns = Narasumber::whereRaw('LOWER(nama_lengkap) LIKE ?', ['%' . mb_strtolower($pengajarNama) . '%'])->first();
                        if (!$ns) {
                            $ns = Narasumber::create([
                                'nik' => 'NS-' . strtoupper(Str::random(10)),
                                'nama_lengkap' => $pengajarNama,
                                'instansi' => $penyelenggaraNama ?: $defaultPenyelenggara,
                                'status' => 'Aktif',
                            ]);
                        }
                        $pengajarType = Narasumber::class;
                        $pengajarId = $ns->id;
                    }

                    $allowedPeran = ['widyaiswara', 'narasumber', 'fasilitator', 'coach', 'mentor', 'evaluator'];
                    if (!in_array($peran, $allowedPeran)) {
                        $peran = 'fasilitator';
                    }

                    $kmpImported = KelasMapelPengajar::firstOrCreate(
                        [
                            'kelas_mapel_id' => $kelasMapel->id,
                            'pengajar_type' => $pengajarType,
                            'pengajar_id' => $pengajarId,
                        ],
                        [
                            'jp' => $jp,
                            'tanggal_mulai' => $tglMulai,
                            'tanggal_selesai' => $tglSelesai,
                            'jam' => $jamVal ?: null,
                            'peran' => $peran,
                        ]
                    );

                    $this->syncPengajarToJadwal($kelasMapel, $kmpImported);

                    if ($mataPelatihan) {
                        $isWi = ($pengajarType === Widyaiswara::class);
                        PenugasanPengajar::firstOrCreate(
                            [
                                'mata_pelatihan_id' => $mataPelatihan->id,
                                'jenis_pengajar' => $isWi ? 'Widyaiswara' : 'Narasumber',
                                'widyaiswara_id' => $isWi ? $pengajarId : null,
                                'narasumber_id' => $isWi ? null : $pengajarId,
                            ],
                            [
                                'peran' => ucfirst($peran),
                                'keterangan' => 'Import Excel Kelas ' . $kelasMapel->nama_kelas,
                            ]
                        );
                    }
                }

                $importedCount++;
            }
        });

        if ($importedCount === 0) {
            return back()->with('error', 'Tidak ada baris valid yang diimpor. Periksa kembali format file Excel.');
        }

        LogAktivitas::catat('Kelas Mapel', 'Import Excel', "Mengimpor {$importedCount} baris data Kelas & Pengajar dari Excel.");

        return redirect()->route('kelas-mapel.index')
            ->with('success', "Berhasil mengimpor {$importedCount} data kelas & pengajar dari Excel!");
    }
}
