<x-app-layout>
    <x-slot name="title">Pengguna</x-slot>
    <x-slot name="header">Manajemen Pengguna</x-slot>
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <form method="GET"><input name="q" value="{{ request('q') }}" class="input w-64" placeholder="Cari nama / email…"></form>
        <x-btn :href="route('admin.users.create')" icon="plus" class="ml-auto">Tambah Pengguna</x-btn>
    </div>
    <x-card :padding="false">
        <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Nama</th><th>Email</th><th>Institusi</th><th>Peran</th><th class="num">Formulasi</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($users as $u)
                <tr>
                    <td class="font-medium">{{ $u->name }}</td><td class="text-xs">{{ $u->email }}</td><td class="text-xs">{{ $u->institusi }}</td>
                    <td>@foreach($u->roles as $r)<x-badge :color="$r->name === 'admin' ? 'red' : ($r->name === 'nutrisionis' ? 'green' : 'blue')">{{ $r->name }}</x-badge> @endforeach</td>
                    <td class="num">{{ $u->formulasi_count }}</td>
                    <td>{!! $u->aktif ? '<span class="text-emerald-600 text-xs font-semibold">Aktif</span>' : '<span class="text-red-600 text-xs font-semibold">Nonaktif</span>' !!}</td>
                    <td class="whitespace-nowrap">
                        <a href="{{ route('admin.users.edit', $u) }}" class="link text-xs">Edit</a>
                        @if($u->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline" onsubmit="return confirm('Hapus pengguna beserta formulasinya?')">@csrf @method('DELETE')<button class="ml-2 text-xs text-red-600 hover:underline">Hapus</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    </x-card>
    <div class="mt-4">{{ $users->links() }}</div>
</x-app-layout>
