@extends('layouts.dosen')

@section('title', 'Input Nilai - SIMTA')
@section('page-label', 'Input Nilai Ujian')

@section('content')
<div class="space-y-5">
    <a href="{{ route('dosen.input-nilai') }}"
       class="inline-flex rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
        ← Kembali
    </a>

    @if($errors->any())
        <div class="rounded-lg bg-red-100 p-4 text-sm text-red-700">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if($jadwal->status_validasi_nilai === 'dikembalikan')
        <div class="rounded-lg border border-orange-200 bg-orange-50 p-4 text-sm text-orange-800">
            <p class="font-semibold">Nilai dikembalikan oleh Prodi.</p>
            <p class="mt-1">{{ $jadwal->catatan_validasi_nilai }}</p>
            <p class="mt-1">Perbaiki komponen penilaian yang menjadi tanggung jawab Anda, kemudian simpan kembali.</p>
        </div>
    @endif

    <div class="grid gap-5 xl:grid-cols-[1.4fr_0.9fr]">
        <section class="rounded-xl border border-gray-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-lg font-bold">{{ $readOnly ? 'Detail Nilai' : 'Input Nilai' }} {{ $jadwal->jenis === 'sidang' ? 'Sidang/Komprehensif' : 'Sempro' }}</h1>
                    <p class="mt-1 text-sm text-gray-500">Nilai diberikan berdasarkan komponen dan bobot resmi penilaian.</p>
                </div>
                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">
                    {{ $jadwal->jenis === 'sidang' ? 'Sidang' : 'Sempro' }}
                </span>
            </div>

            @if(!$readOnly)
                <form action="{{ route('dosen.nilai.store', $jadwal) }}" method="POST" class="mt-6 space-y-5">
                    @csrf

                    @if($roleFlags['penguji'])
                        <div class="rounded-lg border border-blue-100 bg-blue-50 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="font-bold text-blue-900">Penilaian Penguji</h2>
                                <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-blue-800">Komponen A, B, dan C</span>
                            </div>
                            <p class="mt-1 text-xs leading-5 text-blue-800">
                                Pembimbing juga mengisi komponen A, B, dan C. Nilainya dirata-ratakan dengan nilai penguji lain yang hadir.
                            </p>
                        </div>

                        @php
                            $bobotA = $jadwal->jenis === 'sempro' ? 30 : 15;
                            $bobotB = $jadwal->jenis === 'sempro' ? 35 : 50;
                            $bobotC = 15;
                        @endphp

                        <label class="block text-sm font-semibold">
                            A. Sistematika Penulisan
                            <span class="ml-1 text-xs font-medium text-gray-500">Bobot {{ $bobotA }}%</span>
                            <span class="mt-1 block text-xs font-normal leading-5 text-gray-500">
                                Kesesuaian sistematika penulisan dengan pedoman skripsi.
                            </span>
                            <input type="number" name="nilai_sistematika" min="0" max="100" step="0.01" required
                                   value="{{ old('nilai_sistematika', $penilaianSaya?->nilai_sistematika) }}"
                                   placeholder="Masukkan nilai 0–100"
                                   class="mt-2 block w-full rounded-lg border border-gray-300 px-3 py-2 font-normal focus:border-[#841719] focus:outline-none">
                        </label>

                        <label class="block text-sm font-semibold">
                            B. Konten Skripsi
                            <span class="ml-1 text-xs font-medium text-gray-500">Bobot {{ $bobotB }}%</span>
                            <span class="mt-1 block text-xs font-normal leading-5 text-gray-500">
                                Perumusan masalah, ketepatan metode, kebaruan penelitian, dan tinjauan pustaka.
                                @if($jadwal->jenis === 'sidang')
                                    Untuk Sidang, penilaian juga mencakup pembahasan.
                                @endif
                            </span>
                            <input type="number" name="nilai_konten" min="0" max="100" step="0.01" required
                                   value="{{ old('nilai_konten', $penilaianSaya?->nilai_konten) }}"
                                   placeholder="Masukkan nilai 0–100"
                                   class="mt-2 block w-full rounded-lg border border-gray-300 px-3 py-2 font-normal focus:border-[#841719] focus:outline-none">
                        </label>

                        <label class="block text-sm font-semibold">
                            C. Presentasi/Penguasaan Materi
                            <span class="ml-1 text-xs font-medium text-gray-500">Bobot {{ $bobotC }}%</span>
                            <span class="mt-1 block text-xs font-normal leading-5 text-gray-500">
                                Kemampuan menyajikan dan menguasai materi penelitian.
                            </span>
                            <input type="number" name="nilai_presentasi" min="0" max="100" step="0.01" required
                                   value="{{ old('nilai_presentasi', $penilaianSaya?->nilai_presentasi) }}"
                                   placeholder="Masukkan nilai 0–100"
                                   class="mt-2 block w-full rounded-lg border border-gray-300 px-3 py-2 font-normal focus:border-[#841719] focus:outline-none">
                        </label>
                    @endif

                    @if($roleFlags['pembimbing'])
                        <div class="rounded-lg border border-amber-100 bg-amber-50 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="font-bold text-amber-900">Penilaian Pembimbing</h2>
                                <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-amber-800">Komponen D · Bobot 20%</span>
                            </div>
                            <p class="mt-1 text-xs leading-5 text-amber-800">
                                Penilaian ini khusus diisi oleh dosen pembimbing berdasarkan ketekunan dan proses bimbingan.
                            </p>
                        </div>

                        <label class="block text-sm font-semibold">
                            D. Ketekunan dan Proses Bimbingan
                            <span class="ml-1 text-xs font-medium text-gray-500">Bobot 20%</span>
                            <span class="mt-1 block text-xs font-normal leading-5 text-gray-500">
                                Berikan nilai berdasarkan kedisiplinan, konsistensi, dan proses mahasiswa selama bimbingan.
                            </span>
                            <input type="number" name="nilai_pembimbing" min="0" max="100" step="0.01" required
                                   value="{{ old('nilai_pembimbing', $penilaianSaya?->nilai_pembimbing) }}"
                                   placeholder="Masukkan nilai 0–100"
                                   class="mt-2 block w-full rounded-lg border border-gray-300 px-3 py-2 font-normal focus:border-[#841719] focus:outline-none">
                        </label>
                    @endif

                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm">
                        <p class="font-semibold text-gray-800">Perhitungan nilai akhir</p>
                        <p class="mt-1 text-xs leading-5 text-gray-600">
                            Nilai akhir belum ditampilkan pada tahap ini. Pembimbing mengisi A, B, C, dan D; penguji yang bukan pembimbing mengisi A, B, dan C. Nilai akhir muncul setelah seluruh penilaian yang diperlukan terkumpul.
                        </p>
                    </div>

                    <button type="submit"
                            class="rounded-lg bg-[#841719] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#6f1214]">
                        Simpan Penilaian Saya
                    </button>
                </form>
            @else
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
                    $bobotA = $jadwal->jenis === 'sempro' ? 30 : 15;
                    $bobotB = $jadwal->jenis === 'sempro' ? 35 : 50;
                @endphp

                <div class="mt-6 grid gap-3 sm:grid-cols-2">
                    @foreach([
                        ['A. Sistematika Penulisan', $nilaiA, $bobotA],
                        ['B. Konten Skripsi', $nilaiB, $bobotB],
                        ['C. Presentasi/Penguasaan Materi', $nilaiC, 15],
                        ['D. Penilaian Pembimbing', $nilaiD, 20],
                    ] as [$label, $value, $weight])
                        <div class="rounded-lg border border-gray-200 p-4">
                            <p class="text-xs text-gray-500">{{ $label }} · {{ $weight }}%</p>
                            <p class="mt-1 text-xl font-bold">{{ $value !== null ? number_format((float) $value, 2, ',', '.') : '-' }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5 rounded-lg border border-gray-200 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold">Nilai Akhir</p>
                            <p class="mt-1 text-xs text-gray-500">Nilai tertimbang setelah seluruh komponen terkumpul.</p>
                        </div>
                        <p class="text-2xl font-bold">{{ number_format((float) $jadwal->nilai, 2, ',', '.') }}</p>
                    </div>
                    <div class="mt-3 border-t border-gray-100 pt-3">
                        <p class="text-xs text-gray-500">Hasil</p>
                        <p class="mt-1 font-semibold">{{ $jadwal->hasil }}</p>
                    </div>
                </div>

                <div class="mt-6">
                    <h2 class="font-bold">Rincian Penilaian Dosen</h2>
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full min-w-[620px] text-left text-xs">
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
                                @foreach($jadwal->penilaians as $nilaiDosen)
                                    <tr>
                                        <td class="p-3 font-medium">{{ $nilaiDosen->dosen?->name ?? '-' }}</td>
                                        <td class="p-3">
                                            @php
                                                $peran = [];
                                                if ($nilaiDosen->dosen && (
                                                    $jadwal->isPenguji($nilaiDosen->dosen) || $jadwal->isPembimbing($nilaiDosen->dosen)
                                                )) $peran[] = 'Penguji';
                                                if ($nilaiDosen->dosen && $jadwal->isPembimbing($nilaiDosen->dosen)) $peran[] = 'Pembimbing';
                                            @endphp
                                            {{ implode(' & ', $peran) ?: '-' }}
                                        </td>
                                        @foreach(['nilai_sistematika', 'nilai_konten', 'nilai_presentasi', 'nilai_pembimbing'] as $field)
                                            <td class="p-3">{{ $nilaiDosen->{$field} !== null ? number_format((float) $nilaiDosen->{$field}, 2, ',', '.') : '-' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </section>

        <aside class="h-fit rounded-xl border border-gray-200 bg-white p-5">
            <h2 class="font-bold">Data Penilaian</h2>
            <dl class="mt-4 divide-y divide-gray-200 text-sm">
                <div class="grid grid-cols-[0.8fr_1.2fr] gap-3 py-3">
                    <dt class="text-gray-500">Mahasiswa</dt>
                    <dd class="text-right font-medium">{{ $jadwal->mahasiswa->name }}</dd>
                </div>
                <div class="grid grid-cols-[0.8fr_1.2fr] gap-3 py-3">
                    <dt class="text-gray-500">NIM</dt>
                    <dd class="text-right font-medium">{{ $jadwal->mahasiswa->nim ?? '-' }}</dd>
                </div>
                <div class="grid grid-cols-[0.8fr_1.2fr] gap-3 py-3">
                    <dt class="text-gray-500">Kegiatan</dt>
                    <dd class="text-right font-medium">{{ $jadwal->jenis === 'sidang' ? 'Sidang/Komprehensif' : 'Sempro' }}</dd>
                </div>
                <div class="grid grid-cols-[0.8fr_1.2fr] gap-3 py-3">
                    <dt class="text-gray-500">Tanggal</dt>
                    <dd class="text-right font-medium">{{ $jadwal->waktu?->format('j M Y') ?? '-' }}</dd>
                </div>
                <div class="grid grid-cols-[0.8fr_1.2fr] gap-3 py-3">
                    <dt class="text-gray-500">Peran Saya</dt>
                    <dd class="text-right font-medium">
                        @if($roleFlags['penguji'] && $roleFlags['pembimbing'])
                            Penguji & Pembimbing
                        @elseif($roleFlags['pembimbing'])
                            Pembimbing
                        @else
                            Penguji
                        @endif
                    </dd>
                </div>
                <div class="grid grid-cols-[0.8fr_1.2fr] gap-3 py-3">
                    <dt class="text-gray-500">Status</dt>
                    <dd class="text-right font-medium">
                        @if($jadwal->status_validasi_nilai === 'tervalidasi' || $jadwal->nilaiTervalidasi())
                            Tervalidasi
                        @elseif($jadwal->status_validasi_nilai === 'dikembalikan')
                            Dikembalikan
                        @elseif($jadwal->status_validasi_nilai === 'menunggu_validasi')
                            Menunggu Validasi
                        @else
                            Menunggu Penilaian
                        @endif
                    </dd>
                </div>
            </dl>
        </aside>
    </div>
</div>
@endsection
