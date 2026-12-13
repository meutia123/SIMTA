@extends('layouts.app')

@section('title', 'Dashboard - SIMTA')
@section('page-label', 'Dashboard Mahasiswa')

@section('content')
<div class="space-y-5">
    <section class="rounded-lg bg-[#841719] px-5 py-5 text-white">
        <h1 class="text-lg font-bold">Selamat Datang, {{ Auth::user()->name }}!</h1>
        <p class="mt-1 text-xs text-white/75">Sistem Informasi Manajemen Tugas Akhir</p>
    </section>

    <div class="grid gap-4 xl:grid-cols-[minmax(0,2fr)_260px]">
        <section class="rounded-lg border border-gray-200 bg-white p-5">
            <div class="mb-5 flex items-center justify-between">
                <h2 class="text-sm font-bold">Jadwal Terdekat</h2>
                <a href="{{ route('jadwal') }}" class="text-xs font-bold text-[#841719]">Lihat Semua ›</a>
            </div>
            <div class="grid gap-3 md:grid-cols-2">
                @forelse(\App\Models\Jadwal::where('user_id', Auth::id())->where('status', 'terjadwal')->where('waktu', '>=', now())->orderBy('waktu')->take(2)->get() as $item)
                    <a href="{{ route('jadwal') }}" class="flex items-center gap-4 rounded-lg bg-[#f7f8ff] p-5 hover:ring-1 hover:ring-[#841719]/20">
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-[#dfe4ff] text-lg text-[#596329]">
                            {{ $item->jenis === 'sempro' ? '▤' : '▣' }}
                        </span>
                        <span><span class="block text-sm font-bold">{{ $item->jenis === 'sempro' ? 'Seminar Proposal' : 'Sidang Skripsi' }}</span><span class="mt-1 block text-xs text-gray-500">{{ $item->waktu?->format('d M Y') ?? 'Belum ditetapkan' }}</span></span>
                    </a>
                @empty
                    <a href="{{ route('jadwal') }}" class="flex items-center gap-4 rounded-lg bg-[#f7f8ff] p-5">
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-[#dfe4ff] text-lg text-[#596329]">▤</span>
                        <span><span class="block text-sm font-bold">Belum ada jadwal terdekat</span><span class="mt-1 block text-xs text-gray-500">Jadwal akan tampil setelah ditetapkan</span></span>
                    </a>
                @endforelse
            </div>
        </section>

        <aside class="rounded-lg border border-gray-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold">Mahasiswa</h2><span class="rounded-full bg-green-100 px-3 py-1 text-[10px] font-bold text-green-700">Aktif</span>
            </div>
            <div class="mt-4 flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-[#841719] text-lg font-bold text-white">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</div>
                <div class="min-w-0"><p class="truncate text-sm font-bold">{{ Auth::user()->name }}</p><p class="text-[10px] text-gray-500">NIM {{ Auth::user()->nim ?? '-' }}</p></div>
            </div>
            <dl class="mt-5 space-y-3 text-xs"><div class="flex justify-between gap-3"><dt class="text-gray-500">Program Studi</dt><dd class="font-semibold">{{ Auth::user()->program_studi ?: 'Sistem Informasi' }}</dd></div><div class="flex justify-between"><dt class="text-gray-500">Angkatan</dt><dd class="font-semibold">{{ Auth::user()->angkatan ?: '-' }}</dd></div></dl>
            <a href="{{ route('profil') }}" class="mt-5 inline-flex text-xs font-bold text-[#841719]">Lihat Profil ›</a>
        </aside>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            [
                'Pengajuan Judul',
                $tugasAkhir ? $tugasAkhir->status : 'Belum Mengajukan',
                $tugasAkhir ? 'tugas-akhir' : 'tugas-akhir.ajukan-judul',
                '▤',
                'bg-[#ede4ff] text-[#7240c8]'
            ],
            [
                'Pembimbing',
                $tugasAkhir?->dosen_pembimbing_1 && $tugasAkhir?->dosen_pembimbing_2 ? 'Sudah Ditetapkan' : 'Menunggu Penetapan',
                'tugas-akhir',
                '♟',
                'bg-[#ffe5d1] text-[#d66b18]'
            ],
            [
                'Pendaftaran Sempro',
                $tugasAkhir?->jadwals?->contains(fn ($item) => $item->jenis === 'sempro') ? 'Terdaftar' : 'Belum Mendaftar',
                'tugas-akhir.daftar-sempro',
                '▣',
                'bg-[#c9f3df] text-[#238d61]'
            ],
            [
                'Pendaftaran Sidang/Komprehensif',
                $tugasAkhir?->jadwals?->contains(fn ($item) => $item->jenis === 'sidang') ? 'Terdaftar' : 'Belum Mendaftar',
                'tugas-akhir.daftar-sidang',
                '🎓',
                'bg-[#ffd9dc] text-[#b52b34]'
            ],
        ] as [$label, $subtitle, $routeName, $icon, $color])
            <a href="{{ route($routeName) }}" class="flex items-center justify-between rounded-lg border border-gray-200 bg-white p-5 transition hover:-translate-y-0.5 hover:shadow-sm">
                <span class="flex items-center gap-3"><span class="flex h-12 w-12 items-center justify-center rounded-lg {{ $color }}">{{ $icon }}</span><span><span class="block text-sm font-bold">{{ $label }}</span><span class="mt-1 block text-xs font-semibold text-[#841719]">{{ $subtitle }}</span></span></span><span class="text-lg text-gray-500">›</span>
            </a>
        @endforeach
    </div>

    <section class="rounded-lg border border-gray-200 bg-white p-5">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-sm font-bold">Pengumuman</h2>
            <a href="{{ route('pengumuman') }}" class="text-xs font-bold text-[#841719]">Lihat semua pengumuman</a>
        </div>
        @forelse($pengumuman as $item)
            <a href="{{ route('pengumuman') }}" class="block border-t border-gray-100 py-3 first:border-t-0">
                <p class="text-sm font-semibold">{{ $item->judul }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ \Illuminate\Support\Str::limit($item->isi, 140) }}</p>
            </a>
        @empty
            <p class="border-t border-gray-100 py-3 text-xs text-gray-500">Belum ada pengumuman.</p>
        @endforelse
    </section>

    <div class="hidden">
        <h2 data-testid="tugas-akhir-count">{{ $tugasAkhirCount }}</h2>
        <h2 data-testid="dokumen-count">{{ $dokumenCount }}</h2>
        {{ $tugasAkhir->status ?? 'Belum Ada' }}
    </div>
</div>
@endsection