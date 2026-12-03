<x-app-layout>
    <x-slot name="title">{{ $ternak->nama }}</x-slot>
    <x-slot name="header">{{ $ternak->nama }}</x-slot>
    <div class="space-y-5">
        <div class="flex flex-wrap items-start gap-4">
            <div class="flex-1">
                <div class="flex items-center gap-2"><h2 class="text-2xl font-extrabold">{{ $ternak->nama }}</h2><x-badge :color="$ternak->jenis_ternak === 'ruminansia' ? 'green' : 'amber'">{{ $ternak->jenisLabel() }}</x-badge></div>
                <p class="text-sm text-slate-500"><i>{{ $ternak->spesies }}</i> — {{ $ternak->deskripsi }}</p>
            </div>
            @can('data.kelola')
                <x-btn :href="route('fase.create', $ternak)" icon="plus">Tambah Fase</x-btn>
                <x-btn :href="route('ternak.edit', $ternak)" variant="secondary" icon="pencil">Edit</x-btn>
                <form method="POST" action="{{ route('ternak.destroy', $ternak) }}" onsubmit="return confirm('Hapus ternak ini beserta fasenya?')">@csrf @method('DELETE')<x-btn variant="ghost" icon="trash" class="text-red-600">Hapus</x-btn></form>
            @endcan
        </div>

        <x-card title="Matriks kebutuhan nutrisi" :subtitle="'Nilai min – maks per fase. Hanya nutrisi yang berlaku untuk '.$ternak->jenisLabel().' yang ditampilkan.'" :padding="false">
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Nutrisi</th>@foreach($ternak->fase as $f)<th class="text-center">{{ $f->nama_fase }}<div class="normal-case font-normal text-slate-400">basis {{ $f->basis }}</div></th>@endforeach</tr></thead>
                    <tbody>
                    @foreach($nutrisi as $n)
                        <tr>
                            <td class="font-medium">{{ $n->nama }} <span class="text-xs text-slate-400">{{ $n->satuan }}</span></td>
                            @foreach($ternak->fase as $f)
                                @php($k = $f->kebutuhan->firstWhere('nutrisi_id', $n->id))
                                <td class="text-center tabular-nums">
                                    @if($k)
                                        <span class="font-semibold">{{ $k->min_nilai !== null ? angka($k->min_nilai) : '–' }}</span> <span class="text-slate-400">s/d</span> <span class="font-semibold">{{ $k->max_nilai !== null ? angka($k->max_nilai) : '–' }}</span>
                                        <div class="text-[10px] text-slate-400">{{ $k->referensi?->kode ?? $k->sumber }} {!! $k->terverifikasi ? '<span class="text-emerald-600">✓</span>' : '<span class="text-amber-600">⚠</span>' !!}</div>
                                    @else <span class="text-slate-300">·</span> @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    <tr class="bg-slate-50">
                        <td class="text-xs text-slate-500">Asumsi / aksi</td>
                        @foreach($ternak->fase as $f)
                            <td class="text-center text-xs">
                                <div class="text-slate-500">{{ $f->asumsi }}</div>
                                <div class="mt-1 flex justify-center gap-2">
                                    @can('formulasi.simulasi')<a class="link" href="{{ route('formulasi.create', ['fase' => $f->id]) }}">Formulasi</a>@endcan
                                    @can('data.kelola')<a class="link" href="{{ route('fase.edit', $f) }}">Edit</a>@endcan
                                </div>
                            </td>
                        @endforeach
                    </tr>
                    </tbody>
                </table>
            </div>
        </x-card>
        <p class="text-xs text-slate-500">⚠ = kebutuhan belum diverifikasi terhadap dokumen sumber. Ruminansia: konsentrasi dalam BK ransum. Unggas: as-fed (± 90% BK).</p>
    </div>
</x-app-layout>
