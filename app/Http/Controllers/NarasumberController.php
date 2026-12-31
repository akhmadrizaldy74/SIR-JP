<?php

namespace App\Http\Controllers;

use App\Models\Narasumber;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NarasumberController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');

        $query = Narasumber::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('npwp', 'like', "%{$search}%")
                  ->orWhere('instansi', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $narasumbers = $query->orderBy('nama_lengkap', 'asc')->paginate(10)->withQueryString();

        return view('narasumber.index', compact('narasumbers', 'search'));
    }

    public function create()
    {
        $jabatanOptions = [
            'Widyaiswara Ahli Pertama',
            'Widyaiswara Ahli Muda',
            'Widyaiswara Ahli Madya',
            'Widyaiswara Ahli Utama',
            'Narasumber / Pakar',
        ];
        return view('narasumber.create', compact('jabatanOptions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:30', 'unique:narasumbers,nik'],
            'nip' => ['nullable', 'string', 'max:30'],
            'npwp' => ['required', 'string', 'max:50'],
            'ptkp' => ['required', 'string', 'max:30'],
            'nama_bank' => ['required', 'string', 'max:100'],
            'nomor_rekening' => ['required', 'string', 'max:60'],
            'pangkat_golongan' => ['required', 'string', 'max:100'],
            'jabatan' => ['required', 'string', 'max:255'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'gelar_depan' => ['nullable', 'string', 'max:50'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'instansi' => ['required', 'string', 'max:255'],
            'nomor_telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'keterangan' => ['nullable', 'string'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.unique' => 'NIK Narasumber sudah terdaftar.',
            'npwp.required' => 'NPWP wajib diisi.',
            'ptkp.required' => 'PTKP wajib diisi.',
            'nama_bank.required' => 'Nama/Nomor Bank wajib diisi.',
            'nomor_rekening.required' => 'Nomor Rekening wajib diisi.',
            'pangkat_golongan.required' => 'Pangkat/Golongan Ruang wajib diisi.',
            'jabatan.required' => 'Jabatan Fungsional wajib diisi.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'instansi.required' => 'Instansi narasumber wajib diisi.',
        ]);

        $validated['status'] = 'Aktif';
        $ns = Narasumber::create($validated);

        LogAktivitas::catat('Narasumber', 'Tambah Data', 'Menambahkan Narasumber: ' . $ns->nama_gelar);

        return redirect()->route('narasumber.index')->with('success', 'Data Narasumber berhasil ditambahkan.');
    }

    public function show(Narasumber $narasumber)
    {
        $narasumber->load(['penugasans.mataPelatihan.angkatan.pelatihan']);
        return view('narasumber.show', compact('narasumber'));
    }

    public function edit(Narasumber $narasumber)
    {
        $jabatanOptions = [
            'Widyaiswara Ahli Pertama',
            'Widyaiswara Ahli Muda',
            'Widyaiswara Ahli Madya',
            'Widyaiswara Ahli Utama',
            'Narasumber / Pakar',
        ];
        return view('narasumber.edit', compact('narasumber', 'jabatanOptions'));
    }

    public function update(Request $request, Narasumber $narasumber)
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:30', Rule::unique('narasumbers', 'nik')->ignore($narasumber->id)],
            'nip' => ['nullable', 'string', 'max:30'],
            'npwp' => ['required', 'string', 'max:50'],
            'ptkp' => ['required', 'string', 'max:30'],
            'nama_bank' => ['required', 'string', 'max:100'],
            'nomor_rekening' => ['required', 'string', 'max:60'],
            'pangkat_golongan' => ['required', 'string', 'max:100'],
            'jabatan' => ['required', 'string', 'max:255'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'gelar_depan' => ['nullable', 'string', 'max:50'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'instansi' => ['required', 'string', 'max:255'],
            'nomor_telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'keterangan' => ['nullable', 'string'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.unique' => 'NIK sudah digunakan.',
            'npwp.required' => 'NPWP wajib diisi.',
            'ptkp.required' => 'PTKP wajib diisi.',
            'nama_bank.required' => 'Nama/Nomor Bank wajib diisi.',
            'nomor_rekening.required' => 'Nomor Rekening wajib diisi.',
            'pangkat_golongan.required' => 'Pangkat/Golongan Ruang wajib diisi.',
            'jabatan.required' => 'Jabatan Fungsional wajib diisi.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'instansi.required' => 'Instansi wajib diisi.',
        ]);

        $narasumber->update($validated);

        LogAktivitas::catat('Narasumber', 'Ubah Data', 'Memperbarui data Narasumber: ' . $narasumber->nama_gelar);

        return redirect()->route('narasumber.index')->with('success', 'Data Narasumber berhasil diperbarui.');
    }

    public function destroy(Narasumber $narasumber)
    {
        $nama = $narasumber->nama_gelar;
        $narasumber->delete();

        LogAktivitas::catat('Narasumber', 'Hapus Data', 'Menghapus data Narasumber: ' . $nama);

        return redirect()->route('narasumber.index')->with('success', 'Data Narasumber berhasil dihapus.');
    }

    public function toggle(Narasumber $narasumber)
    {
        $newStatus = $narasumber->status === 'Aktif' ? 'Nonaktif' : 'Aktif';
        $narasumber->update(['status' => $newStatus]);

        LogAktivitas::catat('Narasumber', 'Ubah Status', "Mengubah status {$narasumber->nama_gelar} menjadi {$newStatus}");

        return response()->json([
            'success' => true,
            'is_active' => $newStatus === 'Aktif',
            'status' => $newStatus,
        ]);
    }
}
