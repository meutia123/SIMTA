@extends('layouts.dosen')

@section('title', 'Rekap Keterlibatan - SIMTA')
@section('page-label', 'Rekap Keterlibatan')
@section('page-description', 'Keterlibatan sebagai pembimbing dan penguji')

@section('content')
<div class="space-y-5">
    <section>
        <form action="{{ route('dosen.keterlibatan') }}" method="GET" class="max-w-sm">
            <label for="periode" class="block text-sm font-semibold">Periode</label>
            <div class="mt-2 flex gap-2">
                <select id="periode" name="periode" class="min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                    @forelse($periods as $value => $label)
                        <option value="{{ $value }}" @selected($periode === $value)>{{ $label }}</option>
                    @empty
                        <option value="">Belum ada periode ujian</option>
                    @endforelse
                </select>
                @if($periods->isNotEmpty())
                    <button class="rounded-lg bg-[#841719] px-4 py-2 text-sm font-semibold text-white">Tampilkan</button>
                @endif
            </div>
        </form>
    </section>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['Pembimbing I', $summary['pembimbing_1'], 'bg-indigo-100 text-indigo-700'],
            ['Pembimbing II', $summary['pembimbing_2'], 'bg-green-100 text-green-700'],
            ['Penguji Sempro', $summary['penguji_sempro'], 'bg-amber-100 text-amber-700'],
            ['Penguji Sidang', $summary['penguji_sidang'], 'bg-red-100 text-red-700'],
        ] as [$label, $count, $style])
            <div class="flex items-center gap-4 rounded-xl border border-gray-200 bg-white p-4">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg {{ $style }}" aria-hidden="true">●</span>
                <div>
                    <p class="text-2xl font-bold">{{ $count }}</p>
                    <p class="text-sm text-gray-600">{{ $label }}</p>
                </div>
            </div>
        @endforeach
    </section>

    <section class="rounded-xl border border-gray-200 bg-white p-5">
        <h1 class="font-bold">Rincian Keterlibatan{{ $periode ? ' - ' . $periods[$periode] : '' }}</h1>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[650px] text-left text-sm">
                <thead class="bg-[#f5f3fb] text-xs text-gray-700">
                    <tr><th class="p-3">No</th><th class="p-3">Peran</th><th class="p-3">Mahasiswa</th><th class="p-3">Judul</th><th class="p-3">Tanggal</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rows as $row)
                        <tr>
                            <td class="p-3">{{ $loop->iteration }}</td>
                            <td class="p-3">
                                <span class="rounded-full border border-gray-300 bg-gray-50 px-3 py-1 text-xs font-semibold">{{ $row['peran'] }}</span>
                            </td>
                            <td class="p-3">{{ $row['jadwal']->mahasiswa->name }}</td>
                            <td class="p-3">{{ $row['jadwal']->tugasAkhir?->judul ?? '-' }}</td>
                            <td class="p-3">{{ $row['jadwal']->waktu?->format('j M Y') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-7 text-center text-gray-500">Belum ada keterlibatan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <p class="rounded-lg bg-[#f5f3fb] px-4 py-3 text-xs text-gray-500">
        Data keterlibatan mengikuti jadwal ujian yang dikelola Prodi.
    </p>
</div>
@endsection
