<?php

namespace App\Http\Controllers;

use App\Models\Pelatihan;
use App\Models\JenisPelatihan;
use App\Models\LogAktivitas;
use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PelatihanController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');
        $kategori = $request->get('kategori') ?? $request->get('jenis');
        $status = $request->get('status');
        $perPage = (int) $request->get('per_page', 10);

        $query = Pelatihan::withCount('angkatans');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelatihan', 'like', "%{$search}%")
                  ->orWhere('kode_pelatihan', 'like', "%{$search}%")
                  ->orWhere('penyelenggara', 'like', "%{$search}%");
            });
        }

        if ($kategori) {
            $query->where('kategori', $kategori);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $pelatihans = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();

        $jenisPelatihans = JenisPelatihan::where('status', true)->orderBy('nama_jenis')->get();
        $kategoriOptions = $jenisPelatihans->pluck('nama_jenis')->toArray();
        $statusOptions = ['Direncanakan', 'Berjalan', 'Selesai', 'Dibatalkan'];

        return view('pelatihan.index', compact('pelatihans', 'search', 'kategori', 'status', 'kategoriOptions', 'statusOptions', 'perPage', 'jenisPelatihans'));
    }

    public function create()
    {
        $kategoriOptions = JenisPelatihan::where('status', true)->orderBy('nama_jenis')->pluck('nama_jenis')->toArray();
        return view('pelatihan.create', compact('kategoriOptions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_pelatihan' => ['nullable', 'string', 'max:50', 'unique:pelatihans,kode_pelatihan'],
            'nama_pelatihan' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:100'],
            'penyelenggara' => ['nullable', 'string', 'max:255'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['nullable', Rule::in(['Direncanakan', 'Berjalan', 'Selesai', 'Dibatalkan'])],
            'keterangan' => ['nullable', 'string'],
        ], [
            'kode_pelatihan.unique' => 'Kode pelatihan sudah digunakan.',
            'nama_pelatihan.required' => 'Nama pelatihan wajib diisi.',
            'kategori.required' => 'Jenis pelatihan wajib dipilih.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ]);

        $pelatihan = Pelatihan::create([
            'kode_pelatihan' => !empty($validated['kode_pelatihan']) ? $validated['kode_pelatihan'] : 'PEL-' . strtoupper(Str::random(6)),
            'nama_pelatihan' => $validated['nama_pelatihan'],
            'kategori' => $validated['kategori'],
            'penyelenggara' => !empty($validated['penyelenggara']) ? $validated['penyelenggara'] : Pengaturan::get('instansi_nama', 'PPSDM'),
            'tanggal_mulai' => $validated['tanggal_mulai'] ?? now()->toDateString(),
            'tanggal_selesai' => $validated['tanggal_selesai'] ?? now()->addDays(30)->toDateString(),
            'status' => $validated['status'] ?? 'Berjalan',
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        LogAktivitas::catat('Pelatihan', 'Tambah Data', 'Menambahkan Pelatihan: ' . $pelatihan->nama_pelatihan);

        return redirect()->route('pelatihan.index')->with('success', 'Data Pelatihan berhasil ditambahkan.');
    }

    public function show(Pelatihan $pelatihan)
    {
        $pelatihan->load(['angkatans.mataPelatihans']);
        return view('pelatihan.show', compact('pelatihan'));
    }

    public function edit(Pelatihan $pelatihan)
    {
        $kategoriOptions = JenisPelatihan::where('status', true)->orderBy('nama_jenis')->pluck('nama_jenis')->toArray();
        $statusOptions = ['Direncanakan', 'Berjalan', 'Selesai', 'Dibatalkan'];
        return view('pelatihan.edit', compact('pelatihan', 'kategoriOptions', 'statusOptions'));
    }

    public function update(Request $request, Pelatihan $pelatihan)
    {
        $validated = $request->validate([
            'kode_pelatihan' => ['nullable', 'string', 'max:50', Rule::unique('pelatihans', 'kode_pelatihan')->ignore($pelatihan->id)],
            'nama_pelatihan' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:100'],
            'penyelenggara' => ['nullable', 'string', 'max:255'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['nullable', Rule::in(['Direncanakan', 'Berjalan', 'Selesai', 'Dibatalkan'])],
            'keterangan' => ['nullable', 'string'],
        ], [
            'kode_pelatihan.unique' => 'Kode pelatihan sudah digunakan.',
            'nama_pelatihan.required' => 'Nama pelatihan wajib diisi.',
            'kategori.required' => 'Jenis pelatihan wajib dipilih.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ]);

        $pelatihan->update([
            'kode_pelatihan' => !empty($validated['kode_pelatihan']) ? $validated['kode_pelatihan'] : $pelatihan->kode_pelatihan,
            'nama_pelatihan' => $validated['nama_pelatihan'],
            'kategori' => $validated['kategori'],
            'penyelenggara' => !empty($validated['penyelenggara']) ? $validated['penyelenggara'] : $pelatihan->penyelenggara,
            'tanggal_mulai' => $validated['tanggal_mulai'] ?? $pelatihan->tanggal_mulai,
            'tanggal_selesai' => $validated['tanggal_selesai'] ?? $pelatihan->tanggal_selesai,
            'status' => $validated['status'] ?? $pelatihan->status,
            'keterangan' => array_key_exists('keterangan', $validated) ? $validated['keterangan'] : $pelatihan->keterangan,
        ]);

        LogAktivitas::catat('Pelatihan', 'Ubah Data', 'Memperbarui data Pelatihan: ' . $pelatihan->nama_pelatihan);

        if ($request->filled('redirect_to')) {
            return redirect($request->input('redirect_to'))->with('success', 'Data Pelatihan berhasil diperbarui.');
        }

        return redirect()->route('pelatihan.index')->with('success', 'Data Pelatihan berhasil diperbarui.');
    }

    public function destroy(Request $request, Pelatihan $pelatihan)
    {
        $nama = $pelatihan->nama_pelatihan;
        $pelatihan->delete();

        LogAktivitas::catat('Pelatihan', 'Hapus Data', 'Menghapus data Pelatihan: ' . $nama);

        if ($request->filled('redirect_to')) {
            return redirect($request->input('redirect_to'))->with('success', 'Data Pelatihan ' . $nama . ' berhasil dihapus.');
        }

        return redirect()->route('pelatihan.index')->with('success', 'Data Pelatihan ' . $nama . ' berhasil dihapus.');
    }

    public function toggle(Pelatihan $pelatihan)
    {
        $pelatihan->status = ($pelatihan->status === 'Berjalan' || $pelatihan->status === 'Direncanakan') ? 'Selesai' : 'Berjalan';
        $pelatihan->save();

        LogAktivitas::catat('Pelatihan', 'Toggle Status', 'Mengubah status pelatihan ' . $pelatihan->nama_pelatihan . ' menjadi ' . $pelatihan->status);

        return response()->json([
            'success' => true,
            'status' => $pelatihan->status,
            'is_active' => in_array($pelatihan->status, ['Berjalan', 'Direncanakan']),
        ]);
    }
}
