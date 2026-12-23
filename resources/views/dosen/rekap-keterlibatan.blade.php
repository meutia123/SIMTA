@extends('layouts.dosen')

@section('title', 'Rekap Keterlibatan - SIMTA')
@section('page-label', 'Rekap Keterlibatan')
@section('header-title', 'Rekap Keterlibatan')
@section('header-subtitle', 'Rekap keterlibatan dosen sebagai pembimbing dan penguji')

@section('content')
<style>
    @media print {
        .no-print {
            display: none !important;
        }

        body {
            background: white !important;
        }

        .print-area {
            border: 0 !important;
            box-shadow: none !important;
        }
    }
</style>

<div class="space-y-5 print-area">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="rounded-lg border bg-white p-4 no-print">
            <label for="tipe_periode" class="block text-xs font-semibold">Tipe Periode</label>
            <select id="tipe_periode" name="tipe_periode" class="mt-2 rounded border px-3 py-2 text-sm" onchange="togglePeriodeInput()">
                <option value="bulan" {{ request('tipe_periode', 'bulan') === 'bulan' ? 'selected' : '' }}>Bulan</option>
                <option value="tahun" {{ request('tipe_periode') === 'tahun' ? 'selected' : '' }}>Tahun</option>
                <option value="semua" {{ request('tipe_periode') === 'semua' ? 'selected' : '' }}>Seluruh Periode</option>
            </select>
        </div>

        <div class="rounded-lg border bg-white p-4 no-print" id="periodeBulanDiv" style="display: {{ request('tipe_periode', 'bulan') === 'bulan' ? 'block' : 'none' }};">
            <label for="periode" class="block text-xs font-semibold">Bulan</label>
            <input type="month" id="periode" name="periode" value="{{ request('periode', date('Y-m')) }}"
                   class="mt-2 rounded border px-3 py-2 text-sm">
        </div>

        <div class="rounded-lg border bg-white p-4 no-print" id="periodeTahunDiv" style="display: {{ request('tipe_periode') === 'tahun' ? 'block' : 'none' }};">
            <label for="periode" class="block text-xs font-semibold">Tahun</label>
            <input type="number" id="periode" name="periode" value="{{ request('periode', date('Y')) }}"
                   min="1900" max="2100" step="1"
                   class="mt-2 rounded border px-3 py-2 text-sm">
        </div>

        <div class="flex gap-2 no-print">
            <form action="{{ route('dosen.keterlibatan') }}" method="GET" id="filterForm">
                @if(request()->filled('tipe_periode'))
                    <input type="hidden" name="tipe_periode" value="{{ request('tipe_periode') }}">
                @endif
                @if(request()->filled('periode'))
                    <input type="hidden" name="periode" value="{{ request('periode') }}">
                @endif
                <button
                    type="submit"
                    class="rounded bg-[#596329] px-4 py-2 text-sm font-semibold text-white"
                >
                    Tampilkan
                </button>
            </form>

            <form action="{{ route('dosen.keterlibatan.export') }}" method="GET" class="flex gap-2">
                @if(request()->filled('tipe_periode'))
                    <input type="hidden" name="tipe_periode" value="{{ request('tipe_periode') }}">
                @endif
                @if(request()->filled('periode'))
                    <input type="hidden" name="periode" value="{{ request('periode') }}">
                @endif
                <button
                    type="submit"
                    class="rounded bg-[#a51d22] px-4 py-2 text-sm font-semibold text-white hover:bg-red-800"
                >
                    Unduh CSV
                </button>

                <button
                    type="button"
                    onclick="window.print()"
                    class="rounded border px-4 py-2 text-sm font-semibold hover:bg-gray-50"
                >
                    Unduh PDF
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-lg border bg-white p-5">
            <p class="text-2xl font-bold">{{ $summary['pembimbing_1'] ?? 0 }}</p>
            <p class="text-xs text-gray-500">Pembimbing I</p>
        </div>

        <div class="rounded-lg border bg-white p-5">
            <p class="text-2xl font-bold">{{ $summary['pembimbing_2'] ?? 0 }}</p>
            <p class="text-xs text-gray-500">Pembimbing II</p>
        </div>

        <div class="rounded-lg border bg-white p-5">
            <p class="text-2xl font-bold">{{ $summary['penguji_sempro'] ?? 0 }}</p>
            <p class="text-xs text-gray-500">Penguji Sempro</p>
        </div>

        <div class="rounded-lg border bg-white p-5">
            <p class="text-2xl font-bold">{{ $summary['penguji_sidang'] ?? 0 }}</p>
            <p class="text-xs text-gray-500">Penguji Sidang</p>
        </div>
    </div>

    <div class="overflow-x-auto rounded-lg border bg-white p-5">
        <h2 id="judulRekap" class="mb-4 font-bold">
            Rincian Keterlibatan - {{ $period['label'] }}
        </h2>

        <table id="tabelRekap" class="w-full text-xs">
            <thead>
                <tr class="border-b bg-gray-50 text-left">
                    <th class="px-3 py-3">No</th>
                    <th class="px-3 py-3">Kategori</th>
                    <th class="px-3 py-3">Peran</th>
                    <th class="px-3 py-3">Mahasiswa</th>
                    <th class="px-3 py-3">Judul Tugas Akhir</th>
                    <th class="px-3 py-3">Tanggal</th>
                    <th class="px-3 py-3">SK Terkait</th>
                </tr>
            </thead>

            <tbody class="divide-y">
                @forelse($rows as $index => $item)
                    <tr>
                        <td class="px-3 py-3">{{ $index + 1 }}</td>
                        <td class="px-3 py-3">{{ $item['kategori'] }}</td>
                        <td class="px-3 py-3">{{ $item['peran'] }}</td>
                        <td class="px-3 py-3">{{ $item['mahasiswa'] }}</td>
                        <td class="px-3 py-3">{{ $item['judul'] }}</td>
                        <td class="px-3 py-3">{{ $item['tanggal']?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td class="px-3 py-3">
                            @if(!empty($item['sk']))
                                @foreach($item['sk'] as $sk)
                                    <div class="text-[10px]">
                                        <strong>{{ $sk['label'] }}</strong>: {{ $sk['nomor'] }} ({{ $sk['tanggal']?->format('d/m/Y') ?? '-' }})
                                        @if($sk['download_url'])
                                            <a href="{{ $sk['download_url'] }}" target="_blank" class="text-[#841719] underline ml-1">Unduh</a>
                                        @endif
                                    </div>
                                @endforeach
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-3 py-8 text-center text-gray-500">Tidak ada data keterlibatan untuk periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
    function togglePeriodeInput() {
        const tipe = document.getElementById('tipe_periode').value;
        document.getElementById('periodeBulanDiv').style.display = tipe === 'bulan' ? 'block' : 'none';
        document.getElementById('periodeTahunDiv').style.display = tipe === 'tahun' ? 'block' : 'none';
    }

    function unduhRekapCSV() {
        const tabel = document.getElementById('tabelRekap');
        const periode = document.getElementById('periode').value || 'semua';
        const tipe = document.getElementById('tipe_periode').value;

        const escapeCSV = (value) => {
            const text = value.trim().replace(/"/g, '""');
            return `"${text}"`;
        };

        const baris = [
            [escapeCSV('Rekap Keterlibatan - ' + (tipe === 'semua' ? 'Seluruh Periode' : periode))],
            [],
            ...Array.from(tabel.querySelectorAll('tr')).map((tr) =>
                Array.from(tr.querySelectorAll('th, td')).map((cell) =>
                    escapeCSV(cell.innerText)
                )
            ),
        ];

        const isiCSV = '\uFEFF' + baris.map((row) => row.join(',')).join('\r\n');
        const file = new Blob([isiCSV], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(file);
        const link = document.createElement('a');

        link.href = url;
        link.download = 'rekap-keterlibatan-' +
            (tipe === 'semua' ? 'semua-data' : periode.toLowerCase().replace(/[^a-z0-9]+/g, '-')) +
            '.csv';

        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    }
</script>
@endsection