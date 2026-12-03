<x-app-layout>
    <x-slot name="title">Database Bahan Pakan</x-slot>
    <x-slot name="header">Database Bahan Pakan</x-slot>

    <div class="mb-5 flex flex-wrap items-end gap-3">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div class="relative"><x-icon name="search" class="absolute left-2.5 top-2.5 h-4 w-4 text-slate-400"/><input name="q" value="{{ request('q') }}" class="input pl-8 w-56" placeholder="Cari nama / kode / latin…"></div>
            <select name="kategori" class="input w-44"><option value="">Semua kategori</option>@foreach($kategori as $k)<option value="{{ $k->id }}" @selected(request('kategori')==$k->id)>{{ $k->nama }}</option>@endforeach</select>
            <select name="peruntukan" class="input w-48"><option value="">Semua peruntukan</option>@foreach(\App\Models\BahanPakan::PERUNTUKAN as $k=>$v)<option value="{{ $k }}" @selected(request('peruntukan')==$k)>{{ $v }}</option>@endforeach</select>
            <select name="status" class="input w-44"><option value="">Semua status data</option><option value="terverifikasi" @selected(request('status')=='terverifikasi')>Terverifikasi</option><option value="belum" @selected(request('status')=='belum')>Belum diverifikasi</option></select>
            <x-btn variant="secondary">Filter</x-btn>
        </form>
        @can('data.kelola')<x-btn :href="route('bahan.create')" icon="plus" class="ml-auto">Tambah Bahan</x-btn>@endcan
    </div>

    <div class="mb-4 grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach($kategori as $k)
            <a href="{{ route('bahan.index', ['kategori' => $k->id]) }}" class="rounded-xl border bg-white px-4 py-3 text-sm hover:border-emerald-400 {{ request('kategori')==$k->id ? 'border-emerald-500 ring-2 ring-emerald-500/20' : 'border-slate-200' }}">
                <div class="text-xs text-slate-500">{{ $k->kode }}</div><div class="font-semibold">{{ $k->nama }}</div><div class="text-xs text-slate-400">{{ $k->bahan()->count() }} bahan</div>
            </a>
        @endforeach
    </div>

    <form method="POST" action="{{ route('bahan.verifikasi-massal') }}" x-data="{ ids: [], semua: false }">
        @csrf
        <x-card :padding="false">
            @can('data.verifikasi')
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 bg-amber-50/50 px-5 py-3 text-sm" x-show="ids.length" x-cloak>
                <label class="flex items-center gap-2"><input type="checkbox" name="konfirmasi" value="1" class="rounded border-slate-300 text-emerald-600"> Saya telah mencocokkan nilai <span x-text="ids.length"></span> bahan terpilih dengan dokumen sumbernya.</label>
                <x-btn size="sm" icon="check-circle">Tandai terverifikasi</x-btn>
            </div>
            @endcan
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr>
                        @can('data.verifikasi')<th><input type="checkbox" class="rounded border-slate-300" @change="ids = $event.target.checked ? @js($bahan->pluck('id')->map(fn($i)=>(string)$i)) : []"></th>@endcan
                        <th>Kode</th><th>Bahan</th><th>Kategori</th><th>Basis</th>
                        @foreach($nutrisiTampil as $n)<th class="num" title="{{ $n->nama }}">{{ $n->kode }}<div class="normal-case font-normal">{{ $n->satuan }}</div></th>@endforeach
                        <th class="num">Harga</th><th>Sumber</th><th>Status</th>
                    </tr></thead>
                    <tbody>
                    @forelse($bahan as $b)
                        @php($nv = $b->nilaiNutrisi())
                        <tr>
                            @can('data.verifikasi')<td><input type="checkbox" name="ids[]" value="{{ $b->id }}" x-model="ids" class="rounded border-slate-300 text-emerald-600"></td>@endcan
                            <td class="font-mono text-xs">{{ $b->kode }}</td>
                            <td><a href="{{ route('bahan.show', $b) }}" class="link">{{ $b->nama }}</a>
                                <div class="text-[11px] italic text-slate-400">{{ $b->nama_latin }}</div>
                                @if($b->peruntukan !== 'semua')<x-badge color="blue">{{ $b->peruntukan === 'ruminansia' ? 'ruminansia' : 'non-ruminansia' }}</x-badge>@endif
                            </td>
                            <td class="text-xs">{{ $b->kategori->nama }}</td>
                            <td class="text-xs">{{ $b->basis }}</td>
                            @foreach($nutrisiTampil as $n)
                                <td class="num text-xs {{ array_key_exists($n->kode, $nv) ? '' : 'text-slate-300' }}">{{ array_key_exists($n->kode, $nv) ? angka($nv[$n->kode], 2) : 'n/a' }}</td>
                            @endforeach
                            <td class="num text-xs">{{ rupiah($b->harga) }}</td>
                            <td class="text-xs">{{ $b->referensi?->kode ?? \Illuminate\Support\Str::limit($b->sumber, 20) }}</td>
                            <td><x-verif :ok="$b->terverifikasi"/></td>
                        </tr>
                    @empty
                        <tr><td colspan="20" class="py-10 text-center text-slate-500">Tidak ada bahan yang cocok.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 text-xs text-slate-500 border-t border-slate-100">
                Nilai ditampilkan pada basis penyimpanan masing-masing bahan (kolom Basis). <b>n/a</b> = data tidak tersedia di sumber (tidak diisi nol). EMU = EM unggas; TDN khusus ruminansia.
            </div>
        </x-card>
    </form>
    <div class="mt-4">{{ $bahan->links() }}</div>
</x-app-layout>
