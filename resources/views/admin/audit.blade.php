<x-app-layout>
    <x-slot name="title">Log Aktivitas</x-slot>
    <x-slot name="header">Log Aktivitas (Audit)</x-slot>
    <form method="GET" class="mb-5 flex flex-wrap items-end gap-3">
        <input name="q" value="{{ request('q') }}" class="input w-56" placeholder="Cari deskripsi…">
        <select name="aksi" class="input w-40"><option value="">Semua aksi</option>@foreach($aksi as $a)<option @selected(request('aksi')==$a)>{{ $a }}</option>@endforeach</select>
        <select name="model" class="input w-44"><option value="">Semua objek</option>@foreach($model as $m)<option @selected(request('model')==$m)>{{ $m }}</option>@endforeach</select>
        <select name="user_id" class="input w-48"><option value="">Semua pengguna</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected(request('user_id')==$u->id)>{{ $u->name }}</option>@endforeach</select>
        <x-btn variant="secondary">Filter</x-btn>
    </form>
    <x-card :padding="false">
        <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Objek</th><th>Deskripsi</th><th>Perubahan</th><th>IP</th></tr></thead>
            <tbody>
            @forelse($log as $l)
                <tr x-data="{ buka: false }">
                    <td class="text-xs whitespace-nowrap">{{ $l->created_at->translatedFormat('d M Y H:i:s') }}</td>
                    <td class="text-xs">{{ $l->user?->name ?? 'Sistem' }}</td>
                    <td><x-badge :color="['created'=>'green','updated'=>'blue','deleted'=>'red','verified'=>'green','export'=>'violet','login'=>'slate'][$l->aksi] ?? 'amber'">{{ $l->aksi }}</x-badge></td>
                    <td class="text-xs">{{ $l->model_type }} #{{ $l->model_id }}</td>
                    <td class="text-sm">{{ $l->deskripsi }}</td>
                    <td class="text-xs">
                        @if($l->nilai_lama || $l->nilai_baru)
                            <button type="button" class="link" @click="buka=!buka" x-text="buka ? 'tutup' : 'lihat'"></button>
                            <div x-show="buka" x-cloak class="mt-1 grid max-w-md gap-1">
                                @if($l->nilai_lama)<pre class="overflow-auto rounded bg-red-50 p-2 text-[10px]">{{ json_encode($l->nilai_lama, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>@endif
                                @if($l->nilai_baru)<pre class="overflow-auto rounded bg-emerald-50 p-2 text-[10px]">{{ json_encode($l->nilai_baru, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>@endif
                            </div>
                        @endif
                    </td>
                    <td class="text-xs text-slate-400">{{ $l->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-500">Tidak ada log.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </x-card>
    <div class="mt-4">{{ $log->links() }}</div>
</x-app-layout>
