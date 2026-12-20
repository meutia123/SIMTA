<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email - SIMTA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="flex min-h-screen items-center justify-center bg-white p-4">
    <main class="w-full max-w-md rounded-2xl bg-[#F4F3FA] p-8 shadow-sm">
        <h1 class="text-center text-2xl font-bold">Verifikasi Email</h1>
        <p class="mt-3 text-center text-sm text-gray-600">
            Kami telah mengirim tautan verifikasi ke alamat email Anda. Verifikasi email diperlukan sebelum akun dapat digunakan.
        </p>

        @if(session('status'))
            <p class="mt-4 rounded-lg bg-green-100 px-4 py-3 text-sm text-green-700">{{ session('status') }}</p>
        @endif

        <form class="mt-6" method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="w-full rounded-lg bg-[#841719] py-3 font-semibold text-white">
                Kirim Ulang Tautan Verifikasi
            </button>
        </form>
        <form class="mt-3 text-center" method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="text-sm font-semibold text-[#841719]">Keluar</button>
        </form>
    </main>
</body>
</html>
