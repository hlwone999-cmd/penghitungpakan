<x-app-layout>
    <x-slot name="title">Pengguna</x-slot>
    <x-slot name="header">{{ $user->exists ? 'Edit '.$user->name : 'Tambah Pengguna' }}</x-slot>
    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="max-w-2xl">
        @csrf @if($user->exists) @method('PUT') @endif
        <x-card>
            <div class="grid gap-4 md:grid-cols-2">
                <x-field label="Nama" name="name" required><input name="name" value="{{ old('name', $user->name) }}" class="input"></x-field>
                <x-field label="Email" name="email" required><input type="email" name="email" value="{{ old('email', $user->email) }}" class="input"></x-field>
                <x-field label="Institusi" name="institusi" class="md:col-span-2"><input name="institusi" value="{{ old('institusi', $user->institusi) }}" class="input"></x-field>
                <x-field label="Password {{ $user->exists ? '(kosongkan bila tidak diubah)' : '' }}" name="password"><input type="password" name="password" class="input" autocomplete="new-password"></x-field>
                <x-field label="Konfirmasi password" name="password_confirmation"><input type="password" name="password_confirmation" class="input" autocomplete="new-password"></x-field>
                <div class="md:col-span-2">
                    <div class="text-sm font-medium mb-2">Peran</div>
                    <div class="flex flex-wrap gap-3">
                        @foreach($roles as $r)
                            <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm"><input type="checkbox" name="roles[]" value="{{ $r->name }}" class="rounded border-slate-300 text-emerald-600" @checked(in_array($r->name, old('roles', $user->exists ? $user->getRoleNames()->all() : ['mahasiswa'])))> {{ $r->name }}</label>
                        @endforeach
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="aktif" value="1" class="rounded border-slate-300 text-emerald-600" @checked(old('aktif', $user->aktif ?? true))> Akun aktif</label>
            </div>
            <div class="mt-5 flex gap-2"><x-btn icon="save">Simpan</x-btn><x-btn :href="route('admin.users.index')" variant="secondary">Batal</x-btn></div>
        </x-card>
    </form>
</x-app-layout>
