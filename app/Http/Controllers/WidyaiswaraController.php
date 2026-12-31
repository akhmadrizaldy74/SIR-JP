<?php

namespace App\Http\Controllers;

use App\Models\Widyaiswara;
use App\Models\User;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class WidyaiswaraController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');
        $jabatan = $request->get('jabatan');

        $query = Widyaiswara::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('npwp', 'like', "%{$search}%")
                  ->orWhere('instansi', 'like', "%{$search}%");
            });
        }

        if ($jabatan) {
            $query->where('jabatan', $jabatan);
        }

        $widyaiswaras = $query->orderBy('nama_lengkap', 'asc')->paginate(10)->withQueryString();

        $jabatanOptions = [
            'Widyaiswara Ahli Pertama',
            'Widyaiswara Ahli Muda',
            'Widyaiswara Ahli Madya',
            'Widyaiswara Ahli Utama',
        ];

        return view('widyaiswara.index', compact('widyaiswaras', 'jabatanOptions', 'search', 'jabatan'));
    }

    public function create()
    {
        $jabatanOptions = [
            'Widyaiswara Ahli Pertama',
            'Widyaiswara Ahli Muda',
            'Widyaiswara Ahli Madya',
            'Widyaiswara Ahli Utama',
        ];
        return view('widyaiswara.create', compact('jabatanOptions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:30', 'unique:widyaiswaras,nik'],
            'nip' => ['nullable', 'string', 'max:30', 'unique:widyaiswaras,nip'],
            'npwp' => ['required', 'string', 'max:50'],
            'ptkp' => ['required', 'string', 'max:30'],
            'nama_bank' => ['required', 'string', 'max:100'],
            'nomor_rekening' => ['required', 'string', 'max:60'],
            'pangkat_golongan' => ['required', 'string', 'max:100'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'gelar_depan' => ['nullable', 'string', 'max:50'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'jabatan' => ['required', 'string', 'max:255'],
            'instansi' => ['required', 'string', 'max:255'],
            'nomor_telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'keterangan' => ['nullable', 'string'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.unique' => 'NIK sudah terdaftar dalam sistem.',
            'nip.unique' => 'NIP sudah terdaftar dalam sistem.',
            'npwp.required' => 'NPWP wajib diisi.',
            'ptkp.required' => 'PTKP wajib diisi.',
            'nama_bank.required' => 'Nama/Nomor Bank wajib diisi.',
            'nomor_rekening.required' => 'Nomor Rekening wajib diisi.',
            'pangkat_golongan.required' => 'Pangkat/Golongan Ruang wajib diisi.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'jabatan.required' => 'Jabatan Fungsional wajib diisi.',
            'instansi.required' => 'Instansi wajib diisi.',
        ]);

        $validated['status'] = 'Aktif';
        $wi = Widyaiswara::create($validated);

        // Otomatis buatkan / sinkronkan akun login khusus untuk WI bersangkutan
        if (!empty($wi->email)) {
            User::updateOrCreate(
                ['email' => $wi->email],
                [
                    'nik' => $wi->nik,
                    'name' => $wi->nama_lengkap,
                    'username' => strtolower(preg_replace('/[^a-zA-Z0-9]/', '.', explode('@', $wi->email)[0])),
                    'phone' => $wi->nomor_telepon,
                    'role' => 'widyaiswara',
                    'roles' => ['Pengajar'],
                    'status' => 'Aktif',
                    'password' => Hash::make('password123'),
                ]
            );
        }

        LogAktivitas::catat('Widyaiswara', 'Tambah Data', 'Menambahkan Widyaiswara: ' . $wi->nama_gelar);

        return redirect()->route('widyaiswara.index')->with('success', 'Data Widyaiswara berhasil ditambahkan.');
    }

    public function show(Widyaiswara $widyaiswara)
    {
        $widyaiswara->load(['penugasans.mataPelatihan.angkatan.pelatihan', 'konversiJps']);
        return view('widyaiswara.show', compact('widyaiswara'));
    }

    public function edit(Widyaiswara $widyaiswara)
    {
        $jabatanOptions = [
            'Widyaiswara Ahli Pertama',
            'Widyaiswara Ahli Muda',
            'Widyaiswara Ahli Madya',
            'Widyaiswara Ahli Utama',
        ];
        return view('widyaiswara.edit', compact('widyaiswara', 'jabatanOptions'));
    }

    public function update(Request $request, Widyaiswara $widyaiswara)
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:30', Rule::unique('widyaiswaras', 'nik')->ignore($widyaiswara->id)],
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('widyaiswaras', 'nip')->ignore($widyaiswara->id)],
            'npwp' => ['required', 'string', 'max:50'],
            'ptkp' => ['required', 'string', 'max:30'],
            'nama_bank' => ['required', 'string', 'max:100'],
            'nomor_rekening' => ['required', 'string', 'max:60'],
            'pangkat_golongan' => ['required', 'string', 'max:100'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'gelar_depan' => ['nullable', 'string', 'max:50'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'jabatan' => ['required', 'string', 'max:255'],
            'instansi' => ['required', 'string', 'max:255'],
            'nomor_telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'keterangan' => ['nullable', 'string'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.unique' => 'NIK sudah digunakan.',
            'nip.unique' => 'NIP sudah digunakan.',
            'npwp.required' => 'NPWP wajib diisi.',
            'ptkp.required' => 'PTKP wajib diisi.',
            'nama_bank.required' => 'Nama/Nomor Bank wajib diisi.',
            'nomor_rekening.required' => 'Nomor Rekening wajib diisi.',
            'pangkat_golongan.required' => 'Pangkat/Golongan Ruang wajib diisi.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'jabatan.required' => 'Jabatan Fungsional wajib diisi.',
            'instansi.required' => 'Instansi wajib diisi.',
        ]);

        $oldEmail = $widyaiswara->email;
        $widyaiswara->update($validated);

        $linkedUser = \App\Models\User::where(function ($q) use ($oldEmail, $validated) {
            if (!empty($oldEmail)) {
                $q->orWhere('email', $oldEmail);
            }
            if (!empty($validated['email'])) {
                $q->orWhere('email', $validated['email']);
            }
        })->first();
        if ($linkedUser) {
            $linkedUser->update([
                'name' => $validated['nama_lengkap'],
                'email' => $validated['email'] ?: $linkedUser->email,
                'phone' => $validated['nomor_telepon'] ?? $linkedUser->phone,
            ]);
        }

        LogAktivitas::catat('Widyaiswara', 'Ubah Data', 'Memperbarui data Widyaiswara: ' . $widyaiswara->nama_gelar);

        return redirect()->route('widyaiswara.index')->with('success', 'Data Widyaiswara berhasil diperbarui.');
    }

    public function destroy(Widyaiswara $widyaiswara)
    {
        $nama = $widyaiswara->nama_gelar;
        $widyaiswara->delete();

        LogAktivitas::catat('Widyaiswara', 'Hapus Data', 'Menghapus data Widyaiswara: ' . $nama);

        return redirect()->route('widyaiswara.index')->with('success', 'Data Widyaiswara berhasil dihapus.');
    }

    public function toggle(Widyaiswara $widyaiswara)
    {
        $newStatus = $widyaiswara->status === 'Aktif' ? 'Nonaktif' : 'Aktif';
        $widyaiswara->update(['status' => $newStatus]);

        LogAktivitas::catat('Widyaiswara', 'Ubah Status', "Mengubah status {$widyaiswara->nama_gelar} menjadi {$newStatus}");

        return response()->json([
            'success' => true,
            'is_active' => $newStatus === 'Aktif',
            'status' => $newStatus,
        ]);
    }

    /**
     * API Admin: Tambah Data Widyaiswara sekaligus buat/hubungkan ke Akun & Role Widyaiswara.
     * Setelah dibuat, WI dapat login & melengkapi/mengubah datanya sendiri.
     */
    public function storeWithAccountApi(Request $request)
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:30'],
            'nip' => ['nullable', 'string', 'max:30'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:6'],
            'gelar_depan' => ['nullable', 'string', 'max:50'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'instansi' => ['nullable', 'string', 'max:255'],
            'npwp' => ['nullable', 'string', 'max:50'],
            'ptkp' => ['nullable', 'string', 'max:30'],
            'nama_bank' => ['nullable', 'string', 'max:100'],
            'nomor_rekening' => ['nullable', 'string', 'max:60'],
            'pangkat_golongan' => ['nullable', 'string', 'max:100'],
            'nomor_telepon' => ['nullable', 'string', 'max:30'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $result = DB::transaction(function () use ($validated) {
            $wi = Widyaiswara::updateOrCreate(
                ['nik' => $validated['nik']],
                [
                    'nip' => $validated['nip'] ?? null,
                    'nama_lengkap' => $validated['nama_lengkap'],
                    'email' => $validated['email'],
                    'gelar_depan' => $validated['gelar_depan'] ?? null,
                    'gelar_belakang' => $validated['gelar_belakang'] ?? null,
                    'jabatan' => $validated['jabatan'] ?? 'Widyaiswara Ahli Pertama',
                    'instansi' => $validated['instansi'] ?? 'PPSDM Kemnaker',
                    'npwp' => $validated['npwp'] ?? null,
                    'ptkp' => $validated['ptkp'] ?? null,
                    'nama_bank' => $validated['nama_bank'] ?? null,
                    'nomor_rekening' => $validated['nomor_rekening'] ?? null,
                    'pangkat_golongan' => $validated['pangkat_golongan'] ?? null,
                    'nomor_telepon' => $validated['nomor_telepon'] ?? null,
                    'keterangan' => $validated['keterangan'] ?? null,
                    'status' => 'Aktif',
                ]
            );

            $baseUsername = strtolower(preg_replace('/[^a-zA-Z0-9]/', '.', explode('@', $validated['email'])[0]));
            $user = User::where('email', $validated['email'])->orWhere('nik', $validated['nik'])->first();

            $userData = [
                'nik' => $wi->nik,
                'name' => $wi->nama_lengkap,
                'email' => $wi->email,
                'phone' => $wi->nomor_telepon,
                'role' => 'widyaiswara',
                'roles' => ['Widyaiswara'],
                'status' => 'Aktif',
            ];

            if (!$user) {
                $username = $baseUsername;
                $c = 1;
                while (User::where('username', $username)->exists()) {
                    $username = $baseUsername . $c++;
                }
                $userData['username'] = $username;
                $userData['password'] = Hash::make($validated['password'] ?? 'password123');
                $user = User::create($userData);
            } else {
                if (!empty($validated['password'])) {
                    $userData['password'] = Hash::make($validated['password']);
                }
                $user->update($userData);
            }

            return ['widyaiswara' => $wi, 'user' => $user];
        });

        LogAktivitas::catat('API Widyaiswara', 'Tambah/Hubungkan Akun WI', "Admin membuat/menghubungkan data & akun WI: {$result['widyaiswara']->nama_gelar} ({$result['user']->email})");

        return response()->json([
            'success' => true,
            'message' => 'Data Widyaiswara dan akun login role Widyaiswara berhasil dibuat/dihubungkan.',
            'widyaiswara' => $result['widyaiswara'],
            'user' => [
                'id' => $result['user']->id,
                'name' => $result['user']->name,
                'email' => $result['user']->email,
                'role' => $result['user']->role,
                'roles' => $result['user']->roles,
            ],
        ], 201);
    }
}
