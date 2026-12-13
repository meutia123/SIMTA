@extends('layouts.prodi')

@section('title', 'Rekap Keterlibatan Dosen - SIMTA')
@section('page-label', 'Rekap Keterlibatan Dosen')
@section('page-description', 'Rekap bimbingan dan keterlibatan sebagai penguji')

@section('content')
<div class="space-y-5">
    <section class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-wrap items-end gap-3">
            <form action="{{ route('prodi.rekap-dosen') }}" method="GET" class="w-full max-w-xs">
                <label for="periode" class="block text-sm font-semibold">Periode</label>
                <select id="periode" name="periode" onchange="this.form.submit()"
                        class="mt-2 w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm">
                    @forelse($periods as $value => $label)
                        <option value="{{ $value }}" {{ $periode === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @empty
                        <option value="">Semua Periode</option>
                    @endforelse
                </select>
                @if($q !== '')
                    <input type="hidden" name="q" value="{{ $q }}">
                @endif
            </form>
            <form action="{{ route('prodi.rekap-dosen') }}" method="GET" class="flex gap-2">
                @if($periode)
                    <input type="hidden" name="periode" value="{{ $periode }}">
                @endif
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama dosen"
                       aria-label="Cari dosen"
                       class="w-56 rounded-md border border-gray-300 bg-white px-3 py-2 text-sm">
                <button class="rounded-md bg-[#596329] px-4 py-2 text-sm font-semibold text-white">Cari</button>
            </form>
        </div>

        <a href="{{ route('prodi.rekap-dosen.export', array_filter(['periode' => $periode, 'q' => $q], fn ($value) => $value !== null && $value !== '')) }}"
           class="inline-flex items-center gap-2 rounded-md bg-[#841719] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#681315]">
            <span aria-hidden="true">⬇</span> Unduh Laporan
        </a>
    </section>

    <section class="rounded-xl border border-gray-200 bg-white p-5">
        <div>
        <h1 class="text-lg font-bold">Rekap Keterlibatan Dosen</h1>
        <p class="mt-1 text-sm text-gray-500">Jumlah mahasiswa pada setiap peran dosen berdasarkan data tugas akhir dan penugasan ujian.</p>
        @if($periode)
            <p class="mt-1 text-xs text-gray-500">Periode terpilih: {{ $periods[$periode] }}</p>
        @endif
        </div>
    <div class="mt-5 overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-gray-50 text-xs text-gray-600">
                <tr>
                    <th class="p-3">No</th>
                    <th class="p-3">Dosen</th>
                    <th class="p-3">Pembimbing 1</th>
                    <th class="p-3">Pembimbing 2</th>
                    <th class="p-3">Penguji Sempro</th>
                    <th class="p-3">Penguji Sidang/Komprehensif</th>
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
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-8 text-center text-gray-500">Belum ada akun dosen.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
</div>
@endsection
