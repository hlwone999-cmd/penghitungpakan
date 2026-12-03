<?php

namespace Tests\Unit;

use App\Services\NutritionCalculator;
use Tests\TestCase;

class NutritionCalculatorTest extends TestCase
{
    private function snapshot(string $basis = 'DM'): array
    {
        return [
            'basis' => $basis,
            'nutrisi' => [
                'BK' => ['nama' => 'Bahan Kering', 'satuan' => '%'],
                'PK' => ['nama' => 'Protein Kasar', 'satuan' => '%'],
                'CA' => ['nama' => 'Kalsium', 'satuan' => '%'],
            ],
            'kebutuhan' => ['PK' => ['min' => 15, 'max' => null], 'CA' => ['min' => null, 'max' => 1.0]],
            'bahan' => [
                ['id' => 1, 'kode' => 'A', 'nama' => 'Konsentrat A', 'kategori' => 'Energi', 'basis' => 'DM', 'harga' => 5000.0, 'min' => null, 'max' => null, 'terverifikasi' => true,
                    'nilai' => ['BK' => 90.0, 'PK' => 10.0, 'CA' => 0.5]],
                ['id' => 2, 'kode' => 'B', 'nama' => 'Hijauan B', 'kategori' => 'Hijauan', 'basis' => 'DM', 'harga' => 500.0, 'min' => null, 'max' => null, 'terverifikasi' => false,
                    'nilai' => ['BK' => 20.0, 'PK' => 20.0]], // CA tidak tersedia
            ],
        ];
    }

    public function test_perhitungan_nutrisi_dan_biaya_basis_bahan_kering(): void
    {
        $h = (new NutritionCalculator)->hitung($this->snapshot(), [1 => 60, 2 => 40], 200);

        // PK = 0,6×10 + 0,4×20 = 14
        $this->assertSame(14.0, $h['nutrisi']['PK']['nilai']);
        $this->assertSame('kurang', $h['nutrisi']['PK']['status']);
        $this->assertSame(-1.0, $h['nutrisi']['PK']['surplus']);
        // Komposisi as-fed: A = (60/90)/(60/90+40/20) = 25%, B = 75%
        $this->assertSame(25.0, $h['komposisi'][0]['persen_af']);
        $this->assertSame(75.0, $h['komposisi'][1]['persen_af']);
        // BK ransum = 100 / (60/90 + 40/20) = 37,5%
        $this->assertSame(37.5, $h['bk_ransum']);
        // Biaya/kg BK = 0,6×5000/0,9 + 0,4×500/0,2 = 4333,3333 ; as-fed = 0,25×5000 + 0,75×500 = 1625
        $this->assertSame(4333.3333, $h['biaya_per_kg_bk']);
        $this->assertSame(1625.0, $h['biaya_per_kg_af']);
        $this->assertSame(325000.0, $h['total_biaya']);
        $this->assertSame(50.0, $h['komposisi'][0]['berat']);
        $this->assertSame(150.0, $h['komposisi'][1]['berat']);
        // Nilai PK as-fed ransum = 14 × 0,375
        $this->assertSame(5.25, $h['nutrisi']['PK']['nilai_af']);
        $this->assertFalse($h['memenuhi']);
    }

    public function test_data_kosong_tidak_diisi_nol_tetapi_diberi_peringatan(): void
    {
        $h = (new NutritionCalculator)->hitung($this->snapshot(), [1 => 60, 2 => 40]);
        $this->assertFalse($h['nutrisi']['CA']['data_lengkap']);
        $this->assertSame(['Hijauan B'], $h['nutrisi']['CA']['bahan_tanpa_data']);
        $this->assertSame(0.3, $h['nutrisi']['CA']['nilai']);
        $this->assertTrue(collect($h['peringatan'])->contains(fn ($p) => str_contains($p, 'Kalsium tidak tersedia untuk: Hijauan B')));
        $this->assertTrue(collect($h['peringatan'])->contains(fn ($p) => str_contains($p, 'belum terverifikasi: Hijauan B')));
    }

    public function test_perhitungan_basis_as_fed(): void
    {
        $s = $this->snapshot('AF');
        $s['kebutuhan'] = ['PK' => ['min' => 5, 'max' => null]];
        $h = (new NutritionCalculator)->hitung($s, [1 => 25, 2 => 75]);
        // nilai DM bahan dikonversi ke as-fed: A PK = 9, B PK = 4 → 0,25×9 + 0,75×4 = 5,25
        $this->assertSame(5.25, $h['nutrisi']['PK']['nilai']);
        $this->assertSame('ok', $h['nutrisi']['PK']['status']);
        $this->assertSame(37.5, $h['bk_ransum']);
        $this->assertSame(1625.0, $h['biaya_per_kg_af']);
        $this->assertSame(60.0, $h['komposisi'][0]['persen_bk']);
        $this->assertTrue($h['memenuhi']);
    }

    public function test_total_tidak_100_persen_tidak_memenuhi(): void
    {
        $s = $this->snapshot();
        $s['kebutuhan'] = [];
        $h = (new NutritionCalculator)->hitung($s, [1 => 50, 2 => 30]);
        $this->assertFalse($h['memenuhi']);
        $this->assertSame(80.0, $h['total_persen']);
    }

    public function test_presisi_empat_desimal(): void
    {
        $h = (new NutritionCalculator)->hitung($this->snapshot(), [1 => 33.33333, 2 => 66.66667]);
        $this->assertSame(16.6667, $h['nutrisi']['PK']['nilai']);
    }
}
