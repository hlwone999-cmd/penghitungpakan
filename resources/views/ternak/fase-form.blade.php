<x-app-layout>
    <x-slot name="title">Fase {{ $ternak->nama }}</x-slot>
    <x-slot name="header">{{ $fase->exists ? 'Edit fase '.$fase->nama_fase : 'Tambah fase' }} — {{ $ternak->nama }}</x-slot>
    <form method="POST" action="{{ $fase->exists ? route('fase.update', $fase) : route('fase.store', $ternak) }}" class="space-y-5">
        @csrf @if($fase->exists) @method('PUT') @endif
        <x-card title="Fase produksi">
            <div class="grid gap-4 md:grid-cols-4">
                <x-field label="Nama fase" name="nama_fase" required><input name="nama_fase" value="{{ old('nama_fase', $fase->nama_fase) }}" class="input" placeholder="mis. Laktasi awal"></x-field>
                <x-field label="Basis kebutuhan" name="basis" required><select name="basis" class="input"><option value="DM" @selected(old('basis', $fase->basis)=='DM')>Bahan Kering (DM)</option><option value="AF" @selected(old('basis', $fase->basis)=='AF')>As-Fed</option></select></x-field>
                <x-field label="Asumsi" name="asumsi" class="md:col-span-2"><input name="asumsi" value="{{ old('asumsi', $fase->asumsi) }}" class="input" placeholder="mis. BB 450 kg, produksi 15 L/hari"></x-field>
                <x-field label="Deskripsi" name="deskripsi" class="md:col-span-4"><textarea name="deskripsi" rows="2" class="input">{{ old('deskripsi', $fase->deskripsi) }}</textarea></x-field>
            </div>
        </x-card>
        <x-card title="Kebutuhan nutrisi" :subtitle="'Hanya nutrisi yang berlaku untuk '.$ternak->jenisLabel().' (mencegah generalisasi lintas spesies). Kosongkan min & maks bila tidak dibatasi.'" :padding="false">
            <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>Nutrisi</th><th class="w-32">Minimum</th><th class="w-32">Maksimum</th><th class="w-64">Referensi</th>@can('data.verifikasi')<th>Terverifikasi</th>@endcan</tr></thead>
                <tbody>
                @foreach($nutrisi as $n)
                    @php($k = $kebutuhan[$n->id] ?? null)
                    <tr>
                        <td class="font-medium">{{ $n->nama }} <span class="text-xs text-slate-400">({{ $n->satuan }})</span>
                            @error('kebutuhan.'.$n->id.'.min')<div class="text-xs text-red-600">{{ $message }}</div>@enderror</td>
                        <td><input type="number" step="any" min="0" name="kebutuhan[{{ $n->id }}][min]" value="{{ old('kebutuhan.'.$n->id.'.min', $k?->min_nilai) }}" class="input-sm text-right"></td>
                        <td><input type="number" step="any" min="0" name="kebutuhan[{{ $n->id }}][max]" value="{{ old('kebutuhan.'.$n->id.'.max', $k?->max_nilai) }}" class="input-sm text-right"></td>
                        <td><select name="kebutuhan[{{ $n->id }}][referensi_id]" class="input-sm"><option value="">— pilih —</option>@foreach($referensi as $r)<option value="{{ $r->id }}" @selected(old('kebutuhan.'.$n->id.'.referensi_id', $k?->referensi_id)==$r->id)>{{ $r->kode }}</option>@endforeach</select></td>
                        @can('data.verifikasi')<td><input type="checkbox" name="kebutuhan[{{ $n->id }}][terverifikasi]" value="1" class="rounded border-slate-300 text-emerald-600" @checked(old('kebutuhan.'.$n->id.'.terverifikasi', $k?->terverifikasi))></td>@endcan
                    </tr>
                @endforeach
                </tbody>
            </table>
            </div>
        </x-card>
        <div class="flex gap-2">
            <x-btn icon="save">Simpan</x-btn>
            <x-btn :href="route('ternak.show', $ternak)" variant="secondary">Batal</x-btn>
        </div>
    </form>
    @if($fase->exists)
        <form method="POST" action="{{ route('fase.destroy', $fase) }}" class="mt-3" onsubmit="return confirm('Hapus fase ini?')">@csrf @method('DELETE')<x-btn variant="ghost" size="sm" icon="trash" class="text-red-600">Hapus fase</x-btn></form>
    @endif
</x-app-layout>
