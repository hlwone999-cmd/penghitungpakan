<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Perbandingan Formulasi</title>
<style>
    @page { margin: 24px 28px 36px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; }
    h1 { font-size: 15px; margin: 0; color: #064e3b; } h2 { font-size: 11px; margin: 14px 0 5px; color: #065f46; border-bottom: 1.5px solid #a7f3d0; }
    table { width: 100%; border-collapse: collapse; } th { background: #ecfdf5; color: #065f46; font-size: 8.5px; padding: 4px; text-align: left; } td { padding: 3px 4px; border-bottom: 1px solid #e5e7eb; }
    .r { text-align: right; } .ok { color: #047857; } .kurang { color: #dc2626; } .lebih { color: #b45309; } .muted { color: #6b7280; }
    .footer { position: fixed; bottom: -20px; left: 0; right: 0; font-size: 8px; color: #9ca3af; text-align: center; }
</style></head>
<body>
<div class="footer">FeedFormulation · Perbandingan formulasi · dicetak {{ now()->translatedFormat('d F Y H:i:s') }}</div>
<h1>PERBANDINGAN FORMULASI RANSUM</h1>
<div class="muted">{{ $p?->nama }} · acuan selisih: {{ $formulasi[0]->kode }}{{ $faseSama ? '' : ' · PERHATIAN: fase berbeda' }}</div>

<h2>Ringkasan</h2>
<table>
    <thead><tr><th></th>@foreach($formulasi as $f)<th class="r">{{ $f->kode }}</th>@endforeach</tr></thead>
    <tbody>
        <tr><td>Nama</td>@foreach($formulasi as $f)<td class="r">{{ $f->nama }}</td>@endforeach</tr>
        <tr><td>Ternak / fase</td>@foreach($formulasi as $f)<td class="r">{{ $f->ternak->nama }} – {{ $f->fase->nama_fase }}</td>@endforeach</tr>
        <tr><td>Metode / status</td>@foreach($formulasi as $f)<td class="r">{{ $f->metode }} / {{ $f->statusLabel() }}</td>@endforeach</tr>
        <tr><td><b>Biaya/kg as-fed</b></td>@foreach($formulasi as $i => $f)<td class="r"><b>{{ rupiah($biaya[$i]['per_kg_af'], 2) }}</b>{{ $i === $termurah ? ' ★' : '' }}</td>@endforeach</tr>
        <tr><td>Biaya/kg BK</td>@foreach($formulasi as $i => $f)<td class="r">{{ rupiah($biaya[$i]['per_kg_bk'], 2) }}</td>@endforeach</tr>
        <tr><td>Selisih vs acuan</td>@foreach($formulasi as $i => $f)<td class="r">{{ $i ? rupiah($biaya[$i]['selisih'], 2).' ('.angka($biaya[$i]['selisih_persen'], 2).'%)' : '–' }}</td>@endforeach</tr>
    </tbody>
</table>

<h2>Komposisi (%)</h2>
<table><thead><tr><th>Bahan</th>@foreach($formulasi as $f)<th class="r">{{ $f->kode }}</th>@endforeach</tr></thead><tbody>
@foreach($bahan as $b)<tr><td>{{ $b['nama'] }}</td>@foreach($formulasi as $i => $f)<td class="r">{{ angka($b['nilai'][$i] ?? 0) }}</td>@endforeach</tr>@endforeach
</tbody></table>

<h2>Nutrisi</h2>
<table><thead><tr><th>Nutrisi</th>@foreach($formulasi as $f)<th class="r">{{ $f->kode }}</th>@endforeach</tr></thead><tbody>
@foreach($nutrisi as $n)<tr><td>{{ $n['nama'] }} ({{ $n['satuan'] }})</td>@foreach($formulasi as $i => $f)<td class="r {{ $n['status'][$i] ?? '' }}">{{ angka($n['nilai'][$i] ?? null) }}</td>@endforeach</tr>@endforeach
</tbody></table>

<h2>Grafik Biaya per kg</h2>
<div style="text-align:center"><img src="{{ $grafik }}" style="width: 460px"></div>
</body></html>
