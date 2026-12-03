<x-app-layout>
    <x-slot name="title">{{ $ternak->exists ? 'Edit' : 'Tambah' }} Ternak</x-slot>
    <x-slot name="header">{{ $ternak->exists ? 'Edit '.$ternak->nama : 'Tambah Jenis Ternak' }}</x-slot>
    <form method="POST" action="{{ $ternak->exists ? route('ternak.update', $ternak) : route('ternak.store') }}" class="max-w-2xl">
        @csrf @if($ternak->exists) @method('PUT') @endif
        <x-card>
            <div class="grid gap-4">
                <x-field label="Nama" name="nama" required><input name="nama" value="{{ old('nama', $ternak->nama) }}" class="input" placeholder="mis. Kambing Perah"></x-field>
                <x-field label="Jenis" name="jenis_ternak" required help="Menentukan atribut nutrisi yang berlaku (TDN/EM ruminansia vs EM unggas, asam amino, dll.).">
                    <select name="jenis_ternak" class="input">@foreach(\App\Models\Ternak::JENIS as $k=>$v)<option value="{{ $k }}" @selected(old('jenis_ternak', $ternak->jenis_ternak)==$k)>{{ $v }}</option>@endforeach</select>
                </x-field>
                <x-field label="Spesies / bangsa" name="spesies"><input name="spesies" value="{{ old('spesies', $ternak->spesies) }}" class="input"></x-field>
                <x-field label="Deskripsi" name="deskripsi"><textarea name="deskripsi" rows="3" class="input">{{ old('deskripsi', $ternak->deskripsi) }}</textarea></x-field>
            </div>
            <div class="mt-5 flex gap-2"><x-btn icon="save">Simpan</x-btn><x-btn :href="$ternak->exists ? route('ternak.show', $ternak) : route('ternak.index')" variant="secondary">Batal</x-btn></div>
        </x-card>
    </form>
</x-app-layout>
