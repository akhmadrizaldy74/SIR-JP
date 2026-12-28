<?php

namespace App\Http\Controllers;

use App\Models\Angkatan;
use App\Models\Pelatihan;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AngkatanController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');
        $pelatihanId = $request->get('pelatihan_id');
        $status = $request->get('status');
        $perPage = (int) $request->get('per_page', 10);

        $query = Angkatan::with(['pelatihan'])->withCount('mataPelatihans');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_angkatan', 'like', "%{$search}%")
                  ->orWhere('lokasi', 'like', "%{$search}%")
                  ->orWhereHas('pelatihan', function ($p) use ($search) {
                      $p->where('nama_pelatihan', 'like', "%{$search}%");
                  });
            });
        }

        if ($pelatihanId) {
            $query->where('pelatihan_id', $pelatihanId);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $angkatans = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();
        $pelatihans = Pelatihan::orderBy('nama_pelatihan', 'asc')->get();
        $statusOptions = ['Direncanakan', 'Berjalan', 'Selesai', 'Dibatalkan'];

        return view('angkatan.index', compact('angkatans', 'pelatihans', 'search', 'pelatihanId', 'status', 'statusOptions', 'perPage'));
    }

    public function create(Request $request)
    {
        $pelatihans = Pelatihan::orderBy('nama_pelatihan', 'asc')->get();
        $selectedPelatihanId = $request->get('pelatihan_id');
        return view('angkatan.create', compact('pelatihans', 'selectedPelatihanId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pelatihan_id' => ['required', 'exists:pelatihans,id'],
            'nomor_angkatan' => ['required', 'string', 'max:100'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'jumlah_peserta' => ['nullable', 'integer', 'min:1'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['Direncanakan', 'Berjalan', 'Selesai', 'Dibatalkan'])],
            'keterangan' => ['nullable', 'string'],
        ], [
            'pelatihan_id.required' => 'Program pelatihan wajib dipilih.',
            'nomor_angkatan.required' => 'Nama angkatan wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ]);

        $tglMulai = $validated['tanggal_mulai'] ?? now()->toDateString();
        $tglSelesai = $validated['tanggal_selesai'] ?? $tglMulai;

        $angkatan = Angkatan::create([
            'pelatihan_id' => $validated['pelatihan_id'],
            'nomor_angkatan' => $validated['nomor_angkatan'],
            'tanggal_mulai' => $tglMulai,
            'tanggal_selesai' => $tglSelesai,
            'jumlah_peserta' => $validated['jumlah_peserta'] ?? 30,
            'lokasi' => $validated['lokasi'] ?? null,
            'status' => $validated['status'] ?? 'Berjalan',
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        LogAktivitas::catat('Angkatan', 'Tambah Data', 'Menambahkan ' . $angkatan->nomor_angkatan . ' untuk ' . $angkatan->pelatihan->nama_pelatihan);

        return redirect()->route('angkatan.index')->with('success', 'Data Angkatan berhasil ditambahkan.');
    }

    public function show(Angkatan $angkatan)
    {
        $angkatan->load(['pelatihan', 'mataPelatihans.penugasans.widyaiswara', 'mataPelatihans.penugasans.narasumber']);
        return view('angkatan.show', compact('angkatan'));
    }

    public function edit(Angkatan $angkatan)
    {
        $pelatihans = Pelatihan::orderBy('nama_pelatihan', 'asc')->get();
        $statusOptions = ['Direncanakan', 'Berjalan', 'Selesai', 'Dibatalkan'];
        return view('angkatan.edit', compact('angkatan', 'pelatihans', 'statusOptions'));
    }

    public function update(Request $request, Angkatan $angkatan)
    {
        $validated = $request->validate([
            'pelatihan_id' => ['required', 'exists:pelatihans,id'],
            'nomor_angkatan' => ['required', 'string', 'max:100'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'jumlah_peserta' => ['nullable', 'integer', 'min:1'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['Direncanakan', 'Berjalan', 'Selesai', 'Dibatalkan'])],
            'keterangan' => ['nullable', 'string'],
        ], [
            'pelatihan_id.required' => 'Program pelatihan wajib dipilih.',
            'nomor_angkatan.required' => 'Nama angkatan wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ]);

        $angkatan->update([
            'pelatihan_id' => $validated['pelatihan_id'],
            'nomor_angkatan' => $validated['nomor_angkatan'],
            'tanggal_mulai' => $validated['tanggal_mulai'] ?? $angkatan->tanggal_mulai,
            'tanggal_selesai' => $validated['tanggal_selesai'] ?? $angkatan->tanggal_selesai,
            'jumlah_peserta' => $validated['jumlah_peserta'] ?? $angkatan->jumlah_peserta,
            'lokasi' => array_key_exists('lokasi', $validated) ? $validated['lokasi'] : $angkatan->lokasi,
            'status' => $validated['status'] ?? $angkatan->status,
            'keterangan' => array_key_exists('keterangan', $validated) ? $validated['keterangan'] : $angkatan->keterangan,
        ]);

        LogAktivitas::catat('Angkatan', 'Ubah Data', 'Memperbarui data Angkatan: ' . $angkatan->nomor_angkatan);

        return redirect()->route('angkatan.index')->with('success', 'Data Angkatan berhasil diperbarui.');
    }

    public function destroy(Angkatan $angkatan)
    {
        $nama = $angkatan->nomor_angkatan;
        $angkatan->delete();

        LogAktivitas::catat('Angkatan', 'Hapus Data', 'Menghapus Angkatan: ' . $nama);

        return redirect()->route('angkatan.index')->with('success', 'Data Angkatan berhasil dihapus.');
    }
}
