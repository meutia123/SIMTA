@extends('layouts.prodi')

@section('title', 'Rekap Keterlibatan Dosen - SIMTA')
@section('page-label', 'Rekap Keterlibatan Dosen')
@section('page-description', 'Rekap keterlibatan dosen sebagai penguji')

@section('content')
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

<div id="prodi-rekap-print" class="space-y-5">
    <section class="rounded-xl border border-gray-200 bg-white p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold">Rekap Keterlibatan Dosen</h1>
                <p class="mt-1 text-sm text-gray-500">Jumlah mahasiswa pada setiap peran berdasarkan jadwal ujian pada bulan terpilih.</p>
                <p class="mt-1 text-sm font-semibold">Periode: {{ $period['label'] }}</p>
            </div>
            <div class="no-print flex gap-2">
                <a href="{{ route('prodi.rekap-dosen.export', ['periode' => $periode, 'q' => $q]) }}"
                   class="rounded-lg bg-[#841719] px-4 py-2 text-sm font-semibold text-white">Unduh CSV</a>
                <button type="button" onclick="window.print()" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold">
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>

        <form id="filter-rekap-prodi" action="{{ route('prodi.rekap-dosen') }}" method="GET"
              class="no-print mt-4 flex flex-wrap items-end gap-3">
            <div>
                <label for="periode" class="block text-sm font-semibold">Rekap per bulan</label>
                <input id="periode" type="month" name="periode" value="{{ $periode }}"
                       class="mt-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
            </div>
            <div>
                <label for="q" class="block text-sm font-semibold">Cari dosen</label>
                <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Nama dosen"
                       class="mt-2 rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <button class="rounded-lg bg-[#596329] px-4 py-2 text-sm font-semibold text-white">Tampilkan</button>
        </form>
    </section>

    <section class="rounded-xl border border-gray-200 bg-white p-5">
    <div class="mt-5 overflow-x-auto">
        <table class="w-full min-w-[860px] text-left text-sm">
            <thead class="bg-gray-50 text-xs text-gray-600">
                <tr>
                    <th class="p-3">No</th>
                    <th class="p-3">Dosen</th>
                    <th class="p-3">Pembimbing 1</th>
                    <th class="p-3">Pembimbing 2</th>
                    <th class="p-3">Penguji Sempro</th>
                    <th class="p-3">Penguji Sidang</th>
                    <th class="p-3">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($lecturers as $row)
                    <tr>
                        <td class="p-3">{{ $loop->iteration }}</td>
                        <td class="p-3 font-semibold">{{ $row['dosen']->name }}</td>
                        <td class="p-3">{{ $row['pembimbing_1'] }}</td>
                        <td class="p-3">{{ $row['pembimbing_2'] }}</td>
                        <td class="p-3">{{ $row['penguji_sempro'] }}</td>
                        <td class="p-3">{{ $row['penguji_sidang'] }}</td>
                        <td class="p-3 font-semibold">{{ $row['total'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-8 text-center text-gray-500">Belum ada akun dosen yang cocok pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    </section>
</div>

<script>
    document.getElementById('periode').addEventListener('change', function () {
        this.form.requestSubmit();
    });
</script>
@endsection
