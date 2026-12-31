<?php

namespace App\Http\Controllers;

use App\Models\Angkatan;
use App\Models\Jadwal;
use App\Models\LogAktivitas;
use App\Models\Pelatihan;
use Illuminate\Http\Request;

class LearningJourneyController extends Controller
{
    public const ARSIP_ITEMS = [
        'jadwal' => 'Jadwal Pelatihan',
        'daftar_hadir' => 'Daftar Hadir Peserta & Pengajar',
        'bahan_ajar' => 'Bahan Ajar / Modul',
        'dokumentasi' => 'Dokumentasi Kegiatan',
        'evaluasi' => 'Rekap Evaluasi',
        'laporan' => 'Laporan Pelaksanaan',
    ];

    protected function enrichAngkatanArsip(Angkatan $ang): Angkatan
    {
        $hasLink = !empty(trim((string) $ang->gdrive_link));
        $ang->missing_items = $hasLink ? [] : ['Link Google Drive belum diisi'];
        $ang->is_lengkap = $hasLink;
        return $ang;
    }

    public function index(Request $request)
    {
        $pelatihans = Pelatihan::orderBy('nama_pelatihan', 'asc')->get();
        $selectedPelatihanId = $request->get('pelatihan_id');
        $selectedAngkatanId = $request->get('angkatan_id');

        if (!$selectedPelatihanId && $pelatihans->isNotEmpty()) {
            $instruktur = $pelatihans->first(fn ($p) => stripos($p->nama_pelatihan, 'instruktur') !== false);
            $selectedPelatihanId = ($instruktur ?? $pelatihans->first())->id;
        }

        $angkatansQuery = Angkatan::with('pelatihan')->orderBy('nomor_angkatan', 'asc');
        if ($selectedPelatihanId) {
            $angkatansQuery->where('pelatihan_id', $selectedPelatihanId);
        }
        $angkatans = $angkatansQuery->get()->map(fn ($ang) => $this->enrichAngkatanArsip($ang));

        if (!$selectedAngkatanId && $angkatans->isNotEmpty()) {
            $selectedAngkatanId = $angkatans->first()->id;
        }

        $activePelatihan = $selectedPelatihanId ? Pelatihan::find($selectedPelatihanId) : null;
        $activeAngkatan = null;
        if ($selectedAngkatanId) {
            $activeAngkatan = $angkatans->firstWhere('id', (int) $selectedAngkatanId);
            if (!$activeAngkatan) {
                $tmpAng = Angkatan::with('pelatihan')->find($selectedAngkatanId);
                if ($tmpAng) {
                    $activeAngkatan = $this->enrichAngkatanArsip($tmpAng);
                }
            }
        }

        // Ambil jadwal dari mataPelatihan MAUPUN kelasMapel agar semua jadwal pelatihan/angkatan muncul
        $jadwals = collect();
        if ($selectedPelatihanId || $selectedAngkatanId) {
            $jadwals = Jadwal::with([
                'mataPelatihan.angkatan.pelatihan',
                'kelasMapel.angkatan.pelatihan',
                'penugasanPengajar.widyaiswara',
                'penugasanPengajar.narasumber',
            ])
            ->where(function ($outer) use ($selectedPelatihanId, $selectedAngkatanId) {
                if ($selectedAngkatanId) {
                    $outer->whereHas('kelasMapel', fn ($q) => $q->where('angkatan_id', $selectedAngkatanId))
                          ->orWhereHas('mataPelatihan', fn ($q) => $q->where('angkatan_id', $selectedAngkatanId));
                } elseif ($selectedPelatihanId) {
                    $outer->whereHas('kelasMapel', fn ($q) => $q->where('pelatihan_id', $selectedPelatihanId))
                          ->orWhereHas('mataPelatihan', fn ($q) => $q->where('pelatihan_id', $selectedPelatihanId))
                          ->orWhereHas('mataPelatihan.angkatan', fn ($q) => $q->where('pelatihan_id', $selectedPelatihanId));
                }
            })
            ->orderBy('tanggal', 'asc')
            ->orderBy('jam_mulai', 'asc')
            ->get()
            ->map(function ($jd) {
                $ang = $jd->kelasMapel?->angkatan ?? $jd->mataPelatihan?->angkatan;
                if ($ang) {
                    $this->enrichAngkatanArsip($ang);
                }
                $jd->resolved_angkatan = $ang;
                return $jd;
            });
        }

        $arsipItems = self::ARSIP_ITEMS;

        return view('learning_journey.index', compact(
            'pelatihans',
            'angkatans',
            'selectedPelatihanId',
            'selectedAngkatanId',
            'activePelatihan',
            'activeAngkatan',
            'jadwals',
            'arsipItems'
        ));
    }

    public function updateArsip(Request $request, Angkatan $angkatan)
    {
        $validated = $request->validate([
            'gdrive_link' => ['required', 'url', 'max:500'],
        ], [
            'gdrive_link.required' => 'Link Google Drive wajib diisi.',
            'gdrive_link.url' => 'Format link Google Drive harus berupa URL yang valid (contoh: https://drive.google.com/...).',
        ]);

        $angkatan->update([
            'gdrive_link' => $validated['gdrive_link'],
        ]);

        LogAktivitas::catat('Learning Journey', 'Update Lemari Arsip', "Memperbarui Link GDrive Journey untuk {$angkatan->pelatihan?->nama_pelatihan} - {$angkatan->nomor_angkatan}");

        return back()->with('success', "Link Google Drive untuk {$angkatan->nomor_angkatan} berhasil disimpan untuk semua jadwal!");
    }
}
