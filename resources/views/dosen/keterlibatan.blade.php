@extends('layouts.dosen')

@section('title', 'Rekap Keterlibatan - SIMTA')
@section('page-label', 'Rekap Keterlibatan')
@section('page-description', 'Keterlibatan sebagai pembimbing dan penguji')

@section('content')
@php
    $monthValue = $period['type'] === 'bulan'
        ? $period['value']
        : ($period['type'] === 'tahun' ? $period['value'].'-'.now()->format('m') : now()->format('Y-m'));
    $yearValue = $period['type'] === 'tahun'
        ? $period['value']
        : ($period['type'] === 'bulan' ? substr($period['value'], 0, 4) : now()->format('Y'));
@endphp
<style>
    @media print {
        @page {
            size: landscape;
            margin: 12mm;
        }

        body {
            background: white !important;
        }

        body * {
            visibility: hidden;
        }

        #rekap-print,
        #rekap-print * {
            visibility: visible;
        }

        #rekap-print {
            position: absolute;
            inset: 0;
            width: 100%;
            padding: 0;
        }

        .no-print {
            display: none !important;
        }
    }
</style>

<div id="rekap-print" class="space-y-5">
    <section class="flex flex-wrap items-end justify-between gap-4">
        <form id="filter-periode-keterlibatan" action="{{ route('dosen.keterlibatan') }}" method="GET" class="no-print flex flex-wrap items-end gap-3">
            <div>
                <label for="tipe_periode" class="block text-sm font-semibold">Periode</label>
                <select id="tipe_periode" name="tipe_periode" class="mt-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                    <option value="bulan" @selected($period['type'] === 'bulan')>Per bulan</option>
                    <option value="tahun" @selected($period['type'] === 'tahun')>Per tahun</option>
                    <option value="semua" @selected($period['type'] === 'semua')>Semua data</option>
                </select>
            </div>
            <div>
                <label for="periode-bulan" class="block text-sm font-semibold">Bulan</label>
                <input
                    id="periode-bulan"
                    type="month"
                    name="periode"
                    value="{{ $monthValue }}"
                    @if($period['type'] !== 'bulan') hidden disabled @endif
                    class="mt-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm"
                >
                <input
                    id="periode-tahun"
                    type="number"
                    name="periode"
                    min="1900"
                    max="2100"
                    value="{{ $yearValue }}"
                    @if($period['type'] !== 'tahun') hidden disabled @endif
                    class="mt-2 w-32 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm"
                >
            </div>
        </form>

        <div class="no-print flex flex-wrap gap-2">
            <a
                href="{{ route('dosen.keterlibatan.export', ['tipe_periode' => $period['type'], 'periode' => $period['value']]) }}"
                class="rounded-lg bg-[#841719] px-4 py-2 text-sm font-semibold text-white"
            >
                Unduh CSV
            </a>
            <button type="button" onclick="window.print()" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold">
                Cetak / Simpan PDF
            </button>
        </div>
    </section>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
        @foreach([
            ['Pembimbing I', $summary['pembimbing_1'], 'bg-indigo-100 text-indigo-700'],
            ['Pembimbing II', $summary['pembimbing_2'], 'bg-green-100 text-green-700'],
            ['Penguji Sempro', $summary['penguji_sempro'], 'bg-amber-100 text-amber-700'],
            ['Penguji Sidang', $summary['penguji_sidang'], 'bg-red-100 text-red-700'],
            ['Surat Keputusan', $summary['sk'], 'bg-blue-100 text-blue-700'],
            ['Dokumen', $summary['dokumen'], 'bg-purple-100 text-purple-700'],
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
        <h1 class="font-bold">Rincian Keterlibatan - {{ $period['label'] }}</h1>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">
                <thead class="bg-[#f5f3fb] text-xs text-gray-700">
                    <tr>
                        <th class="p-3">No</th>
                        <th class="p-3">Kategori</th>
                        <th class="p-3">Peran / Jenis</th>
                        <th class="p-3">Mahasiswa</th>
                        <th class="p-3">Judul Tugas Akhir</th>
                        <th class="p-3">SK Terkait</th>
                        <th class="p-3">Keterangan</th>
                        <th class="p-3">Tanggal</th>
                        <th class="p-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rows as $row)
                        <tr>
                            <td class="p-3">{{ $loop->iteration }}</td>
                            <td class="p-3">{{ $row['kategori'] }}</td>
                            <td class="p-3">{{ $row['peran'] }}</td>
                            <td class="p-3">{{ $row['mahasiswa'] }}</td>
                            <td class="p-3">{{ $row['judul'] }}</td>
                            <td class="p-3">
                                @forelse($row['sk'] ?? [] as $sk)
                                    <div class="mb-2 last:mb-0">
                                        @if($sk['download_url'])
                                            <a href="{{ $sk['download_url'] }}" class="font-semibold text-[#841719] hover:underline">
                                                {{ $sk['label'] }}
                                            </a>
                                        @else
                                            <span class="font-semibold">{{ $sk['label'] }}</span>
                                        @endif
                                        <p class="mt-1 text-xs text-gray-500">
                                            Nomor: {{ $sk['nomor'] }} ·
                                            Tanggal: {{ $sk['tanggal']?->format('d/m/Y') ?? '-' }}
                                        </p>
                                    </div>
                                @empty
                                    <span class="text-gray-400">-</span>
                                @endforelse
                            </td>
                            <td class="p-3">{{ $row['keterangan'] }}</td>
                            <td class="p-3 whitespace-nowrap">{{ $row['tanggal']->format('d/m/Y') }}</td>
                            <td class="p-3">
                                @if($row['download_url'])
                                    <a href="{{ $row['download_url'] }}" class="font-semibold text-[#841719] hover:underline">Unduh</a>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="p-7 text-center text-gray-500">Belum ada keterlibatan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <p class="rounded-lg bg-[#f5f3fb] px-4 py-3 text-xs text-gray-500">
        Rekap mencakup jadwal ujian, SK terkait, dan dokumen mahasiswa bimbingan atau penugasan Anda pada periode terpilih.
    </p>
</div>

<script>
    const tipePeriode = document.getElementById('tipe_periode');
    const inputBulan = document.getElementById('periode-bulan');
    const inputTahun = document.getElementById('periode-tahun');

    tipePeriode.addEventListener('change', function () {
        const tahunan = this.value === 'tahun';
        const semua = this.value === 'semua';
        inputBulan.hidden = tahunan || semua;
        inputBulan.disabled = tahunan || semua;
        inputTahun.hidden = !tahunan;
        inputTahun.disabled = !tahunan;
        this.form.requestSubmit();
    });

    inputBulan.addEventListener('change', function () {
        this.form.requestSubmit();
    });

    inputTahun.addEventListener('change', function () {
        this.form.requestSubmit();
    });
</script>
@endsection
