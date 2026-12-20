@extends('layouts.dosen')

@section('title', 'Input Nilai - SIMTA')
@section('page-label', 'Input Nilai')
@section('page-description', 'Input nilai Sempro dan Sidang mahasiswa')

@section('content')
<section class="rounded-xl border border-gray-200 bg-white p-5">
    <h1 class="text-lg font-bold">Input Nilai</h1>
    <p class="mt-1 text-sm text-gray-500">
        Dosen pembimbing mengisi komponen A, B, C, dan D. Penguji yang bukan pembimbing mengisi komponen A, B, dan C.
        Nilai akhir dihitung setelah seluruh penilaian yang diperlukan terkumpul.
    </p>

    <nav class="mt-5 flex flex-wrap gap-2" aria-label="Filter jenis ujian">
        @foreach(['semua' => 'Semua', 'sempro' => 'Sempro', 'sidang' => 'Sidang / Komprehensif'] as $value => $label)
            <a href="{{ route('dosen.input-nilai', ['jenis' => $value]) }}"
               @class([
                   'rounded-full border px-4 py-2 text-sm font-semibold',
                   'border-[#841719] bg-[#841719] text-white' => $jenis === $value,
                   'border-gray-300 bg-white text-gray-700 hover:border-[#841719]' => $jenis !== $value,
               ])>
                {{ $label }}
            </a>
        @endforeach
    </nav>

    @if(session('success'))
        <div class="mt-4 rounded-lg bg-green-100 p-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif

    <div class="mt-5 overflow-x-auto">
        <table class="w-full min-w-[950px] text-left text-sm">
            <thead class="bg-[#f5f3fb] text-xs text-gray-700">
                <tr>
                    <th class="p-3">No</th>
                    <th class="p-3">Kegiatan</th>
                    <th class="p-3">Mahasiswa</th>
                    <th class="p-3">Tanggal</th>
                    <th class="p-3">Peran Saya</th>
                    <th class="p-3">Nilai Akhir</th>
                    <th class="p-3">Status Penilaian</th>
                    <th class="p-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($jadwal as $item)
                    @php
                        $status = $item->status_validasi_nilai;
                    @endphp
                    <tr>
                        <td class="p-3">{{ $loop->iteration }}</td>
                        <td class="p-3">{{ $item->jenis === 'sidang' ? 'Sidang/Komprehensif' : 'Sempro' }}</td>
                        <td class="p-3">
                            <p class="font-semibold">{{ $item->mahasiswa->name }}</p>
                            <p class="mt-1 text-xs text-gray-500">{{ $item->tugasAkhir?->judul ?? '-' }}</p>
                        </td>
                        <td class="p-3">{{ $item->waktu?->format('j F Y') ?? '-' }}</td>
                        <td class="p-3">{{ $item->peran_dosen }}</td>
                        <td class="p-3 font-semibold">
                            {{ $item->nilai !== null ? number_format((float) $item->nilai, 2, ',', '.') : '-' }}
                        </td>
                        <td class="p-3">
                            @if($status === 'menunggu_validasi')
                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">Menunggu Validasi Prodi</span>
                            @elseif($status === 'dikembalikan')
                                <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">Dikembalikan</span>
                            @elseif($item->nilaiTervalidasi())
                                <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">Tervalidasi</span>
                            @elseif($item->sudah_input_saya)
                                <span class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-800">Sudah Input · Menunggu Penilaian Lain</span>
                            @else
                                <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700">Belum Input</span>
                            @endif
                        </td>
                        <td class="p-3">
                            @if($item->nilaiTervalidasi() || $status === 'menunggu_validasi')
                                <a href="{{ route('dosen.nilai.show', $item) }}"
                                   class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-semibold hover:bg-gray-50">Lihat</a>
                            @else
                                <a href="{{ route('dosen.nilai', $item) }}"
                                   class="rounded-md bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">
                                    @if($status === 'dikembalikan')
                                        Perbaiki Nilai
                                    @elseif($item->sudah_input_saya)
                                        Ubah Penilaian
                                    @else
                                        Input Nilai
                                    @endif
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="p-8 text-center text-gray-500">Belum ada ujian selesai yang perlu dinilai.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<p class="mt-4 rounded-lg bg-[#f5f3fb] px-4 py-3 text-xs text-gray-500">
    Nilai akhir akan dikirim ke Prodi untuk divalidasi setelah nilai seluruh penguji yang hadir, termasuk pembimbing, terkumpul.
</p>
@endsection
