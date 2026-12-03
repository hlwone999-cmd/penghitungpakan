<x-app-layout>
    <x-slot name="title">Riwayat Formulasi</x-slot>
    <x-slot name="header">Riwayat Formulasi</x-slot>

    <form method="GET" class="mb-5 flex flex-wrap items-end gap-3">
        <div class="relative"><x-icon name="search" class="absolute left-2.5 top-2.5 h-4 w-4 text-slate-400"/><input name="q" value="{{ request('q') }}" class="input pl-8 w-56" placeholder="Cari kode / nama…"></div>
        <select name="ternak" class="input w-44"><option value="">Semua ternak</option>@foreach($ternak as $t)<option value="{{ $t->id }}" @selected(request('ternak')==$t->id)>{{ $t->nama }}</option>@endforeach</select>
        <select name="metode" class="input w-40"><option value="">Semua metode</option><option value="LP" @selected(request('metode')=='LP')>Linear Programming</option><option value="TRIAL" @selected(request('metode')=='TRIAL')>Trial & Error</option></select>
        <select name="status" class="input w-40"><option value="">Semua status</option>@foreach(\App\Models\Formulasi::STATUS as $k=>$v)<option value="{{ $k }}" @selected(request('status')==$k)>{{ $v }}</option>@endforeach</select>
        <x-btn variant="secondary">Filter</x-btn>
        @can('formulasi.simulasi')<x-btn :href="route('formulasi.create')" icon="plus" class="ml-auto">Formulasi Baru</x-btn>@endcan
    </form>

    <form method="GET" action="{{ route('perbandingan.lihat') }}" x-data="{ ids: [] }">
        <x-card :padding="false">
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 border-b border-slate-100">
                <p class="text-sm text-slate-500">Centang 2–6 formulasi lalu klik <b>Bandingkan</b>.</p>
                <x-btn variant="violet" icon="scale" x-bind:disabled="ids.length < 2"><span x-text="'Bandingkan (' + ids.length + ')'"></span></x-btn>
            </div>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th></th><th>Kode / Nama</th><th>Ternak & Fase</th><th>Metode</th><th>Status</th><th class="num">Rp/kg as-fed</th><th class="num">Rp/kg BK</th><th class="num">Total biaya</th>@can('formulasi.lihat-semua')<th>Pengguna</th>@endcan<th>Tanggal</th></tr></thead>
                    <tbody>
                    @forelse($formulasi as $f)
                        <tr>
                            <td><input type="checkbox" name="ids[]" value="{{ $f->id }}" x-model="ids" class="rounded border-slate-300 text-violet-600"></td>
                            <td><a href="{{ route('formulasi.show', $f) }}" class="link">{{ $f->kode }}</a><div class="text-xs text-slate-500">{{ $f->nama }}</div></td>
                            <td>{{ $f->ternak->nama }}<div class="text-xs text-slate-500">{{ $f->fase->nama_fase }}</div></td>
                            <td><x-metode :metode="$f->metode"/></td>
                            <td><x-status-formulasi :status="$f->status"/></td>
                            <td class="num font-semibold">{{ rupiah($f->biaya_per_kg, 2) }}</td>
                            <td class="num">{{ rupiah($f->biaya_per_kg_bk, 2) }}</td>
                            <td class="num">{{ rupiah($f->total_biaya) }}<div class="text-[10px] text-slate-400">{{ angka($f->total_berat) }} kg</div></td>
                            @can('formulasi.lihat-semua')<td class="text-xs">{{ $f->user->name }}</td>@endcan
                            <td class="text-xs text-slate-500 whitespace-nowrap">{{ $f->created_at->translatedFormat('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="py-10 text-center text-slate-500">
                            Belum ada formulasi tersimpan.
                            @cannot('formulasi.simpan')<div class="text-xs mt-1">Peran Anda hanya dapat melakukan simulasi (tidak menyimpan).</div>@endcannot
                        </td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </form>
    <div class="mt-4">{{ $formulasi->links() }}</div>
</x-app-layout>
