<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Baru - SIMTA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-white min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-[#F4F3FA] rounded-2xl p-8 shadow-sm">

        <h1 class="text-center text-3xl font-bold text-black">
            Password Baru
        </h1>

        <p class="text-center text-sm text-gray-600 mt-2 mb-8">
            Masukkan password baru Anda
        </p>

        @if($errors->any())
            <div class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-sm text-red-700">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ ($otp_flow ?? false) ? route('new-password.update') : route('password.update') }}" method="POST">
            @csrf
            @if(!($otp_flow ?? false))
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ old('email', $email) }}">
            @endif

            <div class="relative mb-4">
                <input
                    type="password"
                    id="otpPassword"
                    name="password"
                    placeholder="Password Baru"
                    autocomplete="new-password"
                    class="w-full px-4 py-3 pr-12 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#841719]"
                    required>
                <button type="button" onclick="toggleOtpPassword('otpPassword', 'eyeOtpPassword')" class="absolute inset-y-0 right-0 px-4 text-gray-500" aria-label="Tampilkan password baru">
                    <span id="eyeOtpPassword">Tampilkan</span>
                </button>
            </div>

            <div class="relative mb-5">
                <input
                    type="password"
                    id="otpPasswordConfirmation"
                    name="password_confirmation"
                    placeholder="Konfirmasi Password Baru"
                    autocomplete="new-password"
                    class="w-full px-4 py-3 pr-12 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#841719]"
                    required>
                <button type="button" onclick="toggleOtpPassword('otpPasswordConfirmation', 'eyeOtpPasswordConfirmation')" class="absolute inset-y-0 right-0 px-4 text-gray-500" aria-label="Tampilkan konfirmasi password">
                    <span id="eyeOtpPasswordConfirmation">Tampilkan</span>
                </button>
            </div>

            <button
                type="submit"
                class="w-full bg-[#841719] hover:bg-[#6f1214] text-white font-semibold py-3 rounded-lg">
                Simpan Password
            </button>

        </form>

    </div>

<script>
    function toggleOtpPassword(inputId, labelId) {
        const input = document.getElementById(inputId);
        const label = document.getElementById(labelId);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        label.textContent = show ? 'Sembunyikan' : 'Tampilkan';
    }
</script>
</body>
</html>
