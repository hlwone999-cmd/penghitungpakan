<x-app-layout>
    <x-slot name="title">Atribut Nutrisi</x-slot>
    <x-slot name="header">Atribut Nutrisi</x-slot>
    <div class="mb-5 flex items-center justify-between gap-3">
        <p class="text-sm text-slate-500">Kolom <b>Berlaku untuk</b> mencegah generalisasi lintas spesies, mis. TDN hanya untuk ruminansia & EM unggas hanya untuk non-ruminansia.</p>
        @can('data.kelola')<x-btn :href="route('nutrisi.create')" icon="plus">Tambah Atribut</x-btn>@endcan
    </div>
    <x-card :padding="false">
        <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>#</th><th>Kode</th><th>Nama</th><th>Satuan</th><th>Kelompok</th><th>Berlaku untuk</th><th class="num">Jumlah data</th><th>Keterangan</th><th></th></tr></thead>
            <tbody>
            @foreach($nutrisi as $n)
                <tr>
                    <td class="text-slate-400">{{ $n->urutan }}</td><td class="font-mono font-semibold">{{ $n->kode }}</td><td>{{ $n->nama }}</td><td>{{ $n->satuan }}</td>
                    <td class="text-xs">{{ $n->kelompok }}</td>
                    <td><x-badge :color="$n->berlaku_untuk === 'semua' ? 'slate' : ($n->berlaku_untuk === 'ruminansia' ? 'green' : 'amber')">{{ \App\Models\Nutrisi::BERLAKU[$n->berlaku_untuk] }}</x-badge></td>
                    <td class="num">{{ $n->komposisi_count }}</td>
                    <td class="text-xs text-slate-500">{{ $n->keterangan }}</td>
                    <td>@can('data.kelola')<a href="{{ route('nutrisi.edit', $n) }}" class="link text-xs">Edit</a>@endcan</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    </x-card>
</x-app-layout>
