<?php

namespace App\Services;

use App\Models\Nutrisi;

/**
 * Konversi nilai nutrisi antara basis As-Fed (AF) dan Bahan Kering / Dry Matter (DM).
 *
 *   Nilai_DM = Nilai_AF × 100 / BK
 *   Nilai_AF = Nilai_DM × BK / 100
 *
 * Kadar BK sendiri selalu dinyatakan pada basis as-fed sehingga tidak dikonversi.
 */
class BasisConverter
{
    public static function konversi(float $nilai, string $dari, string $ke, float $bk, string $kodeNutrisi = ''): float
    {
        if ($dari === $ke || $kodeNutrisi === Nutrisi::KODE_BK) {
            return $nilai;
        }
        if ($bk <= 0) {
            throw new \InvalidArgumentException('Kadar bahan kering harus > 0 untuk konversi basis.');
        }

        return $dari === 'AF' ? $nilai * 100 / $bk : $nilai * $bk / 100;
    }

    /** Harga per kg pada basis tertentu (harga input selalu Rp/kg as-fed). */
    public static function hargaPadaBasis(float $hargaAf, string $basis, float $bk): float
    {
        return $basis === 'DM' ? $hargaAf * 100 / $bk : $hargaAf;
    }
}
