<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi OTP - SIMTA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-white min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-[#F4F3FA] rounded-2xl p-8 shadow-sm">

        <h1 class="text-center text-3xl font-bold text-black">
            Verifikasi OTP
        </h1>

        <p class="text-center text-sm text-gray-600 mt-2 mb-8">
            Masukkan kode verifikasi yang telah dikirim ke email
        </p>

        @if(session('status'))
            <div class="mb-4 rounded-lg bg-green-100 px-4 py-3 text-sm text-green-700">{{ session('status') }}</div>
        @endif
        @if(app()->environment(['local', 'testing']) && session('otp_debug'))
            <div class="mb-4 rounded-lg bg-blue-100 px-4 py-3 text-sm text-blue-800">
                Demo OTP: <strong>{{ session('otp_debug') }}</strong>
            </div>
        @endif
        @error('otp')
            <div class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-sm text-red-700">{{ $message }}</div>
        @enderror

        <form action="{{ route('verify-otp.submit') }}" method="POST">
            @csrf

            <input
                type="text"
                name="otp"
                value="{{ old('otp') }}"
                inputmode="numeric"
                autocomplete="one-time-code"
                maxlength="6"
                placeholder="Masukkan Kode OTP"
                class="w-full px-4 py-3 border border-gray-300 rounded-lg mb-5 focus:outline-none focus:ring-2 focus:ring-[#841719]"
                required>

            <button
                type="submit"
                class="w-full bg-[#841719] hover:bg-[#6f1214] text-white font-semibold py-3 rounded-lg">
                Verifikasi
            </button>

        </form>

    </div>

</body>
</html>