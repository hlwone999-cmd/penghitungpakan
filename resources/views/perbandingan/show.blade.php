<x-app-layout>
    <x-slot name="title">Perbandingan</x-slot>
    <x-slot name="header">{{ $p ? $p->nama : 'Hasil Perbandingan' }}</x-slot>
    @php($warna = ['#047857', '#7c3aed', '#d97706', '#2563eb', '#db2777', '#0891b2'])
    <div class="space-y-5">
        @if($p?->catatan)<p class="text-sm text-slate-600">{{ $p->catatan }}</p>@endif
        @unless($faseSama)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">⚠ Formulasi yang dibandingkan berasal dari fase/ternak berbeda — kebutuhan nutrisinya tidak sama, bandingkan dengan hati-hati.</div>
        @endunless

        <div class="flex flex-wrap gap-2">
            @can('laporan.export')
                <x-btn variant="secondary" icon="download" :href="route('laporan.perbandingan.pdf', $p ? ['perbandingan' => $p->id] : ['ids' => $ids])">PDF</x-btn>
                <x-btn variant="secondary" icon="download" :href="route('laporan.perbandingan.excel', $p ? ['perbandingan' => $p->id] : ['ids' => $ids])">Excel</x-btn>
            @endcan
            @unless($p)
                <form method="POST" action="{{ route('perbandingan.store') }}" class="flex flex-wrap items-center gap-2" x-data="{ buka: false }">
                    @csrf
                    @foreach($ids as $id)<input type="hidden" name="ids[]" value="{{ $id }}">@endforeach
                    <x-btn type="button" variant="secondary" icon="save" @click="buka = !buka">Simpan grup</x-btn>
                    <template x-if="buka"><div class="flex gap-2"><input name="nama" required class="input w-64" placeholder="Nama grup, mis. LP vs Trial laktasi"><x-btn size="sm">Simpan</x-btn></div></template>
                </form>
            @else
                <form method="POST" action="{{ route('perbandingan.destroy', $p) }}" onsubmit="return confirm('Hapus grup?')">@csrf @method('DELETE')<x-btn variant="ghost" icon="trash" class="text-red-600">Hapus grup</x-btn></form>
            @endunless
        </div>

        {{-- Kartu ringkas --}}
        <div class="grid gap-4" style="grid-template-columns: repeat({{ min(count($formulasi), 3) }}, minmax(0, 1fr));">
            @foreach($formulasi as $i => $f)
                <div class="relative rounded-2xl border-2 bg-white p-5 shadow-sm" style="border-color: {{ $warna[$i % 6] }}">
                    @if($i === $termurah)<span class="absolute -top-3 right-4 rounded-full bg-emerald-600 px-3 py-0.5 text-xs font-bold text-white shadow">★ Termurah</span>@endif
                    <div class="flex items-center gap-2"><x-metode :metode="$f->metode"/><x-status-formulasi :status="$f->status"/>@if($i===0)<x-badge>acuan</x-badge>@endif</div>
                    <a href="{{ route('formulasi.show', $f) }}" class="mt-2 block font-bold hover:underline">{{ $f->nama }}</a>
                    <div class="text-xs text-slate-500">{{ $f->kode }} · {{ $f->fase->nama_fase }}</div>
                    <div class="mt-3 text-2xl font-extrabold">{{ rupiah($f->biaya_per_kg, 2) }}<span class="text-sm font-medium text-slate-500">/kg as-fed</span></div>
                    @if($i > 0)
                        @php($b = $biaya[$i])
                        <div class="text-sm font-semibold {{ $b['selisih'] > 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ $b['selisih'] > 0 ? '+' : '' }}{{ rupiah($b['selisih'], 2) }} ({{ $b['selisih_persen'] !== null ? ($b['selisih_persen'] > 0 ? '+' : '').angka($b['selisih_persen'], 2).'%' : '–' }}) vs acuan</div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="grid gap-5 xl:grid-cols-2">
            <x-card title="Komposisi (% basis formulasi)" :padding="false">
                <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Bahan</th>@foreach($formulasi as $i => $f)<th class="num" style="color: {{ $warna[$i % 6] }}">{{ $f->kode }}</th>@endforeach</tr></thead>
                    <tbody>
                    @foreach($bahan as $b)
                        <tr><td class="font-medium">{{ $b['nama'] }}</td>
                            @foreach($formulasi as $i => $f)
                                @php($v = $b['nilai'][$i] ?? 0)
                                @php($d = $v - ($b['nilai'][0] ?? 0))
                                <td class="num {{ $v ? '' : 'text-slate-300' }}">{{ angka($v) }}@if($i > 0 && abs($d) > 0.0001)<div class="text-[10px] {{ $d > 0 ? 'text-sky-600' : 'text-orange-600' }}">{{ $d > 0 ? '+' : '' }}{{ angka($d, 2) }}</div>@endif</td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
            </x-card>
            <x-card title="Nutrisi" :padding="false">
                <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Nutrisi</th>@foreach($formulasi as $i => $f)<th class="num" style="color: {{ $warna[$i % 6] }}">{{ $f->kode }}</th>@endforeach</tr></thead>
                    <tbody>
                    @foreach($nutrisi as $n)
                        <tr><td><span class="font-medium">{{ $n['nama'] }}</span> <span class="text-[10px] text-slate-400">{{ $n['satuan'] }}</span></td>
                            @foreach($formulasi as $i => $f)
                                @php($st = $n['status'][$i] ?? null)
                                @php($d = ($n['nilai'][$i] ?? 0) - ($n['nilai'][0] ?? 0))
                                <td class="num"><span class="rounded px-1 {{ $st === 'ok' ? 'bg-emerald-50 text-emerald-700' : ($st === 'kurang' ? 'bg-red-50 text-red-700' : ($st === 'lebih' ? 'bg-amber-50 text-amber-800' : '')) }}">{{ angka($n['nilai'][$i] ?? null, 3) }}</span>
                                    @if($i > 0 && abs($d) > 0.0001)<div class="text-[10px] text-slate-400">{{ $d > 0 ? '+' : '' }}{{ angka($d, 3) }}</div>@endif</td>
                            @endforeach
                        </tr>
                    @endforeach
                    <tr class="bg-slate-50 font-semibold"><td>Biaya/kg as-fed</td>@foreach($formulasi as $i => $f)<td class="num">{{ rupiah($biaya[$i]['per_kg_af'], 2) }}</td>@endforeach</tr>
                    <tr class="bg-slate-50 font-semibold"><td>Biaya/kg BK</td>@foreach($formulasi as $i => $f)<td class="num">{{ rupiah($biaya[$i]['per_kg_bk'], 2) }}</td>@endforeach</tr>
                    </tbody>
                </table>
                </div>
            </x-card>
        </div>

        <div class="grid gap-5 xl:grid-cols-2">
            <x-card title="Biaya per kg (as-fed)"><div class="h-72"><canvas id="cBiaya"></canvas></div></x-card>
            <x-card title="Pemenuhan kebutuhan (%)"><div class="h-72"><canvas id="cNutrisi"></canvas></div></x-card>
        </div>
    </div>
    @push('scripts')
    <script type="module">
        const f = @js($formulasi->map(fn($f) => ['kode' => $f->kode, 'biaya' => $f->biaya_per_kg, 'nutrisi' => $f->hasil['nutrisi']]));
        const warna = @js($warna);
        new Chart(document.getElementById('cBiaya'), { type: 'bar', data: { labels: f.map(x => x.kode), datasets: [{ data: f.map(x => x.biaya), backgroundColor: f.map((_, i) => warna[i % 6]), borderRadius: 8 }] },
            options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { ticks: { callback: v => rupiah(v) } } } } });
        const kode = Object.keys(f[0].nutrisi).filter(k => f[0].nutrisi[k].pemenuhan !== null && f[0].nutrisi[k].status);
        new Chart(document.getElementById('cNutrisi'), { type: 'bar', data: { labels: kode.map(k => f[0].nutrisi[k].nama),
            datasets: f.map((x, i) => ({ label: x.kode, data: kode.map(k => x.nutrisi[k]?.pemenuhan ?? null), backgroundColor: warna[i % 6], borderRadius: 4 })) },
            options: { maintainAspectRatio: false, scales: { y: { ticks: { callback: v => v + '%' } } } } });
    </script>
    @endpush
</x-app-layout>
