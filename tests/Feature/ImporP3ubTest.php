<?php

namespace Tests\Feature;

use App\Models\BahanPakan;
use App\Models\FaseProduksi;
use App\Models\Nutrisi;
use App\Models\Ternak;
use App\Models\User;
use App\Services\Import\P3ubImporter;
use App\Services\LpFormulator;
use App\Services\SnapshotBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImporP3ubTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /** Buat workbook kecil dengan tata letak seperti P3UB (sheet A kebutuhan, sheet B bahan). */
    private function workbook(): string
    {
        $wb = new Spreadsheet;
        $a = $wb->getActiveSheet()->setTitle('A');
        $a->setCellValue('B2', 'TABEL KEBUTUHAN ZAT MAKANAN BERBAGAI JENIS UNGGAS');
        $a->fromArray(['No', 'Jenis Unggas dan Periode', 'EM', 'PK', 'LK', 'SK', 'Ca', 'P', 'Lis', 'Met'], null, 'B4', true);
        $a->fromArray(['', '', 'Kkal/kg', '%', '%', '%', '%', '%', '%', '%'], null, 'B5', true);
        $a->fromArray([1, 'Itik Periode Stater', 2900, 18, '4-7', '3-6', '0.9-1.1', '0.6-0.8', 0.9, 0.4], null, 'B6', true);
        $a->fromArray([2, 'Ayam Pedaging Periode Finisher ', 3000, 19, '5-8', '3-5', '0.9-1.1', '0.6-0.9', 1.0, 0.38], null, 'B7', true);

        $b = $wb->createSheet()->setTitle('B');
        $b->fromArray(['BAHAN PAKAN', 'HARGA', 'EM', 'PK', 'LK', 'SK', 'Ca', 'P', 'Lis', 'Met'], null, 'C3', true);
        $b->fromArray(['Rp', 'Kkal/kg', '%', '%', '%', '%', '%', '%', '%'], null, 'D4', true);
        $b->fromArray(['S', 'JAGUNG KUNING', 4000, 3370, 8.6, 3.9, 3, 0.02, 0.1, 0.2, 0.18], null, 'B5', true);
        $b->fromArray(['U', 'GANDUM', 4000, 2980, 10.7, 2.1, 2.1, 0.05, 0, 0, 0.31], null, 'B6', true); // P & Lis 0 = tidak diketahui
        $b->fromArray(['S', 'BUNGKIL KEDELE', 6000, 2240, 42, 2, 6, 0.29, 0.65, 2.9, 0.65], null, 'B10', true);
        $b->fromArray(['P', 'T IKAN(Ancovetta)', 8000, 2850, 50, 4, 1, 4, 2.6, 5.2, 1.8], null, 'B11', true);
        $b->fromArray(['L', 'CaCO3', 1000, 0, 0, 0, 0, 40, 0, 0, 0], null, 'B15', true);
        $b->fromArray(['A', 'DL Metionin', 40000, null, null, null, null, null, null, null, 90], null, 'B16', true);
        $b->fromArray(['C', 'MINYAK KELAPA', 6000, 8600, 0, 100, 0, 0, 0, 1.49, 0.64], null, 'B20', true); // AA salah salin

        $path = tempnam(sys_get_temp_dir(), 'p3ub').'.xlsx';
        (new Xlsx($wb))->save($path);

        return $path;
    }

    private function nilai(string $nama, string $kode): ?float
    {
        return BahanPakan::where('nama', $nama)->firstOrFail()->nilaiNutrisi()[$kode] ?? null;
    }

    public function test_rentang_dan_nama_fase(): void
    {
        $this->assertSame([0.9, 1.1], P3ubImporter::rentang('0.9-1.1'));
        $this->assertSame([22.0, null], P3ubImporter::rentang(22));
        $this->assertNull(P3ubImporter::rentang('–'));
        $this->assertSame(['Ayam Broiler', 'Starter'], P3ubImporter::pecahNama('Ayam Pedaging Periode Stater'));
        $this->assertSame(['Kalkun', 'Grower 1'], P3ubImporter::pecahNama('Kalkun Periode Grower 1'));
        $this->assertSame(['Ayam Aduan', 'Dewasa'], P3ubImporter::pecahNama('Ayam Aduan Dewasa'));
        $this->assertSame(['Ayam Buras', 'Umum'], P3ubImporter::pecahNama('Ayam Buras'));
    }

    public function test_baca_dan_simpan_mengikuti_aturan_integritas_data(): void
    {
        $imp = app(P3ubImporter::class);
        $data = $imp->baca($this->workbook());
        $this->assertCount(7, $data['bahan']);
        $this->assertCount(2, $data['kebutuhan']);

        $r = $imp->simpan($data);
        $this->assertSame(7, $r['bahan']);

        // kategori dari blok P3UB
        $this->assertSame('PR', BahanPakan::where('nama', 'Bungkil Kedelai (P3UB)')->first()->kategori->kode);
        $this->assertSame('AA', BahanPakan::where('nama', 'DL-Metionin (P3UB)')->first()->kategori->kode);
        $this->assertSame('MN', BahanPakan::where('nama', 'Kalsium Karbonat (CaCO₃) (P3UB)')->first()->kategori->kode);

        // 0 pada bahan organik = data tidak tersedia (NULL), bukan nol
        $this->assertNull($this->nilai('Gandum (P3UB)', 'P'));
        $this->assertNull($this->nilai('Gandum (P3UB)', 'LYS'));
        $this->assertEquals(0.31, $this->nilai('Gandum (P3UB)', 'MET'));
        // 0 pada bahan anorganik = nol bermakna
        $this->assertSame(0.0, $this->nilai('Kalsium Karbonat (CaCO₃) (P3UB)', 'PK'));
        // sel kosong tidak diisi
        $this->assertNull($this->nilai('DL-Metionin (P3UB)', 'PK'));
        // koreksi asam amino minyak
        $this->assertSame(0.0, $this->nilai('Minyak Kelapa (P3UB)', 'LYS'));
        $this->assertNotEmpty($r['koreksi']);

        // BK perkiraan ditandai; data belum terverifikasi; khusus non-ruminansia, basis AF
        $jagung = BahanPakan::where('nama', 'Jagung Kuning (P3UB)')->first();
        $this->assertEquals(88, $jagung->nilaiNutrisi()[Nutrisi::KODE_BK]);
        $bk = $jagung->komposisi()->whereHas('nutrisi', fn ($q) => $q->where('kode', 'BK'))->first();
        $this->assertStringContainsString('perkiraan', $bk->sumber_ref);
        $this->assertFalse($jagung->terverifikasi);
        $this->assertSame('non_ruminansia', $jagung->peruntukan);
        $this->assertSame('AF', $jagung->basis);
        $this->assertSame('P3UB', $jagung->referensi->kode);

        // kebutuhan: rentang → min/max, nilai tunggal → min; ternak baru dibuat, pedaging → Ayam Broiler
        $itik = Ternak::where('nama', 'Itik')->first();
        $this->assertSame('non_ruminansia', $itik->jenis_ternak);
        $fase = $itik->fase()->where('nama_fase', 'Starter (P3UB)')->first();
        $ca = $fase->kebutuhan()->whereHas('nutrisi', fn ($q) => $q->where('kode', 'CA'))->first();
        $this->assertSame([0.9, 1.1], [$ca->min_nilai, $ca->max_nilai]);
        $pk = $fase->kebutuhan()->whereHas('nutrisi', fn ($q) => $q->where('kode', 'PK'))->first();
        $this->assertSame([18.0, null], [$pk->min_nilai, $pk->max_nilai]);
        $this->assertTrue(Ternak::where('nama', 'Ayam Broiler')->first()->fase()->where('nama_fase', 'Finisher (P3UB)')->exists());

        // impor ulang idempoten
        $jumlah = BahanPakan::count();
        $imp->simpan($data);
        $this->assertSame($jumlah, BahanPakan::count());
        $this->assertSame(1, FaseProduksi::where('nama_fase', 'Starter (P3UB)')->where('ternak_id', $itik->id)->count());
    }

    public function test_unggah_hanya_untuk_pengelola_data(): void
    {
        $file = fn () => new UploadedFile($this->workbook(), 'P3UB.xlsx', null, null, true);

        $this->actingAs(User::where('email', 'mahasiswa@feedformulation.test')->first())
            ->post(route('bahan.impor-p3ub'), ['file' => $file()])->assertForbidden();

        $this->actingAs(User::where('email', 'nutrisionis@feedformulation.test')->first())
            ->post(route('bahan.impor-p3ub'), ['file' => $file()])
            ->assertRedirect()->assertSessionHas('sukses');
        $this->assertTrue(BahanPakan::where('nama', 'Jagung Kuning (P3UB)')->exists());

        $this->post(route('bahan.impor-p3ub'), ['file' => UploadedFile::fake()->create('x.pdf', 10)])
            ->assertSessionHasErrors('file');
    }

    public function test_data_p3ub_bawaan_dapat_dioptimasi(): void
    {
        // P3ubSeeder (database/data/p3ub.json) sudah dijalankan oleh DatabaseSeeder
        $this->assertSame(59, BahanPakan::where('kode', 'like', 'P3-%')->count());
        $this->assertSame(25, FaseProduksi::where('nama_fase', 'like', '%(P3UB)')->count());

        $fase = FaseProduksi::where('nama_fase', 'Starter (P3UB)')->whereHas('ternak', fn ($q) => $q->where('nama', 'Ayam Broiler'))->first();
        $nama = ['Jagung Kuning', 'Dedak Halus', 'Bungkil Kedelai', 'Tepung Ikan (Menhaden)', 'MBM (Meat Bone Meal)', 'Minyak Tumbuhan',
            'Kalsium Karbonat (CaCO₃)', 'Dikalsium Fosfat (DCP)', 'Garam', 'Premix', 'DL-Metionin', 'L-Lisin HCl', 'Mangan Sulfat (MnSO₄·H₂O)',
            'Bungkil Kelapa', 'Tepung Darah', 'Pollard'];
        $bahan = BahanPakan::whereIn('nama', array_map(fn ($n) => "{$n} (P3UB)", $nama))->get()->map(fn ($b) => ['id' => $b->id])->all();
        $this->assertCount(count($nama), $bahan);

        $snap = app(SnapshotBuilder::class)->build($fase, $bahan);
        $r = app(LpFormulator::class)->optimasi($snap, 100);
        $this->assertSame('optimal', $r['status']);
        $this->assertTrue($r['hasil']['memenuhi']);
        $this->assertEqualsWithDelta(100, array_sum($r['komposisi']), 1e-4);
    }
}
