<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\MetodePembelajaran;
use Illuminate\Http\Request;

class MetodePembelajaranController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');
        $perPage = (int) $request->get('per_page', 10);

        $query = MetodePembelajaran::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_metode', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        $metodes = $query->orderBy('id', 'asc')->paginate($perPage)->withQueryString();

        return view('kurikulum.metode_pembelajaran.index', compact('metodes', 'search', 'perPage'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_metode' => ['required', 'string', 'max:100', 'unique:metode_pembelajarans,nama_metode'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'nama_metode.required' => 'Nama metode pembelajaran wajib diisi.',
            'nama_metode.unique' => 'Metode pembelajaran ini sudah terdaftar.',
        ]);

        $metode = MetodePembelajaran::create([
            'nama_metode' => $validated['nama_metode'],
            'keterangan' => $validated['keterangan'] ?? null,
            'status' => true,
        ]);

        LogAktivitas::catat('Master Data', 'Tambah Metode Pembelajaran', 'Menambahkan Metode Pembelajaran: ' . $metode->nama_metode);

        return redirect()->route('metode-pembelajaran.index')->with('success', 'Metode Pembelajaran berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $metode = MetodePembelajaran::findOrFail($id);

        $validated = $request->validate([
            'nama_metode' => ['required', 'string', 'max:100', 'unique:metode_pembelajarans,nama_metode,' . $id],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'nama_metode.required' => 'Nama metode pembelajaran wajib diisi.',
        ]);

        $metode->update([
            'nama_metode' => $validated['nama_metode'],
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        LogAktivitas::catat('Master Data', 'Ubah Metode Pembelajaran', 'Memperbarui Metode Pembelajaran: ' . $metode->nama_metode);

        return redirect()->route('metode-pembelajaran.index')->with('success', 'Metode Pembelajaran berhasil diperbarui.');
    }

    public function toggle(Request $request, $id)
    {
        $metode = MetodePembelajaran::findOrFail($id);
        $metode->update(['status' => !$metode->status]);

        $statusLabel = $metode->status ? 'Aktif' : 'Nonaktif';
        LogAktivitas::catat('Master Data', 'Toggle Metode Pembelajaran', "Mengubah status {$metode->nama_metode} menjadi {$statusLabel}");

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'is_active' => (bool) $metode->status,
                'message' => "Status Metode Pembelajaran {$metode->nama_metode} diubah menjadi {$statusLabel}.",
            ]);
        }

        return back()->with('success', "Status Metode Pembelajaran {$metode->nama_metode} diubah menjadi {$statusLabel}.");
    }

    public function destroy($id)
    {
        $metode = MetodePembelajaran::findOrFail($id);
        $nama = $metode->nama_metode;
        $metode->delete();

        LogAktivitas::catat('Master Data', 'Hapus Metode Pembelajaran', 'Menghapus Metode Pembelajaran: ' . $nama);

        return redirect()->route('metode-pembelajaran.index')->with('success', "Metode Pembelajaran {$nama} berhasil dihapus.");
    }
}
