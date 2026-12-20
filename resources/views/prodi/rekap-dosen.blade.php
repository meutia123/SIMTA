@extends('layouts.prodi')

@section('title', 'Rekap Keterlibatan Dosen - SIMTA')
@section('page-label', 'Rekap Keterlibatan Dosen')
@section('page-description', 'Rekap bimbingan dan keterlibatan sebagai penguji')

@section('content')
@php
    $monthValue = $period['type'] === 'bulan'
        ? $period['value']
        : $period['value'].'-'.now()->format('m');
    $yearValue = $period['type'] === 'tahun'
        ? $period['value']
        : substr($period['value'], 0, 4);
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

        #prodi-rekap-print,
        #prodi-rekap-print * {
            visibility: visible;
        }

        #prodi-rekap-print {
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

<section id="prodi-rekap-print" class="rounded-xl border border-gray-200 bg-white p-5">
    <div>
        <h1 class="text-lg font-bold">Rekap Keterlibatan Dosen</h1>
        <p class="mt-1 text-sm text-gray-500">Jumlah mahasiswa bimbingan dan penugasan penguji yang tercatat di SIMTA.</p>
        <p class="mt-1 text-sm font-semibold">Periode: {{ $period['label'] }}</p>
    </div>

    <div class="no-print mt-4 flex flex-wrap items-end justify-between gap-3">
        <form id="filter-periode-prodi" action="{{ route('prodi.rekap-dosen') }}" method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="tipe_periode" class="block text-sm font-semibold">Periode</label>
                <select id="tipe_periode" name="tipe_periode" class="mt-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                    <option value="bulan" @selected($period['type'] === 'bulan')>Per bulan</option>
                    <option value="tahun" @selected($period['type'] === 'tahun')>Per tahun</option>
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

        <div class="flex flex-wrap gap-2">
            <a
                href="{{ route('prodi.rekap-dosen.export', ['tipe_periode' => $period['type'], 'periode' => $period['value']]) }}"
                class="rounded-lg bg-[#841719] px-4 py-2 text-sm font-semibold text-white"
            >
                Unduh CSV
            </a>
            <button type="button" onclick="window.print()" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <div class="mt-5 overflow-x-auto">
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead class="bg-gray-50 text-xs text-gray-600">
                <tr>
                    <th class="p-3">No</th>
                    <th class="p-3">Dosen</th>
                    <th class="p-3">Mahasiswa Bimbingan</th>
                    <th class="p-3">Penguji Sempro</th>
                    <th class="p-3">Penguji Sidang/Komprehensif</th>
                    <th class="p-3">Total Keterlibatan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($lecturers as $row)
                    <tr>
                        <td class="p-3">{{ $loop->iteration }}</td>
                        <td class="p-3 font-semibold">{{ $row['dosen']->name }}</td>
                        <td class="p-3">{{ $row['mahasiswa_bimbingan'] }}</td>
                        <td class="p-3">{{ $row['penguji_sempro'] }}</td>
                        <td class="p-3">{{ $row['penguji_sidang'] }}</td>
                        <td class="p-3 font-semibold">
                            {{ $row['mahasiswa_bimbingan'] + $row['penguji_sempro'] + $row['penguji_sidang'] }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-8 text-center text-gray-500">Belum ada akun dosen.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<script>
    const tipePeriode = document.getElementById('tipe_periode');
    const inputBulan = document.getElementById('periode-bulan');
    const inputTahun = document.getElementById('periode-tahun');

    tipePeriode.addEventListener('change', function () {
        const tahunan = this.value === 'tahun';
        inputBulan.hidden = tahunan;
        inputBulan.disabled = tahunan;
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
