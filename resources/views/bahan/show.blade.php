<x-app-layout>
    <x-slot name="title">{{ $bahan->nama }}</x-slot>
    <x-slot name="header">Detail Bahan Pakan</x-slot>

    <div class="space-y-5">
        <div class="flex flex-wrap items-start gap-4">
            <div class="flex-1 min-w-[16rem]">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-2xl font-extrabold">{{ $bahan->nama }}</h2>
                    <x-verif :ok="$bahan->terverifikasi"/>
                    @if($bahan->trashed())<x-badge color="red">Diarsipkan</x-badge>@endif
                </div>
                <p class="text-sm text-slate-500"><span class="font-mono">{{ $bahan->kode }}</span> · <i>{{ $bahan->nama_latin }}</i> · {{ $bahan->kategori->nama }} · {{ \App\Models\BahanPakan::PERUNTUKAN[$bahan->peruntukan] }}</p>
                @if($bahan->terverifikasi && $bahan->verifikator)<p class="text-xs text-emerald-700 mt-1">Diverifikasi oleh {{ $bahan->verifikator->name }} pada {{ $bahan->diverifikasi_pada?->translatedFormat('d M Y H:i') }}</p>@endif
            </div>
            <div class="flex flex-wrap gap-2">
                @can('data.verifikasi')
                    <form method="POST" action="{{ route('bahan.verifikasi', $bahan) }}" onsubmit="return confirm('{{ $bahan->terverifikasi ? 'Batalkan status terverifikasi?' : 'Pastikan semua nilai sudah dicocokkan dengan dokumen sumber. Lanjutkan?' }}')">@csrf
                        <x-btn :variant="$bahan->terverifikasi ? 'secondary' : 'primary'" icon="check-circle">{{ $bahan->terverifikasi ? 'Batalkan verifikasi' : 'Tandai terverifikasi' }}</x-btn>
                    </form>
                @endcan
                @can('data.kelola')
                    <x-btn :href="route('bahan.edit', $bahan)" variant="secondary" icon="pencil">Edit</x-btn>
                    <form method="POST" action="{{ route('bahan.destroy', $bahan) }}" onsubmit="return confirm('Arsipkan bahan ini?')">@csrf @method('DELETE')<x-btn variant="ghost" icon="trash" class="text-red-600">Hapus</x-btn></form>
                @endcan
            </div>
        </div>

        <div class="grid gap-5 xl:grid-cols-3">
            <x-card title="Kandungan nutrisi" :subtitle="'Basis penyimpanan: '.\App\Models\BahanPakan::BASIS[$bahan->basis].' · konversi otomatis memakai BK'" class="xl:col-span-2" :padding="false">
                @php($bk = $komposisi['BK']->nilai ?? null)
                <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Nutrisi</th><th>Berlaku</th><th class="num">Nilai ({{ $bahan->basis }})</th><th class="num">Basis BK</th><th class="num">As-Fed</th><th>Sumber / keterangan</th></tr></thead>
                    <tbody>
                    @foreach($nutrisi as $n)
                        @php($k = $komposisi[$n->kode] ?? null)
                        <tr class="{{ $k ? '' : 'text-slate-400' }}">
                            <td class="font-medium">{{ $n->nama }} <span class="text-xs text-slate-400">{{ $n->satuan }}</span></td>
                            <td class="text-xs">{{ $n->berlaku_untuk === 'semua' ? 'semua' : ($n->berlaku_untuk === 'ruminansia' ? 'ruminansia' : 'non-rum.') }}</td>
                            @if($k)
                                <td class="num font-semibold">{{ angka($k->nilai) }}</td>
                                <td class="num">{{ $n->kode === 'BK' ? '–' : angka(\App\Services\BasisConverter::konversi($k->nilai, $bahan->basis, 'DM', $bk, $n->kode)) }}</td>
                                <td class="num">{{ $n->kode === 'BK' ? angka($k->nilai) : angka(\App\Services\BasisConverter::konversi($k->nilai, $bahan->basis, 'AF', $bk, $n->kode)) }}</td>
                                <td class="text-xs">{{ $k->referensi?->kode }} @if($k->sumber_ref)<span class="text-slate-500">— {{ $k->sumber_ref }}</span>@endif</td>
                            @else
                                <td class="num" colspan="3">tidak tersedia</td><td></td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
            </x-card>
            <div class="space-y-5">
                <x-card title="Informasi">
                    <dl class="space-y-3 text-sm">
                        <div><dt class="text-xs text-slate-500">Harga default</dt><dd class="font-semibold">{{ rupiah($bahan->harga) }} / kg as-fed</dd></div>
                        <div><dt class="text-xs text-slate-500">Saran batas maksimum penggunaan</dt><dd class="font-semibold">{{ $bahan->maks_saran ? angka($bahan->maks_saran).'% ransum' : '–' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Referensi utama</dt><dd>{{ $bahan->referensi?->sitasi() ?? '–' }}</dd></div>
                        @if($bahan->sumber)<div><dt class="text-xs text-slate-500">Sumber/keterangan</dt><dd>{{ $bahan->sumber }}</dd></div>@endif
                        <div><dt class="text-xs text-slate-500">Deskripsi</dt><dd>{{ $bahan->deskripsi ?: '–' }}</dd></div>
                    </dl>
                </x-card>
                <x-card title="Riwayat perubahan">
                    <ul class="space-y-2 text-xs">
                        @forelse($log as $l)
                            <li><span class="font-semibold">{{ $l->user?->name ?? 'Sistem' }}</span> — {{ $l->deskripsi }} <div class="text-slate-400">{{ $l->created_at->translatedFormat('d M Y H:i') }}</div></li>
                        @empty
                            <li class="text-slate-500">Belum ada perubahan tercatat.</li>
                        @endforelse
                    </ul>
                </x-card>
            </div>
        </div>
    </div>
</x-app-layout>
