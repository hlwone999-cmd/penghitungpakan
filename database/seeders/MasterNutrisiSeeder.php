<?php

namespace Database\Seeders;

use App\Models\KategoriBahan;
use App\Models\Nutrisi;
use Illuminate\Database\Seeder;

class MasterNutrisiSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = [
            ['kode' => 'HJ', 'nama' => 'Hijauan', 'deskripsi' => 'Sumber serat: rumput, legum, limbah pertanian, silase.'],
            ['kode' => 'EN', 'nama' => 'Sumber Energi', 'deskripsi' => 'Bahan dengan PK < 20% dan SK < 18%: biji-bijian, dedak, umbi, minyak, molases.'],
            ['kode' => 'PR', 'nama' => 'Sumber Protein', 'deskripsi' => 'Bahan dengan PK ≥ 20%: bungkil, tepung ikan, hasil ikutan industri.'],
            ['kode' => 'MN', 'nama' => 'Sumber Mineral', 'deskripsi' => 'Sumber Ca, P, Na dan mineral lain.'],
            ['kode' => 'AA', 'nama' => 'Asam Amino', 'deskripsi' => 'Asam amino sintetis (non-ruminansia).'],
            ['kode' => 'TB', 'nama' => 'Bahan Tambahan', 'deskripsi' => 'NPN, aditif, dan bahan lainnya.'],
        ];
        foreach ($kategori as $k) {
            KategoriBahan::updateOrCreate(['kode' => $k['kode']], $k);
        }

        $nutrisi = [
            ['BK', 'Bahan Kering', '%', 'semua', 'proksimat', 'Selalu dinyatakan pada basis as-fed.'],
            ['PK', 'Protein Kasar', '%', 'semua', 'proksimat', null],
            ['LK', 'Lemak Kasar', '%', 'semua', 'proksimat', null],
            ['SK', 'Serat Kasar', '%', 'semua', 'proksimat', null],
            ['ABU', 'Abu', '%', 'semua', 'proksimat', null],
            ['BETN', 'Bahan Ekstrak Tanpa Nitrogen', '%', 'semua', 'proksimat', 'BETN = 100 − (PK + LK + SK + Abu) pada basis BK.'],
            ['NDF', 'Neutral Detergent Fiber', '%', 'semua', 'serat', 'Analisis Van Soest.'],
            ['ADF', 'Acid Detergent Fiber', '%', 'semua', 'serat', 'Analisis Van Soest.'],
            ['TDN', 'Total Digestible Nutrients', '%', 'ruminansia', 'energi', 'Nilai TDN khas ruminansia.'],
            ['EMR', 'Energi Metabolis Ruminansia', 'kkal/kg', 'ruminansia', 'energi', 'EM = 0,82 × ED; ED (Mcal/kg) = 0,04409 × TDN (NRC, 2001).'],
            ['EMU', 'Energi Metabolis Unggas', 'kkal/kg', 'non_ruminansia', 'energi', 'AMEn unggas. Tidak boleh dipakai untuk ruminansia.'],
            ['CA', 'Kalsium (Ca)', '%', 'semua', 'mineral', null],
            ['P', 'Fosfor total (P)', '%', 'semua', 'mineral', null],
            ['PAV', 'Fosfor tersedia (non-fitat)', '%', 'non_ruminansia', 'mineral', 'Fosfor non-fitat untuk unggas.'],
            ['NA', 'Natrium (Na)', '%', 'semua', 'mineral', null],
            ['LYS', 'Lisin', '%', 'non_ruminansia', 'asam_amino', 'Lisin total.'],
            ['MET', 'Metionin', '%', 'non_ruminansia', 'asam_amino', 'Metionin total.'],
        ];
        foreach ($nutrisi as $i => [$kode, $nama, $satuan, $berlaku, $kelompok, $ket]) {
            Nutrisi::updateOrCreate(['kode' => $kode], [
                'nama' => $nama, 'satuan' => $satuan, 'berlaku_untuk' => $berlaku, 'kelompok' => $kelompok, 'urutan' => $i + 1, 'keterangan' => $ket,
            ]);
        }
    }
}
