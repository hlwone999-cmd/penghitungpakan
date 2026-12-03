<?php

namespace App\Services\Import;

use App\Models\AuditLog;
use App\Models\BahanPakan;
use App\Models\FaseProduksi;
use App\Models\KategoriBahan;
use App\Models\KebutuhanNutrisi;
use App\Models\KomposisiNutrisiBahan;
use App\Models\Nutrisi;
use App\Models\Referensi;
use App\Models\Ternak;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

/**
 * Importer lembar kerja P3UB (Program Penyusunan Pakan Unggas, Fapet UB).
 *
 * - Sheet kebutuhan ("TABEL KEBUTUHAN ZAT MAKANAN …"): satu baris per jenis unggas & periode.
 *   Nilai tunggal = batas minimum; rentang "a-b" = minimum a, maksimum b.
 * - Sheet bahan ("BAHAN PAKAN | HARGA | EM | PK …"): kandungan zat makanan basis as-fed.
 *
 * Aturan integritas data (PRD):
 * - Sel kosong TIDAK diisi nol.
 * - Angka 0 pada bahan organik dianggap "data tidak tersedia" (P3UB memakai 0 untuk sel yang tidak diketahui),
 *   kecuali serat kasar (SK) yang memang dapat bernilai nol (gula, tetes, produk hewani).
 *   Angka 0 pada minyak, gula, dan bahan mineral/aditif dipertahankan karena bermakna kimiawi.
 * - P3UB tidak mencantumkan Bahan Kering; BK diisi nilai tipikal sebagai PERKIRAAN dan ditandai.
 * - Semua data hasil impor berstatus BELUM TERVERIFIKASI.
 */
class P3ubImporter
{
    public const REF = 'P3UB';

    /** Label kolom P3UB → kode nutrisi aplikasi. */
    public const KOLOM = [
        'EM' => 'EMU', 'PK' => 'PK', 'LK' => 'LK', 'SK' => 'SK', 'CA' => 'CA', 'P' => 'P', 'NA' => 'NA', 'K' => 'K', 'CL' => 'CL',
        'MN' => 'MN', 'ZN' => 'ZN', 'ARG' => 'ARG', 'CYS' => 'CYS', 'GLY' => 'GLY', 'HIS' => 'HIS', 'ISOL' => 'ILE', 'LEU' => 'LEU',
        'LIS' => 'LYS', 'MET' => 'MET', 'FENIL' => 'PHE', 'THRE' => 'THR', 'TRIP' => 'TRP', 'TIR' => 'TYR', 'VAL' => 'VAL',
    ];

    private const ASAM_AMINO = ['ARG', 'CYS', 'GLY', 'HIS', 'ILE', 'LEU', 'LYS', 'MET', 'PHE', 'THR', 'TRP', 'TYR', 'VAL'];

    /** Nama ternak P3UB → nama ternak di aplikasi (bila sudah ada). */
    private const ALIAS_TERNAK = ['Ayam Pedaging' => 'Ayam Broiler'];

