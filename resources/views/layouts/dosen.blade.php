<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SIMTA')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-[#f4f5f7] text-gray-900">
<div class="min-h-screen w-full p-2 sm:p-3 md:p-4">
    <h2 class="mb-2 text-sm text-gray-400">
        @yield('page-label', 'Dashboard Dosen')
    </h2>

    <div class="flex min-h-[calc(100vh-4rem)] flex-col overflow-hidden rounded-lg border border-gray-200 bg-white md:flex-row">

        {{-- Sidebar --}}
        <aside class="flex w-full shrink-0 flex-col bg-[#53632c] p-3 text-white md:w-56 md:p-4 lg:w-64">
            <div class="mb-4 flex items-center gap-3 md:mb-8">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-white/30 bg-[#a51d22]">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M2 9.5 12 4l10 5.5-10 5.5L2 9.5Z"/>
                        <path d="M6 12v5c3.5 3 8.5 3 12 0v-5"/>
                        <path d="M22 10v6"/>
                    </svg>
                </div>

                <div>
                    <h1 class="font-bold">SIMTA</h1>
                    <p class="text-[8px] text-gray-200">Sistem Informasi Tugas Akhir</p>
                </div>
            </div>

            <nav class="grid grid-cols-2 gap-2 text-xs font-semibold md:block md:space-y-1">

                {{-- Dashboard --}}
                <a href="{{ route('dosen.dashboard') }}"
                   class="flex items-center gap-3 rounded px-3 py-2.5 transition
                   {{ request()->routeIs('dosen.dashboard') ? 'border border-white/30 bg-[#a51d22]' : 'hover:bg-black/10' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="m3 10 9-7 9 7"/>
                        <path d="M5 9v11h14V9"/>
                        <path d="M9 20v-6h6v6"/>
                    </svg>
                    <span>Dashboard</span>
                </a>

                {{-- Mahasiswa Saya --}}
                <a href="{{ route('dosen.mahasiswa-saya') }}"
                   class="flex items-center gap-3 rounded px-3 py-2.5 transition
                   {{ request()->routeIs('dosen.mahasiswa-saya*') ? 'border border-white/30 bg-[#a51d22]' : 'hover:bg-black/10' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    <span>Mahasiswa Saya</span>
                </a>

                {{-- Jadwal --}}
                <a href="{{ route('dosen.jadwal') }}"
                   class="flex items-center gap-3 rounded px-3 py-2.5 transition
                   {{ request()->routeIs('dosen.jadwal') ? 'border border-white/30 bg-[#a51d22]' : 'hover:bg-black/10' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <rect x="3" y="4" width="18" height="17" rx="2"/>
                        <path d="M16 2v4M8 2v4M3 10h18"/>
                    </svg>
                    <span>Jadwal</span>
                </a>

                {{-- Input Nilai --}}
                <a href="{{ route('dosen.input-nilai') }}"
                   class="flex items-center gap-3 rounded px-3 py-2.5 transition
                   {{ request()->routeIs('dosen.input-nilai*') ? 'border border-white/30 bg-[#a51d22]' : 'hover:bg-black/10' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/>
                        <path d="M14 2v6h6"/>
                        <path d="M8 13h8M8 17h5"/>
                    </svg>
                    <span>Input Nilai</span>
                </a>

                {{-- Rekap Keterlibatan --}}
                <a href="{{ route('dosen.rekap-keterlibatan') }}"
                   class="flex items-center gap-3 rounded px-3 py-2.5 transition
                   {{ request()->routeIs('dosen.rekap-keterlibatan') ? 'border border-white/30 bg-[#a51d22]' : 'hover:bg-black/10' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M3 3v18h18"/>
                        <path d="M7 16v-5M12 16V8M17 16v-8"/>
                    </svg>
                    <span>Rekap Keterlibatan</span>
                </a>

                {{-- SK & Dokumen --}}
                <a href="{{ route('dosen.sk-dokumen') }}"
                   class="flex items-center gap-3 rounded px-3 py-2.5 transition
                   {{ request()->routeIs('dosen.sk-dokumen') ? 'border border-white/30 bg-[#a51d22]' : 'hover:bg-black/10' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 1 4 17.5v-12Z"/>
                        <path d="M4 17.5A2.5 2.5 0 0 1 6.5 15H20"/>
                        <path d="M8 7h8M8 10h8"/>
                    </svg>
                    <span>SK &amp; Dokumen</span>
                </a>

                {{-- Profil --}}
                <a href="{{ route('dosen.profil') }}"
                   class="flex items-center gap-3 rounded px-3 py-2.5 transition
                   {{ request()->routeIs('dosen.profil*') ? 'border border-white/30 bg-[#a51d22]' : 'hover:bg-black/10' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                    </svg>
                    <span>Profil</span>
                </a>
            </nav>

            {{-- Informasi akun --}}
            <div class="mt-4 flex items-center gap-2 border-t border-white/20 pt-3 text-xs md:mt-auto md:pt-4">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-red-700 font-bold">
                    {{ strtoupper(substr(auth()->user()->name ?? 'D', 0, 1)) }}
                </div>

                <div class="min-w-0">
                    <p class="font-bold">Dosen</p>
                    <p class="truncate text-[10px]">{{ auth()->user()->name ?? 'Nama Dosen' }}</p>
                </div>

                <button type="button"
                        id="logout-open"
                        title="Logout"
                        aria-label="Buka konfirmasi logout"
                        class="ml-auto rounded p-1 text-lg text-red-200 hover:bg-white/10">
                    ⇥
                </button>
            </div>
        </aside>

        {{-- Konten halaman --}}
        <main class="min-w-0 flex-1 bg-[#f6f5fa]">
            <header class="flex min-h-20 items-center justify-between gap-3 border-b bg-white px-3 sm:px-4 md:px-6">
                <div class="min-w-0">
                    <h1 class="text-lg font-bold md:text-xl">
                        @yield('header-title', 'Dashboard Dosen')
                    </h1>
                    <p class="text-xs text-gray-500">
                        @yield('header-subtitle', 'Ringkasan Mahasiswa dan Jadwal Kamu')
                    </p>
                </div>

                <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                    <input type="search"
                           placeholder="Cari..."
                           aria-label="Cari"
                           class="hidden w-64 rounded bg-[#53632c] px-4 py-2 text-xs text-white placeholder:text-gray-200 lg:block">

                    <button type="button"
                            aria-label="Notifikasi"
                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-red-50 text-red-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round"
                             aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                            <path d="M10 21h4"/>
                        </svg>
                    </button>

                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-red-400 text-white">
                        {{ strtoupper(substr(auth()->user()->name ?? 'D', 0, 1)) }}
                    </div>
                </div>
            </header>

            <div class="min-w-0 p-3 sm:p-4 md:p-6">
                @yield('content')
            </div>
        </main>
    </div>
</div>

{{-- Modal konfirmasi logout --}}
<div id="logout-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-lg rounded-2xl bg-[#e7e5d2] p-8 text-center shadow-xl">
        <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-xl bg-[#d9b8ad] text-3xl text-[#a51d22]">
            ⇥
        </div>

        <h2 class="text-xl font-bold">Keluar dari SIMTA?</h2>
        <p class="mx-auto mt-2 max-w-xs text-xs text-gray-700">
            Kamu akan keluar dari akun dan sesi yang sudah tersimpan akan berakhir.
        </p>

        <div class="mt-8 grid grid-cols-2 gap-3">
            <button type="button"
                    id="logout-cancel"
                    class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold hover:bg-gray-50">
                Batal
            </button>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full rounded-md bg-[#a51d22] px-4 py-2 text-sm font-semibold text-white hover:bg-red-900">
                    Ya, Logout
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    const logoutModal = document.getElementById('logout-modal');
    const logoutOpen = document.getElementById('logout-open');
    const logoutCancel = document.getElementById('logout-cancel');

    logoutOpen?.addEventListener('click', () => {
        logoutModal.classList.remove('hidden');
        logoutModal.classList.add('flex');
    });

    logoutCancel?.addEventListener('click', () => {
        logoutModal.classList.add('hidden');
        logoutModal.classList.remove('flex');
    });

    logoutModal?.addEventListener('click', (event) => {
        if (event.target === logoutModal) {
            logoutModal.classList.add('hidden');
            logoutModal.classList.remove('flex');
        }
    });
</script>
</body>
</html>