<x-app-layout>
    <x-slot name="title">Perbandingan</x-slot>
    <x-slot name="header">Perbandingan Formulasi</x-slot>
    <div class="grid gap-5 xl:grid-cols-3">
        <form method="GET" action="{{ route('perbandingan.lihat') }}" class="xl:col-span-2" x-data="{ ids: [] }">
            <x-card title="Pilih formulasi" subtitle="Centang 2–6 formulasi. Formulasi pertama yang dicentang menjadi acuan selisih." :padding="false">
                <x-slot name="actions"><x-btn variant="violet" icon="scale" x-bind:disabled="ids.length < 2"><span x-text="'Bandingkan (' + ids.length + ')'"></span></x-btn></x-slot>
                <div class="max-h-[32rem] overflow-auto">
                    <table class="tbl">
                        <thead><tr><th></th><th>Kode / Nama</th><th>Ternak & Fase</th><th>Metode</th><th>Status</th><th class="num">Rp/kg</th></tr></thead>
                        <tbody>
                        @forelse($formulasi as $f)
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="{{ $f->id }}" x-model="ids" class="rounded border-slate-300 text-violet-600" :disabled="ids.length >= 6 && !ids.includes('{{ $f->id }}')"></td>
                                <td><span class="font-mono text-xs">{{ $f->kode }}</span><div class="text-xs text-slate-500">{{ $f->nama }}</div></td>
                                <td class="text-xs">{{ $f->ternak->nama }} — {{ $f->fase->nama_fase }}</td>
                                <td><x-metode :metode="$f->metode"/></td><td><x-status-formulasi :status="$f->status"/></td>
                                <td class="num">{{ rupiah($f->biaya_per_kg, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada formulasi tersimpan.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </form>
        <x-card title="Grup perbandingan tersimpan">
            <ul class="divide-y divide-slate-100">
                @forelse($grup as $g)
                    <li class="py-2.5">
                        <a class="link" href="{{ route('perbandingan.show', $g) }}">{{ $g->nama }}</a>
                        <div class="text-xs text-slate-500">{{ count($g->formulasi_ids) }} formulasi · {{ $g->created_at->translatedFormat('d M Y') }}</div>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Belum ada. Simpan grup dari halaman hasil perbandingan.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
</x-app-layout>