    /**
     * Perkiraan kadar BK (% as-fed) — P3UB tidak mencantumkannya.
     * Nilai tipikal dari tabel komposisi pakan (Hartadi dkk., 1997; NRC, 1994); WAJIB diverifikasi.
     * Untuk formulasi basis as-fed (unggas) BK tidak memengaruhi komposisi maupun nutrisi ransum.
     */
    private const BK_PERKIRAAN = [
        'BEKATUL' => 91, 'BERAS PECAH KULIT' => 88, 'BERAS PUTIH' => 88, 'DEDAK HALUS' => 89, 'DEDAK JAGUNG' => 89,
        'GANDUM' => 88, 'GULA' => 99.5, 'JAGUNG KUNING' => 88, 'MENIR' => 88, 'POLLARD' => 89, 'SORGHUM' => 88,
        'TEPUNG SINGKONG' => 88, 'TETES BIT' => 77, 'TETES TEBU' => 75, 'WHEY' => 96,
        'BUNGKIL BIJI KAPAS' => 91, 'BUNGKIL BIJI KARET' => 90, 'BUNGKIL KEDELE' => 89, 'BUNGKIL KELAPA' => 90,
        'BUNGKIL WIJEN' => 93, 'BUNGKIL B MATAHARI' => 93, 'BUNGKIL KC TANAH' => 92, 'BUTERMILK KERING' => 92, 'FOKA' => 90,
        'HIDROLISIS I RUMEN' => 90, 'KACANG BUNCIS' => 89, 'KACANG HIJAU' => 89, 'KACANG KAPRI' => 89, 'KACANG KEDELE' => 90,
        'KONSENTRAT BROILER' => 90, 'KONSENTRAT LAYER' => 90, 'MBM' => 93, 'RAGI BIR' => 93, 'RAGI TORULA' => 93,
        'SUSU SKIM' => 94, 'T IKAN ANCOVETTA' => 92, 'T DAUN GAMAL' => 90, 'T IKAN HERRING' => 92, 'T IKAN MENHADEN' => 92,
        'TEPUNG BEKICOT' => 90, 'TEPUNG BULU AYAM' => 93, 'TEPUNG DAGING' => 93, 'TEPUNG DARAH' => 93, 'TEPUNG LAMTORO' => 90,
        'TEPUNG KEPALA UDANG' => 90, 'CA3 PO4 2' => 99, 'CACO3' => 99, 'DICALCIUM PHOSPHAT' => 97, 'DL METIONIN' => 99,
        'GARAM' => 99, 'KAPUR' => 99, 'KULIT KERANG' => 99, 'L LYSIN HCL' => 98, 'MNSO4H2O' => 99, 'PREMIX' => 95,
        'TEPUNG TULANG' => 95, 'MINYAK IKAN' => 100, 'MINYAK KELAPA' => 100, 'MINYAK TUMBUHAN' => 100,
    ];

    private const BK_DEFAULT = 88;

    // ------------------------------------------------------------------ BACA

    /** Membaca file .xlsx/.xlsm P3UB menjadi struktur data netral (bisa disimpan sebagai JSON). */
    public function baca(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("File tidak ditemukan: {$path}");
        }
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $book = $reader->load($path);

        $sheetBahan = $sheetKebutuhan = null;
        foreach ($book->getWorksheetIterator() as $ws) {
            $teks = strtoupper((string) $this->cariTeks($ws, 6));
            if (! $sheetKebutuhan && str_contains($teks, 'TABEL KEBUTUHAN')) {
                $sheetKebutuhan = $ws;
            } elseif (! $sheetBahan && str_contains($teks, 'BAHAN PAKAN') && str_contains($teks, 'HARGA')) {
                $sheetBahan = $ws;
            }
        }
        if (! $sheetBahan && ! $sheetKebutuhan) {
            throw new RuntimeException('Format file tidak dikenali: tidak ditemukan sheet "BAHAN PAKAN" maupun "TABEL KEBUTUHAN ZAT MAKANAN".');
        }

