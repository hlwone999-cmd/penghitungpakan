<x-app-layout>
    <x-slot name="title">Ternak & Kebutuhan</x-slot>
    <x-slot name="header">Database Ternak & Fase Produksi</x-slot>
    <div class="mb-5 flex items-center justify-between gap-3">
        <p class="text-sm text-slate-500">Kebutuhan nutrisi tiap fase dinyatakan sebagai batas minimum/maksimum konsentrasi dalam ransum, lengkap dengan sumber referensi.</p>
        @can('data.kelola')<x-btn :href="route('ternak.create')" icon="plus">Tambah Ternak</x-btn>@endcan
    </div>
    <div class="grid gap-5 md:grid-cols-2">
        @foreach($ternak as $t)
            <a href="{{ route('ternak.show', $t) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md">
                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl text-2xl {{ $t->jenis_ternak === 'ruminansia' ? 'bg-emerald-100' : 'bg-amber-100' }}">{{ $t->jenis_ternak === 'ruminansia' ? '🐄' : '🐔' }}</div>
                    <div class="flex-1">
                        <div class="flex items-center gap-2"><h3 class="text-lg font-bold group-hover:text-emerald-700">{{ $t->nama }}</h3><x-badge :color="$t->jenis_ternak === 'ruminansia' ? 'green' : 'amber'">{{ $t->jenisLabel() }}</x-badge></div>
                        <p class="text-xs italic text-slate-500">{{ $t->spesies }}</p>
                        <p class="mt-2 text-sm text-slate-600">{{ $t->deskripsi }}</p>
                        <div class="mt-3 flex flex-wrap gap-1.5">@foreach($t->fase as $f)<span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium">{{ $f->nama_fase }}</span>@endforeach</div>
                        <div class="mt-3 text-xs text-slate-400">{{ $t->fase_count }} fase · {{ $t->formulasi_count }} formulasi</div>
                    </div>
                </div>
            </a>
        @endforeach
    </div>
</x-app-layout>
