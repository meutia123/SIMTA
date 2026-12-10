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
            <label for="periodeRekap" class="block text-xs font-semibold">Periode</label>
            <select id="periodeRekap" class="mt-2 rounded border px-3 py-2 text-sm">
                <option value="Wisuda Maret 2026">Wisuda Maret 2026</option>
            </select>
        </div>

        <div class="flex gap-2 no-print">
            <button
                type="button"
                onclick="unduhRekapCSV()"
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
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-lg border bg-white p-5">
            <p class="text-2xl font-bold">2</p>
            <p class="text-xs text-gray-500">Pembimbing I</p>
        </div>

        <div class="rounded-lg border bg-white p-5">
            <p class="text-2xl font-bold">1</p>
            <p class="text-xs text-gray-500">Pembimbing II</p>
        </div>

        <div class="rounded-lg border bg-white p-5">
            <p class="text-2xl font-bold">2</p>
            <p class="text-xs text-gray-500">Penguji Sempro</p>
        </div>

        <div class="rounded-lg border bg-white p-5">
            <p class="text-2xl font-bold">1</p>
            <p class="text-xs text-gray-500">Penguji Sidang</p>
        </div>
    </div>

    <div class="overflow-x-auto rounded-lg border bg-white p-5">
        <h2 id="judulRekap" class="mb-4 font-bold">
            Rincian Keterlibatan - Wisuda Maret 2026
        </h2>

        <table id="tabelRekap" class="w-full text-xs">
            <thead>
                <tr class="border-b bg-gray-50 text-left">
                    <th class="px-3 py-3">No</th>
                    <th class="px-3 py-3">Peran</th>
                    <th class="px-3 py-3">Mahasiswa</th>
                    <th class="px-3 py-3">Tanggal</th>
                </tr>
            </thead>

            <tbody class="divide-y">
                @foreach ($rekap as $index => $item)
                    <tr>
                        <td class="px-3 py-3">{{ $index + 1 }}</td>
                        <td class="px-3 py-3">{{ $item['peran'] }}</td>
                        <td class="px-3 py-3">{{ $item['mahasiswa'] }}</td>
                        <td class="px-3 py-3">{{ $item['tanggal'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<script>
    const pilihanPeriode = document.getElementById('periodeRekap');
    const judulRekap = document.getElementById('judulRekap');

    pilihanPeriode.addEventListener('change', function () {
        judulRekap.textContent = 'Rincian Keterlibatan - ' + this.value;
    });

    function unduhRekapCSV() {
        const tabel = document.getElementById('tabelRekap');
        const periode = pilihanPeriode.value;

        const escapeCSV = (value) => {
            const text = value.trim().replace(/"/g, '""');
            return `"${text}"`;
        };

        const baris = [
            [escapeCSV('Rekap Keterlibatan - ' + periode)],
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
            periode.toLowerCase().replace(/[^a-z0-9]+/g, '-') +
            '.csv';

        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    }
</script>
@endsection