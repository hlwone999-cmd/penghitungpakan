<x-app-layout>
    <x-slot name="title">Arsip Laporan</x-slot>
    <x-slot name="header">Arsip Laporan</x-slot>
    <x-card :padding="false">
        <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Waktu</th><th>Tipe</th><th>Formulasi</th><th>Pengguna</th><th>Berkas</th><th></th></tr></thead>
            <tbody>
            @forelse($laporan as $l)
                <tr>
                    <td class="text-xs">{{ $l->created_at->translatedFormat('d M Y H:i') }}</td>
                    <td><x-badge :color="$l->tipe === 'PDF' ? 'red' : 'green'">{{ $l->tipe }}</x-badge></td>
                    <td>@if($l->formulasi)<a class="link" href="{{ route('formulasi.show', $l->formulasi) }}">{{ $l->formulasi->kode }}</a>@else <span class="text-slate-500">Perbandingan</span> @endif</td>
                    <td class="text-xs">{{ $l->user->name }}</td>
                    <td class="font-mono text-xs">{{ basename($l->path_file) }}</td>
                    <td><a class="link text-xs" href="{{ route('laporan.unduh', $l) }}">Unduh</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada laporan.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </x-card>
    <div class="mt-4">{{ $laporan->links() }}</div>
</x-app-layout>
