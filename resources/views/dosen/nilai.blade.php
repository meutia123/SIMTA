@extends('layouts.dosen')

@section('title', 'Input Nilai - SIMTA')
@section('page-label', 'Input Nilai Ujian')

@section('content')
<div class="space-y-5">
    <a href="{{ route('dosen.input-nilai') }}" class="inline-flex rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700">
        ← Kembali
    </a>

    @if($errors->any())
        <div class="rounded-lg bg-red-100 p-4 text-sm text-red-700">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    @if($jadwal->status_validasi_nilai === 'dikembalikan')
        <div class="rounded-lg border border-orange-200 bg-orange-50 p-4 text-sm text-orange-800">
            <p class="font-semibold">Nilai dikembalikan oleh Prodi.</p>
            <p class="mt-1">{{ $jadwal->catatan_validasi_nilai }}</p>
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-[1.4fr_0.9fr]">
        <section class="rounded-xl border border-gray-200 bg-white p-5">
            <h1 class="text-lg font-bold">{{ $readOnly ? 'Detail Nilai' : 'Input Nilai' }} {{ $jadwal->jenis === 'sidang' ? 'Sidang/Komprehensif' : 'Sempro' }}</h1>
            <form action="{{ route('dosen.nilai.store', $jadwal) }}" method="POST" class="mt-6 space-y-4">
                @csrf
                @foreach([
                    'nilai_presentasi' => 'Presentasi (0-100)',
                    'nilai_naskah' => 'Naskah / Laporan (0-100)',
                    'nilai_penguasaan' => 'Penguasaan Materi (0-100)',
                ] as $field => $label)
                    <label class="block text-sm font-semibold">
                        {{ $label }}
                        <input type="number" name="{{ $field }}" min="0" max="100" step="0.01" required
                               value="{{ old($field, $jadwal->{$field}) }}"
                               @if($readOnly) disabled @endif
                               class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 font-normal disabled:bg-gray-50">
                    </label>
                @endforeach

                <p class="border-b border-gray-200 pb-3 text-sm font-semibold">
                    Nilai Akhir
                    <span class="float-right">{{ $jadwal->nilai !== null ? number_format((float) $jadwal->nilai, 2, ',', '.') : '-' }}</span>
                </p>
                <label class="block text-sm font-semibold">
                    Keterangan
                    <select name="hasil" required @if($readOnly) disabled @endif
                            class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 font-normal disabled:bg-gray-50">
                        <option value="">Pilih keterangan</option>
                        @foreach(['Lulus', 'Mengulang'] as $hasil)
                            <option value="{{ $hasil }}" {{ old('hasil', $jadwal->hasil) === $hasil ? 'selected' : '' }}>{{ $hasil }}</option>
                        @endforeach
                    </select>
                </label>
                @if(!$readOnly)
                    <p class="text-xs text-gray-500">
                        Nilai akhir adalah rata-rata tiga komponen. Nilai akan menunggu validasi Prodi.
                    </p>
                    <button class="rounded-lg bg-[#841719] px-5 py-2.5 text-sm font-semibold text-white">
                        Simpan Nilai
                    </button>
                @endif
            </form>
        </section>

        <aside class="h-fit rounded-xl border border-gray-200 bg-white p-5">
            <h2 class="font-bold">Data Penilaian</h2>
            <dl class="mt-4 divide-y divide-gray-200 text-sm">
                <div class="grid grid-cols-[0.8fr_1.2fr] gap-3 py-3"><dt>Mahasiswa</dt><dd class="font-medium">{{ $jadwal->mahasiswa->name }}</dd></div>
                <div class="grid grid-cols-[0.8fr_1.2fr] gap-3 py-3"><dt>Kegiatan</dt><dd class="font-medium">{{ $jadwal->jenis === 'sidang' ? 'Sidang/Komprehensif' : 'Sempro' }}</dd></div>
                <div class="grid grid-cols-[0.8fr_1.2fr] gap-3 py-3"><dt>Tanggal</dt><dd class="font-medium">{{ $jadwal->waktu?->format('j M Y') ?? '-' }}</dd></div>
                <div class="grid grid-cols-[0.8fr_1.2fr] gap-3 py-3">
                    <dt>Peran Saya</dt>
                    <dd class="font-medium">
                        @if((int) $jadwal->tugasAkhir?->dosen_pembimbing_1 === (int) Auth::id())
                            Pembimbing I
                        @elseif((int) $jadwal->tugasAkhir?->dosen_pembimbing_2 === (int) Auth::id())
                            Pembimbing II
                        @else
                            Penguji
                        @endif
                    </dd>
                </div>
                <div class="grid grid-cols-[0.8fr_1.2fr] gap-3 py-3">
                    <dt>Status</dt>
                    <dd class="font-medium">
                        @if($jadwal->status_validasi_nilai === 'tervalidasi' || $jadwal->nilaiTervalidasi())
                            Tervalidasi
                        @elseif($jadwal->status_validasi_nilai === 'dikembalikan')
                            Dikembalikan
                        @elseif($jadwal->status_validasi_nilai === 'menunggu_validasi')
                            Menunggu Validasi
                        @else
                            Belum Dinilai
                        @endif
                    </dd>
                </div>
            </dl>
        </aside>
    </div>
</div>
@endsection
