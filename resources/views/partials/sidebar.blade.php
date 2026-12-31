<aside class="app-sidebar">
    @php
        $isGuest = auth()->check() && auth()->user()->isGuest();
        $currentActiveRole = auth()->check() ? auth()->user()->getActiveRole() : (session()->has('participant_id') ? 'Peserta' : 'Administrator');
        $isAdministrator = !$isGuest && strcasecmp($currentActiveRole, 'Administrator') === 0;
        $isPeserta = !$isGuest && (strcasecmp($currentActiveRole, 'Peserta') === 0 || strcasecmp($currentActiveRole, 'Peserta Diklat') === 0 || (session()->has('participant_id') && !auth()->check()));
        $isPenyelenggara = !$isGuest && strcasecmp($currentActiveRole, 'Penyelenggara') === 0;
        $isPengajar = !$isGuest && (strcasecmp($currentActiveRole, 'Pengajar') === 0 || strcasecmp($currentActiveRole, 'Widyaiswara') === 0 || (auth()->check() && auth()->user()->role === 'widyaiswara'));
        $isKepalaPusat = !$isGuest && (strcasecmp($currentActiveRole, 'Kepala Pusat') === 0 || (auth()->check() && auth()->user()->role === 'kepala_pusat'));
        $isKeuangan = !$isGuest && (strcasecmp($currentActiveRole, 'Keuangan') === 0 || (auth()->check() && auth()->user()->role === 'keuangan'));
    @endphp
    <div class="sidebar-header">
        <a href="{{ $isGuest ? route('guest.dashboard') : ($isPeserta ? route('portal.dashboard') : route('dashboard')) }}" class="sidebar-brand">
            <img src="{{ asset('assets/images/logo-kclc.png') }}" alt="Logo Kemnaker Corpu" style="height: 38px; width: 38px; object-fit: contain;">
            <div class="d-flex flex-column text-start">
                <div class="sidebar-brand-title">KEMNAKER CORPU</div>
                <div class="sidebar-brand-subtitle">Lebih Cerdas Lebih Unggul</div>
            </div>
        </a>
    </div>

    <div class="sidebar-menu-wrapper">
        @if($isGuest)
            <!-- ============================================================== -->
            <!-- SIDEBAR KHUSUS GUEST (MENUNGGU PENUGASAN ROLE OLEH ADMIN)       -->
            <!-- ============================================================== -->
            <div class="sidebar-section-title">
                STATUS AKUN
            </div>
            <ul class="nav flex-column mb-3">
                <li class="nav-item">
                    <a class="nav-link-custom active" href="{{ route('guest.dashboard') }}">
                        <i class="bi bi-hourglass-split text-warning"></i>
                        <span class="nav-text">Status Guest</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.index') }}">
                        <i class="bi bi-person-circle"></i>
                        <span class="nav-text">Profil Saya</span>
                    </a>
                </li>
            </ul>

            <div class="sidebar-section-title">
                BANTUAN
            </div>
            <ul class="nav flex-column mb-3">
                <li class="nav-item">
                    <a class="nav-link-custom" href="mailto:admin.corpu@kemnaker.go.id">
                        <i class="bi bi-envelope-at-fill"></i>
                        <span class="nav-text">Hubungi Admin</span>
                    </a>
                </li>
            </ul>
        @elseif($isPeserta)
            <!-- ============================================================== -->
            <!-- SIDEBAR KHUSUS PESERTA (UNIFORM MODEL & CSS DENGAN ADMIN)      -->
            <!-- ============================================================== -->
            <div class="sidebar-section-title">
                MENU
            </div>
            @php
                $allowedModules = json_decode(\App\Models\Pengaturan::get('participant_modules', '["presensi","tugas","materi"]'), true) ?? ['presensi', 'tugas'];
            @endphp
            <ul class="nav flex-column mb-3">
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('portal.dashboard') && !request()->routeIs('portal.tugas.*') ? 'active' : '' }}" href="{{ route('portal.dashboard') }}">
                        <i class="bi bi-grid-fill"></i>
                        <span class="nav-text">Dashboard</span>
                    </a>
                </li>

                @if(in_array('presensi', $allowedModules))
                <li class="nav-item">
                    <a class="nav-link-custom" href="{{ route('portal.dashboard') }}#areaJadwalSesi">
                        <i class="bi bi-calendar-check-fill"></i>
                        <span class="nav-text">Presensi</span>
                    </a>
                </li>
                @endif

                @if(in_array('tugas', $allowedModules))
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('portal.tugas.*') ? 'active' : '' }}" href="{{ route('portal.tugas.index') }}">
                        <i class="bi bi-check-square-fill"></i>
                        <span class="nav-text">Tugas</span>
                    </a>
                </li>
                @endif

                @if(in_array('materi', $allowedModules))
                <li class="nav-item">
                    <a class="nav-link-custom" href="javascript:void(0)" onclick="Swal.fire('Materi Pembelajaran', 'Materi dan modul pembelajaran siap diakses pada menu aktifitas.', 'info');">
                        <i class="bi bi-journal-text"></i>
                        <span class="nav-text">Materi</span>
                    </a>
                </li>
                @endif

                @if(in_array('pretest', $allowedModules))
                <li class="nav-item">
                    <a class="nav-link-custom" href="javascript:void(0)" onclick="Swal.fire('Pre Test', 'Pre Test telah diaktifkan oleh panitia penyelenggara.', 'info');">
                        <i class="bi bi-question-circle-fill"></i>
                        <span class="nav-text">Pre Test</span>
                    </a>
                </li>
                @endif

                @if(in_array('kuis', $allowedModules))
                <li class="nav-item">
                    <a class="nav-link-custom" href="javascript:void(0)" onclick="Swal.fire('Kuis', 'Kuis dibuka sesuai jadwal mata pelatihan.', 'info');">
                        <i class="bi bi-chat-left-dots-fill"></i>
                        <span class="nav-text">Kuis</span>
                    </a>
                </li>
                @endif

                @if(in_array('postest', $allowedModules))
                <li class="nav-item">
                    <a class="nav-link-custom" href="javascript:void(0)" onclick="Swal.fire('Pos Test', 'Pos Test telah dibuka oleh panitia penyelenggara.', 'info');">
                        <i class="bi bi-file-earmark-check-fill"></i>
                        <span class="nav-text">Pos Test</span>
                    </a>
                </li>
                @endif

                @if(in_array('ujian', $allowedModules))
                <li class="nav-item">
                    <a class="nav-link-custom" href="javascript:void(0)" onclick="Swal.fire('Ujian', 'Ujian evaluasi diklat telah diaktifkan.', 'info');">
                        <i class="bi bi-pencil-square"></i>
                        <span class="nav-text">Ujian</span>
                    </a>
                </li>
                @endif

                @if(in_array('seminar', $allowedModules))
                <li class="nav-item">
                    <a class="nav-link-custom" href="javascript:void(0)" onclick="Swal.fire('Seminar', 'Jadwal seminar telah diaktifkan.', 'info');">
                        <i class="bi bi-easel-fill"></i>
                        <span class="nav-text">Seminar</span>
                    </a>
                </li>
                @endif
            </ul>

            <div class="sidebar-section-title" style="font-size: 0.7rem;">Sesi Pengguna</div>
            <ul class="nav flex-column mb-4">
                <li class="nav-item">
                    <form action="{{ route('portal.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="nav-link-custom w-100 text-start border-0 bg-transparent text-danger">
                            <i class="bi bi-power"></i>
                            <span class="nav-text">Logout</span>
                        </button>
                    </form>
                </li>
            </ul>

        @elseif($isPengajar)
            <!-- ============================================================== -->
            <!-- SIDEBAR KHUSUS ROLE WIDYAISWARA (4 MENU INTI SIR-JP)           -->
            <!-- ============================================================== -->
            <div class="sidebar-section-title text-uppercase text-white-50" style="font-size: 0.72rem; font-weight: 700;">
                MENU WIDYAISWARA
            </div>
            <ul class="nav flex-column mb-3">
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('portal-wi.index') ? 'active' : '' }}" href="{{ route('portal-wi.index') }}">
                        <i class="bi bi-person-check-fill"></i>
                        <span class="nav-text">Absen Mengajar</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('portal-wi.profil*') ? 'active' : '' }}" href="{{ route('portal-wi.profil') }}">
                        <i class="bi bi-person-vcard-fill"></i>
                        <span class="nav-text">Isi Data Diri</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('portal-wi.bahan_ajar*') ? 'active' : '' }}" href="{{ route('portal-wi.bahan_ajar') }}">
                        <i class="bi bi-journal-arrow-up"></i>
                        <span class="nav-text">Jadwal &amp; Bahan Ajar (Konversi)</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('sanggahan.*') ? 'active' : '' }}" href="{{ route('sanggahan.index') }}">
                        <i class="bi bi-chat-square-text-fill"></i>
                        <span class="nav-text">Sanggahan JP</span>
                    </a>
                </li>
            </ul>

            <div class="sidebar-section-title" style="font-size: 0.7rem;">Sesi Pengguna</div>
            <ul class="nav flex-column mb-4">
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.index') }}">
                        <i class="bi bi-person-badge"></i>
                        <span class="nav-text">Profil Akun</span>
                    </a>
                </li>
                <li class="nav-item">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="nav-link-custom w-100 text-start border-0 bg-transparent text-danger">
                            <i class="bi bi-power"></i>
                            <span class="nav-text">Logout</span>
                        </button>
                    </form>
                </li>
            </ul>

        @elseif($isKepalaPusat)
            <!-- ============================================================== -->
            <!-- SIDEBAR KEPALA PUSAT (1 FITUR: REKAPITULASI BULANAN)           -->
            <!-- ============================================================== -->
            <div class="sidebar-section-title text-uppercase text-white-50" style="font-size: 0.72rem; font-weight: 700;">
                KEPALA PUSAT
            </div>
            <ul class="nav flex-column mb-3">
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('rekapitulasi.index') || request()->routeIs('rekapitulasi.detail') ? 'active' : '' }}" href="{{ route('rekapitulasi.index') }}">
                        <i class="bi bi-patch-check-fill"></i>
                        <span class="nav-text">Rekapitulasi Bulanan</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('rekapitulasi.tahunan') ? 'active' : '' }}" href="{{ route('rekapitulasi.tahunan') }}">
                        <i class="bi bi-bar-chart-line-fill"></i>
                        <span class="nav-text">Grafik &amp; Rekap Tahunan</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('sanggahan.*') ? 'active' : '' }}" href="{{ route('sanggahan.index') }}">
                        <i class="bi bi-chat-square-text-fill"></i>
                        <span class="nav-text">Sanggahan JP</span>
                    </a>
                </li>
            </ul>

            <div class="sidebar-section-title" style="font-size: 0.7rem;">Sesi Pengguna</div>
            <ul class="nav flex-column mb-4">
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.index') }}">
                        <i class="bi bi-person-badge"></i>
                        <span class="nav-text">Profil Akun</span>
                    </a>
                </li>
                <li class="nav-item">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="nav-link-custom w-100 text-start border-0 bg-transparent text-danger">
                            <i class="bi bi-power"></i>
                            <span class="nav-text">Logout</span>
                        </button>
                    </form>
                </li>
            </ul>

        @elseif($isKeuangan)
            <!-- ============================================================== -->
            <!-- SIDEBAR KEUANGAN (1 FITUR: REKAPITULASI BULANAN)               -->
            <!-- ============================================================== -->
            <div class="sidebar-section-title text-uppercase text-white-50" style="font-size: 0.72rem; font-weight: 700;">
                KEUANGAN
            </div>
            <ul class="nav flex-column mb-3">
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('rekapitulasi.*') ? 'active' : '' }}" href="{{ route('rekapitulasi.index') }}">
                        <i class="bi bi-calculator-fill"></i>
                        <span class="nav-text">Rekapitulasi Bulanan</span>
                    </a>
                </li>
            </ul>

            <div class="sidebar-section-title" style="font-size: 0.7rem;">Sesi Pengguna</div>
            <ul class="nav flex-column mb-4">
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.index') }}">
                        <i class="bi bi-person-badge"></i>
                        <span class="nav-text">Profil Akun</span>
                    </a>
                </li>
                <li class="nav-item">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="nav-link-custom w-100 text-start border-0 bg-transparent text-danger">
                            <i class="bi bi-power"></i>
                            <span class="nav-text">Logout</span>
                        </button>
                    </form>
                </li>
            </ul>

        @else
            <!-- ============================================================== -->
            <!-- SIDEBAR ADMINISTRATOR & PENYELENGGARA                          -->
            <!-- ============================================================== -->
            <div class="sidebar-section-title">
                MENU
            </div>
            <ul class="nav flex-column mb-2">
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                        <i class="bi bi-grid-fill"></i>
                        <span class="nav-text">Dashboard</span>
                    </a>
                </li>
            </ul>

            <!-- TAHAP 1: MASTER DATA -->
            <div class="sidebar-section-title text-uppercase text-white-50" style="font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">
                TAHAP 1 &bull; MASTER DATA
            </div>
            <ul class="nav flex-column mb-3">
                @php
                    $isMasterDataActive = request()->routeIs('tahun-kurikulum.*') || request()->routeIs('jenis-pelatihan.*') || request()->routeIs('pelatihan.*') || request()->routeIs('ruangan.*') || request()->routeIs('metode-pembelajaran.*');
                @endphp
                <li class="nav-item">
                    <a class="nav-link-custom d-flex justify-content-between align-items-center {{ $isMasterDataActive ? 'active' : '' }}" 
                       data-bs-toggle="collapse" href="#menuMasterData" role="button" aria-expanded="{{ $isMasterDataActive ? 'true' : 'false' }}">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-grid-fill"></i>
                            <span class="nav-text">Master Kurikulum &amp; Pelatihan</span>
                        </div>
                        <i class="bi bi-chevron-down small transition-icon"></i>
                    </a>
                    <div class="collapse {{ $isMasterDataActive ? 'show' : '' }} ps-3" id="menuMasterData">
                        <ul class="nav flex-column py-1 border-start border-secondary ms-2 ps-2">
                            <li class="nav-item">
                                <a class="nav-link-custom py-1 small {{ request()->routeIs('tahun-kurikulum.*') ? 'active' : '' }}" href="{{ route('tahun-kurikulum.index') }}">
                                    <i class="bi bi-dash"></i> <span class="nav-text">Tahun Kurikulum</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link-custom py-1 small {{ request()->routeIs('jenis-pelatihan.*') ? 'active' : '' }}" href="{{ route('jenis-pelatihan.index') }}">
                                    <i class="bi bi-dash"></i> <span class="nav-text">Jenis Pelatihan</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link-custom py-1 small {{ request()->routeIs('pelatihan.*') ? 'active' : '' }}" href="{{ route('pelatihan.index') }}">
                                    <i class="bi bi-dash"></i> <span class="nav-text">Nama Pelatihan</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link-custom py-1 small {{ request()->routeIs('ruangan.*') ? 'active' : '' }}" href="{{ route('ruangan.index') }}">
                                    <i class="bi bi-dash"></i> <span class="nav-text">Ruangan</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link-custom py-1 small {{ request()->routeIs('metode-pembelajaran.*') ? 'active' : '' }}" href="{{ route('metode-pembelajaran.index') }}">
                                    <i class="bi bi-dash"></i> <span class="nav-text">Metode Pembelajaran</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
                @if($isAdministrator)
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('widyaiswara.*') ? 'active' : '' }}" href="{{ route('widyaiswara.index') }}">
                        <i class="bi bi-person-badge-fill"></i>
                        <span class="nav-text">Data Widyaiswara</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('narasumber.*') ? 'active' : '' }}" href="{{ route('narasumber.index') }}">
                        <i class="bi bi-person-lines-fill"></i>
                        <span class="nav-text">Data Narasumber</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('penyelenggara.*') ? 'active' : '' }}" href="{{ route('penyelenggara.index') }}">
                        <i class="bi bi-people-fill"></i>
                        <span class="nav-text">Data Penyelenggara</span>
                    </a>
                </li>
                @endif
            </ul>

            <!-- TAHAP 2: KELAS & LEARNING JOURNEY -->
            <div class="sidebar-section-title text-uppercase text-white-50" style="font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">
                TAHAP 2 &bull; KELAS &amp; ARSIP
            </div>
            <ul class="nav flex-column mb-3">
                @php
                    $isDataKelasActive = request()->routeIs('angkatan.*') || request()->routeIs('kelas-mapel.*');
                @endphp
                <li class="nav-item">
                    <a class="nav-link-custom d-flex justify-content-between align-items-center {{ $isDataKelasActive ? 'active' : '' }}" 
                       data-bs-toggle="collapse" href="#menuDataKelas" role="button" aria-expanded="{{ $isDataKelasActive ? 'true' : 'false' }}">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-grid-3x3-gap-fill"></i>
                            <span class="nav-text">Data Kelas (Manual/Excel)</span>
                        </div>
                        <i class="bi bi-chevron-down small transition-icon"></i>
                    </a>
                    <div class="collapse {{ $isDataKelasActive ? 'show' : '' }} ps-3" id="menuDataKelas">
                        <ul class="nav flex-column py-1 border-start border-secondary ms-2 ps-2">
                            <li class="nav-item">
                                <a class="nav-link-custom py-1 small {{ request()->routeIs('angkatan.*') ? 'active' : '' }}" href="{{ route('angkatan.index') }}">
                                    <i class="bi bi-dash"></i> <span class="nav-text">Angkatan</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link-custom py-1 small {{ request()->routeIs('kelas-mapel.*') ? 'active' : '' }}" href="{{ route('kelas-mapel.index') }}">
                                    <i class="bi bi-dash"></i> <span class="nav-text">Kelas &amp; Pengajar</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('mata-pelatihan.*') ? 'active' : '' }}" href="{{ route('mata-pelatihan.index') }}">
                        <i class="bi bi-journal-bookmark-fill"></i>
                        <span class="nav-text">Mata Pelatihan</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('learning-journey.*') ? 'active' : '' }}" href="{{ route('learning-journey.index') }}">
                        <i class="bi bi-diagram-3-fill"></i>
                        <span class="nav-text">Learning Journey &amp; Arsip</span>
                    </a>
                </li>
            </ul>

            @if($isAdministrator)
            <!-- TAHAP 3: JADWAL, ABSEN & SANGGAHAN -->
            <div class="sidebar-section-title text-uppercase text-white-50" style="font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">
                TAHAP 3 &bull; ABSEN &amp; VERIFIKASI
            </div>
            <ul class="nav flex-column mb-3">
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('jadwal.*') ? 'active' : '' }}" href="{{ route('jadwal.index') }}">
                        <i class="bi bi-calendar3"></i>
                        <span class="nav-text">Kalender Jadwal</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('realisasi.*') ? 'active' : '' }}" href="{{ route('realisasi.index') }}">
                        <i class="bi bi-person-check-fill"></i>
                        <span class="nav-text">Absen Masuk WI (Realisasi)</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('konversi.*') ? 'active' : '' }}" href="{{ route('konversi.index') }}">
                        <i class="bi bi-arrow-left-right"></i>
                        <span class="nav-text">Konversi JP</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('sanggahan.*') ? 'active' : '' }}" href="{{ route('sanggahan.index') }}">
                        <i class="bi bi-chat-square-text-fill"></i>
                        <span class="nav-text">Sanggahan JP</span>
                    </a>
                </li>
            </ul>

            <!-- TAHAP 4: REKAPITULASI & LAPORAN -->
            <div class="sidebar-section-title text-uppercase text-white-50" style="font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">
                TAHAP 4 &bull; REKAP &amp; LAPORAN
            </div>
            <ul class="nav flex-column mb-3">
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('rekapitulasi.index') || request()->routeIs('rekapitulasi.detail') ? 'active' : '' }}" href="{{ route('rekapitulasi.index') }}">
                        <i class="bi bi-calculator-fill"></i>
                        <span class="nav-text">Rekapitulasi Bulanan</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('rekapitulasi.tahunan') ? 'active' : '' }}" href="{{ route('rekapitulasi.tahunan') }}">
                        <i class="bi bi-bar-chart-line-fill"></i>
                        <span class="nav-text">Grafik &amp; Rekap Tahunan</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('laporan.*') ? 'active' : '' }}" href="{{ route('laporan.index') }}">
                        <i class="bi bi-file-earmark-bar-graph-fill"></i>
                        <span class="nav-text">Laporan (Excel & PDF)</span>
                    </a>
                </li>
            </ul>

            <!-- ============================================== -->
            <!-- MANAJEMEN SISTEM & PENGGUNA                    -->
            <!-- ============================================== -->
            <div class="sidebar-section-title text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.5px; color: #94A3B8;">
                Administrasi & Pengguna
            </div>
            <div class="sidebar-section-title pt-0 text-white-50" style="font-size: 0.75rem; font-weight: 700;">
                MANAJEMEN SISTEM
            </div>
            <ul class="nav flex-column mb-3">
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                        <i class="bi bi-people-fill"></i>
                        <span class="nav-text">Kelola Pengguna & Role</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link-custom {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.index') }}">
                        <i class="bi bi-person-circle"></i>
                        <span class="nav-text">Profil Akun</span>
                    </a>
                </li>
            </ul>
            @endif

            <div class="sidebar-section-title" style="font-size: 0.7rem;">Sesi Pengguna</div>
            <ul class="nav flex-column mb-4">
                <li class="nav-item">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="nav-link-custom w-100 text-start border-0 bg-transparent text-danger">
                            <i class="bi bi-power"></i>
                            <span class="nav-text">Logout</span>
                        </button>
                    </form>
                </li>
            </ul>
        @endif
    </div>
</aside>
