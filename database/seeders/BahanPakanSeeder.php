<?php

namespace Database\Seeders;

use App\Models\BahanPakan;
use App\Models\KategoriBahan;
use App\Models\KomposisiNutrisiBahan;
use App\Models\Nutrisi;
use App\Models\Referensi;
use Illuminate\Database\Seeder;

/**
 * Database awal 28 bahan pakan.
 *
 * PENTING (integritas data): nilai diisi dari tabel referensi yang dicantumkan per nilai
 * (NRC 2001, NRC 1994, Feedipedia, Hartadi dkk. 1997). Seluruh data awal ditandai
 * BELUM TERVERIFIKASI sampai anggota kelompok mencocokkan setiap angka dengan dokumen
 * sumber aslinya, lalu menekan tombol "Verifikasi" di aplikasi.
 * Nilai yang tidak tersedia pada sumber TIDAK diisi nol (barisnya tidak dibuat).
 * Nilai nol hanya dipakai untuk bahan yang memang secara kimiawi tidak mengandung
 * zat tersebut (mis. protein pada kapur/garam) dan diberi keterangan.
 *
 * Format: 'n' = nilai pada basis 'basis' bahan; 'u' = nilai unggas dari NRC 1994 yang
 * tercatat pada basis as-fed dan dikonversi otomatis ke basis bahan menggunakan BK.
 */
class BahanPakanSeeder extends Seeder
{
    public function run(): void
    {
        $kat = KategoriBahan::pluck('id', 'kode');
        $nut = Nutrisi::pluck('id', 'kode');
        $ref = Referensi::pluck('id', 'kode');

        foreach ($this->data() as $d) {
            $bahan = BahanPakan::updateOrCreate(['kode' => $d['kode']], [
                'nama' => $d['nama'], 'nama_latin' => $d['latin'] ?? null, 'kategori_id' => $kat[$d['kat']],
                'referensi_id' => $ref[$d['ref']] ?? null, 'sumber' => $d['sumber'] ?? null, 'tahun' => Referensi::where('kode', $d['ref'])->value('tahun'),
                'basis' => $d['basis'], 'peruntukan' => $d['untuk'] ?? 'semua', 'harga' => $d['harga'],
                'maks_saran' => $d['maks'] ?? null, 'deskripsi' => $d['desk'] ?? null, 'terverifikasi' => false,
            ]);

            $nilai = [];
            foreach ($d['n'] as $kode => $v) {
                $nilai[$kode] = [$v, $d['nref'][$kode] ?? $d['ref'], null];
            }
            $bk = $d['n']['BK'];
            foreach ($d['u'] ?? [] as $kode => $v) {
                // NRC (1994) dinyatakan as-fed; konversi ke basis bahan
                $val = $d['basis'] === 'DM' ? $v * 100 / $bk : $v;
                $nilai[$kode] = [round($val, 4), 'NRC1994', $d['basis'] === 'DM' ? "NRC (1994) as-fed {$v}, dikonversi ke basis BK" : null];
            }
            // BETN (turunan) bila komponen proksimat lengkap
            if (! isset($nilai['BETN']) && isset($nilai['PK'], $nilai['LK'], $nilai['SK'], $nilai['ABU'])) {
                $total = $d['basis'] === 'DM' ? 100 : $bk;
                $betn = $total - $nilai['PK'][0] - $nilai['LK'][0] - $nilai['SK'][0] - $nilai['ABU'][0];
                if ($betn >= 0) {
                    $nilai['BETN'] = [round($betn, 4), $d['ref'], 'Dihitung: BETN = '.($d['basis'] === 'DM' ? '100' : 'BK').' − (PK + LK + SK + Abu)'];
                }
            }
            // EM ruminansia turunan dari TDN (NRC, 2001)
            if (isset($nilai['TDN']) && ! isset($nilai['EMR']) && ($d['untuk'] ?? 'semua') !== 'non_ruminansia') {
                $nilai['EMR'] = [round(0.82 * 0.04409 * $nilai['TDN'][0] * 1000, 4), 'NRC2001', 'Dihitung dari TDN: EM = 0,82 × 0,04409 × TDN (Mcal/kg) × 1000'];
            }

            $bahan->komposisi()->delete();
            foreach ($nilai as $kode => [$v, $r, $ket]) {
                KomposisiNutrisiBahan::create([
                    'bahan_id' => $bahan->id, 'nutrisi_id' => $nut[$kode], 'nilai' => $v,
                    'referensi_id' => $ref[$r] ?? null,
                    'sumber_ref' => $ket ?? ($d['ket'][$kode] ?? null),
                    'terverifikasi' => false,
                ]);
            }
        }
    }

