<x-app-layout>
    <x-slot name="title">Referensi Ilmiah</x-slot>
    <x-slot name="header">Referensi Ilmiah</x-slot>
    <div class="mb-5 flex items-center justify-between gap-3">
        <p class="text-sm text-slate-500">Seluruh data nutrisi bahan & kebutuhan ternak terhubung ke tabel referensi ini (nama, tahun, DOI/URL).</p>
        @can('data.kelola')<x-btn :href="route('referensi.create')" icon="plus">Tambah Referensi</x-btn>@endcan
    </div>
    <div class="grid gap-4">
        @foreach($referensi as $r)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start gap-3">
                    <span class="rounded-lg bg-emerald-100 px-2.5 py-1 font-mono text-xs font-bold text-emerald-800">{{ $r->kode }}</span>
                    <div class="flex-1 min-w-[14rem]">
                        <div class="font-semibold">{{ $r->judul }}</div>
                        <div class="text-sm text-slate-600">{{ $r->sitasi() }}</div>
                        <div class="mt-2 flex flex-wrap gap-2 text-xs">
                            <x-badge color="blue">{{ \App\Models\Referensi::JENIS[$r->jenis] ?? $r->jenis }}</x-badge>
                            <x-badge>{{ $r->jumlah_bahan }} bahan</x-badge><x-badge>{{ $r->jumlah_nilai }} nilai nutrisi</x-badge><x-badge>{{ $r->jumlah_kebutuhan }} kebutuhan</x-badge>
                            @if($r->doi)<a class="link" target="_blank" rel="noopener" href="https://doi.org/{{ $r->doi }}">DOI ↗</a>@endif
                            @if($r->url)<a class="link" target="_blank" rel="noopener" href="{{ $r->url }}">URL ↗</a>@endif
                        </div>
                    </div>
                    @can('data.kelola')
                        <div class="flex gap-1">
                            <x-btn size="sm" variant="ghost" :href="route('referensi.edit', $r)" icon="pencil"></x-btn>
                            <form method="POST" action="{{ route('referensi.destroy', $r) }}" onsubmit="return confirm('Hapus referensi?')">@csrf @method('DELETE')<x-btn size="sm" variant="ghost" icon="trash" class="text-red-600"></x-btn></form>
                        </div>
                    @endcan
                </div>
            </div>
        @endforeach
    </div>
</x-app-layout>
