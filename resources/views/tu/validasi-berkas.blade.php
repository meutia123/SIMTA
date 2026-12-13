
@extends('layouts.tu')

@section('title', 'Validasi Berkas - SIMTA')
@section('page-label', 'Validasi Berkas Persyaratan')
@section('page-description', 'Periksa dan validasi kelengkapan dokumen mahasiswa untuk Sempro dan Sidang')

@section('content')
<div class="space-y-4">

    @if(session('success'))
        <div class="rounded-lg bg-green-100 p-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg bg-red-100 p-3 text-sm text-red-700">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-[minmax(280px,0.85fr)_minmax(0,1.6fr)] gap-3 items-start">

        {{-- PANEL KIRI: DAFTAR PENGAJUAN --}}
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-2 bg-[#841719] px-4 py-4 text-white">
                <h2 class="font-semibold">Daftar Pengajuan</h2>

                <form method="GET" action="{{ route('tu.validasi-berkas') }}">
                    <input type="hidden" name="q" value="{{ $filters['q'] }}">
                    <select name="jenis" onchange="this.form.submit()"
                            class="rounded-full border border-white bg-white px-3 py-2 text-xs font-semibold text-gray-800">
                        <option value="semua" {{ $filters['jenis'] === 'semua' ? 'selected' : '' }}>Semua</option>
                        <option value="sempro" {{ $filters['jenis'] === 'sempro' ? 'selected' : '' }}>Sempro</option>
                        <option value="sidang" {{ $filters['jenis'] === 'sidang' ? 'selected' : '' }}>Sidang</option>
                    </select>
                </form>
            </div>

            <div class="border-b border-gray-100 p-3">
                <form method="GET" action="{{ route('tu.validasi-berkas') }}" class="flex gap-2">
                    <input type="hidden" name="jenis" value="{{ $filters['jenis'] }}">
                    <input type="search" name="q" value="{{ $filters['q'] }}"
                           placeholder="Cari nama atau NIM mahasiswa..."
                           class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-[#841719] focus:outline-none">
                    <button type="submit"
                            class="rounded-lg bg-[#596329] px-3 py-2 text-sm font-semibold text-white">
                        Cari
                    </button>
                </form>
            </div>

            <div class="max-h-[680px] overflow-y-auto p-2">
                @forelse($pengajuan as $index => $item)
                    <button type="button"
                            onclick="pilihPengajuan({{ $index }})"
                            id="pilihan-{{ $index }}"
                            class="pilihan-pengajuan mb-1 flex w-full items-center gap-3 rounded-xl border border-transparent p-3 text-left transition hover:bg-[#f8eeee] {{ $index === 0 ? 'bg-[#f6e5e5] border-[#efd0d0]' : 'bg-white' }}">

                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gray-200 text-gray-500">
                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm0 2c-4.2 0-7.5 2.2-7.5 5v2h15v-2c0-2.8-3.3-5-7.5-5Z"/>
                            </svg>
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-gray-900">
                                {{ $item->mahasiswa->name ?? 'Mahasiswa' }}
                            </p>
                            <p class="text-xs text-gray-500">
                                {{ $item->mahasiswa->nim ?? '-' }}
                            </p>
                        </div>

                        <span class="text-xs font-semibold text-[#841719]">
                            {{ strtoupper($item->jenis) }}
                        </span>
                        <span class="text-xl text-gray-500">›</span>
                    </button>
                @empty
                    <div class="px-4 py-12 text-center">
                        <p class="font-semibold text-gray-700">Belum Ada Pengajuan</p>
                        <p class="mt-2 text-sm text-gray-500">
                            Belum ada pengajuan Sempro atau Sidang yang memiliki dokumen mahasiswa.
                        </p>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- PANEL KANAN: DETAIL PENGAJUAN --}}
        <section class="min-w-0">
            @forelse($pengajuan as $index => $item)
                @php
                    $dokumen = $item->dokumen_validasi;
                    $jumlahDokumen = $dokumen->count();
                    $semuaDisetujui = $jumlahDokumen > 0
                        && $dokumen->every(fn($doc) => $doc->status === 'diverifikasi');
                    $adaPenolakan = $dokumen->contains(fn($doc) => $doc->status === 'ditolak');
                @endphp

                <div id="detail-{{ $index }}"
                     class="detail-pengajuan {{ $index === 0 ? '' : 'hidden' }} overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

                    {{-- IDENTITAS MAHASISWA --}}
                    <div class="flex items-center gap-4 bg-[#841719] px-5 py-5 text-white">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-gray-200 text-gray-500">
                            <svg class="h-9 w-9" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm0 2c-4.2 0-7.5 2.2-7.5 5v2h15v-2c0-2.8-3.3-5-7.5-5Z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h2 class="font-bold text-lg">
                                {{ $item->mahasiswa->name ?? 'Mahasiswa' }}
                            </h2>
                            <p class="text-sm text-red-100">
                                NIM. {{ $item->mahasiswa->nim ?? '-' }}
                                <span class="mx-1">•</span>
                                {{ ucfirst($item->jenis) }}
                            </p>
                            <p class="mt-1 text-xs text-red-100">
                                {{ $item->tugasAkhir->judul ?? '-' }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-3 p-3 sm:p-4">

                        {{-- JUDUL DETAIL --}}
                        <div class="rounded-lg bg-[#f6e3e3] px-4 py-3 font-semibold text-[#841719]">
                            Detail Persyaratan
                        </div>

                        {{-- DOKUMEN --}}
                        @forelse($dokumen as $document)
                            @php
                                $statusLabel = [
                                    'diupload' => 'Menunggu Validasi',
                                    'diverifikasi' => 'Disetujui',
                                    'ditolak' => 'Ditolak',
                                ][$document->status] ?? ucfirst($document->status);

                                $statusClass = [
                                    'diupload' => 'bg-gray-100 text-gray-700',
                                    'diverifikasi' => 'bg-green-100 text-green-700',
                                    'ditolak' => 'bg-red-100 text-red-700',
                                ][$document->status] ?? 'bg-gray-100 text-gray-700';
                            @endphp

                            <div class="rounded-lg border border-gray-100 p-3">
                                <div class="flex flex-wrap items-center gap-3">
                                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-[#f8e8e8] text-[#a51d2d]">
                                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path d="M6 2.75h8l5 5V21H6a2 2 0 0 1-2-2V4.75a2 2 0 0 1 2-2Z"/>
                                            <path d="M14 2.75v5h5M8 13h8M8 17h8"/>
                                        </svg>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-bold text-gray-900">
                                            {{ $document->nama_dokumen }}
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            {{ $document->jenis_dokumen }}
                                        </p>
                                    </div>

                                    <span class="rounded-full px-3 py-2 text-xs font-semibold {{ $statusClass }}">
                                        {{ $statusLabel }}
                                    </span>

                                    <a href="{{ route('tu.dokumen.download', $document) }}"
                                       target="_blank"
                                       class="rounded-lg border border-[#d9aeb0] px-3 py-2 text-xs font-semibold text-[#841719] hover:bg-[#f8e8e8]">
                                        Lihat Dokumen
                                    </a>
                                </div>

                                @if($document->status === 'ditolak' && $document->catatan)
                                    <div class="mt-3 rounded-lg bg-red-50 p-3 text-xs text-red-700">
                                        <strong>Catatan:</strong> {{ $document->catatan }}
                                    </div>
                                @endif

                                {{-- FORM VALIDASI PER DOKUMEN --}}
                                <details class="mt-3 border-t border-gray-100 pt-3">
                                    <summary class="cursor-pointer text-xs font-semibold text-[#841719]">
                                        Ubah Status Validasi
                                    </summary>

                                    <form action="{{ route('tu.validasi-berkas.update', $document) }}"
                                          method="POST" class="mt-3 space-y-3">
                                        @csrf
                                        @method('PUT')

                                        <div>
                                            <label class="mb-1 block text-xs font-semibold text-gray-700">
                                                Status
                                            </label>
                                            <select name="status" required
                                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                                                <option value="diverifikasi" {{ $document->status === 'diverifikasi' ? 'selected' : '' }}>
                                                    Disetujui
                                                </option>
                                                <option value="ditolak" {{ $document->status === 'ditolak' ? 'selected' : '' }}>
                                                    Ditolak
                                                </option>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="mb-1 block text-xs font-semibold text-gray-700">
                                                Alasan Penolakan
                                            </label>
                                            <textarea name="catatan" rows="2" maxlength="1000"
                                                      placeholder="Wajib diisi jika dokumen ditolak..."
                                                      class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ $document->status === 'ditolak' ? $document->catatan : '' }}</textarea>
                                        </div>

                                        <div class="flex justify-end">
                                            <button type="submit"
                                                    onclick="return confirm('Simpan hasil validasi dokumen ini?')"
                                                    class="rounded-lg bg-[#841719] px-4 py-2 text-xs font-semibold text-white hover:bg-[#681315]">
                                                Simpan Validasi
                                            </button>
                                        </div>
                                    </form>
                                </details>
                            </div>
                        @empty
                            <div class="rounded-lg bg-gray-50 p-8 text-center text-sm text-gray-500">
                                Belum ada dokumen mahasiswa untuk pengajuan ini.
                            </div>
                        @endforelse

                        {{-- STATUS KESELURUHAN --}}
                        <div class="rounded-lg border border-[#f0d4d6] bg-[#f9e7e8] p-4">
                            <p class="font-semibold text-gray-900">Status Validasi Keseluruhan</p>
                            <p class="mt-1 text-sm text-gray-700">
                                @if($jumlahDokumen === 0)
                                    Belum ada dokumen yang dapat divalidasi.
                                @elseif($semuaDisetujui)
                                    Semua dokumen yang tersedia telah disetujui.
                                @elseif($adaPenolakan)
                                    Terdapat dokumen yang ditolak dan perlu diperbaiki.
                                @else
                                    Menunggu penyelesaian validasi semua dokumen.
                                @endif
                            </p>
                        </div>

                    </div>
                </div>
            @empty
                <div class="flex min-h-[300px] items-center justify-center rounded-xl border border-gray-200 bg-white p-8 text-center">
                    <div>
                        <p class="font-semibold text-gray-700">Belum Ada Pengajuan</p>
                        <p class="mt-2 text-sm text-gray-500">
                            Detail pengajuan mahasiswa akan tampil di sini.
                        </p>
                    </div>
                </div>
            @endforelse
        </section>
    </div>
</div>

<script>
    function pilihPengajuan(index) {
        document.querySelectorAll('.detail-pengajuan').forEach(function (detail) {
            detail.classList.add('hidden');
        });

        document.querySelectorAll('.pilihan-pengajuan').forEach(function (pilihan) {
            pilihan.classList.remove('bg-[#f6e5e5]', 'border-[#efd0d0]');
            pilihan.classList.add('bg-white');
        });

        const detailAktif = document.getElementById('detail-' + index);
        const pilihanAktif = document.getElementById('pilihan-' + index);

        if (detailAktif) detailAktif.classList.remove('hidden');

        if (pilihanAktif) {
            pilihanAktif.classList.remove('bg-white');
            pilihanAktif.classList.add('bg-[#f6e5e5]', 'border-[#efd0d0]');
        }
    }
</script>
@endsection
