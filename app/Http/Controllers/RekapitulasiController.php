<?php

namespace App\Http\Controllers;

use App\Services\JPRecapitulationService;
use App\Models\Widyaiswara;
use App\Models\Narasumber;
use App\Models\Pengaturan;
use App\Models\RekapVerifikasi;
use App\Models\RealisasiPengajar;
use App\Models\KonversiJp;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Carbon\Carbon;

class RekapitulasiController extends Controller
{
    protected JPRecapitulationService $jpService;

    public function __construct(JPRecapitulationService $jpService)
    {
        $this->jpService = $jpService;
    }

    public function index(Request $request)
    {
        $bulan = (int) $request->get('bulan', Carbon::now()->month);
        $tahun = (int) $request->get('tahun', Carbon::now()->year);
        $jabatan = $request->get('jabatan');
        $search = $request->get('search');
        $jenisPengajar = $request->get('jenis_pengajar', 'Widyaiswara');

        $rekapWidyaiswara = $this->jpService->rekapSemuaWidyaiswara($bulan, $tahun, $jabatan, $search);
        $rekapNarasumber = $this->jpService->rekapSemuaNarasumber($bulan, $tahun, $search);

        $jabatanOptions = [
            'Widyaiswara Ahli Pertama',
            'Widyaiswara Ahli Muda',
            'Widyaiswara Ahli Madya',
            'Widyaiswara Ahli Utama',
        ];

        $namaBulan = $this->jpService->getNamaBulan($bulan);
        $minimumJp = $this->jpService->getMinimumJp();
        $verifikasis = RekapVerifikasi::where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get()
            ->keyBy('widyaiswara_id');

        return view('rekapitulasi.index', compact(
            'rekapWidyaiswara',
            'rekapNarasumber',
            'bulan',
            'tahun',
            'namaBulan',
            'jabatan',
            'search',
            'jenisPengajar',
            'jabatanOptions',
            'minimumJp',
            'verifikasis'
        ));
    }

