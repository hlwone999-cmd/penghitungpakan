<x-app-layout>
    <x-slot name="title">Workspace Formulasi</x-slot>
    <x-slot name="header">Workspace Formulasi Ransum</x-slot>

    <div x-data="workspace(@js([
            'ternak' => $ternak, 'template' => $template, 'bolehSimpan' => $bolehSimpan, 'faseAwal' => $faseAwal,
            'urls' => ['data' => route('formulasi.data', '__ID__'), 'optimasi' => route('formulasi.optimasi'), 'simpan' => route('formulasi.store')],
        ]))" x-cloak class="space-y-5">

        @if($template)
            <div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
                Memuat ulang konfigurasi dari formulasi <b>{{ $template['kode'] }}</b> (bahan, harga, batas & kebutuhan dari snapshot; nilai nutrisi bahan memakai data terkini).
            </div>
        @endif

        {{-- LANGKAH 1: Ternak & fase --}}
        <x-card>
            <div class="grid gap-4 md:grid-cols-12 items-end">
                <div class="md:col-span-3">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Jenis ternak</label>
                    <select class="input" x-model="ternakId" @change="gantiTernak()">
                        <option value="">— pilih ternak —</option>
                        <template x-for="t in ternakList" :key="t.id"><option :value="t.id" x-text="`${t.nama} (${t.jenis_label})`"></option></template>
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Fase produksi</label>
                    <select class="input" x-model="faseId" @change="muat()" :disabled="!ternakId">
                        <option value="">— pilih fase —</option>
                        <template x-for="f in faseList" :key="f.id"><option :value="f.id" x-text="f.nama"></option></template>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah campuran (kg as-fed)</label>
                    <input type="number" min="1" step="any" class="input" x-model.number="totalBerat">
                </div>
                <div class="md:col-span-4 text-sm" x-show="data">
                    <div class="rounded-xl bg-slate-50 px-4 py-2.5 ring-1 ring-slate-200">
                        <div class="font-semibold text-slate-800" x-text="data?.fase.asumsi || data?.fase.nama"></div>
                        <div class="text-xs text-slate-500">Basis formulasi:
                            <b x-text="basis === 'DM' ? 'Bahan Kering (DM)' : 'As-Fed (AF)'"></b> ·
                            <span x-text="(data?.bahan.length || 0) + ' bahan tersedia untuk ' + (data?.ternak.jenis === 'ruminansia' ? 'ruminansia' : 'non-ruminansia')"></span>
                        </div>
                    </div>
                </div>
            </div>
            <div x-show="loading" class="mt-3 text-sm text-slate-500">Memuat data kebutuhan & bahan…</div>
        </x-card>

        <template x-if="!data && !loading">
            <div class="rounded-2xl border-2 border-dashed border-slate-300 bg-white p-10 text-center">
                <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700"><x-icon name="sparkles" class="h-7 w-7"/></div>
                <h3 class="font-bold text-slate-900">Mulai dengan memilih ternak dan fase produksi</h3>
                <p class="mt-1 text-sm text-slate-500">Sistem otomatis memuat kebutuhan nutrisi fase tersebut dan hanya menampilkan bahan yang sesuai untuk jenis ternaknya.</p>
            </div>
        </template>

        <template x-if="data">
        <div class="space-y-5">
            {{-- Tabs --}}
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex rounded-xl bg-slate-200/70 p-1">
                    <button class="tab" :class="tab==='bahan' ? 'tab-on' : 'tab-off'" @click="tab='bahan'"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-600 text-[10px] text-white">1</span> Bahan & Harga <span class="rounded-full bg-slate-100 px-1.5 text-xs" x-text="jumlahTerpilih"></span></button>
                    <button class="tab" :class="tab==='lp' ? 'tab-on' : 'tab-off'" @click="tab='lp'" :disabled="!jumlahTerpilih"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-violet-600 text-[10px] text-white">2</span> Linear Programming</button>
                    <button class="tab" :class="tab==='trial' ? 'tab-on' : 'tab-off'" @click="tab='trial'" :disabled="!jumlahTerpilih"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-amber-500 text-[10px] text-white">3</span> Trial & Error</button>
                </div>
                <div class="ml-auto text-xs text-slate-500" x-show="jumlahTerpilih && tab==='bahan'">Lanjutkan ke tab <b>Linear Programming</b> atau <b>Trial & Error</b> →</div>
            </div>

            {{-- ===================== TAB BAHAN ===================== --}}
            <div x-show="tab==='bahan'" class="grid gap-5 xl:grid-cols-5">
                <x-card class="xl:col-span-3" title="Katalog bahan pakan" subtitle="Klik untuk memilih. Nilai ditampilkan pada basis formulasi.">
                    <x-slot name="actions">
                        <div class="relative"><x-icon name="search" class="absolute left-2.5 top-2.5 h-4 w-4 text-slate-400"/><input class="input pl-8 w-48" placeholder="Cari bahan…" x-model="cari"></div>
                        <select class="input w-44" x-model="filterKategori"><option value="">Semua kategori</option><template x-for="k in kategoriList"><option :value="k" x-text="k"></option></template></select>
                    </x-slot>
                    <div class="grid gap-2 sm:grid-cols-2 max-h-[34rem] overflow-y-auto pr-1">
                        <template x-for="b in bahanTersaring" :key="b.id">
                            <button type="button" @click="toggle(b)" class="text-left rounded-xl border p-3 transition"
                                    :class="pilih[b.id] ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-500/30' : 'border-slate-200 hover:border-emerald-300 hover:bg-slate-50'">
                                <div class="flex items-start gap-2">
                                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded border" :class="pilih[b.id] ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-300'"><span x-show="pilih[b.id]">✓</span></span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="truncate font-semibold text-slate-900" x-text="b.nama"></div>
                                            <span class="shrink-0 text-xs font-semibold text-slate-600" x-text="rupiah(b.harga)"></span>
                                        </div>
                                        <div class="mt-0.5 flex flex-wrap gap-x-3 text-[11px] text-slate-500">
                                            <span x-text="b.kode + ' · ' + b.kategori"></span>
                                            <span>BK <b x-text="fmt(b.bk,1)"></b>%</span>
                                            <span>PK <b x-text="fmt(b.nilai.PK,1)"></b>%</span>
                                            <template x-if="b.nilai.EMU !== undefined"><span>EM <b x-text="fmt(b.nilai.EMU,0)"></b></span></template>
                                            <template x-if="b.nilai.TDN !== undefined"><span>TDN <b x-text="fmt(b.nilai.TDN,1)"></b>%</span></template>
                                        </div>
                                        <div class="mt-1" x-show="!b.terverifikasi"><span class="text-[10px] font-semibold text-amber-700">⚠ data belum diverifikasi</span></div>
                                    </div>
                                </div>
                            </button>
                        </template>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2 text-xs">
                        <span class="text-slate-500 self-center">Pilih cepat:</span>
                        <template x-for="k in kategoriList"><button type="button" class="rounded-full bg-slate-100 px-3 py-1 font-medium hover:bg-emerald-100" @click="pilihKategori(k)" x-text="'+ ' + k"></button></template>
                    </div>
                </x-card>

                <x-card class="xl:col-span-2" title="Bahan terpilih" subtitle="Harga Rp/kg as-fed & batas penggunaan (% pada basis formulasi)">
                    <x-slot name="actions"><button type="button" class="text-xs text-red-600 hover:underline" @click="kosongkan()" x-show="jumlahTerpilih">Kosongkan</button></x-slot>
                    <template x-if="!jumlahTerpilih"><p class="text-sm text-slate-500">Belum ada bahan yang dipilih.</p></template>
                    <div class="overflow-x-auto" x-show="jumlahTerpilih">
                        <table class="tbl">
                            <thead><tr><th>Bahan</th><th class="num">Harga (Rp/kg)</th><th class="num">Min %</th><th class="num">Maks %</th><th></th></tr></thead>
                            <tbody>
                            <template x-for="b in terpilih" :key="b.id">
                                <tr>
                                    <td class="max-w-[10rem]"><div class="truncate font-medium" x-text="b.nama"></div><div class="text-[10px] text-slate-400" x-text="b.maks_saran ? 'saran maks ' + fmt(b.maks_saran) + '%' : b.kategori"></div></td>
                                    <td><input type="number" min="0" step="any" class="input-sm w-24 text-right" x-model.number="pilih[b.id].harga"></td>
                                    <td><input type="number" min="0" max="100" step="any" class="input-sm w-16 text-right" x-model="pilih[b.id].min" placeholder="0"></td>
                                    <td><input type="number" min="0" max="100" step="any" class="input-sm w-16 text-right" x-model="pilih[b.id].max" placeholder="100"></td>
                                    <td><button type="button" class="text-slate-400 hover:text-red-600" @click="toggle(b)">&times;</button></td>
                                </tr>
                            </template>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2" x-show="jumlahTerpilih">
                        <x-btn type="button" variant="violet" icon="bolt" @click="tab='lp'; optimasi()">Optimasi LP</x-btn>
                        <x-btn type="button" variant="amber" icon="adjust" @click="tab='trial'">Trial & Error</x-btn>
                    </div>
                </x-card>
            </div>

            {{-- ===================== KEBUTUHAN (dipakai LP & Trial) ===================== --}}
            <div x-show="tab!=='bahan'" class="grid gap-5 xl:grid-cols-12">
                <div class="xl:col-span-8 space-y-5">

                    {{-- ===== LP ===== --}}
                    <div x-show="tab==='lp'" class="space-y-5">
                        <x-card>
                            <div class="flex flex-wrap items-center gap-4">
                                <div class="flex-1 min-w-[16rem]">
                                    <h2 class="font-bold text-slate-900">Optimasi Linear Programming — minimisasi biaya</h2>
                                    <p class="text-xs text-slate-500 mt-0.5">min Z = Σ hᵢ·xᵢ · s.t. Σxᵢ = 100%, kendala nutrisi min/maks, batas penggunaan bahan. Solver: lp_solve (CLI) dengan cadangan simplex PHP.</p>
                                </div>
                                <x-btn type="button" variant="violet" icon="bolt" @click="optimasi()" x-bind:disabled="lp.running"><span x-text="lp.running ? 'Menghitung…' : 'Jalankan Optimasi'"></span></x-btn>
                            </div>
                            <template x-if="lp.error"><div class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 whitespace-pre-line" x-text="lp.error"></div></template>
                        </x-card>

                        <template x-if="lp.res">
                        <div class="space-y-5">
                            <div class="rounded-2xl p-5 text-white shadow-lg" :class="lp.res.status==='optimal' ? 'bg-gradient-to-r from-violet-700 to-emerald-700' : 'bg-gradient-to-r from-red-700 to-rose-600'">
                                <div class="flex flex-wrap items-center gap-6">
                                    <div>
                                        <div class="text-xs uppercase tracking-wider opacity-80">Status solusi</div>
                                        <div class="text-2xl font-extrabold" x-text="lp.res.status==='optimal' ? 'OPTIMAL' : (lp.res.status==='infeasible' ? 'TIDAK LAYAK (INFEASIBLE)' : lp.res.status.toUpperCase())"></div>
                                    </div>
                                    <template x-if="lp.res.hasil">
                                        <div class="flex flex-wrap gap-6">
                                            <div><div class="text-xs opacity-80">Biaya / kg as-fed</div><div class="text-xl font-bold" x-text="rupiah(lp.res.hasil.biaya_per_kg_af, 2)"></div></div>
                                            <div><div class="text-xs opacity-80">Biaya / kg BK</div><div class="text-xl font-bold" x-text="rupiah(lp.res.hasil.biaya_per_kg_bk, 2)"></div></div>
                                            <div><div class="text-xs opacity-80" x-text="'Total ' + fmt(totalBerat) + ' kg'"></div><div class="text-xl font-bold" x-text="rupiah(lp.res.hasil.total_biaya)"></div></div>
                                            <div><div class="text-xs opacity-80">BK ransum</div><div class="text-xl font-bold" x-text="fmt(lp.res.hasil.bk_ransum,2) + '%'"></div></div>
                                        </div>
                                    </template>
                                    <div class="ml-auto text-right text-xs opacity-80">
                                        <div x-text="'Solver: ' + lp.res.solver"></div>
                                        <div x-text="lp.res.jumlah_variabel + ' variabel · ' + lp.res.jumlah_kendala + ' kendala · ' + lp.res.durasi_ms + ' ms'"></div>
                                    </div>
                                </div>
                            </div>

                            <template x-if="lp.res.diagnosis">
                                <x-card title="Diagnosis: kendala yang tidak dapat dipenuhi" class="border-red-200">
                                    <ul class="space-y-2 text-sm">
                                        <template x-for="d in lp.res.diagnosis"><li class="flex gap-2"><x-icon name="warning" class="h-5 w-5 shrink-0 text-red-600"/><span x-text="d.pesan"></span></li></template>
                                    </ul>
                                    <p class="mt-3 text-xs text-slate-500" x-show="lp.res.hasil_terdekat">Di bawah ini ditampilkan <b>solusi terdekat</b> (model elastis yang meminimalkan pelanggaran kendala). Coba tambahkan bahan sumber nutrisi tersebut, longgarkan batas bahan, atau sesuaikan kebutuhan.</p>
                                </x-card>
                            </template>

                            <template x-if="lpHasil">
                            <div class="grid gap-5 2xl:grid-cols-2">
                                <x-card title="Komposisi" :padding="false">
                                    <div class="overflow-x-auto">
                                    <table class="tbl">
                                        <thead><tr><th>Bahan</th><th class="num" x-text="'% ' + basis"></th><th class="num">% BK</th><th class="num">% AF</th><th class="num">kg</th><th class="num">Biaya</th></tr></thead>
                                        <tbody>
                                            <template x-for="r in lpBaris()" :key="r.bahan_id">
                                                <tr><td class="font-medium" x-text="r.nama"></td><td class="num font-bold text-violet-700" x-text="fmt(r.persen)"></td><td class="num" x-text="fmt(r.persen_bk)"></td><td class="num" x-text="fmt(r.persen_af)"></td><td class="num" x-text="fmt(r.berat)"></td><td class="num" x-text="rupiah(r.biaya)"></td></tr>
                                            </template>
                                            <tr class="font-bold"><td>Total</td><td class="num" x-text="fmt(lpHasil.total_persen)"></td><td class="num">100</td><td class="num">100</td><td class="num" x-text="fmt(lpHasil.total_berat)"></td><td class="num" x-text="rupiah(lpHasil.total_biaya)"></td></tr>
                                        </tbody>
                                    </table>
                                    </div>
                                    <div class="p-4"><canvas x-ref="pieLp" height="200"></canvas></div>
                                </x-card>
                                <x-card title="Nutrisi vs kebutuhan" subtitle="Surplus = nilai − min; Slack = maks − nilai" :padding="false">
                                    <div class="overflow-x-auto">
                                    <table class="tbl">
                                        <thead><tr><th>Nutrisi</th><th class="num">Nilai</th><th class="num">Min</th><th class="num">Maks</th><th class="num">Surplus</th><th class="num">Slack</th><th>Status</th></tr></thead>
                                        <tbody>
                                        <template x-for="n in Object.values(lpHasil.nutrisi)" :key="n.kode">
                                            <tr :class="n.status ? '' : 'opacity-60'">
                                                <td><span class="font-medium" x-text="n.nama"></span> <span class="text-[10px] text-slate-400" x-text="n.satuan"></span><span x-show="!n.data_lengkap" class="ml-1 text-amber-600" title="Ada bahan tanpa data nutrisi ini">*</span></td>
                                                <td class="num font-semibold" x-text="fmt(n.nilai)"></td>
                                                <td class="num" x-text="fmt(n.min)"></td><td class="num" x-text="fmt(n.max)"></td>
                                                <td class="num" x-text="fmt(n.surplus)"></td><td class="num" x-text="fmt(n.slack)"></td>
                                                <td><span class="rounded px-1.5 py-0.5 text-[11px] font-semibold" :class="statusKelas(n.status)" x-text="statusTeks(n.status)"></span></td>
                                            </tr>
                                        </template>
                                        </tbody>
                                    </table>
                                    </div>
                                    <div class="p-4 h-72"><canvas x-ref="chartLp"></canvas></div>
                                </x-card>
                            </div>
                            </template>

                            <template x-if="lpHasil && lpHasil.peringatan.length">
                                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 space-y-1">
                                    <template x-for="p in lpHasil.peringatan"><div class="flex gap-2"><span>⚠</span><span x-text="p"></span></div></template>
                                </div>
                            </template>

                            <div class="flex flex-wrap gap-2">
                                <template x-if="lp.res.komposisi && Object.keys(lp.res.komposisi).length">
                                    <div class="flex flex-wrap gap-2">
                                        @if($bolehSimpan)
                                            <x-btn type="button" icon="save" @click="bukaSimpan('LP')">Simpan Hasil LP</x-btn>
                                        @endif
                                        <x-btn type="button" variant="amber" icon="adjust" @click="salinDariLp()">Sesuaikan di Trial & Error</x-btn>
                                    </div>
                                </template>
                                <x-btn type="button" variant="secondary" icon="document" @click="lp.tampilModel = !lp.tampilModel">Lihat model LP</x-btn>
                            </div>
                            <pre x-show="lp.tampilModel" class="max-h-96 overflow-auto rounded-xl bg-slate-900 p-4 text-xs text-emerald-200" x-text="lp.res.model_lp"></pre>
                        </div>
                        </template>
                    </div>

                    {{-- ===== TRIAL & ERROR ===== --}}
                    <div x-show="tab==='trial'" class="space-y-5">
                        <x-card :padding="false">
                            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-4">
                                <div class="flex-1 min-w-[14rem]">
                                    <h2 class="font-bold text-slate-900">Advanced Trial & Error</h2>
                                    <p class="text-xs text-slate-500">Geser slider / ketik persentase — nutrisi & biaya dihitung ulang seketika.</p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <x-btn type="button" variant="secondary" size="sm" icon="scale" @click="seimbangkan()" title="Skalakan bahan yang tidak dikunci agar total = 100%">Seimbangkan 100%</x-btn>
                                    <x-btn type="button" variant="secondary" size="sm" @click="rataKan()">Bagi rata</x-btn>
                                    <x-btn type="button" variant="secondary" size="sm" icon="refresh" @click="nolkan()">Nol-kan</x-btn>
                                    <template x-if="lp.res && lp.res.komposisi && Object.keys(lp.res.komposisi).length"><x-btn type="button" variant="secondary" size="sm" icon="copy" @click="salinDariLp()">Ambil dari LP</x-btn></template>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 bg-slate-50 px-5 py-2.5 text-xs">
                                <span class="font-semibold text-slate-600">Bahan penyeimbang:</span>
                                <select class="input-sm w-48" x-model="penyeimbang"><option value="">—</option><template x-for="b in terpilih"><option :value="b.id" x-text="b.nama"></option></template></select>
                                <x-btn type="button" variant="ghost" size="sm" @click="isiSisa()" x-bind:disabled="!penyeimbang">Isi sisa ke bahan ini</x-btn>
                                <label class="flex items-center gap-1.5"><input type="checkbox" class="rounded border-slate-300 text-emerald-600" x-model="autoSeimbang" :disabled="!penyeimbang"> otomatis setiap perubahan</label>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="tbl">
                                    <thead><tr><th class="w-8"></th><th>Bahan</th><th class="w-[38%]">Komposisi</th><th class="num" x-text="'% ' + basis"></th><th class="num">% AF</th><th class="num">kg</th><th class="num">Biaya</th></tr></thead>
                                    <tbody>
                                    <template x-for="(r, i) in hasil.baris" :key="r.id">
                                        <tr :class="pilih[r.id].kunci ? 'bg-slate-50' : ''">
                                            <td><button type="button" @click="pilih[r.id].kunci = !pilih[r.id].kunci" :title="pilih[r.id].kunci ? 'Buka kunci' : 'Kunci nilai'" :class="pilih[r.id].kunci ? 'text-amber-600' : 'text-slate-300 hover:text-slate-500'">
                                                <svg x-show="pilih[r.id].kunci" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                                                <svg x-show="!pilih[r.id].kunci" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5V6.75a4.5 4.5 0 119 0v3.75M3.75 21.75h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H3.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                                            </button></td>
                                            <td class="max-w-[11rem]"><div class="truncate font-medium" x-text="r.nama"></div>
                                                <div class="text-[10px]" :class="(pilih[r.id].max !== null && pilih[r.id].max !== '' && r.persen > Number(pilih[r.id].max)) || (pilih[r.id].min && r.persen < Number(pilih[r.id].min)) ? 'text-red-600 font-semibold' : 'text-slate-400'"
                                                     x-text="'batas ' + (pilih[r.id].min || 0) + '–' + (pilih[r.id].max === null || pilih[r.id].max === '' ? 100 : pilih[r.id].max) + '%'"></div></td>
                                            <td><input type="range" class="slider" min="0" max="100" step="0.1" x-model.number="pilih[r.id].persen" @input="ubahPersen(r.id)" :disabled="pilih[r.id].kunci"></td>
                                            <td class="num"><input type="number" class="input-sm w-24 text-right font-semibold" min="0" max="100" step="0.01" x-model.number="pilih[r.id].persen" @change="ubahPersen(r.id)" :disabled="pilih[r.id].kunci"></td>
                                            <td class="num text-slate-500" x-text="fmt(r.persen_af, 2)"></td>
                                            <td class="num text-slate-500" x-text="fmt(r.berat, 2)"></td>
                                            <td class="num" x-text="rupiah(r.biaya)"></td>
                                        </tr>
                                    </template>
                                    <tr class="font-bold">
                                        <td></td><td>Total</td>
                                        <td><div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-200"><div class="h-full rounded-full transition-all" :class="Math.abs(hasil.total-100) <= 0.0001 ? 'bg-emerald-500' : (hasil.total > 100 ? 'bg-red-500' : 'bg-amber-400')" :style="`width:${Math.min(100, hasil.total)}%`"></div></div></td>
                                        <td class="num" :class="Math.abs(hasil.total-100) <= 0.0001 ? 'text-emerald-700' : 'text-red-600'" x-text="fmt(hasil.total) + '%'"></td>
                                        <td class="num">100</td><td class="num" x-text="fmt(totalBerat)"></td><td class="num" x-text="rupiah(hasil.totalBiaya)"></td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                        </x-card>

                        <div class="grid gap-5 lg:grid-cols-2">
                            <x-card title="Pemenuhan kebutuhan"><div class="h-72"><canvas x-ref="chartTrial"></canvas></div></x-card>
                            <x-card title="Komposisi ransum"><canvas x-ref="pieTrial" height="220"></canvas></x-card>
                        </div>
                    </div>
                </div>

                {{-- ===== Panel kanan: ringkasan & kebutuhan ===== --}}
                <div class="xl:col-span-4 space-y-5">
                    <template x-if="tab==='trial'">
                        <div class="rounded-2xl p-5 text-white shadow-lg transition" :class="hasil.memenuhi ? 'bg-gradient-to-br from-emerald-600 to-teal-700' : 'bg-gradient-to-br from-slate-700 to-slate-900'">
                            <div class="flex items-center justify-between">
                                <div class="text-xs uppercase tracking-wider opacity-80">Status ransum</div>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold" :class="hasil.memenuhi ? 'bg-white/20' : 'bg-red-500'" x-text="hasil.memenuhi ? 'LAYAK ✓' : (Math.abs(hasil.total-100) > 0.0001 ? 'TOTAL ≠ 100%' : jumlahMasalah + ' nutrisi di luar batas')"></span>
                            </div>
                            <div class="mt-3 grid grid-cols-2 gap-3">
                                <div><div class="text-[11px] opacity-75">Biaya / kg as-fed</div><div class="text-xl font-extrabold" x-text="rupiah(hasil.biayaAf, 2)"></div></div>
                                <div><div class="text-[11px] opacity-75">Biaya / kg BK</div><div class="text-xl font-extrabold" x-text="rupiah(hasil.biayaBk, 2)"></div></div>
                                <div><div class="text-[11px] opacity-75" x-text="'Total ' + fmt(totalBerat) + ' kg'"></div><div class="font-bold" x-text="rupiah(hasil.totalBiaya)"></div></div>
                                <div><div class="text-[11px] opacity-75">BK ransum</div><div class="font-bold" x-text="fmt(hasil.bkR, 2) + '%'"></div></div>
                            </div>
                            <template x-if="lp.res && lp.res.hasil">
                                <div class="mt-3 rounded-lg bg-white/10 px-3 py-2 text-xs">vs LP optimal: <b x-text="(hasil.biayaAf - lp.res.hasil.biaya_per_kg_af >= 0 ? '+' : '') + rupiah(hasil.biayaAf - lp.res.hasil.biaya_per_kg_af, 2)"></b> per kg as-fed</div>
                            </template>
                            @if($bolehSimpan)
                                <button type="button" class="mt-4 w-full rounded-lg bg-white py-2 text-sm font-bold text-emerald-800 hover:bg-emerald-50 disabled:opacity-50" @click="bukaSimpan('TRIAL')" :disabled="Math.abs(hasil.total-100) > 0.01">Simpan sebagai versi Trial</button>
                            @else
                                <p class="mt-4 text-[11px] opacity-75">Mode simulasi: peran Anda tidak dapat menyimpan formulasi.</p>
                            @endif
                        </div>
                    </template>

                    <template x-if="tab==='trial' && saran.length">
                        <x-card title="Saran penyesuaian">
                            <ul class="space-y-2 text-xs">
                                <template x-for="s in saran"><li class="flex gap-2 rounded-lg p-2" :class="s.tipe==='kurang' ? 'bg-red-50 text-red-800' : 'bg-amber-50 text-amber-900'">
                                    <span class="font-bold" x-text="s.tipe==='kurang' ? '▼' : '▲'"></span>
                                    <span><b x-text="s.n.nama + ': '"></b><span x-text="s.teks"></span></span></li></template>
                            </ul>
                        </x-card>
                    </template>

                    <x-card title="Kebutuhan nutrisi" :padding="false">
                        <x-slot name="actions"><span class="text-[11px] text-slate-500" x-text="'basis ' + basis"></span></x-slot>
                        <div class="overflow-x-auto">
                        <table class="tbl">
                            <thead><tr><th>Nutrisi</th><th class="num">Min</th><th class="num">Maks</th><th class="num" x-show="tab==='trial'">Ransum</th></tr></thead>
                            <tbody>
                            <template x-for="n in data.nutrisi" :key="n.kode">
                                <tr>
                                    <td class="text-xs">
                                        <div class="font-medium" x-text="n.nama"></div>
                                        <div class="text-[10px] text-slate-400"><span x-text="n.satuan"></span>
                                            <template x-if="data.kebutuhan[n.kode]"><span x-text="' · ' + (data.kebutuhan[n.kode].sumber || '')"></span></template>
                                            <template x-if="kebutuhanDiubah(n.kode)"><button type="button" class="ml-1 font-semibold text-sky-600" @click="resetKebutuhan(n.kode)">diubah · reset</button></template>
                                        </div>
                                    </td>
                                    <td><input type="number" step="any" min="0" class="input-sm w-16 text-right" :class="kebutuhanDiubah(n.kode) ? 'bg-sky-50' : ''" x-model="kebutuhan[n.kode].min"></td>
                                    <td><input type="number" step="any" min="0" class="input-sm w-16 text-right" :class="kebutuhanDiubah(n.kode) ? 'bg-sky-50' : ''" x-model="kebutuhan[n.kode].max"></td>
                                    <td class="num text-xs" x-show="tab==='trial'">
                                        <span class="rounded px-1.5 py-0.5 font-semibold" :class="statusKelas(hasil.nutrisi[n.kode].status)" x-text="fmt(hasil.nutrisi[n.kode].nilai, n.satuan === '%' ? 3 : 1)"></span>
                                        <span x-show="hasil.nutrisi[n.kode].tanpa.length && hasil.nutrisi[n.kode].status" class="text-amber-600" :title="'Tanpa data: ' + hasil.nutrisi[n.kode].tanpa.join(', ')">*</span>
                                    </td>
                                </tr>
                            </template>
                            </tbody>
                        </table>
                        </div>
                        <p class="px-4 py-3 text-[11px] text-slate-500">Kosongkan min & maks untuk tidak membatasi nutrisi tersebut. Perubahan tercatat di snapshot sebagai "diubah pengguna". <span class="text-amber-600">*</span> = ada bahan tanpa data nutrisi ini (dianggap 0).</p>
                    </x-card>
                </div>
            </div>
        </div>
        </template>

        {{-- Modal simpan --}}
        <div x-show="simpan.buka" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @keydown.escape.window="simpan.buka=false">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl" @click.outside="simpan.buka=false">
                <h3 class="text-lg font-bold" x-text="simpan.metode === 'LP' ? 'Simpan hasil Linear Programming' : 'Simpan versi Trial & Error'"></h3>
                <p class="mt-1 text-xs text-slate-500">Seluruh data nutrisi bahan, harga, batas, dan kebutuhan saat ini akan disimpan sebagai <b>snapshot</b> sehingga hasil dapat direproduksi walau database berubah.</p>
                <div class="mt-4 space-y-3">
                    <div><label class="text-sm font-medium">Nama formulasi</label><input class="input mt-1" x-model="simpan.nama" maxlength="255"></div>
                    <div><label class="text-sm font-medium">Catatan</label><textarea class="input mt-1" rows="3" x-model="simpan.catatan" placeholder="mis. harga pasar Malang Desember 2026"></textarea></div>
                </div>
                <template x-if="simpan.error"><div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 whitespace-pre-line" x-text="simpan.error"></div></template>
                <div class="mt-5 flex justify-end gap-2">
                    <x-btn type="button" variant="secondary" @click="simpan.buka=false">Batal</x-btn>
                    <x-btn type="button" icon="save" @click="kirimSimpan()" x-bind:disabled="simpan.proses || !simpan.nama"><span x-text="simpan.proses ? 'Menyimpan…' : 'Simpan'"></span></x-btn>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
