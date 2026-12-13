@extends('layouts.tu')

@section('title', 'Administrasi Dokumen - SIMTA')
@section('page-label', 'Administrasi Dokumen')
@section('page-description', 'Kelola penerbitan SK Pembimbing, SK Tim Penguji, dan Berita Acara Sidang.')

@section('content')
<div class="space-y-5">
    @if(session('success'))
        <div class="rounded-lg bg-green-100 p-4 text-sm text-green-700">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-lg bg-red-100 p-4 text-sm text-red-700">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <section class="flex flex-wrap items-center gap-3">
        <label for="filterJenis" class="text-sm font-semibold">Jenis Dokumen</label>
        <form action="{{ route('tu.administrasi-dokumen') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <select id="filterJenis" name="jenis" class="min-w-40 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm">
                <option value="semua" @selected($filters['jenis'] === 'semua')>Semua Dokumen</option>
                <option value="pembimbing" @selected($filters['jenis'] === 'pembimbing')>SK Pembimbing</option>
                <option value="penguji" @selected($filters['jenis'] === 'penguji')>SK Tim Penguji</option>
                <option value="berita_acara" @selected($filters['jenis'] === 'berita_acara')>Berita Acara Sidang</option>
            </select>
            @if($filters['status'] !== 'semua')
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
            @endif
            @if($filters['q'])
                <input type="hidden" name="q" value="{{ $filters['q'] }}">
            @endif
            <button type="submit" class="rounded-lg bg-[#841719] px-4 py-2 text-sm font-semibold text-white hover:bg-[#6f1214]">
                Tampilkan
            </button>
        </form>
    </section>

    <nav class="flex flex-wrap gap-2" aria-label="Kategori administrasi dokumen">
        @foreach([
            ['label' => 'SK Pembimbing', 'jenis' => 'pembimbing'],
            ['label' => 'SK Tim Penguji', 'jenis' => 'penguji'],
            ['label' => 'Berita Acara Sidang', 'jenis' => 'berita_acara'],
        ] as $tab)
            <a href="{{ route('tu.administrasi-dokumen', ['jenis' => $tab['jenis']]) }}"
               class="rounded-lg border px-4 py-2 text-sm font-semibold {{ $filters['jenis'] === $tab['jenis'] ? 'border-[#841719] bg-[#841719] text-white' : 'border-gray-300 bg-white text-gray-700 hover:border-[#841719]' }}">
                {{ $tab['label'] }}
            </a>
        @endforeach
    </nav>

    @if($filters['jenis'] !== 'berita_acara')
    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <a href="{{ route('tu.administrasi-dokumen', ['status' => 'perlu', 'jenis' => $filters['jenis'], 'q' => $filters['q']]) }}"
           class="flex items-center gap-3 rounded-lg border border-gray-200 bg-white p-4 hover:border-amber-300">
            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-red-100 text-lg text-red-700" aria-hidden="true">▤</span>
            <span>
                <span class="block text-2xl font-bold">{{ $statistics['perlu'] }}</span>
                <span class="block text-xs text-gray-500">Perlu Diproses</span>
            </span>
        </a>
        <a href="{{ route('tu.administrasi-dokumen', ['status' => 'terbit', 'jenis' => $filters['jenis'], 'q' => $filters['q']]) }}"
           class="flex items-center gap-3 rounded-lg border border-gray-200 bg-white p-4 hover:border-green-300">
            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-green-100 text-lg text-green-700" aria-hidden="true">◷</span>
            <span>
                <span class="block text-2xl font-bold">{{ $statistics['terbit'] }}</span>
                <span class="block text-xs text-gray-500">Sudah Terbit</span>
            </span>
        </a>
    </section>
    @else
    @php
        $beritaAcaraTerbit = $beritaAcaraSidang->filter(fn ($sidang) => $sidang->documents->isNotEmpty())->count();
    @endphp
    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <span class="block text-2xl font-bold">{{ $beritaAcaraSidang->count() - $beritaAcaraTerbit }}</span>
            <span class="block text-xs text-gray-500">Belum Diunggah</span>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <span class="block text-2xl font-bold">{{ $beritaAcaraTerbit }}</span>
            <span class="block text-xs text-gray-500">Sudah Tersedia</span>
        </div>
    </section>
    @endif

    @if($filters['jenis'] !== 'berita_acara')
    <section class="overflow-hidden rounded-lg border border-gray-200 bg-white p-4">
        <h2 class="mb-4 text-sm font-bold">SK Pembimbing dan SK Tim Penguji</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="p-3">No</th>
                        <th class="p-3">Mahasiswa</th>
                        <th class="p-3">Jenis Dokumen</th>
                        <th class="whitespace-nowrap p-3">Masuk</th>
                        <th class="p-3">Nomor</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($requests as $request)
                        <tr>
                            <td class="p-3">{{ $loop->iteration }}</td>
                            <td class="p-3 font-semibold">{{ $request['mahasiswa'] }}</td>
                            <td class="p-3">{{ $request['jenis_label'] }}</td>
                            <td class="whitespace-nowrap p-3">{{ $request['requested_at']?->locale('id')->translatedFormat('d M Y') ?? '-' }}</td>
                            <td class="whitespace-nowrap p-3">{{ $request['nomor_sk'] ?: '-' }}</td>
                            <td class="p-3">
                                <span class="inline-flex whitespace-nowrap rounded px-2 py-1 font-semibold {{ $request['status'] === 'terbit' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $request['status'] === 'terbit' ? 'Terbit' : 'Perlu Diproses' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap p-3">
                                @if($request['status'] === 'terbit')
                                    <a href="{{ route('surat-keputusan.download', ['jenis' => $request['jenis'], 'id' => $request['id']]) }}"
                                       class="rounded bg-white px-3 py-1.5 font-semibold text-gray-800 ring-1 ring-gray-300 hover:bg-gray-50">
                                        Unduh
                                    </a>
                                @else
                                    <a href="{{ route('tu.proses-sk', ['jenis' => $request['jenis'], 'id' => $request['id']]) }}"
                                       class="rounded bg-blue-600 px-3 py-1.5 font-semibold text-white hover:bg-blue-700">
                                        Proses SK
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-gray-500">
                                Tidak ada SK yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @endif

    @if(!in_array($filters['jenis'], ['pembimbing', 'penguji'], true))
    <section id="berita-acara" class="overflow-hidden rounded-lg border border-gray-200 bg-white p-4">
        <div class="mb-4">
            <h2 class="text-sm font-bold">Berita Acara Sidang</h2>
            <p class="mt-1 text-xs text-gray-500">Unggah atau perbarui berita acara setelah Sidang/Komprehensif selesai. Dokumen langsung tersedia di halaman Dokumen mahasiswa.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-xs">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="p-3">Mahasiswa</th>
                        <th class="p-3">Judul Tugas Akhir</th>
                        <th class="p-3">Jadwal Sidang</th>
                        <th class="p-3">Berita Acara</th>
                        <th class="p-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($beritaAcaraSidang as $sidang)
                        @php($beritaAcara = $sidang->documents->first())
                        <tr class="align-top">
                            <td class="p-3">
                                <p class="font-semibold">{{ $sidang->mahasiswa->name }}</p>
                                <p class="mt-1 text-gray-500">{{ $sidang->mahasiswa->nim ?: '-' }}</p>
                            </td>
                            <td class="p-3">{{ $sidang->tugasAkhir?->judul ?? '-' }}</td>
                            <td class="p-3">
                                <p>{{ $sidang->waktu?->locale('id')->translatedFormat('d M Y, H.i') ?? '-' }}</p>
                                <p class="mt-1 text-gray-500">{{ $sidang->lokasi ?? '-' }}</p>
                            </td>
                            <td class="p-3">
                                @if($beritaAcara)
                                    <a href="{{ route('tu.dokumen.download', $beritaAcara) }}" class="font-semibold text-[#841719] hover:underline">
                                        Unduh {{ $beritaAcara->file_name }}
                                    </a>
                                @else
                                    <span class="text-amber-700">Belum diunggah</span>
                                @endif
                            </td>
                            <td class="p-3">
                                <form action="{{ route('tu.administrasi-dokumen.berita-acara.store', $sidang) }}" method="POST" enctype="multipart/form-data" class="min-w-64 space-y-2">
                                    @csrf
                                    <label class="block font-semibold">
                                        {{ $beritaAcara ? 'Ganti file (PDF, maks. 10 MB)' : 'Unggah file PDF (maks. 10 MB)' }}
                                        <input type="file" name="file_berita_acara" accept=".pdf,application/pdf" required
                                               class="mt-1 block w-full rounded border border-gray-300 px-2 py-1.5 font-normal">
                                    </label>
                                    <button class="rounded bg-[#841719] px-3 py-1.5 font-semibold text-white">
                                        {{ $beritaAcara ? 'Perbarui Berita Acara' : 'Simpan Berita Acara' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-8 text-center text-gray-500">Belum ada Sidang/Komprehensif yang selesai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @endif

    @if($filters['status'] !== 'semua')
        <a href="{{ route('tu.administrasi-dokumen', ['jenis' => $filters['jenis'], 'q' => $filters['q']]) }}"
           class="inline-block text-sm font-semibold text-[#841719] hover:underline">
            Hapus filter status
        </a>
    @endif
</div>
@endsection
