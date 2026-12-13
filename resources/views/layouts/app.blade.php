
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SIMTA')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen bg-[#f4f5ef] text-slate-900">
<div class="min-h-screen md:flex">
    <aside id="studentSidebar" class="fixed inset-y-0 left-0 z-40 flex w-[210px] -translate-x-full flex-col bg-[#505a22] px-4 py-5 text-white shadow-xl transition-transform duration-200 md:sticky md:top-0 md:h-screen md:translate-x-0">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-lg border border-white/90 bg-[#841719]">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
            </div>
            <div><h1 class="text-lg font-extrabold leading-tight">SIMTA</h1><p class="text-[9px] text-white/70">Sistem Informasi Tugas Akhir</p></div>
        </div>
        <nav class="mt-10 space-y-2 text-sm font-semibold">
            @foreach([
                ['dashboard', 'Dashboard', '🏠'],
                ['tugas-akhir', 'Tugas Akhir', '▤'],
                ['dokumen', 'Dokumen', '▰'],
                ['jadwal', 'Jadwal', '▣'],
                ['profil', 'Profil', '●'],
            ] as [$routeName, $label, $icon])
                <a href="{{ route($routeName) }}" class="flex items-center gap-3 rounded-md px-3 py-3 {{ request()->routeIs($routeName === 'tugas-akhir' ? 'tugas-akhir*' : $routeName) ? 'border border-white/90 bg-[#841719]' : 'text-white/90 hover:bg-white/10' }}">
                    <span class="flex h-5 w-5 items-center justify-center rounded bg-white/10 text-xs">{{ $icon }}</span>{{ $label }}
                </a>
            @endforeach
        </nav>
        <div class="mt-auto border-t border-white/20 pt-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('profil') }}" class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#841719] text-sm font-bold">
                    @if(Auth::user()->foto_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url(Auth::user()->foto_path) }}" alt="" class="h-full w-full object-cover">@else{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}@endif
                </a>
                <div class="min-w-0 flex-1"><p class="truncate text-xs font-bold">{{ Auth::user()->name }}</p><p class="text-[10px] text-white/70">Mahasiswa</p></div>
                <button type="button" id="btnLogout" title="Logout" aria-label="Logout" class="text-white/70 hover:text-white">⇥</button>
            </div>
        </div>
    </aside>
    <div class="min-h-screen min-w-0 flex-1">
        <header class="sticky top-0 z-30 flex min-h-[76px] items-center justify-between gap-3 bg-[#841719] px-4 text-white shadow-sm md:px-6">
            <div class="flex items-center gap-3">
                <button type="button" id="btnOpenStudentMenu" class="rounded-md border border-white/40 p-2 md:hidden" aria-label="Buka menu">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div><h2 class="text-base font-bold md:text-lg">@yield('page-label', 'Dashboard')</h2><p class="text-[11px] text-white/75">@yield('page-description', 'Sistem Informasi Tugas Akhir')</p></div>
            </div>
            <div class="flex items-center gap-3">
                <form action="{{ route('cari') }}" method="GET" role="search" class="hidden sm:block">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari..." aria-label="Cari" class="h-10 w-48 rounded-md border-0 bg-[#505a22] px-4 text-xs text-white placeholder:text-white/70 outline-none focus:ring-2 focus:ring-white/50">
                </form>
                <a href="{{ route('notifikasi') }}" class="relative flex h-9 w-9 items-center justify-center rounded-md bg-white/10" aria-label="Notifikasi">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
                    @php($unreadNotifications = Auth::user()->unreadNotifications()->count())@if($unreadNotifications > 0)<span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[9px]">{{ $unreadNotifications }}</span>@endif
                </a>
                <a href="{{ route('profil') }}" class="flex h-9 w-9 items-center justify-center overflow-hidden rounded-full bg-[#b54a4d] text-xs font-bold">
                    @if(Auth::user()->foto_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url(Auth::user()->foto_path) }}" alt="" class="h-full w-full object-cover">@else{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}@endif
                </a>
            </div>
        </header>
        <main class="p-4 md:p-6">@yield('content')</main>
    </div>
</div>
<div id="sidebarBackdrop" class="fixed inset-0 z-30 hidden bg-black/40 md:hidden"></div>

<div id="modalLogout" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4"
    role="dialog" aria-modal="true" aria-labelledby="logoutTitle">
    <div class="w-full max-w-lg rounded-xl bg-[#e2e1ce] px-8 py-10 text-center shadow-xl sm:px-10">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-xl bg-[#841719]/20 text-[#841719]">
            <svg aria-hidden="true" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 012 2v14a2 2 0 01-2 2h-6" />
            </svg>
        </div>
        <h2 id="logoutTitle" class="mt-7 text-xl font-bold text-black">Keluar dari SIMTA?</h2>
        <p class="mx-auto mt-4 max-w-xs text-xs leading-relaxed text-gray-800">
            Kamu akan keluar dari akun. Pastikan data yang kamu isi sudah tersimpan.
        </p>
        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
            <button type="button" id="btnBatalLogout"
                class="w-full rounded-md border border-gray-300 bg-white px-5 py-2 text-sm font-semibold text-black hover:bg-gray-50">
                Batal
            </button>
            <form action="{{ route('logout') }}" method="POST" class="w-full">
                @csrf
                <button type="submit"
                    class="w-full rounded-md bg-[#841719] px-5 py-2 text-sm font-semibold text-white hover:bg-[#6f1214]">
                    Ya, Logout
                </button>
            </form>
        </div>
    </div>
</div>

@stack('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('modalLogout');
        const openButton = document.getElementById('btnLogout');
        const cancelButton = document.getElementById('btnBatalLogout');
        const menuButton = document.getElementById('btnOpenStudentMenu');
        const sidebar = document.getElementById('studentSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');

        function closeMenu() {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        }

        menuButton.addEventListener('click', function() {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
        });
        backdrop.addEventListener('click', closeMenu);

        function closeModal() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        }

        openButton.addEventListener('click', function() {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            cancelButton.focus();
        });

        cancelButton.addEventListener('click', closeModal);
        modal.addEventListener('click', function(event) {
            if (event.target === modal) {
                closeModal();
            }
        });
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeModal();
                openButton.focus();
            }
        });
    });
</script>
</body>
</html>
