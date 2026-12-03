<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>
    <x-slot name="header">Dashboard</x-slot>

    <div class="space-y-6">
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-800 via-emerald-700 to-teal-600 p-6 sm:p-8 text-white shadow-xl">
            <div class="absolute -right-10 -top-10 h-56 w-56 rounded-full bg-amber-300/20 blur-2xl"></div>
            <div class="absolute right-24 bottom-0 h-32 w-32 rounded-full bg-white/10 blur-xl"></div>
            <div class="relative flex flex-wrap items-center gap-6">
                <div class="flex-1 min-w-[16rem]">
                    <div class="text-sm text-emerald-100">Selamat datang, {{ auth()->user()->name }} 👋</div>
                    <h2 class="mt-1 text-2xl sm:text-3xl font-extrabold tracking-tight">Susun ransum optimal dengan presisi.</h2>
                    <p class="mt-2 max-w-2xl text-sm text-emerald-50/90">Gunakan <b>Linear Programming</b> untuk mencari komposisi berbiaya minimum, lalu sempurnakan dengan <b>Advanced Trial & Error</b> — semua tersimpan bersama snapshot data agar dapat direproduksi.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @can('formulasi.simulasi')<a href="{{ route('formulasi.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-amber-400 px-5 py-3 font-bold text-emerald-950 shadow-lg hover:bg-amber-300"><x-icon name="plus" class="h-5 w-5"/> Formulasi Baru</a>@endcan
                    <a href="{{ route('bahan.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-5 py-3 font-semibold hover:bg-white/25"><x-icon name="leaf" class="h-5 w-5"/> Database Bahan</a>
                </div>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat label="Bahan pakan" :value="$stat['bahan']" :hint="$stat['bahan_verif'].' terverifikasi · '.($stat['bahan'] - $stat['bahan_verif']).' perlu verifikasi'" icon="leaf"/>
            <x-stat label="Jenis ternak" :value="$stat['ternak']" hint="ruminansia & non-ruminansia" icon="cow" color="sky"/>
            <x-stat label="Formulasi tersimpan" :value="$stat['formulasi']" :hint="$stat['lp'].' LP · '.$stat['trial'].' Trial'" icon="document" color="violet"/>
            <x-stat label="Rata-rata biaya" :value="$stat['rata_biaya'] ? rupiah($stat['rata_biaya']) : '–'" hint="per kg ransum as-fed" icon="chart" color="amber"/>
        </div>

        <div class="grid gap-5 xl:grid-cols-3">
            <x-card title="Statistik biaya formulasi terakhir" subtitle="Rp per kg as-fed" class="xl:col-span-2">
                @if($grafik->count())
                    <div class="h-72"><canvas id="grafikBiaya"></canvas></div>
                @else
                    <p class="py-16 text-center text-sm text-slate-500">Belum ada data formulasi.</p>
                @endif
            </x-card>
            <div class="space-y-5">
                <x-card title="Formulasi termurah">
                    @if($t = $stat['termurah'])
                        <a href="{{ route('formulasi.show', $t) }}" class="block rounded-xl bg-emerald-50 p-4 hover:bg-emerald-100">
                            <div class="text-xs text-emerald-700">{{ $t->ternak->nama }} · {{ $t->fase->nama_fase }}</div>
                            <div class="font-bold text-slate-900">{{ $t->nama }}</div>
                            <div class="mt-1 text-2xl font-extrabold text-emerald-700">{{ rupiah($t->biaya_per_kg, 2) }}<span class="text-sm font-medium text-slate-500">/kg</span></div>
                        </a>
                    @else
                        <p class="text-sm text-slate-500">–</p>
                    @endif
                </x-card>
                <x-card title="Per jenis ternak">
                    <ul class="space-y-2 text-sm">
                        @forelse($perTernak as $p)
                            <li class="flex justify-between"><span>{{ $p->nama }} <span class="text-xs text-slate-400">({{ $p->jumlah }})</span></span><span class="font-semibold">{{ rupiah($p->rata) }}/kg</span></li>
                        @empty
                            <li class="text-slate-500">–</li>
                        @endforelse
                    </ul>
                </x-card>
                <x-card title="Mesin solver LP">
                    <div class="flex items-center gap-3 text-sm">
                        <span class="h-2.5 w-2.5 rounded-full {{ $solver->name() === 'lp_solve' ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        <span><b>{{ $solver->name() }}</b> {{ $solver->name() === 'lp_solve' ? '(binary eksternal aktif)' : '(lp_solve tidak ditemukan — memakai simplex PHP)' }}</span>
                    </div>
                </x-card>
            </div>
        </div>

        <x-card title="Formulasi terbaru" :padding="false">
            <x-slot name="actions"><a href="{{ route('formulasi.index') }}" class="link text-sm">Lihat semua →</a></x-slot>
            <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>Kode</th><th>Nama</th><th>Ternak & Fase</th><th>Metode</th><th>Status</th><th class="num">Rp/kg as-fed</th><th>Waktu</th></tr></thead>
                <tbody>
                @forelse($terbaru as $f)
                    <tr>
                        <td><a href="{{ route('formulasi.show', $f) }}" class="link font-mono text-xs">{{ $f->kode }}</a></td>
                        <td>{{ $f->nama }}</td>
                        <td class="text-xs">{{ $f->ternak->nama }} — {{ $f->fase->nama_fase }}</td>
                        <td><x-metode :metode="$f->metode"/></td>
                        <td><x-status-formulasi :status="$f->status"/></td>
                        <td class="num font-semibold">{{ rupiah($f->biaya_per_kg, 2) }}</td>
                        <td class="text-xs text-slate-500">{{ $f->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center text-slate-500">Belum ada formulasi. Mulai dari tombol <b>Formulasi Baru</b>.</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
        </x-card>

        @if($stat['bahan'] - $stat['bahan_verif'] > 0)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                <div class="font-bold flex items-center gap-2"><x-icon name="warning" class="h-5 w-5"/> {{ $stat['bahan'] - $stat['bahan_verif'] }} bahan pakan belum diverifikasi</div>
                <p class="mt-1">Data awal diisi dari tabel referensi (NRC, Feedipedia, Hartadi dkk.). Cocokkan setiap nilai dengan dokumen sumber, lalu tandai <b>Terverifikasi</b> di halaman bahan. Data belum terverifikasi tetap dapat dipakai, tetapi diberi peringatan di setiap hasil & laporan.</p>
            </div>
        @endif
    </div>

    @if($grafik->count())
    @push('scripts')
    <script type="module">
        const g = @js($grafik);
        new Chart(document.getElementById('grafikBiaya'), {
            type: 'bar',
            data: { labels: g.map(x => x.label), datasets: [{ label: 'Rp/kg as-fed', data: g.map(x => x.biaya),
                backgroundColor: g.map(x => x.metode === 'LP' ? '#7c3aed' : '#f59e0b'), borderRadius: 8 }] },
            options: { maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { title: (c) => g[c[0].dataIndex].nama, label: (c) => rupiah(c.raw, 2) + ' (' + g[c.dataIndex].metode + ')' } } },
                scales: { y: { ticks: { callback: v => rupiah(v) } }, x: { ticks: { font: { size: 9 } } } } }
        });
    </script>
    @endpush
    @endif
</x-app-layout>
