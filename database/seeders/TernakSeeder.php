<?php

namespace Database\Seeders;

use App\Models\FaseProduksi;
use App\Models\KebutuhanNutrisi;
use App\Models\Nutrisi;
use App\Models\Referensi;
use App\Models\Ternak;
use Illuminate\Database\Seeder;

/**
 * Jenis ternak, fase produksi & kebutuhan nutrisi (min/maks).
 * Ruminansia dinyatakan pada basis BK (DM); unggas pada basis as-fed (± 90% BK) sesuai NRC 1994.
 * Semua data awal ditandai belum terverifikasi — cocokkan dengan sumber sebelum dipakai sebagai acuan utama.
 */
class TernakSeeder extends Seeder
{
    public function run(): void
    {
        $nut = Nutrisi::pluck('id', 'kode');
        $ref = Referensi::pluck('id', 'kode');

        foreach ($this->data() as $t) {
            $ternak = Ternak::updateOrCreate(['nama' => $t['nama']], ['jenis_ternak' => $t['jenis'], 'spesies' => $t['spesies'], 'deskripsi' => $t['desk']]);
            foreach ($t['fase'] as $i => $f) {
                $fase = FaseProduksi::updateOrCreate(['ternak_id' => $ternak->id, 'nama_fase' => $f['nama']], [
                    'basis' => $t['jenis'] === 'ruminansia' ? 'DM' : 'AF', 'asumsi' => $f['asumsi'], 'urutan' => $i + 1,
                ]);
                foreach ($f['k'] as $kode => $mm) {
                    [$min, $max] = $mm + [1 => null];
                    $r = $f['kref'][$kode] ?? $t['ref'];
                    KebutuhanNutrisi::updateOrCreate(['fase_id' => $fase->id, 'nutrisi_id' => $nut[$kode]], [
                        'ternak_id' => $ternak->id, 'min_nilai' => $min, 'max_nilai' => $max, 'referensi_id' => $ref[$r] ?? null,
                        'sumber' => $r, 'terverifikasi' => false,
                    ]);
                }
            }
        }
    }

    private function data(): array
    {
        return [
            ['nama' => 'Sapi Perah', 'jenis' => 'ruminansia', 'spesies' => 'Bos taurus (Friesian Holstein)', 'ref' => 'NRC2001',
                'desk' => 'Sapi perah FH / PFH. Kebutuhan dinyatakan sebagai konsentrasi dalam bahan kering ransum.',
                'fase' => [
                    ['nama' => 'Laktasi', 'asumsi' => 'BB 450 kg, produksi susu 15 L/hari, lemak 3,5%',
                        'k' => ['PK' => [15.0, 18.0], 'TDN' => [65.0], 'EMR' => [2350.0], 'NDF' => [28.0, 40.0], 'ADF' => [19.0], 'LK' => [null, 6.0], 'CA' => [0.60, 1.00], 'P' => [0.35, 0.50]]],
                    ['nama' => 'Dara', 'asumsi' => 'BB 300 kg, PBBH 0,7 kg/hari',
                        'k' => ['PK' => [12.0, 15.0], 'TDN' => [60.0], 'NDF' => [30.0], 'LK' => [null, 6.0], 'CA' => [0.41], 'P' => [0.28]]],
                    ['nama' => 'Kering Kandang', 'asumsi' => 'BB 500 kg, 60–21 hari sebelum beranak',
                        'k' => ['PK' => [12.0, 14.0], 'TDN' => [58.0, 65.0], 'NDF' => [33.0], 'LK' => [null, 5.0], 'CA' => [0.44], 'P' => [0.22]]],
                ]],
            ['nama' => 'Sapi Potong', 'jenis' => 'ruminansia', 'spesies' => 'Bos taurus / Bos indicus (PO, Bali, Limousin)', 'ref' => 'NRC2000',
                'desk' => 'Sapi pedaging fase pertumbuhan & penggemukan.',
                'fase' => [
                    ['nama' => 'Penggemukan', 'asumsi' => 'BB 300 kg, PBBH 1,0 kg/hari',
                        'k' => ['PK' => [12.0, 14.0], 'TDN' => [68.0], 'EMR' => [2450.0], 'NDF' => [20.0], 'LK' => [null, 6.0], 'CA' => [0.40], 'P' => [0.22]]],
                    ['nama' => 'Pertumbuhan (Bakalan)', 'asumsi' => 'BB 200 kg, PBBH 0,5 kg/hari',
                        'k' => ['PK' => [10.5, 13.0], 'TDN' => [60.0], 'NDF' => [30.0], 'LK' => [null, 6.0], 'CA' => [0.35], 'P' => [0.20]]],
                ]],
            ['nama' => 'Ayam Petelur', 'jenis' => 'non_ruminansia', 'spesies' => 'Gallus gallus domesticus (tipe petelur)', 'ref' => 'NRC1994',
                'desk' => 'Ayam ras petelur. Kebutuhan dinyatakan as-fed (± 90% BK).',
                'fase' => [
                    ['nama' => 'Starter (0–6 minggu)', 'asumsi' => 'Tipe Leghorn, konsumsi ad libitum',
                        'k' => ['PK' => [18.0], 'EMU' => [2850.0], 'CA' => [0.90], 'PAV' => [0.40], 'LYS' => [0.85], 'MET' => [0.30], 'NA' => [0.15]]],
                    ['nama' => 'Grower (6–12 minggu)', 'asumsi' => 'Tipe Leghorn',
                        'k' => ['PK' => [16.0], 'EMU' => [2850.0], 'CA' => [0.80], 'PAV' => [0.35], 'LYS' => [0.60], 'MET' => [0.25], 'NA' => [0.15]]],
                    ['nama' => 'Layer (masa produksi)', 'asumsi' => 'Konsumsi 100 g/ekor/hari',
                        'k' => ['PK' => [15.0], 'EMU' => [2900.0], 'CA' => [3.25, 4.25], 'PAV' => [0.25], 'LYS' => [0.69], 'MET' => [0.30], 'NA' => [0.15], 'SK' => [null, 7.0], 'LK' => [null, 7.0]],
                        'kref' => ['SK' => 'SNI3929-2006', 'LK' => 'SNI3929-2006']],
                ]],
            ['nama' => 'Ayam Broiler', 'jenis' => 'non_ruminansia', 'spesies' => 'Gallus gallus domesticus (tipe pedaging)', 'ref' => 'NRC1994',
                'desk' => 'Ayam ras pedaging. Kebutuhan dinyatakan as-fed (± 90% BK).',
                'fase' => [
                    ['nama' => 'Starter (0–3 minggu)', 'asumsi' => 'Ad libitum',
                        'k' => ['PK' => [23.0], 'EMU' => [3200.0], 'CA' => [1.00], 'PAV' => [0.45], 'LYS' => [1.10], 'MET' => [0.50], 'NA' => [0.20]]],
                    ['nama' => 'Grower (3–6 minggu)', 'asumsi' => 'Ad libitum',
                        'k' => ['PK' => [20.0], 'EMU' => [3200.0], 'CA' => [0.90], 'PAV' => [0.35], 'LYS' => [1.00], 'MET' => [0.38], 'NA' => [0.15]]],
                    ['nama' => 'Finisher (6–8 minggu)', 'asumsi' => 'Ad libitum',
                        'k' => ['PK' => [18.0], 'EMU' => [3200.0], 'CA' => [0.80], 'PAV' => [0.30], 'LYS' => [0.85], 'MET' => [0.32], 'NA' => [0.12]]],
                ]],
        ];
    }
}