    private function data(): array
    {
        $anorganik = 'Bahan anorganik — tidak mengandung zat ini (nilai nol bermakna, bukan data kosong)';

        return [
            // ================= HIJAUAN =================
            ['kode' => 'HJ-01', 'nama' => 'Rumput Gajah (segar)', 'latin' => 'Pennisetum purpureum', 'kat' => 'HJ', 'untuk' => 'ruminansia', 'basis' => 'DM', 'ref' => 'FEEDIPEDIA', 'harga' => 500,
                'n' => ['BK' => 17.5, 'PK' => 9.1, 'LK' => 2.1, 'SK' => 33.3, 'ABU' => 12.6, 'NDF' => 67.0, 'ADF' => 40.6, 'TDN' => 52.0, 'CA' => 0.48, 'P' => 0.30],
                'nref' => ['TDN' => 'HARTADI1997'], 'desk' => 'Hijauan pakan utama ruminansia di Indonesia; dipanen umur 40–60 hari.'],
            ['kode' => 'HJ-02', 'nama' => 'Jerami Padi (kering)', 'latin' => 'Oryza sativa', 'kat' => 'HJ', 'untuk' => 'ruminansia', 'basis' => 'DM', 'ref' => 'FEEDIPEDIA', 'harga' => 700, 'maks' => 50,
                'n' => ['BK' => 89.0, 'PK' => 4.4, 'LK' => 1.4, 'SK' => 34.0, 'ABU' => 17.0, 'NDF' => 70.0, 'ADF' => 46.0, 'TDN' => 40.0, 'CA' => 0.28, 'P' => 0.08],
                'nref' => ['TDN' => 'HARTADI1997'], 'desk' => 'Limbah pertanian berserat tinggi, kecernaan rendah.'],
            ['kode' => 'HJ-03', 'nama' => 'Silase Jagung', 'latin' => 'Zea mays', 'kat' => 'HJ', 'untuk' => 'ruminansia', 'basis' => 'DM', 'ref' => 'NRC2001', 'harga' => 1200,
                'n' => ['BK' => 35.1, 'PK' => 8.8, 'LK' => 3.2, 'SK' => 20.5, 'ABU' => 4.3, 'NDF' => 45.0, 'ADF' => 28.1, 'TDN' => 68.8, 'CA' => 0.28, 'P' => 0.26, 'NA' => 0.01],
                'nref' => ['SK' => 'FEEDIPEDIA'], 'desk' => 'Corn silage, normal (32–38% BK).'],
            ['kode' => 'HJ-04', 'nama' => 'Daun Gamal', 'latin' => 'Gliricidia sepium', 'kat' => 'HJ', 'untuk' => 'ruminansia', 'basis' => 'DM', 'ref' => 'FEEDIPEDIA', 'harga' => 600, 'maks' => 30,
                'n' => ['BK' => 25.9, 'PK' => 23.0, 'LK' => 3.6, 'SK' => 17.3, 'ABU' => 9.2, 'NDF' => 43.5, 'ADF' => 27.6, 'CA' => 1.53, 'P' => 0.24],
                'desk' => 'Leguminosa pohon sumber protein hijauan. Data TDN belum tersedia pada sumber.'],
            ['kode' => 'HJ-05', 'nama' => 'Daun Lamtoro', 'latin' => 'Leucaena leucocephala', 'kat' => 'HJ', 'untuk' => 'ruminansia', 'basis' => 'DM', 'ref' => 'FEEDIPEDIA', 'harga' => 800, 'maks' => 30,
                'n' => ['BK' => 29.9, 'PK' => 23.8, 'LK' => 4.9, 'SK' => 18.4, 'ABU' => 9.0, 'NDF' => 40.6, 'ADF' => 24.3, 'CA' => 1.74, 'P' => 0.23],
                'desk' => 'Mengandung mimosin; batasi ≤ 30% BK ransum.'],
            ['kode' => 'HJ-06', 'nama' => 'Hay Alfalfa', 'latin' => 'Medicago sativa', 'kat' => 'HJ', 'untuk' => 'ruminansia', 'basis' => 'DM', 'ref' => 'NRC2001', 'harga' => 9000,
                'n' => ['BK' => 89.0, 'PK' => 20.0, 'LK' => 2.4, 'SK' => 26.0, 'ABU' => 9.5, 'NDF' => 43.0, 'ADF' => 33.0, 'TDN' => 58.0, 'CA' => 1.40, 'P' => 0.28, 'NA' => 0.12],
                'nref' => ['SK' => 'FEEDIPEDIA'], 'desk' => 'Legume hay, mid-maturity (impor).'],

            // ================= SUMBER ENERGI =================
            ['kode' => 'EN-01', 'nama' => 'Jagung Kuning Giling', 'latin' => 'Zea mays', 'kat' => 'EN', 'basis' => 'DM', 'ref' => 'NRC2001', 'harga' => 6000,
                'n' => ['BK' => 88.1, 'PK' => 9.4, 'LK' => 4.2, 'SK' => 2.5, 'ABU' => 1.5, 'NDF' => 9.5, 'ADF' => 3.4, 'TDN' => 88.7, 'CA' => 0.04, 'P' => 0.30, 'NA' => 0.02],
                'u' => ['EMU' => 3350, 'LYS' => 0.26, 'MET' => 0.18, 'PAV' => 0.08], 'nref' => ['SK' => 'FEEDIPEDIA']],
            ['kode' => 'EN-02', 'nama' => 'Dedak Padi Halus', 'latin' => 'Oryza sativa', 'kat' => 'EN', 'basis' => 'DM', 'ref' => 'HARTADI1997', 'harga' => 4000, 'maks' => 30,
                'n' => ['BK' => 89.0, 'PK' => 13.6, 'LK' => 13.0, 'SK' => 12.0, 'ABU' => 11.0, 'TDN' => 70.0, 'CA' => 0.10, 'P' => 1.60],
                'u' => ['EMU' => 2980, 'LYS' => 0.59, 'MET' => 0.26, 'PAV' => 0.22], 'desk' => 'Kualitas sangat bervariasi; mudah tengik.'],
            ['kode' => 'EN-03', 'nama' => 'Onggok (ampas singkong)', 'latin' => 'Manihot esculenta', 'kat' => 'EN', 'basis' => 'DM', 'ref' => 'FEEDIPEDIA', 'harga' => 2500, 'maks' => 20,
                'n' => ['BK' => 87.0, 'PK' => 2.3, 'LK' => 0.5, 'SK' => 17.6, 'ABU' => 4.6, 'NDF' => 35.0, 'ADF' => 22.0],
                'desk' => 'Limbah industri tapioka, kaya pati, protein sangat rendah.'],
            ['kode' => 'EN-04', 'nama' => 'Pollard Gandum', 'latin' => 'Triticum aestivum', 'kat' => 'EN', 'basis' => 'DM', 'ref' => 'NRC2001', 'harga' => 5000,
                'n' => ['BK' => 89.5, 'PK' => 18.5, 'LK' => 4.5, 'SK' => 8.6, 'ABU' => 5.0, 'NDF' => 36.9, 'ADF' => 12.0, 'TDN' => 71.0, 'CA' => 0.16, 'P' => 1.02, 'NA' => 0.03],
                'u' => ['EMU' => 2000, 'LYS' => 0.57, 'MET' => 0.26, 'PAV' => 0.30], 'nref' => ['SK' => 'FEEDIPEDIA'], 'desk' => 'Wheat middlings.'],
            ['kode' => 'EN-05', 'nama' => 'Molases Tebu', 'latin' => 'Saccharum officinarum', 'kat' => 'EN', 'basis' => 'DM', 'ref' => 'NRC2001', 'harga' => 3500, 'maks' => 10,
                'n' => ['BK' => 74.3, 'PK' => 5.8, 'LK' => 0.2, 'ABU' => 13.3, 'TDN' => 72.0, 'CA' => 1.00, 'P' => 0.10, 'NA' => 0.22],
                'u' => ['EMU' => 1960], 'desk' => 'Sumber energi mudah tersedia & perekat pelet; batasi ≤ 10%.'],
            ['kode' => 'EN-06', 'nama' => 'Minyak Sawit (CPO)', 'latin' => 'Elaeis guineensis', 'kat' => 'EN', 'basis' => 'AF', 'ref' => 'FEEDIPEDIA', 'harga' => 15000, 'maks' => 5,
                'n' => ['BK' => 99.8, 'PK' => 0, 'LK' => 99.5, 'SK' => 0, 'ABU' => 0, 'NDF' => 0, 'ADF' => 0, 'CA' => 0, 'P' => 0, 'PAV' => 0, 'NA' => 0, 'LYS' => 0, 'MET' => 0, 'EMU' => 8000],
                'ket' => array_fill_keys(['PK', 'SK', 'ABU', 'NDF', 'ADF', 'CA', 'P', 'PAV', 'NA', 'LYS', 'MET'], 'Minyak murni — tidak mengandung zat ini (nilai nol bermakna)'),
                'desk' => 'Sumber energi pekat. Untuk ruminansia batasi lemak total ransum ≤ 6% BK.'],
            ['kode' => 'EN-07', 'nama' => 'Sorgum Biji', 'latin' => 'Sorghum bicolor', 'kat' => 'EN', 'basis' => 'DM', 'ref' => 'NRC2001', 'harga' => 5000,
                'n' => ['BK' => 88.0, 'PK' => 11.6, 'LK' => 3.1, 'SK' => 2.7, 'ABU' => 2.0, 'NDF' => 10.9, 'ADF' => 6.0, 'TDN' => 79.0, 'CA' => 0.04, 'P' => 0.35, 'NA' => 0.01],
                'u' => ['EMU' => 3288, 'LYS' => 0.22, 'MET' => 0.17, 'PAV' => 0.10], 'nref' => ['SK' => 'FEEDIPEDIA']],

            // ================= SUMBER PROTEIN =================
            ['kode' => 'PR-01', 'nama' => 'Bungkil Kedelai (SBM 48%)', 'latin' => 'Glycine max', 'kat' => 'PR', 'basis' => 'DM', 'ref' => 'NRC2001', 'harga' => 9500,
                'n' => ['BK' => 89.5, 'PK' => 53.8, 'LK' => 1.1, 'SK' => 3.9, 'ABU' => 7.0, 'NDF' => 9.8, 'ADF' => 6.2, 'TDN' => 81.5, 'CA' => 0.40, 'P' => 0.71],
                'u' => ['EMU' => 2440, 'LYS' => 3.02, 'MET' => 0.67, 'PAV' => 0.22], 'nref' => ['SK' => 'FEEDIPEDIA']],
            ['kode' => 'PR-02', 'nama' => 'Bungkil Kelapa', 'latin' => 'Cocos nucifera', 'kat' => 'PR', 'basis' => 'DM', 'ref' => 'FEEDIPEDIA', 'harga' => 5000, 'maks' => 25,
                'n' => ['BK' => 90.0, 'PK' => 23.0, 'LK' => 9.5, 'SK' => 13.5, 'ABU' => 7.0, 'NDF' => 52.0, 'ADF' => 27.0, 'CA' => 0.17, 'P' => 0.60],
                'u' => ['EMU' => 1525, 'LYS' => 0.54, 'MET' => 0.33], 'desk' => 'Copra meal (expeller).'],
            ['kode' => 'PR-03', 'nama' => 'Bungkil Inti Sawit (BIS)', 'latin' => 'Elaeis guineensis', 'kat' => 'PR', 'basis' => 'DM', 'ref' => 'FEEDIPEDIA', 'harga' => 2500, 'maks' => 30,
                'n' => ['BK' => 91.0, 'PK' => 16.5, 'LK' => 9.0, 'SK' => 18.5, 'ABU' => 4.5, 'NDF' => 70.0, 'ADF' => 43.0, 'CA' => 0.28, 'P' => 0.60],
                'desk' => 'Palm kernel meal (expeller); serat tinggi, cocok untuk ruminansia.'],
            ['kode' => 'PR-04', 'nama' => 'Tepung Ikan', 'kat' => 'PR', 'basis' => 'AF', 'ref' => 'NRC1994', 'harga' => 15000, 'maks' => 10,
                'n' => ['BK' => 92.0, 'PK' => 62.0, 'LK' => 9.4, 'SK' => 0.7, 'ABU' => 19.0, 'CA' => 5.11, 'P' => 2.88, 'PAV' => 2.88, 'NA' => 0.41, 'EMU' => 2820, 'LYS' => 4.81, 'MET' => 1.77],
                'desk' => 'Fish meal (menhaden, NRC 1994). Tepung ikan lokal umumnya PK lebih rendah.'],
            ['kode' => 'PR-05', 'nama' => 'Tepung Daging & Tulang (MBM)', 'kat' => 'PR', 'untuk' => 'non_ruminansia', 'basis' => 'AF', 'ref' => 'NRC1994', 'harga' => 10000, 'maks' => 8,
                'n' => ['BK' => 93.0, 'PK' => 50.4, 'LK' => 10.0, 'SK' => 2.8, 'ABU' => 30.0, 'CA' => 10.3, 'P' => 5.10, 'PAV' => 5.10, 'NA' => 0.73, 'EMU' => 2150, 'LYS' => 2.60, 'MET' => 0.67],
                'desk' => 'Dilarang untuk ruminansia (risiko BSE) — sistem otomatis membatasi hanya untuk non-ruminansia.'],
            ['kode' => 'PR-06', 'nama' => 'Corn Gluten Meal (60%)', 'latin' => 'Zea mays', 'kat' => 'PR', 'basis' => 'AF', 'ref' => 'NRC1994', 'harga' => 14000, 'maks' => 10,
                'n' => ['BK' => 90.0, 'PK' => 62.0, 'LK' => 2.5, 'SK' => 1.3, 'ABU' => 1.8, 'CA' => 0.05, 'P' => 0.44, 'PAV' => 0.15, 'EMU' => 3720, 'LYS' => 1.03, 'MET' => 1.43]],
            ['kode' => 'PR-07', 'nama' => 'Ampas Tahu (segar)', 'latin' => 'Glycine max', 'kat' => 'PR', 'untuk' => 'ruminansia', 'basis' => 'DM', 'ref' => 'FEEDIPEDIA', 'harga' => 800, 'maks' => 30,
                'n' => ['BK' => 15.0, 'PK' => 28.0, 'LK' => 10.0, 'SK' => 16.0, 'ABU' => 4.0],
                'desk' => 'Okara; kadar air tinggi, cepat rusak.'],

            // ================= BAHAN TAMBAHAN =================
            ['kode' => 'TB-01', 'nama' => 'Urea (pakan)', 'kat' => 'TB', 'untuk' => 'ruminansia', 'basis' => 'DM', 'ref' => 'NRC2001', 'harga' => 4000, 'maks' => 1,
                'n' => ['BK' => 99.0, 'PK' => 281.0, 'LK' => 0, 'SK' => 0, 'ABU' => 0, 'NDF' => 0, 'ADF' => 0, 'CA' => 0, 'P' => 0, 'TDN' => 0],
                'ket' => array_merge(array_fill_keys(['LK', 'SK', 'ABU', 'NDF', 'ADF', 'CA', 'P'], $anorganik), ['PK' => 'Setara protein (NPN): 45% N × 6,25', 'TDN' => 'NPN tidak menyumbang energi']),
                'desk' => 'Non-protein nitrogen. Maksimal 1% BK ransum; hanya untuk ruminansia.'],

            // ================= SUMBER MINERAL =================
            ['kode' => 'MN-01', 'nama' => 'Kapur (CaCO₃ / Limestone)', 'kat' => 'MN', 'basis' => 'AF', 'ref' => 'NRC1994', 'harga' => 1000,
                'n' => ['BK' => 99.0, 'PK' => 0, 'LK' => 0, 'SK' => 0, 'NDF' => 0, 'ADF' => 0, 'CA' => 38.0, 'P' => 0.02, 'NA' => 0.06, 'EMU' => 0, 'TDN' => 0, 'LYS' => 0, 'MET' => 0],
                'ket' => array_fill_keys(['PK', 'LK', 'SK', 'NDF', 'ADF', 'EMU', 'TDN', 'LYS', 'MET'], $anorganik)],
            ['kode' => 'MN-02', 'nama' => 'Dicalcium Phosphate (DCP)', 'kat' => 'MN', 'basis' => 'AF', 'ref' => 'NRC1994', 'harga' => 12000,
                'n' => ['BK' => 97.0, 'PK' => 0, 'LK' => 0, 'SK' => 0, 'NDF' => 0, 'ADF' => 0, 'CA' => 22.0, 'P' => 18.65, 'PAV' => 18.65, 'NA' => 0.08, 'EMU' => 0, 'TDN' => 0, 'LYS' => 0, 'MET' => 0],
                'ket' => array_fill_keys(['PK', 'LK', 'SK', 'NDF', 'ADF', 'EMU', 'TDN', 'LYS', 'MET'], $anorganik)],
            ['kode' => 'MN-03', 'nama' => 'Garam Dapur (NaCl)', 'kat' => 'MN', 'basis' => 'AF', 'ref' => 'NRC1994', 'harga' => 3000, 'maks' => 1,
                'n' => ['BK' => 99.5, 'PK' => 0, 'LK' => 0, 'SK' => 0, 'NDF' => 0, 'ADF' => 0, 'CA' => 0, 'P' => 0, 'PAV' => 0, 'NA' => 39.3, 'EMU' => 0, 'TDN' => 0, 'LYS' => 0, 'MET' => 0],
                'ket' => array_fill_keys(['PK', 'LK', 'SK', 'NDF', 'ADF', 'CA', 'P', 'PAV', 'EMU', 'TDN', 'LYS', 'MET'], $anorganik)],
            ['kode' => 'MN-04', 'nama' => 'Tepung Tulang', 'kat' => 'MN', 'basis' => 'AF', 'ref' => 'NRC1994', 'harga' => 6000,
                'n' => ['BK' => 95.0, 'PK' => 12.0, 'CA' => 29.0, 'P' => 13.0, 'PAV' => 13.0],
                'desk' => 'Bone meal (steamed).'],
            ['kode' => 'MN-05', 'nama' => 'Tepung Kerang', 'kat' => 'MN', 'basis' => 'AF', 'ref' => 'NRC1994', 'harga' => 1500,
                'n' => ['BK' => 99.0, 'PK' => 0, 'LK' => 0, 'SK' => 0, 'CA' => 38.0, 'EMU' => 0],
                'ket' => ['PK' => $anorganik, 'LK' => $anorganik, 'SK' => $anorganik, 'EMU' => $anorganik], 'desk' => 'Oyster shell — sumber Ca untuk ayam petelur.'],

            // ================= ASAM AMINO =================
            ['kode' => 'AA-01', 'nama' => 'DL-Metionin 99%', 'kat' => 'AA', 'untuk' => 'non_ruminansia', 'basis' => 'AF', 'ref' => 'NRC1994', 'harga' => 60000, 'maks' => 0.5,
                'n' => ['BK' => 99.5, 'PK' => 58.7, 'MET' => 99.0, 'LYS' => 0, 'LK' => 0, 'SK' => 0, 'CA' => 0, 'P' => 0, 'PAV' => 0, 'NA' => 0],
                'ket' => array_merge(array_fill_keys(['LYS', 'LK', 'SK', 'CA', 'P', 'PAV', 'NA'], 'Asam amino murni — tidak mengandung zat ini'), ['PK' => 'Setara protein: N 9,39% × 6,25']),
                'desk' => 'Asam amino sintetis; tidak efektif untuk ruminansia tanpa proteksi rumen.'],
            ['kode' => 'AA-02', 'nama' => 'L-Lisin HCl 98,5%', 'kat' => 'AA', 'untuk' => 'non_ruminansia', 'basis' => 'AF', 'ref' => 'NRC1994', 'harga' => 35000, 'maks' => 0.5,
                'n' => ['BK' => 99.5, 'PK' => 94.4, 'LYS' => 78.8, 'MET' => 0, 'LK' => 0, 'SK' => 0, 'CA' => 0, 'P' => 0, 'PAV' => 0, 'NA' => 0],
                'ket' => array_merge(array_fill_keys(['MET', 'LK', 'SK', 'CA', 'P', 'PAV', 'NA'], 'Asam amino murni — tidak mengandung zat ini'), ['PK' => 'Setara protein: N 15,1% × 6,25', 'LYS' => 'Kandungan lisin 78,8%'])]
        ];
    }
}
