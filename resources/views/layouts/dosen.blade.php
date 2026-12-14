<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SIMTA')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#f7f7f4] text-gray-900">
<div class="min-h-screen p-4 md:p-6">
    <div class="flex min-h-[calc(100vh-48px)]">
        <!-- SIDEBAR -->
        <aside class="w-48 md:w-[210px] bg-[#4b5420] text-white flex flex-col shrink-0 p-4">
            <div class="flex items-center gap-2 mb-10 mt-1">
                <div class="bg-[#841719] border border-white rounded w-9 h-8 flex items-center justify-center">
                    🎓
                </div>
                <div>
                    <h1 class="font-bold text-sm">SIMTA</h1>
                    <p class="text-[7px] text-gray-200">Sistem Informasi Tugas Akhir</p>
                </div>
            </div>
            <nav class="space-y-2 text-xs font-semibold">

                {{-- Dashboard --}}
                <a href="{{ route('dosen.dashboard') }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition-colors duration-200 {{ request()->routeIs('dosen.dashboard') ? 'bg-[#841719] border border-white shadow-sm text-white' : 'text-white/90 hover:bg-white/10' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="m3 10 9-7 9 7"/>
                        <path d="M5 9v11h14V9"/>
                        <path d="M9 20v-6h6v6"/>
                    </svg>
                    <span>Dashboard</span>
                </a>

                {{-- Mahasiswa Saya --}}
                <a href="{{ route('dosen.mahasiswa') }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition-colors duration-200 {{ request()->routeIs('dosen.mahasiswa*') ? 'bg-[#841719] border border-white shadow-sm text-white' : 'text-white/90 hover:bg-white/10' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="10" cy="7" r="4"/>
                        <path d="M20 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    <span>Mahasiswa Saya</span>
                </a>

                {{-- Jadwal --}}
                <a href="{{ route('dosen.jadwal') }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition-colors duration-200 {{ request()->routeIs('dosen.jadwal') ? 'bg-[#841719] border border-white shadow-sm text-white' : 'text-white/90 hover:bg-white/10' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <rect x="3" y="5" width="18" height="16" rx="2"/>
                        <path d="M16 3v4M8 3v4M3 10h18"/>
                        <path d="M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01"/>
                    </svg>
                    <span>Jadwal</span>
                </a>

                {{-- Input Nilai --}}
                <a href="{{ route('dosen.input-nilai') }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition-colors duration-200 {{ request()->routeIs('dosen.input-nilai', 'dosen.nilai*') ? 'bg-[#841719] border border-white shadow-sm text-white' : 'text-white/90 hover:bg-white/10' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <path d="M14 2v6h6M8 13h8M8 17h5"/>
                    </svg>
                    <span>Input Nilai</span>
                </a>

                {{-- Rekap Keterlibatan --}}
                <a href="{{ route('dosen.keterlibatan') }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition-colors duration-200 {{ request()->routeIs('dosen.keterlibatan') ? 'bg-[#841719] border border-white shadow-sm text-white' : 'text-white/90 hover:bg-white/10' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M3 3v18h18"/>
                        <path d="M8 16v-4M13 16V6M18 16v-7"/>
                    </svg>
                    <span>Rekap Keterlibatan</span>
                </a>

                {{-- SK & Dokumen --}}
                <a href="{{ route('dosen.dokumen') }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition-colors duration-200 {{ request()->routeIs('dosen.dokumen*') ? 'bg-[#841719] border border-white shadow-sm text-white' : 'text-white/90 hover:bg-white/10' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    </svg>
                    <span>SK &amp; Dokumen</span>
                </a>

                {{-- Profil --}}
                <a href="{{ route('dosen.profil') }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition-colors duration-200 {{ request()->routeIs('dosen.profil') ? 'bg-[#841719] border border-white shadow-sm text-white' : 'text-white/90 hover:bg-white/10' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 21a8 8 0 0 1 16 0"/>
                    </svg>
                    <span>Profil</span>
                </a>

            </nav>
            <!-- IDENTITAS DOSEN -->
        <div class="mt-auto pt-6">
            <div class="flex items-center gap-2.5 rounded-xl border border-[#737c3c] bg-[#3f481b] p-2 shadow-sm">
                <a href="{{ route('dosen.profil') }}"
                   title="Profil {{ Auth::user()->name }}"
                   class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#841719] text-sm font-bold text-white ring-2 ring-white/15">
                    @if(Auth::user()->foto_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url(Auth::user()->foto_path) }}"
                             alt="Foto profil" class="h-full w-full object-cover">
                    @else
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    @endif
                </a>

                <div class="min-w-0 flex-1 py-0.5 leading-snug">
                    <p class="break-words text-[11px] font-semibold text-white">
                        {{ Auth::user()->name }}
                    </p>
                    <p class="mt-1 break-words text-[10px] text-white/75">
                        {{ Auth::user()->program_studi ?: 'Sistem Informasi' }}
                    </p>
                </div>

                <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                    @csrf
                    <button type="submit"
                            title="Keluar"
                            aria-label="Keluar"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-white/70 transition hover:bg-white/10 hover:text-white">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8"
                             stroke-linecap="round" stroke-linejoin="round"
                             aria-hidden="true">
                            <path d="M10 17l5-5-5-5"/>
                            <path d="M15 12H3"/>
                            <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
        </aside>
        <!-- KONTEN -->
        <div class="flex-1 min-w-0 flex flex-col bg-[#f7f7f4]">
            <header class="flex items-center justify-between gap-4 bg-[#841719] px-5 py-3.5 text-white shadow-sm md:px-6">
                <div class="min-w-0">
                    <h2 class="truncate text-sm font-bold">
                        @yield('page-label', 'Dashboard Dosen')
                    </h2>
                    <p class="mt-0.5 truncate text-[10px] text-white/70">
                        @yield('page-description', 'Sistem Informasi Tugas Akhir')
                    </p>
                </div>

                <div class="flex shrink-0 items-center gap-2.5 md:gap-3">
                    <form action="{{ request()->routeIs('dosen.mahasiswa*') ? route('dosen.mahasiswa') : route('dosen.jadwal') }}"
                          method="GET" class="hidden md:block">
                        <div class="relative w-56 lg:w-72">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-white/60"
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                 aria-hidden="true">
                                <circle cx="11" cy="11" r="7"/>
                                <path d="m20 20-4-4"/>
                            </svg>
                            <input type="search" name="q" value="{{ request('q') }}"
                                   placeholder="Cari mahasiswa atau judul..."
                                   aria-label="Cari mahasiswa atau judul"
                                   class="h-10 w-full rounded-lg border border-white/10 bg-[#4b5420] pl-10 pr-4 text-xs text-white placeholder:text-white/65 outline-none transition focus:border-white/30 focus:ring-2 focus:ring-white/10">
                        </div>
                    </form>

                    <a href="{{ route('dosen.input-nilai') }}"
                       title="Input Nilai"
                       aria-label="Input Nilai"
                       class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-white/15 bg-white/5 text-white/90 transition hover:bg-white/10">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8"
                             stroke-linecap="round" stroke-linejoin="round"
                             aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <path d="M14 2v6h6M8 13h8M8 17h5"/>
                        </svg>
                    </a>

                    <a href="{{ route('dosen.profil') }}"
                       title="Profil {{ Auth::user()->name }}"
                       class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-white/15 text-xs font-semibold text-white ring-2 ring-white/15 transition hover:bg-white/20">
                        @if(Auth::user()->foto_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url(Auth::user()->foto_path) }}"
                                 alt="Foto profil" class="h-full w-full object-cover">
                        @else
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        @endif
                    </a>
                </div>
            </header>
            <main class="flex-1 min-w-0 p-5">
                @yield('content')
            </main>
        </div>
    </div>
</div>
@stack('scripts')
</body>
</html>
