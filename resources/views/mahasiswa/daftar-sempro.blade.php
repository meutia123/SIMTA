
@extends('layouts.app')

@section('title', 'Daftar Sempro - SIMTA')
@section('page-label', 'Daftar Seminar Proposal (Sempro)')

@section('content')

<div class="space-y-6">

    {{-- HEADER --}}
    <div class="flex justify-between items-center flex-wrap gap-3">
        <h2 class="text-2xl font-bold">
            Daftar Sempro
        </h2>

        <div class="flex gap-2 flex-wrap">
            <a href="{{ route('tugas-akhir.ajukan-judul') }}"
               class="bg-gray-200 text-gray-700 px-4 py-2 rounded text-sm font-medium hover:bg-gray-300">
                Ajukan Judul
            </a>

            <a href="{{ route('tugas-akhir.daftar-sidang') }}"
               class="bg-gray-200 text-gray-700 px-4 py-2 rounded text-sm font-medium hover:bg-gray-300">
                Daftar Sidang
            </a>
        </div>
    </div>

    {{-- NOTIFIKASI BERHASIL --}}
    @if(session('success'))
        <div class="bg-green-100 text-green-700 p-4 rounded-lg">
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="bg-red-100 text-red-700 p-4 rounded-lg">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if(!$tugasAkhir)
        <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-800">
            Ajukan judul tugas akhir sebelum mendaftar Seminar Proposal.
            <a href="{{ route('tugas-akhir.ajukan-judul') }}" class="font-semibold underline">Ajukan judul</a>
        </div>
    @elseif($tugasAkhir->status !== 'Disetujui')
        <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-800">
            Pendaftaran Sempro tersedia setelah judul disetujui dan dua pembimbing ditetapkan. Status saat ini: {{ $tugasAkhir->status }}.
        </div>
    @elseif($awaitingRepeatApproval)
        <div class="rounded-lg border border-orange-200 bg-orange-50 p-4 text-sm text-orange-800">
            Hasil Sempro terakhir belum lulus. Lanjutkan bimbingan dan minta persetujuan salah satu dosen pembimbing melalui SIMTA sebelum mendaftar ulang.
        </div>
    @elseif(!$adaPendaftaranAktif)
        @if($sempro->first()?->nilaiTervalidasi() && $sempro->first()?->hasil === 'Mengulang')
            <div class="mb-3 rounded-lg border border-orange-200 bg-orange-50 p-4 text-sm text-orange-800">
                Persetujuan pembimbing sudah tercatat. Anda dapat mendaftar ulang Sempro.
            </div>
        @endif
        @if($sempro->first()?->status === 'perlu_perbaikan_berkas')
            <div class="mb-3 rounded-lg border border-orange-200 bg-orange-50 p-4 text-sm text-orange-800">
                Berkas pendaftaran Sempro perlu diperbaiki. Unggah ulang kelima dokumen untuk diperiksa TU.
                @foreach($sempro->first()->documents->where('status', 'ditolak') as $document)
                    <p class="mt-2"><strong>{{ $document->nama_dokumen }}:</strong> {{ $document->catatan ?: 'Silakan unggah ulang dokumen yang sesuai.' }}</p>
                @endforeach
            </div>
        @endif
        <p class="text-xs text-gray-500">
            Unggah persyaratan untuk validasi TU. Setelah seluruh dokumen disetujui, pendaftaran masuk ke Prodi untuk penetapan jadwal.
        </p>
        <form action="{{ route('tugas-akhir.daftar-sempro.store') }}" method="POST" enctype="multipart/form-data" class="mt-4 rounded-xl border border-gray-200 bg-white p-5">
            @csrf
            <h3 class="font-bold">Dokumen Persyaratan Sempro</h3>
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
                {{ $sempro->first()?->status === 'perlu_perbaikan_berkas' ? 'Kirim Ulang Berkas ke TU' : ($sempro->first()?->nilaiTervalidasi() && $sempro->first()?->hasil === 'Mengulang' ? 'Daftar Ulang Sempro' : 'Ajukan Pendaftaran Sempro') }}
            </button>
        </form>
    @endif

    <section class="rounded-xl border border-blue-100 bg-white p-5 shadow-sm">
        <div>
            <h3 class="text-lg font-bold">Panduan Prosedur Seminar Proposal</h3>
            <p class="mt-1 text-sm text-gray-600">
                Selain lima dokumen pendaftaran yang divalidasi TU di SIMTA, ikuti juga prosedur resmi Prodi Sistem Informasi berikut.
            </p>
        </div>

        <div class="mt-4 grid gap-4 lg:grid-cols-3">
            <div class="rounded-lg bg-gray-50 p-4">
                <h4 class="font-semibold text-[#841719]">Sebelum Seminar</h4>
                <ul class="mt-2 list-disc space-y-2 pl-5 text-sm text-gray-700">
                    <li>Periksa jadwal dan dokumen Kesediaan Menguji, Undangan, SK, serta Berita Acara melalui halaman <a href="{{ route('dokumen') }}" class="font-semibold underline">Dokumen SIMTA</a> dan tautan Data Skripsi resmi Prodi. Jika Kesediaan Menguji belum tersedia paling lambat H-4, hubungi Bagian Akademik Fakultas.</li>
                    <li>Hubungi tim penguji dan serahkan draft proposal. Bentuk cetak (hard file) menjadi pilihan default.</li>
                    <li>Kirim soft file berkas seminar kepada Sekretaris Prodi untuk divalidasi. Setelah dinyatakan valid, cetak berkas dan letakkan di meja Sekretaris dalam map yang disediakan.</li>
                    <li>Siapkan slide presentasi dan QR Code yang menuju draft proposal.</li>
                </ul>
            </div>

            <div class="rounded-lg bg-gray-50 p-4">
                <h4 class="font-semibold text-[#841719]">Saat dan Setelah Seminar</h4>
                <ul class="mt-2 list-disc space-y-2 pl-5 text-sm text-gray-700">
                    <li>Informasikan lokasi seminar kepada seluruh penguji.</li>
                    <li>Tampilkan QR Code pada halaman awal slide dan cetak untuk ditempel di pintu ruang seminar.</li>
                    <li>Setelah seminar, ambil kembali QR Code dan pastikan ruang ditinggalkan bersih serta rapi.</li>
                </ul>
            </div>

            <div class="rounded-lg bg-gray-50 p-4">
                <h4 class="font-semibold text-[#841719]">Tindak Lanjut Hasil</h4>
                <ul class="mt-2 list-disc space-y-2 pl-5 text-sm text-gray-700">
                    <li>Jika lulus, daftarkan judul skripsi melalui SIAKAD dan lanjutkan penelitian serta bimbingan.</li>
                    <li>Jika belum lulus, lanjutkan bimbingan. Pendaftaran ulang Sempro di SIMTA terbuka setelah salah satu dosen pembimbing menyetujui.</li>
                </ul>
            </div>
        </div>
    </section>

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
                <div class="w-10 h-10 mx-auto rounded-full                                 {{ $sempro->contains(fn ($item) => in_array($item->status, ['terjadwal', 'selesai'], true)) ? 'bg-green-700 text-white' : 'bg-gray-300 text-black' }} flex items-center justify-center">
                    3
                </div>
                <p class="mt-2 text-sm {{ $sempro->contains(fn ($item) => in_array($item->status, ['terjadwal', 'selesai'], true)) ? 'font-semibold text-green-700' : 'text-gray-600' }}">
                    Seminar Proposal
                </p>
            </div>

            <div>
                <div class="w-10 h-10 mx-auto rounded-full bg-gray-300 text-black flex items-center justify-center">
                    4
                </div>
                <p class="mt-2 text-sm text-gray-600">
                    Sidang
                </p>
            </div>

        </div>
    </div>

    {{-- DAFTAR SEPRO --}}
    <div class="bg-white rounded-xl border p-6">

        <h3 class="text-lg font-bold mb-4">
            Riwayat Seminar Proposal
        </h3>

        @if($sempro->count() > 0)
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
                        @foreach($sempro as $item)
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
                    Belum ada pendaftaran seminar proposal.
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
