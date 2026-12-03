<x-app-layout>
    <x-slot name="title">Peran & Hak Akses</x-slot>
    <x-slot name="header">Peran & Hak Akses</x-slot>
    <div class="mb-5 flex justify-end"><x-btn :href="route('admin.roles.create')" icon="plus">Peran Kustom</x-btn></div>
    <x-card :padding="false">
        <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Hak akses</th>@foreach($roles as $r)<th class="text-center">{{ $r->name }}<div class="font-normal normal-case text-slate-400">{{ $r->users_count }} pengguna</div></th>@endforeach</tr></thead>
            <tbody>
            @foreach($permissions as $p)
                <tr>
                    <td><div class="font-mono text-xs font-semibold">{{ $p->name }}</div><div class="text-xs text-slate-500">{{ $label[$p->name] ?? '' }}</div></td>
                    @foreach($roles as $r)<td class="text-center">{!! $r->name === 'admin' || $r->permissions->contains('name', $p->name) ? '<span class="text-emerald-600 font-bold">✓</span>' : '<span class="text-slate-300">–</span>' !!}</td>@endforeach
                </tr>
            @endforeach
            <tr class="bg-slate-50"><td></td>@foreach($roles as $r)<td class="text-center"><a class="link text-xs" href="{{ route('admin.roles.edit', $r) }}">Edit</a>
                @unless(in_array($r->name, ['admin','nutrisionis','mahasiswa']))<form method="POST" action="{{ route('admin.roles.destroy', $r) }}" class="inline" onsubmit="return confirm('Hapus peran?')">@csrf @method('DELETE')<button class="ml-2 text-xs text-red-600">Hapus</button></form>@endunless</td>@endforeach</tr>
            </tbody>
        </table>
        </div>
    </x-card>
    <p class="mt-3 text-xs text-slate-500">Peran <b>admin</b> selalu memiliki seluruh akses. Pengguna yang mendaftar sendiri otomatis mendapat peran <b>mahasiswa</b> (lihat data & simulasi tanpa menyimpan).</p>
</x-app-layout>
