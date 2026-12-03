<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'FeedFormulation') }}</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌾</text></svg>">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-800" x-data="{ nav: false }">
<div class="min-h-screen lg:flex">
    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-40 w-64 transform bg-gradient-to-b from-emerald-900 via-emerald-900 to-teal-950 text-emerald-50 transition-transform lg:translate-x-0 lg:static lg:shrink-0"
           :class="nav ? 'translate-x-0' : '-translate-x-full'">
        <div class="flex h-16 items-center gap-3 px-5 border-b border-white/10">
            <x-application-logo class="h-9 w-9" />
            <div>
                <div class="font-extrabold tracking-tight text-white leading-none">FeedFormulation</div>
                <div class="text-[11px] text-emerald-300">Nutrisi Presisi · Kelompok 7 UB</div>
            </div>
        </div>
        <nav class="px-3 py-4 space-y-6 overflow-y-auto h-[calc(100vh-4rem)] text-sm">
            <div class="space-y-1">
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="home">Dashboard</x-nav-link>
                @can('formulasi.simulasi')
                    <a href="{{ route('formulasi.create') }}" class="mt-2 flex items-center justify-center gap-2 rounded-xl bg-amber-400 px-3 py-2.5 font-bold text-emerald-950 shadow-lg shadow-black/20 hover:bg-amber-300 transition">
                        <x-icon name="plus" class="h-4 w-4"/> Formulasi Baru
                    </a>
                @endcan
            </div>
            <div>
                <div class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-emerald-400/80">Formulasi</div>
                <div class="space-y-1">
                    <x-nav-link :href="route('formulasi.index')" :active="request()->routeIs('formulasi.index', 'formulasi.show')" icon="clock">Riwayat Formulasi</x-nav-link>
                    <x-nav-link :href="route('perbandingan.index')" :active="request()->routeIs('perbandingan.*')" icon="scale">Perbandingan</x-nav-link>
                    @can('laporan.export')
                        <x-nav-link :href="route('laporan.index')" :active="request()->routeIs('laporan.index')" icon="document">Arsip Laporan</x-nav-link>
                    @endcan
                </div>
            </div>
            @can('data.lihat')
            <div>
                <div class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-emerald-400/80">Database</div>
                <div class="space-y-1">
                    <x-nav-link :href="route('bahan.index')" :active="request()->routeIs('bahan.*')" icon="leaf">Bahan Pakan</x-nav-link>
                    <x-nav-link :href="route('ternak.index')" :active="request()->routeIs('ternak.*', 'fase.*')" icon="cow">Ternak & Kebutuhan</x-nav-link>
                    <x-nav-link :href="route('nutrisi.index')" :active="request()->routeIs('nutrisi.*')" icon="beaker">Atribut Nutrisi</x-nav-link>
                    <x-nav-link :href="route('referensi.index')" :active="request()->routeIs('referensi.*')" icon="book">Referensi Ilmiah</x-nav-link>
                </div>
            </div>
            @endcan
            @canany(['pengguna.kelola', 'audit.lihat'])
            <div>
                <div class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-emerald-400/80">Administrasi</div>
                <div class="space-y-1">
                    @can('pengguna.kelola')
                        <x-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')" icon="users">Pengguna</x-nav-link>
                        <x-nav-link :href="route('admin.roles.index')" :active="request()->routeIs('admin.roles.*')" icon="shield">Peran & Hak Akses</x-nav-link>
                    @endcan
                    @can('audit.lihat')
                        <x-nav-link :href="route('admin.audit')" :active="request()->routeIs('admin.audit')" icon="list">Log Aktivitas</x-nav-link>
                    @endcan
                </div>
            </div>
            @endcanany
        </nav>
    </aside>
    <div x-show="nav" x-transition.opacity class="fixed inset-0 z-30 bg-black/40 lg:hidden" @click="nav=false" style="display:none"></div>

    {{-- Main --}}
    <div class="flex-1 min-w-0">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/80 px-4 backdrop-blur sm:px-6">
            <button class="lg:hidden rounded-lg p-2 hover:bg-slate-100" @click="nav=true" aria-label="Menu"><x-icon name="menu" class="h-5 w-5"/></button>
            <div class="min-w-0 flex-1">
                @isset($header)
                    <h1 class="truncate text-lg font-bold text-slate-900">{{ $header }}</h1>
                @endisset
            </div>
            <x-dropdown align="right" width="48">
                <x-slot name="trigger">
                    <button class="flex items-center gap-3 rounded-xl px-2 py-1.5 hover:bg-slate-100">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-600 text-sm font-bold text-white">{{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                        <span class="hidden text-left sm:block">
                            <span class="block text-sm font-semibold leading-tight">{{ Auth::user()->name }}</span>
                            <span class="block text-xs text-slate-500">{{ Auth::user()->peranLabel() }}</span>
                        </span>
                        <x-icon name="chevron-down" class="h-4 w-4 text-slate-400"/>
                    </button>
                </x-slot>
                <x-slot name="content">
                    <x-dropdown-link :href="route('profile.edit')">Profil Saya</x-dropdown-link>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Keluar</x-dropdown-link>
                    </form>
                </x-slot>
            </x-dropdown>
        </header>

        <main class="p-4 sm:p-6 lg:p-8">
            @if (session('sukses'))
                <div x-data="{s:true}" x-show="s" class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <x-icon name="check-circle" class="h-5 w-5 shrink-0"/> <div class="flex-1">{{ session('sukses') }}</div>
                    <button @click="s=false" class="text-emerald-600">&times;</button>
                </div>
            @endif
            @if (session('gagal'))
                <div class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <x-icon name="x-circle" class="h-5 w-5 shrink-0"/> {{ session('gagal') }}
                </div>
            @endif
            @if ($errors->any() && ! ($tanpaErrorGlobal ?? false))
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <div class="font-semibold mb-1">Periksa kembali isian Anda:</div>
                    <ul class="list-disc pl-5 space-y-0.5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            {{ $slot }}
        </main>
        <footer class="px-6 pb-6 text-center text-xs text-slate-400">
            FeedFormulation · Praktikum Manajemen Nutrisi Presisi · Fakultas Peternakan Universitas Brawijaya · {{ date('Y') }}
        </footer>
    </div>
</div>
@stack('scripts')
</body>
</html>
