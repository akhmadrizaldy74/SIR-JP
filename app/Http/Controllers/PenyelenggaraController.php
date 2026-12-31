<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\Penyelenggara;
use Illuminate\Http\Request;

class PenyelenggaraController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->get('search', ''));

        $query = Penyelenggara::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('pangkat_golongan', 'like', "%{$search}%")
                    ->orWhere('jabatan', 'like', "%{$search}%")
                    ->orWhere('instansi', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $penyelenggaras = $query->orderBy('nama', 'asc')->paginate(15)->withQueryString();

        return view('penyelenggara.index', compact('penyelenggaras', 'search'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:50'],
            'pangkat_golongan' => ['nullable', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'instansi' => ['nullable', 'string', 'max:255'],
            'nomor_telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $validated['status'] = 'Aktif';
        $penyelenggara = Penyelenggara::create($validated);

        LogAktivitas::catat('Penyelenggara', 'Tambah Data', 'Menambahkan Data Penyelenggara: ' . $penyelenggara->nama);

        return redirect()->route('penyelenggara.index')->with('success', 'Data Penyelenggara berhasil ditambahkan.');
    }

    public function update(Request $request, Penyelenggara $penyelenggara)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:50'],
            'pangkat_golongan' => ['nullable', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'instansi' => ['nullable', 'string', 'max:255'],
            'nomor_telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $penyelenggara->update($validated);

        LogAktivitas::catat('Penyelenggara', 'Ubah Data', 'Memperbarui Data Penyelenggara: ' . $penyelenggara->nama);

        return redirect()->route('penyelenggara.index')->with('success', 'Data Penyelenggara berhasil diperbarui.');
    }

    public function destroy(Penyelenggara $penyelenggara)
    {
        $nama = $penyelenggara->nama;
        $penyelenggara->delete();

        LogAktivitas::catat('Penyelenggara', 'Hapus Data', 'Menghapus Data Penyelenggara: ' . $nama);

        return redirect()->route('penyelenggara.index')->with('success', 'Data Penyelenggara berhasil dihapus.');
    }

    public function toggle(Penyelenggara $penyelenggara)
    {
        $newStatus = $penyelenggara->status === 'Aktif' ? 'Nonaktif' : 'Aktif';
        $penyelenggara->update(['status' => $newStatus]);

        LogAktivitas::catat('Penyelenggara', 'Ubah Status', "Mengubah status {$penyelenggara->nama} menjadi {$newStatus}");

        return response()->json([
            'success' => true,
            'is_active' => $newStatus === 'Aktif',
            'status' => $newStatus,
        ]);
    }
}
