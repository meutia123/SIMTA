<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Akun - SIMTA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="flex min-h-screen items-center justify-center bg-white p-4">
    <main class="w-full max-w-lg rounded-2xl bg-[#F4F3FA] p-8 shadow-sm">
        <h1 class="text-center text-2xl font-bold">Status Pendaftaran Akun</h1>
        <p class="mt-3 text-center text-sm text-gray-600">Halo, {{ $user->name }}.</p>

        @if(session('success'))
            <p class="mt-4 rounded-lg bg-green-100 px-4 py-3 text-sm text-green-700">{{ session('success') }}</p>
        @endif

        @if($user->account_status === 'pending')
            <p class="mt-5 rounded-lg bg-amber-100 px-4 py-3 text-sm text-amber-900">
                @if($user->hasVerifiedEmail())
                    Email terverifikasi. TU sedang memvalidasi KTM dan persetujuan akun Anda.
                @else
                    Verifikasi email Anda. Setelah itu TU akan memvalidasi KTM dan menyetujui akun.
                @endif
                Anda dapat menggunakan SIMTA setelah akun disetujui TU.
            </p>
        @elseif($user->account_status === 'rejected')
            <p class="mt-5 rounded-lg bg-red-100 px-4 py-3 text-sm text-red-800">
                Pendaftaran akun belum disetujui TU. Anda belum dapat menggunakan fitur SIMTA.
                @if($user->account_rejection_reason)
                    <span class="mt-2 block">Alasan: {{ $user->account_rejection_reason }}</span>
                @endif
            </p>
        @else
            <p class="mt-5 rounded-lg bg-green-100 px-4 py-3 text-sm text-green-800">Akun Anda telah aktif.</p>
        @endif

        <form class="mt-6 text-center" method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="text-sm font-semibold text-[#841719]">Keluar</button>
        </form>
    </main>
</body>
</html>
