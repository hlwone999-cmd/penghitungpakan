<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan {{ $f->kode }}</title>
<style>
    @page { margin: 28px 32px 40px 32px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1f2937; }
    h1 { font-size: 16px; margin: 0; color: #064e3b; }
    h2 { font-size: 11.5px; margin: 16px 0 6px; color: #065f46; border-bottom: 1.5px solid #a7f3d0; padding-bottom: 3px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #ecfdf5; color: #065f46; text-align: left; font-size: 8.5px; padding: 4px 5px; border-bottom: 1px solid #a7f3d0; }
    td { padding: 3.5px 5px; border-bottom: 1px solid #e5e7eb; }
    .r { text-align: right; }
    .ok { color: #047857; font-weight: bold; } .kurang { color: #dc2626; font-weight: bold; } .lebih { color: #b45309; font-weight: bold; }
    .head { border-bottom: 3px solid #047857; padding-bottom: 8px; margin-bottom: 8px; }
    .muted { color: #6b7280; }
    .box { background: #f9fafb; border: 1px solid #e5e7eb; padding: 8px 10px; border-radius: 4px; }
    .kpi td { border: none; padding: 2px 8px 2px 0; }
    .kpi .v { font-size: 13px; font-weight: bold; color: #064e3b; }
    .warn { background: #fffbeb; border: 1px solid #fcd34d; padding: 6px 8px; color: #78350f; font-size: 8.5px; }
    .footer { position: fixed; bottom: -24px; left: 0; right: 0; font-size: 8px; color: #9ca3af; text-align: center; }
    .total td { font-weight: bold; background: #f3f4f6; }
</style>
</head>
<body>
<div class="footer">FeedFormulation · {{ $f->kode }} · dicetak {{ now()->translatedFormat('d F Y H:i:s') }} WIB · Praktikum Manajemen Nutrisi Presisi, Fakultas Peternakan Universitas Brawijaya</div>

<div class="head">
    <table><tr>
        <td style="border:none; padding:0;">
            <h1>LAPORAN FORMULASI RANSUM</h1>
            <div class="muted">FeedFormulation — Linear Programming & Advanced Trial and Error</div>
        </td>
        <td style="border:none; padding:0; text-align:right;" class="muted">
            <b style="color:#111827">{{ $f->kode }}</b><br>{{ $f->created_at->translatedFormat('d F Y H:i') }}
        </td>
    </tr></table>
</div>

<table class="kpi" style="margin-bottom:6px"><tr>
    <td style="width:50%; vertical-align:top;">
        <b>{{ $f->nama }}</b><br>
        Ternak: {{ $f->ternak->nama }} ({{ $f->ternak->jenisLabel() }})<br>
        Fase: {{ $f->fase->nama_fase }}{{ $s['fase']['asumsi'] ? ' — '.$s['fase']['asumsi'] : '' }}<br>
        Metode: {{ $f->metodeLabel() }}{{ $f->solver ? ' (solver: '.$f->solver.')' : '' }} · Status: <b>{{ $f->statusLabel() }}</b><br>
        Basis formulasi: {{ $f->basis === 'DM' ? 'Bahan Kering (DM)' : 'As-Fed' }} · Disusun oleh: {{ $f->user->name }}
    </td>
    <td style="vertical-align:top;">
        <table class="kpi">
            <tr><td class="muted">Biaya/kg as-fed</td><td class="v">{{ rupiah($h['biaya_per_kg_af'], 2) }}</td></tr>
            <tr><td class="muted">Biaya/kg BK</td><td class="v">{{ rupiah($h['biaya_per_kg_bk'], 2) }}</td></tr>
            <tr><td class="muted">Total biaya ({{ angka($h['total_berat']) }} kg)</td><td class="v">{{ rupiah($h['total_biaya']) }}</td></tr>
            <tr><td class="muted">BK ransum</td><td class="v">{{ angka($h['bk_ransum'], 2) }}%</td></tr>
        </table>
    </td>
</tr></table>

<h2>1. Komposisi Ransum</h2>
<table>
    <thead><tr><th>Kode</th><th>Bahan pakan</th><th>Kategori</th><th class="r">% {{ $f->basis }}</th><th class="r">% BK</th><th class="r">% As-Fed</th><th class="r">Berat (kg)</th><th class="r">Harga (Rp/kg)</th><th class="r">Biaya (Rp)</th></tr></thead>
    <tbody>
    @foreach(collect($h['komposisi'])->where('persen', '>', 0)->sortByDesc('persen') as $r)
        <tr><td>{{ $r['kode'] }}</td><td>{{ $r['nama'] }}</td><td>{{ $r['kategori'] }}</td><td class="r"><b>{{ angka($r['persen']) }}</b></td><td class="r">{{ angka($r['persen_bk']) }}</td><td class="r">{{ angka($r['persen_af']) }}</td><td class="r">{{ angka($r['berat']) }}</td><td class="r">{{ angka($r['harga'], 0) }}</td><td class="r">{{ angka($r['biaya'], 2) }}</td></tr>
    @endforeach
    <tr class="total"><td></td><td>TOTAL</td><td></td><td class="r">{{ angka($h['total_persen']) }}</td><td class="r">100</td><td class="r">100</td><td class="r">{{ angka($h['total_berat']) }}</td><td></td><td class="r">{{ angka($h['total_biaya'], 2) }}</td></tr>
    </tbody>
</table>

<h2>2. Kandungan Nutrisi vs Kebutuhan</h2>
<table>
    <thead><tr><th>Nutrisi</th><th>Satuan</th><th class="r">Nilai ({{ $f->basis }})</th><th class="r">Basis BK</th><th class="r">As-Fed</th><th class="r">Min</th><th class="r">Maks</th><th class="r">Surplus</th><th class="r">Slack</th><th>Status</th></tr></thead>
    <tbody>
    @foreach($h['nutrisi'] as $n)
        <tr>
            <td>{{ $n['nama'] }}{{ $n['data_lengkap'] ? '' : ' *' }}</td><td>{{ $n['satuan'] }}</td>
            <td class="r"><b>{{ angka($n['nilai']) }}</b></td><td class="r">{{ angka($n['nilai_bk']) }}</td><td class="r">{{ angka($n['nilai_af']) }}</td>
            <td class="r">{{ angka($n['min']) }}</td><td class="r">{{ angka($n['max']) }}</td><td class="r">{{ angka($n['surplus']) }}</td><td class="r">{{ angka($n['slack']) }}</td>
            <td class="{{ $n['status'] }}">{{ ['ok' => 'Memenuhi', 'kurang' => 'Kurang', 'lebih' => 'Berlebih'][$n['status']] ?? '–' }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
<p class="muted" style="font-size:8px">* ada bahan tanpa data nutrisi tersebut (dianggap 0; nilai merupakan estimasi bawah). Rumus: Nutrisi_akhir = Σ (% bahanᵢ × nilai nutrisiᵢ); Biaya = Σ (% bahanᵢ × hargaᵢ).</p>

<h2>3. Grafik Pemenuhan Kebutuhan</h2>
<div style="text-align:center"><img src="{{ $grafik }}" style="width: 480px"></div>

@if(!empty($h['lp']))
<h2>4. Model Linear Programming</h2>
<div class="box">
    Fungsi objektif: <b>min Z = Σ hᵢ·xᵢ/100</b> (biaya per kg {{ $f->basis }}) = {{ rupiah($h['lp']['objektif'], 4) }}<br>
    Kendala: Σxᵢ = 100%; kebutuhan nutrisi minimum/maksimum; batas penggunaan bahan.<br>
    {{ $h['lp']['jumlah_variabel'] }} variabel keputusan · {{ $h['lp']['jumlah_kendala'] }} kendala · waktu komputasi {{ angka($h['lp']['durasi_ms'], 2) }} ms · solver {{ $f->solver }}
</div>
@endif

@if(!empty($h['peringatan']))
<h2>Catatan & Peringatan</h2>
<div class="warn">@foreach($h['peringatan'] as $p)• {{ $p }}<br>@endforeach</div>
@endif
@if($f->catatan)<p><b>Catatan:</b> {{ $f->catatan }}</p>@endif

<h2>Referensi Ilmiah</h2>
<ol style="margin:0; padding-left:16px; font-size:8.5px">
    @foreach($s['referensi'] as $kode => $sit)<li><b>[{{ $kode }}]</b> {{ $sit }}</li>@endforeach
</ol>
<p class="muted" style="font-size:8px; margin-top:10px">Snapshot data diambil {{ \Carbon\Carbon::parse($s['dibuat_pada'])->translatedFormat('d F Y H:i:s') }}. Seluruh data nutrisi, harga, batas & kebutuhan yang digunakan tersimpan bersama formulasi sehingga hasil dapat direproduksi.</p>
</body>
</html>
