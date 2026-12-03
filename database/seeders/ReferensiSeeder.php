<?php

namespace Database\Seeders;

use App\Models\Referensi;
use Illuminate\Database\Seeder;

class ReferensiSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['kode' => 'NRC2001', 'judul' => 'Nutrient Requirements of Dairy Cattle, 7th Revised Edition', 'penulis' => 'National Research Council', 'tahun' => 2001,
                'penerbit' => 'National Academy Press, Washington DC', 'jenis' => 'buku', 'doi' => '10.17226/9825', 'url' => 'https://nap.nationalacademies.org/catalog/9825'],
            ['kode' => 'NRC2000', 'judul' => 'Nutrient Requirements of Beef Cattle, 7th Revised Edition: Update 2000', 'penulis' => 'National Research Council', 'tahun' => 2000,
                'penerbit' => 'National Academy Press, Washington DC', 'jenis' => 'buku', 'doi' => '10.17226/9791', 'url' => 'https://nap.nationalacademies.org/catalog/9791'],
            ['kode' => 'NRC1994', 'judul' => 'Nutrient Requirements of Poultry, 9th Revised Edition', 'penulis' => 'National Research Council', 'tahun' => 1994,
                'penerbit' => 'National Academy Press, Washington DC', 'jenis' => 'buku', 'doi' => '10.17226/2114', 'url' => 'https://nap.nationalacademies.org/catalog/2114'],
            ['kode' => 'FEEDIPEDIA', 'judul' => 'Feedipedia – Animal Feed Resources Information System', 'penulis' => 'Heuzé, V., Tran, G., et al. (INRAE, CIRAD, AFZ, FAO)', 'tahun' => 2024,
                'penerbit' => 'INRAE, CIRAD, AFZ & FAO', 'jenis' => 'database', 'url' => 'https://www.feedipedia.org'],
            ['kode' => 'HARTADI1997', 'judul' => 'Tabel Komposisi Pakan untuk Indonesia', 'penulis' => 'Hartadi, H., Reksohadiprodjo, S., Tillman, A.D.', 'tahun' => 1997,
                'penerbit' => 'Gadjah Mada University Press, Yogyakarta', 'jenis' => 'buku'],
            ['kode' => 'SNI3929-2006', 'judul' => 'SNI 3929:2006 Pakan ayam ras petelur (layer)', 'penulis' => 'Badan Standardisasi Nasional', 'tahun' => 2006,
                'penerbit' => 'BSN, Jakarta', 'jenis' => 'sni', 'url' => 'https://akses-sni.bsn.go.id'],
            ['kode' => 'P3UB', 'judul' => 'P3UB – Program Penyusunan Pakan Unggas (Trial and Error Non Ruminansia), lembar kerja Excel', 'penulis' => 'Natsir, M.H.', 'tahun' => null,
                'penerbit' => 'Fakultas Peternakan Universitas Brawijaya, Malang', 'jenis' => 'lainnya',
                'catatan' => 'Tabel kebutuhan zat makanan unggas (sheet A) dan kandungan zat makanan bahan pakan (sheet B), basis as-fed. Data diimpor apa adanya; nilai 0 pada bahan organik diperlakukan sebagai data tidak tersedia.'],
        ];
        foreach ($data as $r) {
            Referensi::updateOrCreate(['kode' => $r['kode']], $r);
        }
    }
}
