<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FeedFormulation — Formulasi Ransum Presisi</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌾</text></svg>">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-emerald-950 text-white">
    <div class="relative min-h-screen overflow-hidden">
        <div class="absolute -left-32 -top-32 h-96 w-96 rounded-full bg-emerald-500/30 blur-3xl"></div>
        <div class="absolute -right-20 top-40 h-80 w-80 rounded-full bg-amber-400/20 blur-3xl"></div>
        <header class="relative mx-auto flex max-w-6xl items-center justify-between px-6 py-6">
            <div class="flex items-center gap-3"><x-application-logo class="h-10 w-10"/><span class="text-lg font-extrabold">FeedFormulation</span></div>
            <nav class="flex gap-2">
                <a href="{{ route('login') }}" class="rounded-lg px-4 py-2 text-sm font-semibold hover:bg-white/10">Masuk</a>
                @if (Route::has('register'))<a href="{{ route('register') }}" class="rounded-lg bg-amber-400 px-4 py-2 text-sm font-bold text-emerald-950 hover:bg-amber-300">Daftar</a>@endif
            </nav>
        </header>
        <main class="relative mx-auto max-w-6xl px-6 pb-20 pt-10">
            <div class="max-w-3xl">
                <span class="rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-emerald-200">Praktikum Manajemen Nutrisi Presisi · Kelompok 7 · Universitas Brawijaya</span>
                <h1 class="mt-6 text-4xl font-extrabold leading-tight tracking-tight sm:text-6xl">Formulasi ransum <span class="text-amber-300">biaya minimum</span>, terukur & tertelusur.</h1>
                <p class="mt-6 text-lg text-emerald-100/90">Gabungan <b>Linear Programming</b> untuk optimasi otomatis dan <b>Advanced Trial &amp; Error</b> interaktif — untuk ruminansia maupun unggas, dengan database bahan pakan berbasis referensi ilmiah dan snapshot data yang menjamin reproduktibilitas.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('login') }}" class="rounded-xl bg-amber-400 px-6 py-3 font-bold text-emerald-950 shadow-lg hover:bg-amber-300">Mulai Formulasi →</a>
                    <a href="#fitur" class="rounded-xl bg-white/10 px-6 py-3 font-semibold hover:bg-white/20">Lihat fitur</a>
                </div>
            </div>
            <div id="fitur" class="mt-20 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach([
                    ['⚡', 'Linear Programming', 'Minimisasi biaya dengan solver lp_solve: status optimal/infeasible, slack/surplus & diagnosis kendala.'],
                    ['🎚️', 'Advanced Trial & Error', 'Slider real-time, kunci bahan, auto-seimbang 100%, saran bahan termurah per nutrisi.'],
                    ['📚', 'Data Berbasis Referensi', '28 bahan, 17 atribut nutrisi, NRC · Feedipedia · SNI — dengan status verifikasi per data.'],
                    ['🔁', 'Reproduktibel', 'Snapshot JSON tiap formulasi, uji reproduksi satu klik, ekspor PDF & Excel, audit log.'],
                ] as [$i, $t, $d])
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-5 backdrop-blur">
                        <div class="text-3xl">{{ $i }}</div><div class="mt-3 font-bold">{{ $t }}</div><p class="mt-1 text-sm text-emerald-100/80">{{ $d }}</p>
                    </div>
                @endforeach
            </div>
        </main>
    </div>
</body>
</html>
