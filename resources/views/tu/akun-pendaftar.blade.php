@extends('layouts.tu')

@section('title', 'Persetujuan Akun - SIMTA')
@section('page-label', 'Persetujuan Akun Mahasiswa')
@section('page-description', 'Tinjau dan putuskan pendaftaran akun baru')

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

    <section class="rounded-xl border border-gray-200 bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-bold">Pendaftaran Akun Mahasiswa</h1>
                <p class="mt-1 text-sm text-gray-500">{{ $pendingCount }} akun menunggu persetujuan.</p>
            </div>
            <form action="{{ route('tu.akun-pendaftar') }}" method="GET" class="flex flex-wrap gap-2">
                <select name="status" aria-label="Filter status akun" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                    <option value="pending" @selected($filters['status'] === 'pending')>Menunggu</option>
                    <option value="rejected" @selected($filters['status'] === 'rejected')>Ditolak</option>
                    <option value="semua" @selected($filters['status'] === 'semua')>Semua belum aktif</option>
                </select>
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Nama, NIM, atau email"
                       class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                <button class="rounded-lg bg-[#841719] px-4 py-2 text-sm font-semibold text-white">Cari</button>
            </form>
        </div>

        <div class="mt-5 overflow-x-auto">
            <table class="w-full min-w-[1000px] text-left text-sm">
                <thead class="bg-gray-50 text-xs text-gray-600">
                    <tr>
                        <th class="p-3">Pendaftar</th>
                        <th class="p-3">Email</th>
                        <th class="p-3">Kartu Tanda Mahasiswa</th>
                        <th class="p-3">Verifikasi Email</th>
                        <th class="p-3">Terdaftar</th>
                        <th class="p-3">Keputusan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($accounts as $account)
                        <tr>
                            <td class="p-3">
                                <p class="font-semibold">{{ $account->name }}</p>
                                <p class="text-xs text-gray-500">NIM {{ $account->nim }}</p>
                            </td>
                            <td class="p-3">{{ $account->email }}</td>
                            <td class="p-3">
                                @if($account->ktm_path)
                                    <a href="{{ route('tu.akun-pendaftar.ktm', $account) }}"
                                       class="font-semibold text-[#841719] underline" target="_blank" rel="noopener">
                                        Unduh KTM
                                    </a>
                                @else
                                    <span class="text-amber-700">Belum diunggah</span>
                                @endif
                            </td>
                            <td class="p-3">
                                @if($account->hasVerifiedEmail())
                                    <span class="rounded-full bg-green-100 px-2 py-1 text-xs font-semibold text-green-700">Terverifikasi</span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-800">Belum diverifikasi</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap p-3">{{ $account->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="p-3">
                                @if($account->account_status === 'pending')
                                    <div class="flex flex-wrap items-center gap-2">
                                        <form method="POST" action="{{ route('tu.akun-pendaftar.approve', $account) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button @disabled(! $account->hasVerifiedEmail() || ! $account->ktm_path)
                                                    class="rounded-lg bg-green-700 px-3 py-2 text-xs font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">
                                                Setujui
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('tu.akun-pendaftar.reject', $account) }}" class="flex flex-wrap gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <input name="alasan" required maxlength="2000" placeholder="Alasan penolakan"
                                                   class="w-40 rounded-lg border border-gray-300 px-2 py-2 text-xs">
                                            <button class="rounded-lg bg-red-700 px-3 py-2 text-xs font-semibold text-white">Tolak</button>
                                        </form>
                                    </div>
                                    @if(! $account->hasVerifiedEmail())
                                        <p class="mt-2 text-xs text-gray-500">
                                            @if(! $account->hasVerifiedEmail())
                                                Persetujuan tersedia setelah email diverifikasi.
                                            @elseif(! $account->ktm_path)
                                                KTM belum tersedia untuk divalidasi.
                                            @else
                                                Validasi KTM sebelum menyetujui pendaftaran.
                                            @endif
                                        </p>
                                    @endif
                                @else
                                    <span class="text-xs font-semibold text-red-700">Ditolak</span>
                                    @if($account->account_rejection_reason)
                                        <p class="mt-1 text-xs text-gray-500">{{ $account->account_rejection_reason }}</p>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-8 text-center text-gray-500">Tidak ada pendaftaran pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
