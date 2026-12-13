@extends('layouts.prodi')

@section('title', 'Penjadwalan ' . $jenisLabel . ' - SIMTA')
@section('page-label', 'Penjadwalan Sekretaris Prodi')
@section('page-description', 'Atur waktu dan lokasi setelah tim penguji ditetapkan.')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <a href="{{ route($jenis === 'sempro' ? 'prodi.sempro' : 'prodi.sidang') }}" class="inline-flex rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold">
        ← Kembali ke {{ $jenis === 'sempro' ? 'Kelola Sempro' : 'Kelola Sidang' }}
    </a>

    @if(session('success'))
        <div class="rounded-lg bg-green-100 p-4 text-sm text-green-700">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-lg bg-red-100 p-4 text-sm text-red-700">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <section class="rounded-xl border border-gray-200 bg-white p-6">
        <div class="border-b border-gray-100 pb-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#596329]">Sistem Penjadwalan {{ $jenisLabel }}</p>
            <h1 class="mt-1 text-xl font-bold">{{ $jadwal->mahasiswa->name }}</h1>
            <p class="mt-1 text-sm text-gray-600">{{ $jadwal->tugasAkhir?->judul ?? 'Judul tugas akhir tidak tersedia' }}</p>
        </div>

        <div class="mt-4 rounded-lg bg-gray-50 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Tim Penguji yang Ditetapkan Prodi</p>
            <ul class="mt-2 list-inside list-disc text-sm text-gray-800">
                @foreach($jadwal->penguji as $penguji)
                    <li>{{ $penguji->name }}</li>
                @endforeach
            </ul>
            @if($jadwal->penguji->isEmpty())
                <p class="mt-2 text-sm text-gray-800">{{ $jadwal->dosen_penguji }}</p>
            @endif
        </div>

        <form action="{{ route($jenis === 'sempro' ? 'prodi.sempro.penjadwalan.store' : 'prodi.sidang.penjadwalan.store', $jadwal) }}" method="POST" class="mt-5 space-y-4">
            @csrf
            @method('PUT')
            <label class="block text-sm font-semibold">
                Tanggal dan waktu {{ $jenisLabel }}
                <input type="datetime-local" name="waktu" required min="{{ now()->format('Y-m-d\TH:i') }}"
                       value="{{ old('waktu', $jadwal->waktu?->format('Y-m-d\TH:i')) }}"
                       class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 font-normal">
            </label>
            <label class="block text-sm font-semibold">
                Lokasi
                <input type="text" name="lokasi" required maxlength="255" value="{{ old('lokasi', $jadwal->lokasi) }}"
                       placeholder="Contoh: Ruang Seminar 1"
                       class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 font-normal">
            </label>

            <div class="rounded-lg border border-blue-100 bg-blue-50 p-3 text-sm text-blue-800">
                Setelah disimpan, jadwal menjadi sumber informasi di SIMTA dan dapat dilihat mahasiswa serta dosen penguji pada halaman Jadwal masing-masing.
            </div>
            <button type="submit" class="rounded-lg bg-[#841719] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#6f1214]">
                Simpan dan Bagikan Jadwal
            </button>
        </form>
    </section>
</div>
@endsection
