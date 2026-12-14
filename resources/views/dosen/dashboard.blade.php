@extends('layouts.dosen')

@section('title', 'Dashboard Dosen - SIMTA')
@section('page-label', 'Dashboard Dosen')
@section('page-description', 'Ringkasan mahasiswa dan jadwal Anda')

@section('content')
<style>
    .dosen-dashboard-grid {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(260px, 0.85fr);
        gap: 1rem;
        align-items: start;
        width: 100%;
    }

    .dosen-dashboard-grid > * {
        min-width: 0;
    }

    @media (max-width: 900px) {
        .dosen-dashboard-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
</style>

<div class="space-y-5">
    @if(session('success'))
        <div class="rounded-lg bg-green-100 p-4 text-sm text-green-700">{{ session('success') }}</div>
    @endif

    <section class="flex flex-wrap items-center justify-between gap-4 rounded-lg bg-[#841719] p-5 text-white">
        <div>
            <p class="text-sm text-red-100">Selamat Datang</p>
            <h1 class="mt-1 text-xl font-bold">Halo, {{ Auth::user()->name }}!</h1>
            <p class="mt-2 text-sm text-red-100">Pantau mahasiswa, jadwal Sempro dan Sidang, serta keterlibatanmu di sini.</p>
        </div>
        <a href="{{ route('dosen.mahasiswa') }}"
           class="inline-flex w-full shrink-0 items-center justify-center gap-2.5 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-[#841719] shadow-sm transition duration-200 hover:-translate-y-0.5 hover:bg-red-50 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-white/70 focus:ring-offset-2 focus:ring-offset-[#841719] sm:w-auto">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="1.8"
                 stroke-linecap="round" stroke-linejoin="round"
                 aria-hidden="true">
                <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="10" cy="7" r="4"/>
                <path d="M20 21v-2a4 4 0 0 0-3-3.87"/>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
            <span>Lihat Mahasiswa Saya</span>
            <svg class="h-4 w-4 opacity-60" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round"
                 aria-hidden="true">
                <path d="M5 12h14M13 6l6 6-6 6"/>
            </svg>
        </a>
    </section>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['Mahasiswa Saya', $mahasiswaSaya, 'dosen.mahasiswa', 'bg-indigo-100 text-indigo-700', '♧'],
            ['Penguji Sempro', $pengujiSempro, 'dosen.jadwal', 'bg-amber-100 text-amber-700', '▤'],
            ['Penguji Sidang', $pengujiSidang, 'dosen.jadwal', 'bg-green-100 text-green-700', '✓'],
            ['Jadwal Hari Ini', $jadwalHariIni, 'dosen.jadwal', 'bg-red-100 text-red-700', '▦'],
        ] as [$label, $count, $routeName, $color, $icon])
            <a href="{{ route($routeName) }}" class="flex items-center gap-3 rounded-lg border border-gray-300 bg-white p-4 hover:border-[#841719]">
                <span class="flex h-10 w-10 items-center justify-center rounded-md {{ $color }}" aria-hidden="true">{{ $icon }}</span>
                <span>
                    <span class="block text-xl font-bold">{{ $count }}</span>
                    <span class="block text-xs text-gray-500">{{ $label }}</span>
                </span>
            </a>
        @endforeach
    </section>

    <div class="dosen-dashboard-grid">
        <section class="rounded-lg border border-gray-200 bg-white p-5">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-bold text-gray-500">List Mahasiswa Bimbingan</h2>
                    <p class="mt-1 text-xs text-gray-500">Daftar mahasiswa yang Anda bimbing.</p>
                </div>
                <a href="{{ route('dosen.mahasiswa') }}" class="text-xs font-semibold text-[#841719] hover:underline">Semua mahasiswa →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[620px] text-left text-xs">
                    <thead class="bg-[#f5f3fb] text-gray-700">
                        <tr>
                            <th class="p-3">No</th><th class="p-3">Nama</th><th class="p-3">Judul Tugas Akhir</th>
                            <th class="p-3">Peran</th><th class="p-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($mahasiswaTerbaru as $row)
                            @php
                                $statusClass = match($row['status']) {
                                    'Sempro' => 'bg-amber-300 text-amber-900',
                                    'Sidang' => 'bg-green-400 text-green-900',
                                    'Pembimbing Ditetapkan' => 'bg-indigo-400 text-indigo-950',
                                    default => 'bg-gray-400 text-white',
                                };
                            @endphp
                            <tr>
                                <td class="p-3">{{ $loop->iteration }}</td>
                                <td class="p-3 font-semibold">{{ $row['tugasAkhir']->mahasiswa->name }}</td>
                                <td class="p-3">{{ $row['tugasAkhir']->judul }}</td>
                                <td class="p-3">{{ implode(', ', $row['roles']) }}</td>
                                <td class="p-3"><span class="rounded-md px-2.5 py-1 font-semibold {{ $statusClass }}">{{ $row['status'] }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-6 text-center text-gray-500">Belum ada mahasiswa yang melibatkan Anda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-lg border border-gray-300 bg-white p-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-bold">Jadwal Terdekat</h2>
                <a href="{{ route('dosen.jadwal') }}" class="shrink-0 text-xs font-semibold text-[#841719]">Lihat semua</a>
            </div>
            <div class="mt-3 divide-y divide-gray-200">
                @forelse($jadwalMendatang->take(3) as $item)
                    <div class="flex gap-3 py-3">
                        <div class="flex h-10 w-10 shrink-0 flex-col items-center justify-center rounded-md bg-indigo-100 text-[10px] text-indigo-700">
                            <span>{{ $item->waktu?->format('d') ?? '-' }}</span>
                            <span>{{ $item->waktu?->format('M') }}</span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold">{{ $item->jenis === 'sidang' ? 'Sidang' : 'Sempro' }} - {{ $item->mahasiswa->name }}</p>
                            <p class="mt-1 text-xs text-gray-500">{{ $item->waktu?->format('H.i') }} · {{ $item->lokasi ?? 'Lokasi belum tersedia' }}</p>
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-xs text-gray-500">Tidak ada jadwal mendatang.</p>
                @endforelse
            </div>
        </section>
    </div>

    @if($suratKeputusan->isNotEmpty())
        <section class="rounded-lg border border-gray-200 bg-white p-5">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-bold">SK Terkait</h2>
                <a href="{{ route('dosen.dokumen') }}" class="text-xs font-semibold text-[#841719] hover:underline">Semua SK &amp; dokumen →</a>
            </div>
            <div class="mt-3 divide-y divide-gray-100">
                @foreach($suratKeputusan as $surat)
                    <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div>
                            <p class="text-sm font-semibold">{{ $surat['label'] }}</p>
                            <p class="mt-1 text-xs text-gray-500">{{ $surat['mahasiswa'] }}</p>
                        </div>
                        <a href="{{ route('surat-keputusan.download', ['jenis' => $surat['jenis'], 'id' => $surat['id']]) }}"
                           class="text-sm font-semibold text-[#841719] hover:underline">Unduh</a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
