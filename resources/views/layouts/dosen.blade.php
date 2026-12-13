<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SIMTA')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#f4f5ef] text-gray-900">
<div class="min-h-screen md:flex">
        <!-- SIDEBAR -->
        <aside class="hidden w-[210px] shrink-0 flex-col bg-[#505a22] p-4 text-white md:sticky md:top-0 md:flex md:h-screen">
            <div class="flex items-center gap-2 mb-10 mt-1">
                <div class="bg-[#841719] border border-white rounded w-9 h-8 flex items-center justify-center">
                    🎓
                </div>
                <div>
                    <h1 class="font-bold text-sm">SIMTA</h1>
                    <p class="text-[7px] text-gray-200">Sistem Informasi Tugas Akhir</p>
                </div>
            </div>
            <nav class="space-y-2 text-[10px] font-semibold">
                <a href="{{ route('dosen.dashboard') }}"
                   class="flex items-center gap-2 px-2 py-2 rounded {{ request()->routeIs('dosen.dashboard') ? 'bg-[#841719] border border-white' : 'hover:bg-[#606b2d]' }}">
                    🏠 Dashboard
                </a>
                <a href="{{ route('dosen.mahasiswa') }}"
                   class="flex items-center gap-2 px-2 py-2 rounded {{ request()->routeIs('dosen.mahasiswa*') ? 'bg-[#841719] border border-white' : 'hover:bg-[#606b2d]' }}">
                    ♧ Mahasiswa Saya
                </a>
                <a href="{{ route('dosen.jadwal') }}"
                   class="flex items-center gap-2 px-2 py-2 rounded {{ request()->routeIs('dosen.jadwal') ? 'bg-[#841719] border border-white' : 'hover:bg-[#606b2d]' }}">
                    ▣ Jadwal
                </a>
                <a href="{{ route('dosen.input-nilai') }}"
                   class="flex items-center gap-2 px-2 py-2 rounded {{ request()->routeIs('dosen.input-nilai', 'dosen.nilai*') ? 'bg-[#841719] border border-white' : 'hover:bg-[#606b2d]' }}">
                    ▤ Input Nilai
                </a>
                <a href="{{ route('dosen.keterlibatan') }}"
                   class="flex items-center gap-2 px-2 py-2 rounded {{ request()->routeIs('dosen.keterlibatan') ? 'bg-[#841719] border border-white' : 'hover:bg-[#606b2d]' }}">
                    ◉ Rekap Keterlibatan
                </a>
                <a href="{{ route('dosen.dokumen') }}"
                   class="flex items-center gap-2 px-2 py-2 rounded {{ request()->routeIs('dosen.dokumen*') ? 'bg-[#841719] border border-white' : 'hover:bg-[#606b2d]' }}">
                    ▰ SK &amp; Dokumen
                </a>
                <a href="{{ route('dosen.profil') }}"
                   class="flex items-center gap-2 px-2 py-2 rounded {{ request()->routeIs('dosen.profil') ? 'bg-[#841719] border border-white' : 'hover:bg-[#606b2d]' }}">
                    ● Profil
                </a>
            </nav>
            <!-- IDENTITAS -->
            <div class="mt-auto pt-6">
                <div class="flex items-center gap-2 border border-[#737c3c] rounded-lg p-2">
                        <a href="{{ route('dosen.profil') }}" title="Profil {{ Auth::user()->name }}"
                           class="flex h-7 w-7 items-center justify-center overflow-hidden rounded-full bg-[#841719] text-xs font-bold">
                            @if(Auth::user()->foto_path)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url(Auth::user()->foto_path) }}" alt="" class="h-full w-full object-cover">
                            @else
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            @endif
                        </a>
                    <div class="min-w-0 flex-1">
                        <p class="text-[9px] font-bold">Dosen</p>
                        <p class="text-[8px] text-gray-200 truncate">
                            Sistem Informasi
                        </p>
                    </div>
                    <button type="button" id="btnLogout" title="Keluar" aria-label="Keluar" aria-haspopup="dialog"
                            aria-controls="modalLogout" class="text-red-300">
                        ⇥
                    </button>
                </div>
            </div>
        </aside>
        <!-- KONTEN -->
        <div class="min-h-screen flex-1 min-w-0 flex flex-col bg-[#f4f5ef]">
            <header class="sticky top-0 z-20 flex min-h-[76px] items-center justify-between gap-3 bg-[#841719] px-5 py-4 text-white shadow-sm">
                <div>
                    <h2 class="font-bold text-sm">
                        @yield('page-label', 'Dashboard Dosen')
                    </h2>
                    <p class="text-[9px] text-gray-200">
                        Sistem Informasi Tugas Akhir
                    </p>
                </div>
                <div class="flex items-center gap-4">
                    <form action="{{ request()->routeIs('dosen.mahasiswa*') ? route('dosen.mahasiswa') : route('dosen.jadwal') }}" method="GET">
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari mahasiswa atau judul..."
                               aria-label="Cari jadwal dosen"
                               class="hidden w-52 rounded bg-[#4b5420] px-4 py-2 text-xs text-white placeholder-gray-200 md:block">
                    </form>
                    <a href="{{ route('dosen.input-nilai') }}" class="text-sm" aria-label="Input nilai">♧</a>
                    <a href="{{ route('dosen.profil') }}" title="Profil {{ Auth::user()->name }}" class="flex h-6 w-6 items-center justify-center overflow-hidden rounded-full bg-[#a34a4b] text-xs">
                        @if(Auth::user()->foto_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url(Auth::user()->foto_path) }}" alt="" class="h-full w-full object-cover">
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
@include('components.logout-confirmation')
@stack('scripts')
</body>
</html>
