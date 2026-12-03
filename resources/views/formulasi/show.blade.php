<x-app-layout>
    <x-slot name="title">{{ $f->kode }}</x-slot>
    <x-slot name="header">Detail Formulasi</x-slot>

    <div class="space-y-5">
        <div class="flex flex-wrap items-start gap-4">
            <div class="flex-1 min-w-[16rem]">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-2xl font-extrabold text-slate-900">{{ $f->nama }}</h2>
                    <x-metode :metode="$f->metode"/> <x-status-formulasi :status="$f->status"/>
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    <span class="font-mono">{{ $f->kode }}</span> · {{ $f->ternak->nama }} — {{ $f->fase->nama_fase }}{{ $s['fase']['asumsi'] ? ' ('.$s['fase']['asumsi'].')' : '' }}
                    · basis {{ $f->basis === 'DM' ? 'bahan kering' : 'as-fed' }} · oleh {{ $f->user->name }} · {{ $f->created_at->translatedFormat('d F Y H:i') }}
                    @if($f->solver) · solver <b>{{ $f->solver }}</b>@endif
                </p>
                @if($f->sumber)<p class="text-xs text-slate-500 mt-1">Turunan dari <a class="link" href="{{ route('formulasi.show', $f->sumber) }}">{{ $f->sumber->kode }}</a></p>@endif
            </div>
            <div class="flex flex-wrap gap-2">
                @can('export', $f)
                    <x-btn :href="route('laporan.pdf', $f)" variant="secondary" icon="download">PDF</x-btn>
                    <x-btn :href="route('laporan.excel', $f)" variant="secondary" icon="download">Excel</x-btn>
                @endcan
                <form method="POST" action="{{ route('formulasi.reproduksi', $f) }}">@csrf<x-btn variant="secondary" icon="refresh" title="Hitung/optimasi ulang hanya dari snapshot">Uji Reproduksi</x-btn></form>
                @can('formulasi.simulasi')<x-btn :href="route('formulasi.create', ['dari' => $f->id])" variant="amber" icon="adjust">Buka di Workspace</x-btn>@endcan
            </div>
        </div>

        @if($r = session('reproduksi'))
            <div class="rounded-xl border px-4 py-3 text-sm {{ $r['berhasil'] ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-red-200 bg-red-50 text-red-900' }}">
                <div class="font-bold">{{ $r['berhasil'] ? '✓ Reproduksi berhasil — hasil identik dengan yang tersimpan.' : '✗ Hasil reproduksi berbeda dari yang tersimpan.' }}</div>
                <div class="text-xs mt-1">{{ $r['info'] }} Selisih maksimum: <b>{{ $r['maks_selisih'] === null ? '–' : number_format($r['maks_selisih'], 8, ',', '.') }}</b></div>
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <x-stat label="Biaya / kg as-fed" :value="rupiah($h['biaya_per_kg_af'], 2)" icon="chart"/>
            <x-stat label="Biaya / kg BK" :value="rupiah($h['biaya_per_kg_bk'], 2)" icon="chart" color="sky"/>
            <x-stat label="Total biaya" :value="rupiah($h['total_biaya'])" :hint="angka($h['total_berat']).' kg campuran'" icon="scale" color="amber"/>
            <x-stat label="BK ransum" :value="angka($h['bk_ransum'], 2).'%'" icon="beaker" color="violet"/>
            <x-stat label="Nutrisi terpenuhi" :value="collect($h['nutrisi'])->where('status','ok')->count().' / '.collect($h['nutrisi'])->whereNotNull('status')->count()" icon="check-circle"/>
        </div>

        @if(!empty($h['peringatan']))
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 space-y-1">
                @foreach($h['peringatan'] as $p)<div class="flex gap-2"><span>⚠</span><span>{{ $p }}</span></div>@endforeach
            </div>
        @endif

        <div class="grid gap-5 xl:grid-cols-2">
            <x-card title="Komposisi ransum" :subtitle="'Persentase pada basis '.($f->basis === 'DM' ? 'BK' : 'as-fed').'; kg & biaya untuk pencampuran (as-fed)'" :padding="false">
                <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Bahan</th><th class="num">% {{ $f->basis }}</th><th class="num">% BK</th><th class="num">% As-Fed</th><th class="num">kg</th><th class="num">Rp/kg</th><th class="num">Biaya</th></tr></thead>
                    <tbody>
                    @foreach(collect($h['komposisi'])->where('persen', '>', 0)->sortByDesc('persen') as $r)
                        <tr>
                            <td><a href="{{ route('bahan.show', $r['bahan_id']) }}" class="font-medium hover:underline">{{ $r['nama'] }}</a><div class="text-[10px] text-slate-400">{{ $r['kode'] }} · {{ $r['kategori'] }}</div></td>
                            <td class="num font-bold text-emerald-700">{{ angka($r['persen']) }}</td>
                            <td class="num">{{ angka($r['persen_bk']) }}</td>
                            <td class="num">{{ angka($r['persen_af']) }}</td>
                            <td class="num">{{ angka($r['berat']) }}</td>
                            <td class="num">{{ rupiah($r['harga']) }}</td>
                            <td class="num">{{ rupiah($r['biaya']) }}</td>
                        </tr>
                    @endforeach
                    <tr class="font-bold bg-slate-50"><td>Total</td><td class="num">{{ angka($h['total_persen']) }}</td><td class="num">100</td><td class="num">100</td><td class="num">{{ angka($h['total_berat']) }}</td><td></td><td class="num">{{ rupiah($h['total_biaya']) }}</td></tr>
                    </tbody>
                </table>
                </div>
                <div class="p-5"><canvas id="pie" height="220"></canvas></div>
            </x-card>

            <x-card title="Kandungan nutrisi vs kebutuhan" subtitle="Nutrisi_akhir = Σ (persentase bahan × nilai nutrisi bahan)" :padding="false">
                <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Nutrisi</th><th class="num">Nilai ({{ $f->basis }})</th><th class="num">BK</th><th class="num">As-Fed</th><th class="num">Min</th><th class="num">Maks</th><th class="num">Surplus</th><th class="num">Slack</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach($h['nutrisi'] as $n)
                        <tr class="{{ $n['status'] ? '' : 'text-slate-400' }}">
                            <td><span class="font-medium {{ $n['status'] ? 'text-slate-800' : '' }}">{{ $n['nama'] }}</span> <span class="text-[10px]">{{ $n['satuan'] }}</span>@unless($n['data_lengkap'])<span class="text-amber-600" title="Tanpa data: {{ implode(', ', $n['bahan_tanpa_data']) }}">*</span>@endunless</td>
                            <td class="num font-semibold">{{ angka($n['nilai']) }}</td>
                            <td class="num">{{ angka($n['nilai_bk']) }}</td>
                            <td class="num">{{ angka($n['nilai_af']) }}</td>
                            <td class="num">{{ angka($n['min']) }}</td>
                            <td class="num">{{ angka($n['max']) }}</td>
                            <td class="num">{{ angka($n['surplus']) }}</td>
                            <td class="num">{{ angka($n['slack']) }}</td>
                            <td>
                                @if($n['status']==='ok')<x-badge color="green">✓ Memenuhi</x-badge>
                                @elseif($n['status']==='kurang')<x-badge color="red">▼ Kurang</x-badge>
                                @elseif($n['status']==='lebih')<x-badge color="amber">▲ Berlebih</x-badge>
                                @else – @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
                <div class="p-5 h-80"><canvas id="bar"></canvas></div>
            </x-card>
        </div>

        <div class="grid gap-5 xl:grid-cols-3">
            <x-card title="Snapshot data (reproduktibilitas)" class="xl:col-span-2" :padding="false">
                <x-slot name="actions">
                    <span class="text-xs text-slate-500">Diambil {{ \Carbon\Carbon::parse($s['dibuat_pada'])->translatedFormat('d M Y H:i:s') }}</span>
                    @if($f->metode === 'LP')<x-btn size="sm" variant="ghost" :href="route('formulasi.model-lp', $f)" icon="download">Model .lp</x-btn>@endif
                </x-slot>
                <div class="overflow-x-auto max-h-96">
                    <table class="tbl text-xs">
                        <thead><tr><th>Bahan</th><th>Basis</th><th class="num">Harga</th><th class="num">Min</th><th class="num">Maks</th>
                            @foreach($s['nutrisi'] as $k => $n)<th class="num" title="{{ $n['nama'] }} ({{ $n['satuan'] }})">{{ $k }}</th>@endforeach<th>Verif.</th></tr></thead>
                        <tbody>
                        @foreach($s['bahan'] as $b)
                            <tr><td class="whitespace-nowrap">{{ $b['nama'] }}</td><td>{{ $b['basis'] }}</td><td class="num">{{ angka($b['harga'], 0) }}</td><td class="num">{{ angka($b['min']) }}</td><td class="num">{{ angka($b['max']) }}</td>
                                @foreach($s['nutrisi'] as $k => $n)<td class="num {{ array_key_exists($k, $b['nilai']) ? '' : 'text-slate-300' }}">{{ array_key_exists($k, $b['nilai']) ? angka($b['nilai'][$k], 2) : 'n/a' }}</td>@endforeach
                                <td>{!! $b['terverifikasi'] ? '<span class="text-emerald-600">✓</span>' : '<span class="text-amber-600">⚠</span>' !!}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-3 text-xs text-slate-600">
                    <b>Kebutuhan:</b>
                    @foreach($s['kebutuhan'] as $k => $v)
                        <span class="mr-3 whitespace-nowrap">{{ $k }} {{ $v['min'] !== null ? '≥ '.angka($v['min']) : '' }}{{ $v['min'] !== null && $v['max'] !== null ? ', ' : '' }}{{ $v['max'] !== null ? '≤ '.angka($v['max']) : '' }} <span class="text-slate-400">({{ $v['sumber'] }})</span>@if($v['diubah'] ?? false)<span class="text-sky-600">*</span>@endif</span>
                    @endforeach
                </div>
            </x-card>

            <div class="space-y-5">
                @if(!empty($h['lp']))
                    <x-card title="Informasi Linear Programming">
                        <dl class="grid grid-cols-2 gap-3 text-sm">
                            <div><dt class="text-xs text-slate-500">Nilai fungsi objektif</dt><dd class="font-semibold">{{ rupiah($h['lp']['objektif'], 4) }}/kg {{ $f->basis }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Waktu komputasi</dt><dd class="font-semibold">{{ angka($h['lp']['durasi_ms'], 2) }} ms</dd></div>
                            <div><dt class="text-xs text-slate-500">Variabel keputusan</dt><dd class="font-semibold">{{ $h['lp']['jumlah_variabel'] }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Kendala</dt><dd class="font-semibold">{{ $h['lp']['jumlah_kendala'] }}</dd></div>
                        </dl>
                    </x-card>
                @endif
                <x-card title="Referensi ilmiah">
                    <ol class="list-decimal space-y-1.5 pl-4 text-xs text-slate-600">
                        @forelse($s['referensi'] as $kode => $sit)<li><b>[{{ $kode }}]</b> {{ $sit }}</li>@empty<li>Tidak ada referensi tercatat.</li>@endforelse
                    </ol>
                </x-card>
                <x-card title="Catatan">
                    @if($f->user_id === auth()->id() || auth()->user()->can('formulasi.lihat-semua'))
                        <form method="POST" action="{{ route('formulasi.update', $f) }}" class="space-y-2">@csrf @method('PATCH')
                            <input name="nama" value="{{ $f->nama }}" class="input">
                            <textarea name="catatan" rows="3" class="input" placeholder="Catatan…">{{ $f->catatan }}</textarea>
                            <x-btn size="sm" variant="secondary">Simpan catatan</x-btn>
                        </form>
                    @else
                        <p class="text-sm text-slate-600">{{ $f->catatan ?: '–' }}</p>
                    @endif
                </x-card>
                @if($lain->count())
                    <x-card title="Bandingkan dengan formulasi lain (fase sama)">
                        <ul class="space-y-1 text-sm">
                            @foreach($lain as $o)
                                <li class="flex items-center justify-between gap-2">
                                    <span><x-metode :metode="$o->metode"/> {{ $o->kode }}</span>
                                    <a class="link text-xs" href="{{ route('perbandingan.lihat', ['ids' => [$f->id, $o->id]]) }}">Bandingkan →</a>
                                </li>
                            @endforeach
                        </ul>
                    </x-card>
                @endif
                @can('delete', $f)
                    <form method="POST" action="{{ route('formulasi.destroy', $f) }}" onsubmit="return confirm('Hapus formulasi ini?')">@csrf @method('DELETE')
                        <x-btn variant="ghost" size="sm" icon="trash" class="text-red-600">Hapus formulasi</x-btn>
                    </form>
                @endcan
            </div>
        </div>
    </div>

    @push('scripts')
    <script type="module">
        const h = @js($h);
        const rows = Object.values(h.nutrisi).filter(n => n.status && n.pemenuhan !== null);
        new Chart(document.getElementById('bar'), {
            type: 'bar',
            data: { labels: rows.map(n => n.nama), datasets: [{ label: '% pemenuhan', data: rows.map(n => n.pemenuhan),
                backgroundColor: rows.map(n => n.status === 'ok' ? '#059669' : (n.status === 'kurang' ? '#dc2626' : '#d97706')), borderRadius: 6 }] },
            options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { suggestedMax: 150, ticks: { callback: v => v + '%' } } } }
        });
        const items = h.komposisi.filter(r => r.persen > 0);
        const pal = ['#047857','#f59e0b','#2563eb','#db2777','#7c3aed','#0891b2','#65a30d','#ea580c','#475569','#be123c','#0d9488','#a16207'];
        new Chart(document.getElementById('pie'), { type: 'doughnut',
            data: { labels: items.map(r => r.nama), datasets: [{ data: items.map(r => r.persen), backgroundColor: items.map((_, i) => pal[i % pal.length]) }] },
            options: { cutout: '60%', plugins: { legend: { position: 'right', labels: { boxWidth: 10, font: { size: 11 } } } } } });
    </script>
    @endpush
</x-app-layout>
