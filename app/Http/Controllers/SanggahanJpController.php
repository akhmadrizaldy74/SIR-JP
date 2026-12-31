<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\SanggahanJp;
use App\Models\Widyaiswara;
use App\Services\JPRecapitulationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SanggahanJpController extends Controller
{
    protected function resolveOwnWidyaiswara(): ?Widyaiswara
    {
        $user = auth()->user();
        if (!$user) {
            return null;
        }
        return Widyaiswara::where(function ($q) use ($user) {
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
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $statusFilter = $request->get('status');

        $query = SanggahanJp::with(['widyaiswara', 'adminVerifier', 'kapusVerifier'])->latest();

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $isAdmin = $user && ($user->isAdministrator() || $user->isPenyelenggara());
        $isKapus = $user && $user->isKepalaPusat();
        $ownWi = $this->resolveOwnWidyaiswara();

        // Kepala Pusat fokus melihat sanggahan yang diteruskan & yang sudah diputus Kapus
        if ($isKapus && !$isAdmin && !$statusFilter) {
            $query->whereIn('status', ['Diteruskan ke Kapus', 'Disetujui Kapus', 'Ditolak Kapus', 'Selesai Diberitahukan']);
        } elseif (!$isAdmin && !$isKapus && $ownWi) {
            // WI hanya melihat sanggahan miliknya sendiri
            $query->where('widyaiswara_id', $ownWi->id);
        }

        $sanggahans = $query->paginate(15)->withQueryString();
        $widyaiswaras = $isAdmin ? Widyaiswara::orderBy('nama_lengkap', 'asc')->get() : ($ownWi ? collect([$ownWi]) : collect());

        return view('sanggahan.index', compact('sanggahans', 'widyaiswaras', 'statusFilter', 'ownWi'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'widyaiswara_id' => ['required', 'exists:widyaiswaras,id'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'jp_usulan' => ['required', 'numeric', 'min:0.5'],
            'alasan' => ['required', 'string', 'max:1500'],
            'file_bukti' => ['required', 'file', 'mimes:jpeg,jpg,png,pdf', 'max:5120'],
        ], [
            'alasan.required' => 'Alasan sanggahan wajib diisi.',
            'file_bukti.required' => 'Bukti pendukung (JPEG, PNG, atau PDF) wajib diunggah.',
            'file_bukti.mimes' => 'Format file bukti harus JPEG, JPG, PNG, atau PDF.',
        ]);

        $user = auth()->user();
        $isAdmin = $user && ($user->isAdministrator() || $user->isPenyelenggara());
        $wi = Widyaiswara::findOrFail($validated['widyaiswara_id']);

        if (!$isAdmin) {
            $ownWi = $this->resolveOwnWidyaiswara();
            if (!$ownWi || $ownWi->id !== $wi->id) {
                abort(403, 'Anda hanya dapat mengajukan sanggahan untuk akun Widyaiswara Anda sendiri.');
            }
        }
        $rekap = app(JPRecapitulationService::class)->hitungWidyaiswara($wi->id, (int) $validated['bulan'], (int) $validated['tahun']);
        $jpTercatat = (float) ($rekap['total_ab'] ?? 0);

        $filePath = \App\Support\DbFileStorage::store($request->file('file_bukti'), 'sanggahan_jp');

        SanggahanJp::create([
            'widyaiswara_id' => $wi->id,
            'user_id' => auth()->id(),
            'bulan' => (int) $validated['bulan'],
            'tahun' => (int) $validated['tahun'],
            'jp_tercatat' => $jpTercatat,
            'jp_usulan' => $validated['jp_usulan'],
            'alasan' => $validated['alasan'],
            'file_bukti' => $filePath,
            'status' => 'Menunggu Admin',
        ]);

        LogAktivitas::catat('Sanggahan JP', 'Ajukan Sanggahan', "{$wi->nama_gelar} mengajukan sanggahan JP bulan {$validated['bulan']}/{$validated['tahun']} (Usulan: {$validated['jp_usulan']} JP).");

        return back()->with('success', 'Sanggahan JP berhasil diajukan dan diteruskan ke Admin untuk verifikasi awal.');
    }

    /**
     * Tahap 2: Admin melihat & memverifikasi sanggahan lalu meneruskan ke Bu Kapus (atau menolak).
     */
    public function adminVerify(Request $request, SanggahanJp $sanggahan)
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdministrator() && !$user->isPenyelenggara())) {
            abort(403, 'Hanya Admin yang dapat memverifikasi tahap awal sanggahan.');
        }

        $validated = $request->validate([
            'aksi' => ['required', 'in:teruskan,tolak'],
            'catatan_admin' => ['nullable', 'string', 'max:1000'],
        ]);

        $newStatus = $validated['aksi'] === 'teruskan' ? 'Diteruskan ke Kapus' : 'Ditolak Admin';

        $sanggahan->update([
            'status' => $newStatus,
            'catatan_admin' => $validated['catatan_admin'] ?? null,
            'verified_admin_by' => $user->id,
            'verified_admin_at' => now(),
        ]);

        LogAktivitas::catat('Sanggahan JP', 'Verifikasi Admin', "Sanggahan #{$sanggahan->id} ({$sanggahan->widyaiswara?->nama_gelar}): {$newStatus}");

        return back()->with('success', "Sanggahan berhasil diproses Admin ({$newStatus}).");
    }

    /**
     * Tahap 3: Bu Kapus melihat, memberikan komentar, dan menyetujui/menolak sanggahan.
     */
    public function kapusVerify(Request $request, SanggahanJp $sanggahan)
    {
        $user = auth()->user();
        if (!$user || (!$user->isKepalaPusat() && !$user->isAdministrator())) {
            abort(403, 'Hanya Kepala Pusat yang dapat memutuskan sanggahan.');
        }

        $validated = $request->validate([
            'aksi' => ['required', 'in:setujui,tolak'],
            'komentar_kapus' => ['required', 'string', 'max:1000'],
        ], [
            'komentar_kapus.required' => 'Komentar Kepala Pusat wajib diisi.',
        ]);

        $newStatus = $validated['aksi'] === 'setujui' ? 'Disetujui Kapus' : 'Ditolak Kapus';

        $sanggahan->update([
            'status' => $newStatus,
            'komentar_kapus' => $validated['komentar_kapus'],
            'verified_kapus_by' => $user->id,
            'verified_kapus_at' => now(),
        ]);

        LogAktivitas::catat('Sanggahan JP', 'Keputusan Bu Kapus', "Sanggahan #{$sanggahan->id} ({$sanggahan->widyaiswara?->nama_gelar}): {$newStatus}");

        return back()->with('success', "Keputusan Kepala Pusat ({$newStatus}) dan komentar berhasil disimpan.");
    }

    /**
     * Tahap 4: Admin meneruskan hasil keputusan Kapus ke Widyaiswara (Selesai).
     */
    public function notifyWi(SanggahanJp $sanggahan)
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdministrator() && !$user->isPenyelenggara())) {
            abort(403, 'Hanya Admin yang dapat mengirimkan pemberitahuan hasil sanggahan ke Widyaiswara.');
        }

        $sanggahan->update([
            'status' => 'Selesai Diberitahukan',
            'notified_wi_at' => now(),
        ]);

        LogAktivitas::catat('Sanggahan JP', 'Pemberitahuan ke WI', "Hasil sanggahan #{$sanggahan->id} telah diberitahukan ke {$sanggahan->widyaiswara?->nama_gelar}.");

        return back()->with('success', 'Hasil keputusan sanggahan telah diberitahukan kepada Widyaiswara!');
    }
}