        return [
            'sumber' => basename($path),
            'bahan' => $sheetBahan ? $this->bacaBahan($sheetBahan) : [],
            'kebutuhan' => $sheetKebutuhan ? $this->bacaKebutuhan($sheetKebutuhan) : [],
        ];
    }

    private function cariTeks(Worksheet $ws, int $baris): string
    {
        $out = [];
        foreach ($ws->getRowIterator(1, $baris) as $row) {
            foreach ($row->getCellIterator() as $c) {
                $v = $this->nilaiSel($c);
                if (is_string($v)) {
                    $out[] = $v;
                }
            }
        }

        return implode(' | ', $out);
    }

    private function nilaiSel($cell): mixed
    {
        $v = $cell->getValue();
        if (is_string($v) && str_starts_with($v, '=')) {
            $v = $cell->getOldCalculatedValue();
        }
        if (is_string($v)) {
            $v = trim($v);
            if ($v === '' || str_starts_with($v, '#')) {
                return null;
            }
        }

        return $v;
    }

    /** @return array<int, array<string, mixed>> baris → [kolom → nilai] */
    private function grid(Worksheet $ws): array
    {
        $g = [];
        foreach ($ws->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $c) {
                $v = $this->nilaiSel($c);
                if ($v !== null) {
                    $g[$row->getRowIndex()][$c->getColumn()] = $v;
                }
            }
        }

        return $g;
    }

    /** Cari baris header dan petakan kolom → kode nutrisi. */
    private function petaHeader(array $g, string $kolomWajib): array
    {
        foreach ($g as $r => $cells) {
            $peta = [];
            foreach ($cells as $col => $v) {
                $lbl = strtoupper(trim((string) $v));
                if (isset(self::KOLOM[$lbl])) {
                    $peta[$col] = self::KOLOM[$lbl];
                }
            }
            if (count($peta) >= 4 && in_array($kolomWajib, $peta, true)) {
                return [$r, $peta];
            }
        }
        throw new RuntimeException('Baris header nutrisi (EM, PK, LK, …) tidak ditemukan.');
    }

    private function bacaBahan(Worksheet $ws): array
    {
        $g = $this->grid($ws);
        [$hdr, $peta] = $this->petaHeader($g, 'PK');
        $kolNama = $kolHarga = null;
        foreach ($g[$hdr] as $col => $v) {
            $l = strtoupper((string) $v);
            if (str_contains($l, 'BAHAN')) {
                $kolNama = $col;
            } elseif (str_contains($l, 'HARGA')) {
                $kolHarga = $col;
            }
        }
        if (! $kolNama) {
            throw new RuntimeException('Kolom "BAHAN PAKAN" tidak ditemukan.');
        }
        $kolLabel = $this->kolomSebelum($kolNama);

        // Kelompokkan baris menjadi blok (dipisah ≥ 2 baris kosong); label blok = huruf vertikal di kolom sebelum nama
        // (mis. S-U-M-B-E-R E-N-E-R-G-I).
        $hasil = [];
        $label = [];
        $blok = 0;
        $terakhir = null;
        foreach ($g as $r => $cells) {
            if ($r <= $hdr + 1) {
                continue;
            }
            $nama = is_string($cells[$kolNama] ?? null) ? $cells[$kolNama] : null;
            $huruf = is_string($cells[$kolLabel] ?? null) ? $cells[$kolLabel] : null;
            if ($nama === null && $huruf === null) {
                continue;
            }
            if ($terakhir === null || $r - $terakhir > 2) {
                $blok++;
            }
            $terakhir = $r;
            if ($huruf !== null) {
                $label[$blok] = ($label[$blok] ?? '').strtoupper($huruf);
            }
            if ($nama === null) {
                continue;
            }
            $nilai = [];
            foreach ($peta as $col => $kode) {
                if (array_key_exists($col, $cells) && is_numeric($cells[$col])) {
                    $nilai[$kode] = (float) $cells[$col];
                }
            }
            $hasil[] = ['baris' => $r, 'blok' => $blok, 'nama' => preg_replace('/\s+/', ' ', trim($nama)),
                'harga' => $kolHarga && is_numeric($cells[$kolHarga] ?? null) ? (float) $cells[$kolHarga] : null, 'nilai' => $nilai];
        }
        foreach ($hasil as &$b) {
            $b['kelompok'] = $label[$b['blok']] ?? '';
            unset($b['blok']);
        }
        unset($b);

        return $hasil;
    }

    private function kolomSebelum(string $col): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(max(1, \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($col) - 1));
    }

    private function bacaKebutuhan(Worksheet $ws): array
    {
        $g = $this->grid($ws);
        [$hdr, $peta] = $this->petaHeader($g, 'PK');
        $kolNama = $this->kolomSebelum(array_key_first($peta));
        $hasil = [];
        foreach ($g as $r => $cells) {
            if ($r <= $hdr + 1 || ! is_string($cells[$kolNama] ?? null)) {
                continue;
            }
            $k = [];
            foreach ($peta as $col => $kode) {
                if (($mm = self::rentang($cells[$col] ?? null)) !== null) {
                    $k[$kode] = $mm;
                }
            }
            if ($k) {
                $hasil[] = ['baris' => $r, 'nama' => preg_replace('/\s+/', ' ', trim($cells[$kolNama])), 'kebutuhan' => $k];
            }
        }

        return $hasil;
    }

    /** "0.9-1.1" → [0.9, 1.1]; 22 → [22, null]; selain itu null. */
    public static function rentang(mixed $v): ?array
    {
        if (is_numeric($v)) {
            return [(float) $v, null];
        }
        if (is_string($v) && preg_match('/^\s*(\d+(?:[.,]\d+)?)\s*[-–]\s*(\d+(?:[.,]\d+)?)\s*$/u', $v, $m)) {
            $a = (float) str_replace(',', '.', $m[1]);
            $b = (float) str_replace(',', '.', $m[2]);

            return [min($a, $b), max($a, $b)];
        }

        return null;
    }

    // ------------------------------------------------------------------ SIMPAN

    /**
     * Simpan data hasil baca() ke database (idempoten: impor ulang memperbarui data yang sama).
     *
     * @return array{bahan:int, fase:int, ternak_baru:int, kebutuhan:int, nilai:int, nol_diabaikan:int, koreksi:array, peringatan:array}
     */
    public function simpan(array $data, ?int $userId = null): array
    {
        return DB::transaction(function () use ($data, $userId) {
            $ref = Referensi::firstOrCreate(['kode' => self::REF], [
                'judul' => 'P3UB – Program Penyusunan Pakan Unggas (Trial and Error Non Ruminansia), lembar kerja Excel',
                'penulis' => 'Natsir, M.H.', 'penerbit' => 'Fakultas Peternakan Universitas Brawijaya, Malang', 'jenis' => 'lainnya',
            ]);
            $nut = Nutrisi::pluck('id', 'kode');
            $wajib = array_unique(array_merge(array_values(self::KOLOM), [Nutrisi::KODE_BK]));
            if ($kurang = array_diff($wajib, $nut->keys()->all())) {
                throw new RuntimeException('Master nutrisi belum lengkap ('.implode(', ', $kurang).'). Jalankan: php artisan db:seed --class=MasterNutrisiSeeder');
            }

            $ringkas = ['bahan' => 0, 'fase' => 0, 'ternak_baru' => 0, 'kebutuhan' => 0, 'nilai' => 0, 'nol_diabaikan' => 0, 'koreksi' => [], 'peringatan' => []];
            $this->simpanBahan($data['bahan'] ?? [], $ref, $nut, $userId, $ringkas);
            $this->simpanKebutuhan($data['kebutuhan'] ?? [], $ref, $nut, $ringkas);

            AuditLog::catat('impor', null, 'Impor data P3UB'.(isset($data['sumber']) ? ' dari '.$data['sumber'] : ''), null, [
                'bahan' => $ringkas['bahan'], 'fase' => $ringkas['fase'], 'kebutuhan' => $ringkas['kebutuhan'], 'koreksi' => count($ringkas['koreksi']),
            ]);

            return $ringkas;
        });
    }

    private function kategori(array $b): string
    {
        $nama = strtoupper($b['nama']);
        $k = $b['kelompok'] ?? '';
        if (preg_match('/METIONIN|LYSIN|LISIN/', $nama)) {
            return 'AA';
        }
        if (str_contains($k, 'PROTEIN')) {
            return 'PR';
        }
        if (str_contains($k, 'ENERGI') || str_contains($k, 'CAIR')) {
            return 'EN';
        }
        if (str_contains($k, 'LAIN') || str_contains($k, 'MINERAL')) {
            return 'MN';
        }
        $pk = $b['nilai']['PK'] ?? 0;

        return ($b['nilai']['CA'] ?? 0) >= 15 ? 'MN' : ($pk >= 20 ? 'PR' : 'EN');
    }

    public static function kunciNama(string $nama): string
    {
        return trim(preg_replace('/[^A-Z0-9]+/', ' ', strtoupper($nama)));
    }

    /** Nama tampilan untuk bahan P3UB (singkatan & ejaan dirapikan). */
    private const NAMA = [
        'TETES BIT' => 'Tetes (Bit)', 'TETES TEBU' => 'Tetes (Tebu)', 'BUNGKIL KEDELE' => 'Bungkil Kedelai', 'KACANG KEDELE' => 'Kacang Kedelai',
        'BUNGKIL B MATAHARI' => 'Bungkil Biji Matahari', 'BUNGKIL KC TANAH' => 'Bungkil Kacang Tanah', 'BUTERMILK KERING' => 'Buttermilk Kering',
        'HIDROLISIS I RUMEN' => 'Hidrolisat Isi Rumen', 'MBM' => 'MBM (Meat Bone Meal)', 'SORGHUM' => 'Sorgum',
        'T IKAN ANCOVETTA' => 'Tepung Ikan (Anchoveta)', 'T IKAN HERRING' => 'Tepung Ikan (Herring)', 'T IKAN MENHADEN' => 'Tepung Ikan (Menhaden)',
        'T DAUN GAMAL' => 'Tepung Daun Gamal', 'CA3 PO4 2' => 'Trikalsium Fosfat Ca₃(PO₄)₂', 'CACO3' => 'Kalsium Karbonat (CaCO₃)',
        'DICALCIUM PHOSPHAT' => 'Dikalsium Fosfat (DCP)', 'DL METIONIN' => 'DL-Metionin', 'L LYSIN HCL' => 'L-Lisin HCl',
        'MNSO4H2O' => 'Mangan Sulfat (MnSO₄·H₂O)',
    ];

    public static function namaRapi(string $nama): string
    {
        $k = self::kunciNama($nama);

        return self::NAMA[$k] ?? Str::title(strtolower($k));
    }

    private function simpanBahan(array $rows, Referensi $ref, $nut, ?int $userId, array &$ringkas): void
    {
        $kat = KategoriBahan::pluck('id', 'kode');
        foreach ($rows as $b) {
            $kodeKat = $this->kategori($b);
            $kunci = self::kunciNama($b['nama']);
            $nama = self::namaRapi($b['nama']).' (P3UB)';
            // Impor ulang: bahan dengan nama sama diperbarui (kode tetap); bahan baru mendapat nomor berikutnya.
            $kode = BahanPakan::withTrashed()->where('nama', $nama)->where('kode', 'like', 'P3-%')->value('kode')
                ?? $this->kodeBaru($kodeKat);

            $anorganik = $kodeKat === 'MN' && ($b['nilai']['PK'] ?? 0) == 0 || $kodeKat === 'AA';
            $minyak = str_starts_with($kunci, 'MINYAK');
            $gula = $kunci === 'GULA';
            $nolBermakna = $anorganik || $minyak || $gula;

            $nilai = [];
            $ket = [];
            foreach ($b['nilai'] as $kode_n => $v) {
                if ($v == 0 && ! $nolBermakna && $kode_n !== 'SK') {
                    $ringkas['nol_diabaikan']++;

                    continue; // 0 pada bahan organik = data tidak tersedia di P3UB
                }
                $nilai[$kode_n] = $v;
                if ($v == 0) {
                    $ket[$kode_n] = $nolBermakna ? 'Nol bermakna: bahan tidak mengandung zat ini' : 'Nilai 0 sesuai P3UB';
                }
            }

            // Koreksi yang jelas salah — didokumentasikan pada nilai & dilaporkan.
            if ($minyak && ($nilai['PK'] ?? null) == 0) {
                foreach (self::ASAM_AMINO as $aa) {
                    if (($nilai[$aa] ?? 0) > 0) {
                        $ket[$aa] = "P3UB mencantumkan {$nilai[$aa]}% padahal PK = 0 (kemungkinan salah salin baris lain); dikoreksi menjadi 0";
                        $ringkas['koreksi'][] = "{$nama}: {$aa} {$nilai[$aa]} → 0 (PK minyak = 0)";
                        $nilai[$aa] = 0.0;
                    }
                }
            }
            if (str_starts_with($kunci, 'MNSO4') && isset($nilai['MN']) && $nilai['MN'] < 100) {
                $asli = $nilai['MN'];
                $nilai['MN'] = round($asli * 10000, 4);
                $ket['MN'] = "P3UB menulis {$asli} pada kolom ppm; nilai tersebut adalah % (MnSO₄·H₂O ±32% Mn) sehingga dikonversi ×10.000 ppm";
                $ringkas['koreksi'][] = "{$nama}: Mn {$asli} ppm → {$nilai['MN']} ppm (satuan % di P3UB)";
            }
            if (isset($nilai['PK'], $nilai['LK']) && ($nilai['PK'] + $nilai['LK'] + ($nilai['SK'] ?? 0)) > 100.5) {
                $ringkas['peringatan'][] = "{$nama}: PK + LK + SK > 100%.";
            }

            $bk = self::BK_PERKIRAAN[$kunci] ?? self::BK_DEFAULT;
            $nilai = [Nutrisi::KODE_BK => (float) $bk] + $nilai;
            $ket[Nutrisi::KODE_BK] = 'BK tidak tercantum di P3UB — nilai tipikal (perkiraan) '.(isset(self::BK_PERKIRAAN[$kunci]) ? 'dari tabel komposisi pakan' : 'default '.self::BK_DEFAULT.'%').'; wajib diverifikasi. Tidak memengaruhi formulasi basis as-fed.';

            $bahan = BahanPakan::withTrashed()->updateOrCreate(['kode' => $kode], [
                'nama' => $nama, 'kategori_id' => $kat[$kodeKat], 'referensi_id' => $ref->id, 'sumber' => 'P3UB sheet B baris '.$b['baris'],
                'tahun' => $ref->tahun, 'basis' => 'AF', 'peruntukan' => 'non_ruminansia', 'harga' => $b['harga'] ?? 0,
                'deskripsi' => 'Diimpor dari P3UB (Program Penyusunan Pakan Unggas, Fapet UB). Nilai unggas basis as-fed.'
                    .(isset($b['kelompok']) && $b['kelompok'] ? ' Kelompok P3UB: '.Str::title(strtolower($b['kelompok'])).'.' : ''),
                'terverifikasi' => false, 'diverifikasi_oleh' => null, 'diverifikasi_pada' => null, 'created_by' => $userId,
                'deleted_at' => null,
            ]);
            $bahan->komposisi()->delete();
            foreach ($nilai as $kode_n => $v) {
                KomposisiNutrisiBahan::create([
                    'bahan_id' => $bahan->id, 'nutrisi_id' => $nut[$kode_n], 'nilai' => round($v, 4),
                    'referensi_id' => $ref->id, 'sumber_ref' => $ket[$kode_n] ?? null, 'terverifikasi' => false,
                ]);
                $ringkas['nilai']++;
            }
            $ringkas['bahan']++;
        }
    }

    private function kodeBaru(string $kodeKat): string
    {
        $prefix = 'P3-'.$kodeKat.'-';
        $max = BahanPakan::withTrashed()->where('kode', 'like', $prefix.'%')->pluck('kode')
            ->map(fn ($k) => (int) substr($k, strlen($prefix)))->max() ?? 0;

        return $prefix.str_pad((string) ($max + 1), 2, '0', STR_PAD_LEFT);
    }

    /** "Ayam Petelur Periode Stater" → ['Ayam Petelur', 'Starter']. */
    public static function pecahNama(string $nama): array
    {
        $nama = preg_replace('/\s+/', ' ', trim($nama));
        $nama = preg_replace('/\bStater\b/i', 'Starter', $nama);
        if (preg_match('/^(.*?)\s+Periode\s+(.+)$/i', $nama, $m)) {
            [$ternak, $fase] = [trim($m[1]), Str::ucfirst(trim($m[2]))];
        } elseif (preg_match('/^(.*?)\s+(Dewasa|Starter|Grower|Finisher|Layer)$/i', $nama, $m)) {
            [$ternak, $fase] = [trim($m[1]), Str::ucfirst(trim($m[2]))];
        } else {
            [$ternak, $fase] = [$nama, 'Umum'];
        }

        return [self::ALIAS_TERNAK[$ternak] ?? $ternak, $fase];
    }

    private function simpanKebutuhan(array $rows, Referensi $ref, $nut, array &$ringkas): void
    {
        foreach ($rows as $row) {
            [$namaTernak, $namaFase] = self::pecahNama($row['nama']);
            $ternak = Ternak::where('nama', $namaTernak)->first();
            if (! $ternak) {
                $ternak = Ternak::create(['nama' => $namaTernak, 'jenis_ternak' => 'non_ruminansia', 'spesies' => null,
                    'deskripsi' => 'Unggas — ditambahkan dari tabel kebutuhan P3UB. Kebutuhan dinyatakan as-fed.']);
                $ringkas['ternak_baru']++;
            } elseif ($ternak->jenis_ternak !== 'non_ruminansia') {
                $ringkas['peringatan'][] = "{$row['nama']}: ternak \"{$namaTernak}\" bukan non-ruminansia — dilewati.";

                continue;
            }
            $fase = FaseProduksi::updateOrCreate(['ternak_id' => $ternak->id, 'nama_fase' => $namaFase.' (P3UB)'], [
                'basis' => 'AF', 'asumsi' => 'Tabel kebutuhan zat makanan P3UB (Natsir, Fapet UB), basis as-fed',
                'urutan' => 100 + $row['baris'],
            ]);
            $fase->kebutuhan()->delete();
            foreach ($row['kebutuhan'] as $kode => [$min, $max]) {
                KebutuhanNutrisi::create([
                    'ternak_id' => $ternak->id, 'fase_id' => $fase->id, 'nutrisi_id' => $nut[$kode],
                    'min_nilai' => $min, 'max_nilai' => $max, 'referensi_id' => $ref->id, 'sumber' => self::REF, 'terverifikasi' => false,
                ]);
                $ringkas['kebutuhan']++;
            }
            $ringkas['fase']++;
        }
    }
}
