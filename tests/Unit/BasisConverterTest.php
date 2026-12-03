<?php

namespace Tests\Unit;

use App\Services\BasisConverter;
use PHPUnit\Framework\TestCase;

class BasisConverterTest extends TestCase
{
    public function test_konversi_as_fed_ke_bahan_kering(): void
    {
        // PK 3,5% as-fed pada bahan BK 17,5% → 20% BK
        $this->assertEqualsWithDelta(20.0, BasisConverter::konversi(3.5, 'AF', 'DM', 17.5, 'PK'), 1e-10);
    }

    public function test_konversi_bahan_kering_ke_as_fed(): void
    {
        $this->assertEqualsWithDelta(8.2814, BasisConverter::konversi(9.4, 'DM', 'AF', 88.1, 'PK'), 1e-4);
    }

    public function test_kadar_bk_tidak_dikonversi(): void
    {
        $this->assertSame(88.1, BasisConverter::konversi(88.1, 'DM', 'AF', 88.1, 'BK'));
    }

    public function test_basis_sama_tidak_berubah(): void
    {
        $this->assertSame(12.5, BasisConverter::konversi(12.5, 'DM', 'DM', 50, 'PK'));
    }

    public function test_harga_per_kg_bahan_kering(): void
    {
        // Rp 500/kg segar dengan BK 20% → Rp 2.500 per kg BK
        $this->assertEqualsWithDelta(2500.0, BasisConverter::hargaPadaBasis(500, 'DM', 20), 1e-10);
        $this->assertSame(500.0, BasisConverter::hargaPadaBasis(500, 'AF', 20));
    }

    public function test_bk_nol_ditolak(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BasisConverter::konversi(10, 'AF', 'DM', 0, 'PK');
    }
}
