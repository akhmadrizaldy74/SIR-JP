<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Peserta;
use App\Models\Widyaiswara;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public static array $availableRoles = [
        ['Administrator', 'Kepala Pusat', 'Keuangan', 'Widyaiswara'],
    ];

    public static array $availableBidang = [
        [
            'Pelatihan Kepemimpinan Struktural',
            'Pelatihan Bidang Penempatan Tenaga Kerja dan Perluasan Kesempatan Kerja',
            'Pelatihan Bidang Hubungan Industrial & Jamsos',
            'Testing Instruktur',
        ],
        [
            'Pelatihan Dasar CPNS/PPPK',
            'Pelatihan Pengawasan Ketenagakerjaan',
            'Pelatihan SDM Aparatur',
        ],
        [
            'Pelatihan Bidang Pelatihan Vokasi dan Produktivitas',
            'Pelatihan Pengujian Keselamatan dan Kesehatan Kerja',
            'Pelatihan Teknis',
        ],
    ];

    /**
     * Tampilkan daftar seluruh pengguna sistem & peran (Role).
     */
    public function index(Request $request)
    {
        $search = trim($request->get('search', ''));
        $role = $request->get('role', '');
        $status = $request->get('status', '');

        $query = User::query();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if (!empty($role)) {
            $query->where(function ($q) use ($role) {
                $q->where('role', $role)
                  ->orWhereJsonContains('roles', $role)
                  ->orWhereJsonContains('roles', ucfirst($role));
            });
        }

        if (!empty($status)) {
            $query->where('status', $status);
        }

        $users = $query->latest()->paginate(15)->withQueryString();

        $countAll = User::count();
        $countAdmin = User::where('role', 'admin')->orWhere('role', 'penyelenggara')->orWhereJsonContains('roles', 'Administrator')->count();
        $countWidyaiswara = User::where('role', 'widyaiswara')->orWhereJsonContains('roles', 'Widyaiswara')->orWhereJsonContains('roles', 'Pengajar')->count();
        $countKepalaPusat = User::where('role', 'kepala_pusat')->orWhereJsonContains('roles', 'Kepala Pusat')->count();
        $countKeuangan = User::where('role', 'keuangan')->orWhereJsonContains('roles', 'Keuangan')->count();

        return view('users.index', compact(
            'users',
            'search',
            'role',
            'status',
            'countAll',
            'countAdmin',
            'countWidyaiswara',
            'countKeuangan',
            'countKepalaPusat'
        ));
    }

    /**
     * Tampilkan form pembuatan pengguna baru.
     */
    public function create()
    {
        $user = new User();
        $availableRoles = self::$availableRoles;
        $availableBidang = self::$availableBidang;
        $widyaiswaras = Widyaiswara::orderBy('nama_lengkap', 'asc')->get();
        $isEdit = false;

        return view('users.edit', compact('user', 'availableRoles', 'availableBidang', 'widyaiswaras', 'isEdit'));
    }

    /**
     * Tampilkan form edit pengguna dan roles/bidang sesuai sketsa.
     */
    public function edit(User $user)
    {
        $availableRoles = self::$availableRoles;
        $availableBidang = self::$availableBidang;
        $widyaiswaras = Widyaiswara::orderBy('nama_lengkap', 'asc')->get();
        $isEdit = true;

        return view('users.edit', compact('user', 'availableRoles', 'availableBidang', 'widyaiswaras', 'isEdit'));
    }

    /**
     * Simpan pengguna baru dengan peran (Role) yang dipilih admin.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'nik'      => ['nullable', 'string', 'max:20', Rule::unique('users', 'nik')],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'username' => ['nullable', 'string', 'max:50', 'unique:users,username'],
            'role'     => ['nullable', 'string'],
            'roles'    => ['nullable', 'array'],
            'bidang'   => ['nullable', 'array'],
            'status'   => ['nullable', 'string', 'in:Aktif,Nonaktif'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $rolesInput = $request->input('roles', []);
        $primaryRole = $request->input('role');

        if (!empty($rolesInput)) {
            if (in_array('Administrator', $rolesInput) || in_array('Penyelenggara', $rolesInput)) {
                $primaryRole = 'penyelenggara';
            } elseif (in_array('Widyaiswara', $rolesInput) || in_array('Pengajar', $rolesInput)) {
                $primaryRole = 'widyaiswara';
            } elseif (in_array('Kepala Pusat', $rolesInput)) {
                $primaryRole = 'kepala_pusat';
            } elseif (in_array('Keuangan', $rolesInput)) {
                $primaryRole = 'keuangan';
            } elseif (in_array('Peserta', $rolesInput) || in_array('Peserta Diklat', $rolesInput)) {
                $primaryRole = 'peserta';
            } elseif (in_array('Guest', $rolesInput)) {
                $primaryRole = 'guest';
            }
        }
        if (!$primaryRole) {
            $primaryRole = 'penyelenggara';
        }

        $nik = $request->input('nik');
        if (empty($nik)) {
            $nik = '10' . substr(str_pad((string) preg_replace('/\D/', '', md5($validated['email'])), 14, '0'), 0, 14);
        }

        $username = $validated['username'] ?? explode('@', $validated['email'])[0];
        $baseUsername = $username;
        $counter = 1;
        while (User::where('username', $username)->exists()) {
            $username = $baseUsername . $counter;
            $counter++;
        }

        $user = User::create([
            'name'     => $validated['name'],
            'nik'      => $nik,
            'email'    => $validated['email'],
            'username' => $username,
            'role'     => $primaryRole,
            'roles'    => !empty($rolesInput) ? $rolesInput : [$primaryRole],
            'bidang'   => $request->input('bidang', []),
            'status'   => $validated['status'] ?? 'Aktif',
            'password' => Hash::make($validated['password']),
        ]);

        // Jika peran peserta, buatkan profil peserta otomatis jika belum ada
        if ($user->role === 'peserta' || $user->isPeserta()) {
            $user->getOrCreatePesertaProfile();
        }

        // Jika peran widyaiswara, pastikan data di tabel widyaiswaras juga otomatis dibuat/tersinkronisasi
        if ($user->role === 'widyaiswara' || in_array('Widyaiswara', $user->roles ?? [])) {
            Widyaiswara::firstOrCreate(
                ['email' => $user->email],
                [
                    'nik' => $user->nik,
                    'nama_lengkap' => $user->name,
                    'jabatan' => 'Widyaiswara Ahli Pertama',
                    'instansi' => 'PPSDM Kemnaker',
                    'nomor_telepon' => $user->phone,
                    'status' => 'Aktif',
                ]
            );
        }

        LogAktivitas::catat('Manajemen Pengguna', 'Tambah Pengguna Baru', "Menambahkan akun baru: {$user->name} ({$user->nik}) dengan Role: {$user->role}");

        return redirect()->route('users.index')->with('success', "Akun untuk {$user->name} berhasil dibuat!");
    }

    /**
     * Perbarui data atau ubah peran (Role) & bidang pengguna.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'nik'      => ['nullable', 'string', 'max:20', Rule::unique('users', 'nik')->ignore($user->id)],
            'email'    => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'username' => ['nullable', 'string', 'max:50', Rule::unique('users', 'username')->ignore($user->id)],
            'role'     => ['nullable', 'string'],
            'roles'    => ['nullable', 'array'],
            'bidang'   => ['nullable', 'array'],
            'status'   => ['nullable', 'string', 'in:Aktif,Nonaktif'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $user->name = $validated['name'];
        if (!empty($validated['nik'])) {
            $user->nik = $validated['nik'];
        }
        $user->email = $validated['email'];
        if (!empty($validated['username'])) {
            $user->username = $validated['username'];
        }

        if ($request->has('roles')) {
            $rolesInput = $request->input('roles', []);
            $user->roles = $rolesInput;
            if (in_array('Administrator', $rolesInput) || in_array('Penyelenggara', $rolesInput)) {
                $user->role = 'penyelenggara';
            } elseif (in_array('Widyaiswara', $rolesInput) || in_array('Pengajar', $rolesInput)) {
                $user->role = 'widyaiswara';
            } elseif (in_array('Kepala Pusat', $rolesInput)) {
                $user->role = 'kepala_pusat';
            } elseif (in_array('Keuangan', $rolesInput)) {
                $user->role = 'keuangan';
            } elseif (in_array('Peserta', $rolesInput) || in_array('Peserta Diklat', $rolesInput)) {
                $user->role = 'peserta';
            } elseif (in_array('Guest', $rolesInput)) {
                $user->role = 'guest';
            } else {
                $user->role = !empty($rolesInput) ? 'penyelenggara' : 'guest';
            }
        } elseif ($request->filled('role')) {
            $user->role = $validated['role'];
            $user->roles = [$validated['role']];
        }

        if ($request->has('bidang')) {
            $user->bidang = $request->input('bidang', []);
        }

        if ($request->filled('status')) {
            $user->status = $validated['status'];
        }

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        // Jika role diubah menjadi peserta, pastikan data Peserta terhubung
        if ($user->role === 'peserta' || $user->isPeserta()) {
            $user->getOrCreatePesertaProfile();
        }

        // Jika role diubah menjadi widyaiswara, pastikan data di tabel widyaiswaras terhubung
        if ($user->role === 'widyaiswara' || in_array('Widyaiswara', $user->roles ?? [])) {
            $wi = Widyaiswara::firstOrCreate(
                ['email' => $user->email],
                [
                    'nik' => $user->nik ?: ('WI-' . strtoupper(substr(md5($user->email), 0, 10))),
                    'nama_lengkap' => $user->name,
                    'jabatan' => 'Widyaiswara Ahli Pertama',
                    'instansi' => 'PPSDM Kemnaker',
                    'nomor_telepon' => $user->phone,
                    'status' => 'Aktif',
                ]
            );
            if (!$wi->wasRecentlyCreated && $wi->nama_lengkap !== $user->name) {
                $wi->update(['nama_lengkap' => $user->name]);
            }
        }

        LogAktivitas::catat('Manajemen Pengguna', 'Ubah Pengguna/Role', "Memperbarui akun {$user->name} (Role: {$user->role})");

        return redirect()->route('users.index')->with('success', "Data akun {$user->name} berhasil diperbarui!");
    }

    /**
     * Hapus pengguna sistem.
     */
    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $nama = $user->name;
        $user->delete();

        LogAktivitas::catat('Manajemen Pengguna', 'Hapus Pengguna', "Menghapus akun {$nama}");

        return back()->with('success', "Akun {$nama} berhasil dihapus dari sistem.");
    }

    /**
     * Toggle status aktif/nonaktif pengguna.
     */
    public function toggle(User $user)
    {
        if (auth()->id() === $user->id) {
            return response()->json(['success' => false, 'message' => 'Tidak dapat menonaktifkan akun sendiri.'], 422);
        }

        $newStatus = $user->status === 'Aktif' ? 'Nonaktif' : 'Aktif';
        $user->update(['status' => $newStatus]);

        LogAktivitas::catat('Manajemen Pengguna', 'Ubah Status', "Mengubah status akun {$user->name} menjadi {$newStatus}");

        return response()->json([
            'success' => true,
            'is_active' => $newStatus === 'Aktif',
            'status' => $newStatus,
        ]);
    }
}
