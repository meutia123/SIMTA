
@extends('layouts.app')

@section('title', 'Daftar Sidang - SIMTA')
@section('page-label', 'Daftar Sidang/Komprehensif')

@section('content')

<div class="space-y-6">

    {{-- HEADER --}}
    <div class="flex justify-between items-center flex-wrap gap-3">
        <h2 class="text-2xl font-bold">
            Daftar Sidang/Komprehensif
        </h2>

        <div class="flex gap-2 flex-wrap">
            <a href="{{ route('tugas-akhir.ajukan-judul') }}"
               class="bg-gray-200 text-gray-700 px-4 py-2 rounded text-sm font-medium hover:bg-gray-300">
                Ajukan Judul
            </a>

            <a href="{{ route('tugas-akhir.daftar-sempro') }}"
               class="bg-gray-200 text-gray-700 px-4 py-2 rounded text-sm font-medium hover:bg-gray-300">
                Daftar Sempro
            </a>
        </div>
    </div>

    {{-- NOTIFIKASI BERHASIL --}}
    @if(session('success'))
        <div class="bg-green-100 text-green-700 p-4 rounded-lg">
            {{ session('success') }}
        </div>
    @endif
    <p class="text-xs text-gray-500">
        Jadwal Sidang/Komprehensif ditetapkan SEK Prodi melalui sistem eksternal dan ditampilkan di SIMTA setelah informasinya tersedia.
    </p>
    @if($errors->any())
        <div class="bg-red-100 text-red-700 p-4 rounded-lg">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if(!$tugasAkhir)
        <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-800">
            Ajukan judul tugas akhir sebelum mendaftar Sidang.
            <a href="{{ route('tugas-akhir.ajukan-judul') }}" class="font-semibold underline">Ajukan judul</a>
        </div>
    @elseif($tugasAkhir->status !== 'Disetujui')
        <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-800">
            Pendaftaran Sidang/Komprehensif tersedia setelah judul disetujui dan dua pembimbing ditetapkan.
        </div>
    @elseif(!$semproLulus)
        <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-800">
            Sempro terbaru harus selesai dan dinyatakan Lulus oleh Prodi sebelum mendaftar Sidang/Komprehensif.
        </div>
    @elseif(!$adaPendaftaranAktif)
        @if($sidang->first()?->nilaiTervalidasi() && $sidang->first()?->hasil === 'Mengulang')
            <div class="mb-3 rounded-lg border border-orange-200 bg-orange-50 p-4 text-sm text-orange-800">
                Hasil ujian akhir terakhir perlu diulang. Anda dapat mendaftar kembali.
            </div>
        @endif
        @if($sidang->first()?->status === 'perlu_perbaikan_berkas')
            <div class="mb-3 rounded-lg border border-orange-200 bg-orange-50 p-4 text-sm text-orange-800">
                Berkas pendaftaran Sidang perlu diperbaiki. Unggah ulang kelima dokumen untuk diperiksa TU.
                @foreach($sidang->first()->documents->where('status', 'ditolak') as $document)
                    <p class="mt-2"><strong>{{ $document->nama_dokumen }}:</strong> {{ $document->catatan ?: 'Silakan unggah ulang dokumen yang sesuai.' }}</p>
                @endforeach
            </div>
        @endif
        <p class="text-xs text-gray-500">
            Unggah persyaratan untuk validasi TU. Setelah seluruh dokumen disetujui, pendaftaran masuk ke Prodi untuk penetapan jadwal.
        </p>
        <form action="{{ route('tugas-akhir.daftar-sidang.store') }}" method="POST" enctype="multipart/form-data" class="mt-4 rounded-xl border border-gray-200 bg-white p-5">
            @csrf
            <h3 class="font-bold">Dokumen Persyaratan Sidang/Komprehensif</h3>
            <p class="mt-1 text-xs text-gray-500">PDF, DOC, atau DOCX, maksimal 10 MB per dokumen.</p>
            <div class="mt-4 grid gap-3 md:grid-cols-2">
                @foreach(\App\Models\Jadwal::REQUIRED_EXAM_DOCUMENTS as $key => $document)
                    <label class="rounded-lg border border-gray-200 p-3 text-sm font-semibold">
                        {{ $document['nama'] }} <span class="text-red-600">*</span>
                        <input type="file" name="dokumen[{{ $key }}]" accept=".pdf,.doc,.docx" required
                               class="mt-2 block w-full text-xs text-gray-600">
                    </label>
                @endforeach
            </div>
            <button type="submit" class="mt-4 rounded-lg bg-[#841719] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#6f1214]">
                {{ $sidang->first()?->status === 'perlu_perbaikan_berkas' ? 'Kirim Ulang Berkas ke TU' : ($sidang->first()?->nilaiTervalidasi() && $sidang->first()?->hasil === 'Mengulang' ? 'Daftar Ulang Sidang/Komprehensif' : 'Ajukan Pendaftaran Sidang/Komprehensif') }}
            </button>
        </form>
    @endif

    {{-- PROGRES TUGAS AKHIR --}}
    <div class="bg-white rounded-xl border p-6">

        <h3 class="font-bold mb-6">
            Progres Tugas Akhir Saya
        </h3>

        <div class="grid grid-cols-4 text-center gap-2">

            <div>
                <div class="w-10 h-10 mx-auto rounded-full                 {{ $tugasAkhir ? 'bg-green-700 text-white' : 'bg-gray-300 text-black' }} flex items-center justify-center">
                    1
                </div>
                <p class="mt-2 text-sm text-gray-600">
                    Pengajuan Judul
                </p>
            </div>

            <div>
                <div class="w-10 h-10 mx-auto rounded-full {{ $tugasAkhir?->dosen_pembimbing_1 && $tugasAkhir?->dosen_pembimbing_2 ? 'bg-green-700 text-white' : 'bg-gray-300 text-black' }} flex items-center justify-center">
                    2
                </div>
                <p class="mt-2 text-sm text-gray-600">
                    Penetapan Pembimbing
                </p>
            </div>

            <div>
                <div class="w-10 h-10 mx-auto rounded-full {{ $sempro->contains(fn ($item) => $item->status === 'selesai' && $item->nilaiTervalidasi() && $item->hasil === 'Lulus') ? 'bg-green-700 text-white' : 'bg-gray-300 text-black' }} flex items-center justify-center">
                    3
                </div>
                <p class="mt-2 text-sm {{ $sempro->contains(fn ($item) => $item->status === 'selesai' && $item->nilaiTervalidasi() && $item->hasil === 'Lulus') ? 'font-semibold text-green-700' : 'text-gray-600' }}">
                    Seminar Proposal
                </p>
            </div>

            <div>
                <div class="w-10 h-10 mx-auto rounded-full                 {{ $sidang->contains(fn ($item) => in_array($item->status, ['terjadwal', 'selesai'], true)) ? 'bg-green-700 text-white' : 'bg-gray-300 text-black' }} flex items-center justify-center">
                    4
                </div>
                <p class="mt-2 text-sm {{ $sidang->contains(fn ($item) => in_array($item->status, ['terjadwal', 'selesai'], true)) ? 'font-semibold text-green-700' : 'text-gray-600' }}">
                    Sidang/Komprehensif
                </p>
            </div>

        </div>
    </div>

    {{-- DAFTAR SIDANG --}}
    <div class="bg-white rounded-xl border p-6">

        <h3 class="text-lg font-bold mb-4">
            Riwayat Sidang/Komprehensif
        </h3>

        @if($sidang->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b bg-gray-50">
                            <th class="py-3 px-4 text-left font-semibold text-gray-600">No</th>
                            <th class="py-3 px-4 text-left font-semibold text-gray-600">Judul</th>
                            <th class="py-3 px-4 text-left font-semibold text-gray-600">Topik</th>
                            <th class="py-3 px-4 text-left font-semibold text-gray-600">Status</th>
                            <th class="py-3 px-4 text-left font-semibold text-gray-600">Jadwal</th>
                            <th class="py-3 px-4 text-left font-semibold text-gray-600">Hasil</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $no = 1; @endphp
                        @foreach($sidang as $item)
                            <tr class="border-b last:border-0">
                                <td class="py-3 px-4">{{ $no++ }}</td>
                                <td class="py-3 px-4">{{ $item->tugasAkhir?->judul ?? '-' }}</td>
                                <td class="py-3 px-4">{{ $item->tugasAkhir?->topik ?? '-' }}</td>
                                <td class="py-3 px-4">
                                    <span class="px-3 py-1 rounded-full text-xs font-medium
                                        {{ in_array($item->status, ['terjadwal', 'selesai'], true) ? 'bg-green-100 text-green-700' : ($item->status === 'ditolak' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700') }}">
                                        {{ ['menunggu_validasi_tu' => 'Menunggu Validasi TU', 'perlu_perbaikan_berkas' => 'Perlu Perbaikan Berkas', 'menunggu' => 'Menunggu Prodi'][$item->status] ?? ucfirst($item->status) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-gray-500">
                                    {{ $item->waktu?->format('d M Y H:i') ?? 'Menunggu penetapan' }}
                                </td>
                                <td class="py-3 px-4">
                                    @if($item->nilaiTervalidasi())
                                        <span class="font-semibold {{ $item->hasil === 'Lulus' ? 'text-green-700' : 'text-orange-700' }}">
                                            {{ $item->hasil }} ({{ rtrim(rtrim(number_format((float) $item->nilai, 2, '.', ''), '0'), '.') }})
                                        </span>
                                    @elseif($item->status_validasi_nilai === 'menunggu_validasi')
                                        <span class="text-amber-700">Menunggu Validasi Prodi</span>
                                    @elseif($item->status_validasi_nilai === 'dikembalikan')
                                        <span class="text-orange-700">Nilai sedang diperbaiki dosen</span>
                                    @else
                                        <span class="text-gray-500">Belum dicatat</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-8">
                <p class="text-gray-500">
                    Belum ada pendaftaran sidang.
                </p>
            </div>
        @endif

    </div>

    {{-- DETAIL TUGAS AKHIR --}}
    <div class="bg-white rounded-xl border p-6">

        <h3 class="text-lg font-bold mb-4">
            Detail Tugas Akhir
        </h3>

        <table class="w-full">

            <tr class="border-b">
                <td class="py-3 font-semibold">
                    Judul
                </td>
                <td>
                    {{ $tugasAkhir->judul ?? '-' }}
                </td>
            </tr>

            <tr class="border-b">
                <td class="py-3 font-semibold">
                    Topik
                </td>
                <td>
                    {{ $tugasAkhir->topik ?? '-' }}
                </td>
            </tr>

            <tr class="border-b">
                <td class="py-3 font-semibold">
                    Pilihan Pembimbing I
                </td>
                <td>
                    {{ $tugasAkhir?->calonDosen1?->name ?? '-' }}
                </td>
            </tr>

            <tr class="border-b">
                <td class="py-3 font-semibold">
                    Pilihan Pembimbing II
                </td>
                <td>
                    {{ $tugasAkhir?->calonDosen2?->name ?? '-' }}
                </td>
            </tr>

            <tr class="border-b">
                <td class="py-3 font-semibold">Dosen Pembimbing I</td>
                <td>{{ $tugasAkhir?->dosenPembimbing1?->name ?? 'Menunggu penetapan' }}</td>
            </tr>
            <tr class="border-b">
                <td class="py-3 font-semibold">Dosen Pembimbing II</td>
                <td>{{ $tugasAkhir?->dosenPembimbing2?->name ?? 'Menunggu penetapan' }}</td>
            </tr>

            <tr class="border-b">
                <td class="py-3 font-semibold">
                    Status
                </td>
                <td>
                    <span class="rounded px-3 py-1 {{ $tugasAkhir?->status === 'Disetujui' ? 'bg-green-100 text-green-700' : ($tugasAkhir?->status === 'Ditolak' ? 'bg-red-100 text-red-700' : ($tugasAkhir?->status === 'Perlu Perbaikan' ? 'bg-orange-100 text-orange-700' : 'bg-yellow-100 text-yellow-700')) }}">
                        {{ $tugasAkhir->status ?? 'Belum Ada' }}
                    </span>
                </td>
            </tr>

            <tr>
                <td class="py-3 font-semibold">
                    Catatan Prodi
                </td>
                <td>
                    {{ $tugasAkhir?->catatan_prodi ?? '-' }}
                </td>
            </tr>

        </table>

    </div>

</div>

@endsection
