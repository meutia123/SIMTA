@extends('layouts.prodi')

@section('title', 'Tetapkan Pembimbing - SIMTA')
@section('page-label', 'Tetapkan Pembimbing')
@section('page-description', 'Tetapkan dua dosen pembimbing untuk mahasiswa')

@section('content')
<div class="space-y-5">
    @if($errors->any())
        <div class="rounded-lg bg-red-100 p-4 text-sm text-red-700">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <a href="{{ route('prodi.pengajuan-tugas-akhir', ['status' => 'Disetujui']) }}" class="text-sm font-semibold text-[#841719] hover:underline">← Kembali ke pengajuan disetujui</a>

    <section class="rounded-xl border border-gray-200 bg-white p-5">
        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Mahasiswa</p>
        <h1 class="mt-1 text-lg font-bold">{{ $tugasAkhir->mahasiswa->name }}</h1>
        <p class="mt-1 text-sm text-gray-500">NIM {{ $tugasAkhir->mahasiswa->nim ?: '-' }}</p>
        <div class="mt-4 rounded-lg bg-gray-50 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Judul Tugas Akhir</p>
            <p class="mt-1 font-semibold">{{ $tugasAkhir->judul }}</p>
            <p class="mt-1 text-sm text-gray-600">{{ $tugasAkhir->topik }}</p>
        </div>
    </section>

    <section class="rounded-xl border border-gray-200 bg-white p-5">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h2 class="font-bold">Daftar Calon Dosen</h2>
                <p class="mt-1 text-xs text-gray-500">Pilih hanya dari tiga calon yang diusulkan mahasiswa. Angka menunjukkan jumlah mahasiswa yang sedang dibimbing.</p>
            </div>
            <span id="advisor-selection-message" class="text-xs text-[#596329]" aria-live="polite"></span>
        </div>
        <div class="mt-3 grid gap-3 sm:grid-cols-3">
            @forelse($rekomendasi as $item)
                <div class="rounded-lg border border-gray-200 p-3">
                    <p class="text-xs text-gray-500">Rekomendasi {{ $loop->iteration }}</p>
                    <p class="mt-1 font-semibold">{{ $item->name }}</p>
                    <p class="mt-1 text-xs text-gray-500">{{ $advisorWorkloads[$item->id] ?? 0 }} mahasiswa dibimbing</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach([1, 2] as $number)
                            <button type="button" data-assign-advisor="{{ $item->id }}" data-target="dosen_pembimbing_{{ $number }}"
                                    class="rounded border border-[#596329] px-2.5 py-1 text-xs font-semibold text-[#596329] hover:bg-green-50">
                                Pilih Pembimbing {{ $number }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">Belum ada akun dosen yang tersedia.</p>
            @endforelse
        </div>
    </section>

    <form action="{{ route('prodi.pengajuan-tugas-akhir.pembimbing.update', $tugasAkhir) }}" method="POST" class="rounded-xl border border-gray-200 bg-white p-5">
        @csrf
        @method('PUT')
        <h2 class="font-bold">Penetapan Pembimbing</h2>
        <p class="mt-1 text-xs text-gray-500">Pilih dua dosen berbeda dari calon yang diusulkan mahasiswa. Setelah ditetapkan, permintaan SK Pembimbing otomatis masuk ke TU.</p>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            @foreach([1, 2] as $number)
                <label class="text-sm font-semibold">
                    Dosen Pembimbing {{ $number }}
                    <select id="dosen_pembimbing_{{ $number }}" name="dosen_pembimbing_{{ $number }}" required class="mt-2 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 font-normal">
                        <option value="">Pilih dosen</option>
                        @foreach($dosen as $pengajar)
                            <option value="{{ $pengajar->id }}" {{ old('dosen_pembimbing_'.$number, $tugasAkhir->{'dosen_pembimbing_'.$number} ?? $tugasAkhir->{'calon_dosen_'.$number}) == $pengajar->id ? 'selected' : '' }}>
                                {{ $pengajar->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
            @endforeach
        </div>
        <div class="mt-5 flex justify-end">
            <button type="submit" class="rounded-lg bg-[#841719] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#681315]">
                Simpan Pembimbing
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-assign-advisor]').forEach((button) => {
        button.addEventListener('click', () => {
            const select = document.getElementById(button.dataset.target);
            const message = document.getElementById('advisor-selection-message');

            if (select) {
                select.value = button.dataset.assignAdvisor;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                message.textContent = `${select.options[select.selectedIndex].text} dipilih sebagai ${select.labels[0].textContent.trim()}.`;
            }
        });
    });
</script>
@endpush
