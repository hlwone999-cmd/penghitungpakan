<x-app-layout>
    <x-slot name="title">Atribut Nutrisi</x-slot>
    <x-slot name="header">{{ $nutrisi->exists ? 'Edit '.$nutrisi->nama : 'Tambah Atribut Nutrisi' }}</x-slot>
    <form method="POST" action="{{ $nutrisi->exists ? route('nutrisi.update', $nutrisi) : route('nutrisi.store') }}" class="max-w-2xl">
        @csrf @if($nutrisi->exists) @method('PUT') @endif
        <x-card>
            <div class="grid gap-4 md:grid-cols-3">
                <x-field label="Kode" name="kode" required><input name="kode" value="{{ old('kode', $nutrisi->kode) }}" class="input uppercase" @readonly($nutrisi->kode === 'BK')></x-field>
                <x-field label="Nama" name="nama" required class="md:col-span-2"><input name="nama" value="{{ old('nama', $nutrisi->nama) }}" class="input"></x-field>
                <x-field label="Satuan" name="satuan" required><input name="satuan" value="{{ old('satuan', $nutrisi->satuan) }}" class="input" placeholder="%, kkal/kg, mg/kg"></x-field>
                <x-field label="Kelompok" name="kelompok" required><input name="kelompok" value="{{ old('kelompok', $nutrisi->kelompok) }}" class="input"></x-field>
                <x-field label="Urutan" name="urutan" required><input type="number" name="urutan" value="{{ old('urutan', $nutrisi->urutan) }}" class="input"></x-field>
                <x-field label="Berlaku untuk" name="berlaku_untuk" required class="md:col-span-3"><select name="berlaku_untuk" class="input">@foreach(\App\Models\Nutrisi::BERLAKU as $k=>$v)<option value="{{ $k }}" @selected(old('berlaku_untuk', $nutrisi->berlaku_untuk)==$k)>{{ $v }}</option>@endforeach</select></x-field>
                <x-field label="Keterangan" name="keterangan" class="md:col-span-3"><textarea name="keterangan" rows="2" class="input">{{ old('keterangan', $nutrisi->keterangan) }}</textarea></x-field>
            </div>
            <div class="mt-5 flex gap-2"><x-btn icon="save">Simpan</x-btn><x-btn :href="route('nutrisi.index')" variant="secondary">Batal</x-btn></div>
        </x-card>
    </form>
</x-app-layout>
