<x-app-layout>
    <x-slot name="title">Peran</x-slot>
    <x-slot name="header">{{ $role->exists ? 'Edit peran '.$role->name : 'Peran Kustom Baru' }}</x-slot>
    <form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="max-w-2xl">
        @csrf @if($role->exists) @method('PUT') @endif
        <x-card>
            <x-field label="Nama peran" name="name" required><input name="name" value="{{ old('name', $role->name) }}" class="input" @readonly($role->name === 'admin') placeholder="mis. asisten"></x-field>
            <div class="mt-5 text-sm font-medium mb-2">Hak akses per modul</div>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach($permissions as $p)
                    <label class="flex items-start gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50">
                        <input type="checkbox" name="permissions[]" value="{{ $p->name }}" class="mt-0.5 rounded border-slate-300 text-emerald-600" @checked(in_array($p->name, old('permissions', $role->exists ? $role->permissions->pluck('name')->all() : []))) @disabled($role->name === 'admin')>
                        <span><span class="font-mono text-xs font-semibold">{{ $p->name }}</span><span class="block text-xs text-slate-500">{{ $label[$p->name] ?? '' }}</span></span>
                    </label>
                @endforeach
            </div>
            <div class="mt-5 flex gap-2"><x-btn icon="save">Simpan</x-btn><x-btn :href="route('admin.roles.index')" variant="secondary">Batal</x-btn></div>
        </x-card>
    </form>
</x-app-layout>
