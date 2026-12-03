<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-700">
            <a href="/" class="flex items-center gap-3 text-white">
                <x-application-logo class="w-14 h-14" />
                <div><div class="text-2xl font-extrabold">FeedFormulation</div><div class="text-xs text-emerald-200">Formulasi ransum presisi · Kelompok 7 UB</div></div>
            </a>
            <div class="w-full sm:max-w-md mt-6 px-6 py-6 bg-white shadow-2xl overflow-hidden sm:rounded-2xl">
                {{ $slot }}
            </div>
            @if (request()->routeIs('login'))
            <div class="mt-5 w-full sm:max-w-md rounded-2xl bg-white/10 p-4 text-xs text-emerald-50">
                <div class="font-semibold mb-1">Akun demo (password: <code>password</code>)</div>
                <div>admin@feedformulation.test · nutrisionis@feedformulation.test · mahasiswa@feedformulation.test</div>
            </div>
            @endif
        </div>
    </body>
</html>
