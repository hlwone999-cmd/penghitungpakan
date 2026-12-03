<x-app-layout>
    <x-slot name="title">{{ $bahan->exists ? 'Edit' : 'Tambah' }} Bahan Pakan</x-slot>
    <x-slot name="header">{{ $bahan->exists ? 'Edit bahan: '.$bahan->nama : 'Tambah Bahan Pakan' }}</x-slot>

    <form method="POST" action="{{ $bahan->exists ? route('bahan.update', $bahan) : route('bahan.store') }}" class="space-y-5">
        @csrf @if($bahan->exists) @method('PUT') @endif
        <x-card title="Identitas bahan">
            <div class="grid gap-4 md:grid-cols-4">
                <x-field label="Kode" name="kode" required><input name="kode" value="{{ old('kode', $bahan->kode) }}" class="input" placeholder="EN-08"></x-field>
                <x-field label="Nama bahan" name="nama" required class="md:col-span-2"><input name="nama" value="{{ old('nama', $bahan->nama) }}" class="input"></x-field>
                <x-field label="Nama latin" name="nama_latin"><input name="nama_latin" value="{{ old('nama_latin', $bahan->nama_latin) }}" class="input italic"></x-field>
                <x-field label="Kategori" name="kategori_id" required>
                    <select name="kategori_id" class="input">@foreach($kategori as $k)<option value="{{ $k->id }}" @selected(old('kategori_id', $bahan->kategori_id)==$k->id)>{{ $k->nama }}</option>@endforeach</select>
                </x-field>
                <x-field label="Peruntukan" name="peruntukan" required help="Membatasi bahan hanya untuk jenis ternak tertentu.">
                    <select name="peruntukan" class="input">@foreach(\App\Models\BahanPakan::PERUNTUKAN as $k=>$v)<option value="{{ $k }}" @selected(old('peruntukan', $bahan->peruntukan)==$k)>{{ $v }}</option>@endforeach</select>
                </x-field>
                <x-field label="Harga (Rp/kg as-fed)" name="harga" required><input type="number" step="any" min="0" name="harga" value="{{ old('harga', $bahan->harga) }}" class="input"></x-field>
                <x-field label="Saran maks. penggunaan (%)" name="maks_saran"><input type="number" step="any" min="0" max="100" name="maks_saran" value="{{ old('maks_saran', $bahan->maks_saran) }}" class="input"></x-field>
                <x-field label="Deskripsi" name="deskripsi" class="md:col-span-4"><textarea name="deskripsi" rows="2" class="input">{{ old('deskripsi', $bahan->deskripsi) }}</textarea></x-field>
            </div>
        </x-card>

        <x-card title="Sumber data (wajib)" subtitle="Setiap data nutrisi wajib merujuk referensi — NRC, Feedipedia, SNI, jurnal, atau hasil analisis laboratorium.">
            <div class="grid gap-4 md:grid-cols-4">
                <x-field label="Referensi utama" name="referensi_id" class="md:col-span-2">
                    <select name="referensi_id" class="input"><option value="">— pilih —</option>@foreach($referensi as $r)<option value="{{ $r->id }}" @selected(old('referensi_id', $bahan->referensi_id)==$r->id)>[{{ $r->kode }}] {{ \Illuminate\Support\Str::limit($r->judul, 60) }}</option>@endforeach</select>
                    @can('data.kelola')<a href="{{ route('referensi.create') }}" target="_blank" class="text-xs link">+ referensi baru</a>@endcan
                </x-field>
                <x-field label="Tahun data" name="tahun"><input type="number" name="tahun" value="{{ old('tahun', $bahan->tahun) }}" class="input"></x-field>
                <x-field label="Basis nilai nutrisi" name="basis" required>
                    <select name="basis" class="input">@foreach(\App\Models\BahanPakan::BASIS as $k=>$v)<option value="{{ $k }}" @selected(old('basis', $bahan->basis)==$k)>{{ $v }}</option>@endforeach</select>
                </x-field>
                <x-field label="Sumber / keterangan tambahan" name="sumber" class="md:col-span-4" help="Wajib bila referensi utama tidak dipilih (mis. 'Analisis proksimat Lab. Nutrisi FAPET UB, 2026').">
                    <input name="sumber" value="{{ old('sumber', $bahan->sumber) }}" class="input">
                </x-field>
                @can('data.verifikasi')
                    <label class="md:col-span-4 flex items-center gap-2 text-sm"><input type="checkbox" name="terverifikasi" value="1" class="rounded border-slate-300 text-emerald-600" @checked(old('terverifikasi', $bahan->terverifikasi))> Seluruh nilai telah dicocokkan dengan dokumen sumber (<b>terverifikasi</b>)</label>
                @endcan
            </div>
        </x-card>

        <x-card title="Kandungan nutrisi" subtitle="Kosongkan bila tidak tersedia di sumber — JANGAN diisi 0. Isi 0 hanya bila bahan memang tidak mengandung zat tsb." :padding="false">
            <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>Nutrisi</th><th>Berlaku untuk</th><th class="w-40">Nilai</th><th class="w-64">Referensi nilai (opsional)</th><th>Keterangan</th></tr></thead>
                <tbody>
                @foreach($nutrisi as $n)
                    @php($k = $komposisi[$n->kode] ?? null)
                    <tr>
                        <td class="font-medium">{{ $n->nama }} <span class="text-xs text-slate-400">({{ $n->satuan }})</span>@if($n->kode==='BK')<span class="text-red-500">*</span>@endif</td>
                        <td class="text-xs">{{ \App\Models\Nutrisi::BERLAKU[$n->berlaku_untuk] }}</td>
                        <td><input type="number" step="any" min="0" name="nilai[{{ $n->kode }}]" value="{{ old('nilai.'.$n->kode, $k?->nilai) }}" class="input-sm text-right" placeholder="n/a">
                            @error('nilai.'.$n->kode)<div class="text-xs text-red-600">{{ $message }}</div>@enderror</td>
                        <td><select name="nref[{{ $n->kode }}]" class="input-sm"><option value="">(ikut referensi utama)</option>@foreach($referensi as $r)<option value="{{ $r->id }}" @selected(old('nref.'.$n->kode, $k?->referensi_id)==$r->id)>{{ $r->kode }}</option>@endforeach</select></td>
                        <td><input name="ket[{{ $n->kode }}]" value="{{ old('ket.'.$n->kode, $k?->sumber_ref) }}" class="input-sm" placeholder="mis. dihitung dari TDN"></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            </div>
        </x-card>

        <div class="flex gap-2">
            <x-btn icon="save">Simpan</x-btn>
            <x-btn :href="$bahan->exists ? route('bahan.show', $bahan) : route('bahan.index')" variant="secondary">Batal</x-btn>
        </div>
    </form>
</x-app-layout>
