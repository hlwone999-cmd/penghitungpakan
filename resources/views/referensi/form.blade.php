<x-app-layout>
    <x-slot name="title">Referensi</x-slot>
    <x-slot name="header">{{ $referensi->exists ? 'Edit referensi '.$referensi->kode : 'Tambah Referensi' }}</x-slot>
    <form method="POST" action="{{ $referensi->exists ? route('referensi.update', $referensi) : route('referensi.store') }}" class="max-w-3xl">
        @csrf @if($referensi->exists) @method('PUT') @endif
        <x-card>
            <div class="grid gap-4 md:grid-cols-3">
                <x-field label="Kode singkat" name="kode" required help="mis. SNI3148-2017"><input name="kode" value="{{ old('kode', $referensi->kode) }}" class="input"></x-field>
                <x-field label="Jenis" name="jenis" required><select name="jenis" class="input">@foreach(\App\Models\Referensi::JENIS as $k=>$v)<option value="{{ $k }}" @selected(old('jenis', $referensi->jenis)==$k)>{{ $v }}</option>@endforeach</select></x-field>
                <x-field label="Tahun" name="tahun"><input type="number" name="tahun" value="{{ old('tahun', $referensi->tahun) }}" class="input"></x-field>
                <x-field label="Judul" name="judul" required class="md:col-span-3"><input name="judul" value="{{ old('judul', $referensi->judul) }}" class="input"></x-field>
                <x-field label="Penulis / lembaga" name="penulis" class="md:col-span-2"><input name="penulis" value="{{ old('penulis', $referensi->penulis) }}" class="input"></x-field>
                <x-field label="Penerbit / jurnal" name="penerbit"><input name="penerbit" value="{{ old('penerbit', $referensi->penerbit) }}" class="input"></x-field>
                <x-field label="DOI" name="doi" help="tanpa https://doi.org/"><input name="doi" value="{{ old('doi', $referensi->doi) }}" class="input"></x-field>
                <x-field label="URL" name="url" class="md:col-span-2"><input name="url" value="{{ old('url', $referensi->url) }}" class="input"></x-field>
                <x-field label="Catatan" name="catatan" class="md:col-span-3"><textarea name="catatan" rows="2" class="input">{{ old('catatan', $referensi->catatan) }}</textarea></x-field>
            </div>
            <div class="mt-5 flex gap-2"><x-btn icon="save">Simpan</x-btn><x-btn :href="route('referensi.index')" variant="secondary">Batal</x-btn></div>
        </x-card>
    </form>
</x-app-layout>
