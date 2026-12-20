@extends('layouts.prodi')

@section('title', 'Periksa Nilai - SIMTA')
@section('page-label', 'Periksa Nilai')
@section('page-description', 'Validasi nilai Sempro dan Sidang dari dosen')

@section('content')
<div class="space-y-5">
    @if(session('success'))
        <div class="rounded-lg bg-green-100 p-4 text-sm text-green-700">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-lg bg-red-100 p-4 text-sm text-red-700">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <a href="{{ route('prodi.validasi-nilai') }}" class="inline-flex rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700">
        ← Kembali
    </a>

    @php
        $penilaianPenguji = $jadwal->penilaians->filter(
            fn ($item) => $item->dosen && (
                $jadwal->isPenguji($item->dosen) || $jadwal->isPembimbing($item->dosen)
            )
        );
        $penilaianPembimbing = $jadwal->penilaians->filter(
            fn ($item) => $item->dosen && $jadwal->isPembimbing($item->dosen)
        );
        $nilaiA = $penilaianPenguji->whereNotNull('nilai_sistematika')->avg('nilai_sistematika');
        $nilaiB = $penilaianPenguji->whereNotNull('nilai_konten')->avg('nilai_konten');
        $nilaiC = $penilaianPenguji->whereNotNull('nilai_presentasi')->avg('nilai_presentasi');
        $nilaiD = $penilaianPembimbing->whereNotNull('nilai_pembimbing')->avg('nilai_pembimbing');
    @endphp

    <div class="grid gap-5 xl:grid-cols-[1.4fr_1fr]">
        <section class="rounded-xl border border-gray-200 bg-white p-5">
            <h1 class="text-lg font-bold">Hasil Penilaian - {{ $jadwal->jenis === 'sidang' ? 'Sidang' : 'Sempro' }}</h1>
            <p class="mt-1 text-sm text-gray-500">Rubrik dan bobot yang sama digunakan untuk Sempro dan Sidang. Nilai akhir mencakup penguji yang hadir termasuk pembimbing, lalu divalidasi Prodi.</p>
            @include('partials.rubrik-penilaian')

            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                @foreach([
                    ['A. Sistematika Penulisan', $nilaiA, \App\Models\Jadwal::RUBRIC_WEIGHTS['nilai_sistematika']],
                    ['B. Konten Skripsi', $nilaiB, \App\Models\Jadwal::RUBRIC_WEIGHTS['nilai_konten']],
                    ['C. Presentasi/Penguasaan Materi', $nilaiC, \App\Models\Jadwal::RUBRIC_WEIGHTS['nilai_presentasi']],
                    ['D. Ketekunan dan Proses Akademik', $nilaiD, \App\Models\Jadwal::RUBRIC_WEIGHTS['nilai_pembimbing']],
                ] as [$label, $value, $weight])
                    <div class="rounded-lg border border-gray-200 p-4">
                        <p class="text-xs text-gray-500">{{ $label }} · Bobot {{ $weight }}%</p>
                        <p class="mt-1 text-xl font-bold">{{ $value !== null ? number_format((float) $value, 2, ',', '.') : '-' }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 rounded-lg border border-gray-200 bg-gray-50 p-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold">Nilai Akhir</p>
                        <p class="mt-1 text-xs text-gray-500">Perhitungan mengikuti rubrik Sempro dan Sidang.</p>
                    </div>
                    <p class="text-2xl font-bold">{{ $jadwal->nilai !== null ? number_format((float) $jadwal->nilai, 2, ',', '.') : '-' }}</p>
                </div>
                <div class="mt-3 border-t border-gray-200 pt-3">
                    <p class="text-xs text-gray-500">Hasil otomatis</p>
                    <p class="mt-1 font-semibold">{{ $jadwal->hasil ?? 'Menunggu seluruh penilaian diperbaiki' }}</p>
                </div>
            </div>

            @if($jadwal->penilaians->isNotEmpty())
                <div class="mt-6">
                    <h2 class="font-bold">Rincian Nilai dari Setiap Dosen</h2>
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full min-w-[680px] text-left text-xs">
                            <thead class="bg-gray-50 text-gray-600">
                                <tr>
                                    <th class="p-3">Dosen</th>
                                    <th class="p-3">Peran</th>
                                    <th class="p-3">A</th>
                                    <th class="p-3">B</th>
                                    <th class="p-3">C</th>
                                    <th class="p-3">D</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($jadwal->penilaians as $penilaian)
                                    @php
                                        $peran = [];
                                        if ($penilaian->dosen && (
                                            $jadwal->isPenguji($penilaian->dosen) || $jadwal->isPembimbing($penilaian->dosen)
                                        )) $peran[] = 'Penguji';
                                        if ($penilaian->dosen && $jadwal->isPembimbing($penilaian->dosen)) $peran[] = 'Pembimbing';
                                    @endphp
                                    <tr>
                                        <td class="p-3 font-medium">{{ $penilaian->dosen?->name ?? '-' }}</td>
                                        <td class="p-3">{{ implode(' & ', $peran) ?: '-' }}</td>
                                        @foreach(['nilai_sistematika', 'nilai_konten', 'nilai_presentasi', 'nilai_pembimbing'] as $field)
                                            <td class="p-3">{{ $penilaian->{$field} !== null ? number_format((float) $penilaian->{$field}, 2, ',', '.') : '-' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @elseif($jadwal->nilai_presentasi !== null || $jadwal->nilai_naskah !== null || $jadwal->nilai_penguasaan !== null)
                <div class="mt-6 rounded-lg border border-orange-200 bg-orange-50 p-4 text-sm text-orange-800">
                    Jadwal ini masih menggunakan format penilaian lama (tiga komponen). Data lama dipertahankan dan tidak dikonversi otomatis ke indikator A–D.
                </div>
            @endif

            @if($jadwal->catatan_validasi_nilai)
                <div class="mt-5 rounded-lg border border-orange-200 bg-orange-50 p-4 text-sm text-orange-800">
                    <p class="font-semibold">Catatan untuk dosen</p>
                    <p class="mt-1">{{ $jadwal->catatan_validasi_nilai }}</p>
                </div>
            @endif

            @if($jadwal->status_validasi_nilai === 'menunggu_validasi')
                <form action="{{ route('prodi.validasi-nilai.return', $jadwal) }}" method="POST" class="mt-6">
                    @csrf
                    @method('PATCH')
                    <label class="block text-sm font-semibold">
                        Catatan untuk Dosen
                        <textarea name="catatan_validasi_nilai" rows="3" maxlength="2000"
                                  placeholder="Wajib diisi jika nilai dikembalikan"
                                  class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 font-normal">{{ old('catatan_validasi_nilai') }}</textarea>
                    </label>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <button formaction="{{ route('prodi.validasi-nilai.return', $jadwal) }}"
                                class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                            Kembalikan ke Dosen
                        </button>
                        <button formaction="{{ route('prodi.validasi-nilai.validate', $jadwal) }}"
                                class="rounded-lg bg-[#841719] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#6f1214]">
                            Validasi Nilai
                        </button>
                    </div>
                </form>
            @elseif($jadwal->status_validasi_nilai === 'tervalidasi' || $jadwal->nilaiTervalidasi())
                <p class="mt-5 rounded-lg bg-green-50 p-3 text-sm text-green-800">
                    Nilai yang sudah divalidasi menjadi nilai resmi dan tidak dapat diubah dosen.
                </p>
            @elseif($jadwal->status_validasi_nilai === 'dikembalikan')
                <p class="mt-5 rounded-lg bg-orange-50 p-3 text-sm text-orange-800">
                    Nilai sedang diperbaiki. Nilai akhir akan dihitung kembali setelah seluruh penguji yang hadir dan pembimbing mengirim penilaian.
                </p>
            @endif
        </section>

        <div class="space-y-5">
            <section class="rounded-xl border border-gray-200 bg-white p-5">
                <h2 class="font-bold">Data Penilaian</h2>
                <dl class="mt-3 divide-y divide-gray-100 text-sm">
                    <div class="flex justify-between gap-3 py-2"><dt>Mahasiswa</dt><dd class="text-right font-medium">{{ $jadwal->mahasiswa->name }}</dd></div>
                    <div class="flex justify-between gap-3 py-2"><dt>NIM</dt><dd class="text-right font-medium">{{ $jadwal->mahasiswa->nim ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-3 py-2"><dt>Kegiatan</dt><dd class="text-right font-medium">{{ $jadwal->jenis === 'sidang' ? 'Sidang' : 'Sempro' }}</dd></div>
                    <div class="flex justify-between gap-3 py-2">
                        <dt>Tim Penguji Hadir</dt>
                        <dd class="text-right font-medium">{{ $jadwal->penguji->filter(fn ($dosen) => (bool) ($dosen->pivot->hadir ?? true))->pluck('name')->implode(', ') ?: ($jadwal->dosen_penguji ?? '-') }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 py-2">
                        <dt>Pembimbing</dt>
                        <dd class="text-right font-medium">
                            {{ $jadwal->tugasAkhir?->dosenPembimbing1?->name ?? '-' }}
                            @if($jadwal->tugasAkhir?->dosenPembimbing2)
                                <br>{{ $jadwal->tugasAkhir->dosenPembimbing2->name }}
                            @endif
                        </dd>
                    </div>
                    @php
                        $statusValidasi = $jadwal->status_validasi_nilai ?? 'tervalidasi';
                        $statusLabel = [
                            'menunggu_validasi' => 'Menunggu Validasi',
                            'tervalidasi' => 'Tervalidasi',
                            'dikembalikan' => 'Dikembalikan',
                        ][$statusValidasi] ?? 'Belum Diketahui';
                        $statusClass = [
                            'menunggu_validasi' => 'bg-amber-100 text-amber-800',
                            'tervalidasi' => 'bg-green-100 text-green-700',
                            'dikembalikan' => 'bg-red-100 text-red-700',
                        ][$statusValidasi] ?? 'bg-gray-100 text-gray-700';
                    @endphp
                    <div class="flex justify-between gap-3 py-2">
                        <dt>Status</dt>
                        <dd class="text-right"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClass }}">{{ $statusLabel }}</span></dd>
                    </div>
                </dl>
            </section>

            <p class="rounded-lg bg-gray-100 p-4 text-xs leading-5 text-gray-600">
                Nilai akhir: A (85–100), B (75–84), atau C (0–74). Ketiga kategori dinyatakan lulus setelah divalidasi Prodi.
            </p>
        </div>
    </div>
</div>
@endsection