    public function detail(Request $request, $id)
    {
        $bulan = (int) $request->get('bulan', Carbon::now()->month);
        $tahun = (int) $request->get('tahun', Carbon::now()->year);

        $rekap = $this->jpService->hitungWidyaiswara((int) $id, $bulan, $tahun);

        $allWidyaiswaras = Widyaiswara::where('status', 'Aktif')->orderBy('nama_lengkap', 'asc')->get();
        $verifikasi = RekapVerifikasi::with('verifier')
            ->where('widyaiswara_id', (int) $id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->first();

        if (auth()->user()?->isKeuangan() && (!$verifikasi || $verifikasi->status === 'Menunggu')) {
            return redirect()->route('rekapitulasi.index', ['bulan' => $bulan, 'tahun' => $tahun])
                ->with('error', 'Data JP Widyaiswara ini belum diverifikasi oleh Kepala Pusat.');
        }

        return view('rekapitulasi.detail', compact('rekap', 'bulan', 'tahun', 'allWidyaiswaras', 'verifikasi'));
    }

    public function detailNarasumber(Request $request, $id)
    {
        $bulan = (int) $request->get('bulan', Carbon::now()->month);
        $tahun = (int) $request->get('tahun', Carbon::now()->year);

        $rekap = $this->jpService->hitungNarasumber((int) $id, $bulan, $tahun);

        return view('rekapitulasi.detail_narasumber', compact('rekap', 'bulan', 'tahun'));
    }

    public function tahunan(Request $request)
    {
        $tahun = (int) $request->get('tahun', Carbon::now()->year);
        $jabatan = $request->get('jabatan');

        $rekapTahunan = $this->jpService->rekapTahunanWidyaiswara($tahun, $jabatan);

        $jabatanOptions = [
            'Widyaiswara Ahli Pertama',
            'Widyaiswara Ahli Muda',
            'Widyaiswara Ahli Madya',
            'Widyaiswara Ahli Utama',
        ];

        return view('rekapitulasi.tahunan', compact('rekapTahunan', 'tahun', 'jabatan', 'jabatanOptions'));
    }

    public function verifikasi(Request $request, $widyaiswaraId)
    {
        $user = auth()->user();
        if (!$user || (!$user->isKepalaPusat() && !$user->isAdministrator())) {
            abort(403, 'Hanya Kepala Pusat atau Administrator yang dapat memverifikasi JP.');
        }

        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'status' => ['required', 'in:Disetujui,Ditolak,Menunggu'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $wi = Widyaiswara::findOrFail($widyaiswaraId);

        RekapVerifikasi::updateOrCreate(
            [
                'widyaiswara_id' => $wi->id,
                'bulan' => (int) $validated['bulan'],
                'tahun' => (int) $validated['tahun'],
            ],
            [
                'status' => $validated['status'],
                'catatan' => $validated['catatan'] ?? null,
                'verified_by' => $user->id,
                'verified_at' => now(),
            ]
        );

        LogAktivitas::catat('Verifikasi JP', 'Verifikasi Kapus', "Status JP {$wi->nama_gelar} ({$validated['bulan']}/{$validated['tahun']}): {$validated['status']}");

        return back()->with('success', "Verifikasi JP {$wi->nama_gelar} berhasil disimpan ({$validated['status']}).");
    }

    public function updateJpTatapMuka(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user || (!$user->isKeuangan() && !$user->isAdministrator())) {
            abort(403, 'Hanya Keuangan atau Administrator yang dapat mengedit JP.');
        }

        $validated = $request->validate([
            'jp_aktual' => ['required', 'numeric', 'min:0'],
            'jp_dibayarkan' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $rp = RealisasiPengajar::findOrFail($id);
        $rp->update([
            'jp_aktual' => $validated['jp_aktual'],
            'jp_dibayarkan' => $validated['jp_dibayarkan'],
            'keterangan' => $validated['keterangan'] ?? $rp->keterangan,
        ]);

        LogAktivitas::catat('Keuangan JP', 'Edit JP Tatap Muka', "Memperbarui JP Realisasi #{$rp->id} (Aktual: {$validated['jp_aktual']}, Dibayarkan: {$validated['jp_dibayarkan']})");

        return back()->with('success', 'Nilai JP Tatap Muka berhasil diperbarui.');
    }

    public function updateJpKonversi(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user || (!$user->isKeuangan() && !$user->isAdministrator())) {
            abort(403, 'Hanya Keuangan atau Administrator yang dapat mengedit JP.');
        }

        $validated = $request->validate([
            'jumlah_jp' => ['required', 'numeric', 'min:0'],
            'jp_dibayarkan' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $kv = KonversiJp::findOrFail($id);
        $kv->update([
            'jumlah_jp' => $validated['jumlah_jp'],
            'jp_dibayarkan' => $validated['jp_dibayarkan'],
            'keterangan' => $validated['keterangan'] ?? $kv->keterangan,
        ]);

        LogAktivitas::catat('Keuangan JP', 'Edit JP Konversi', "Memperbarui JP Konversi #{$kv->id} (JP: {$validated['jumlah_jp']}, Dibayarkan: {$validated['jp_dibayarkan']})");

        return back()->with('success', 'Nilai JP Konversi berhasil diperbarui.');
    }

    public function verifikasiPembayaran(Request $request, $widyaiswaraId)
    {
        $user = auth()->user();
        if (!$user || (!$user->isKeuangan() && !$user->isAdministrator())) {
            abort(403, 'Hanya Keuangan atau Administrator yang dapat memverifikasi pembayaran JP.');
        }

        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'status_pembayaran' => ['required', 'in:Sudah Dibayarkan,Belum Terbayarkan'],
            'bukti_pembayaran' => ['required_if:status_pembayaran,Sudah Dibayarkan', 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'bukti_pembayaran.required_if' => 'Bukti pembayaran (PDF atau Foto) wajib diunggah jika memilih Iya.',
            'bukti_pembayaran.mimes' => 'Format bukti pembayaran harus PDF, JPG, JPEG, atau PNG.',
            'bukti_pembayaran.max' => 'Ukuran file bukti pembayaran maksimal 5 MB.',
        ]);

        $wi = Widyaiswara::findOrFail($widyaiswaraId);

        $verif = RekapVerifikasi::firstOrNew([
            'widyaiswara_id' => $wi->id,
            'bulan' => (int) $validated['bulan'],
            'tahun' => (int) $validated['tahun'],
        ]);

        $buktiPath = $verif->bukti_pembayaran;
        if ($validated['status_pembayaran'] === 'Sudah Dibayarkan' && $request->hasFile('bukti_pembayaran')) {
            $buktiPath = \App\Support\DbFileStorage::store($request->file('bukti_pembayaran'), 'bukti_pembayaran');
        }

        $verif->status_pembayaran = $validated['status_pembayaran'];
        $verif->bukti_pembayaran = $validated['status_pembayaran'] === 'Sudah Dibayarkan' ? $buktiPath : null;
        $verif->paid_by = $user->id;
        $verif->paid_at = now();
        $verif->save();

        LogAktivitas::catat('Keuangan JP', 'Verifikasi Pembayaran', "Status pembayaran {$wi->nama_gelar} ({$validated['bulan']}/{$validated['tahun']}): {$validated['status_pembayaran']}");

        return back()->with('success', "Status pembayaran {$wi->nama_gelar} berhasil diubah menjadi {$validated['status_pembayaran']}.");
    }
}
