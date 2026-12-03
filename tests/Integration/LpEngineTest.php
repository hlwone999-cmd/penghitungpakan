<?php

namespace Tests\Integration;

use App\Models\BahanPakan;
use App\Models\FaseProduksi;
use App\Services\LP\LpSolveCliSolver;
use App\Services\LP\SimplexSolver;
use App\Services\LpFormulator;
use App\Services\SnapshotBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Integration test mesin LP: model dibangun dari data seeder, diselesaikan oleh
 * solver eksternal (lp_solve) dan simplex PHP, lalu hasilnya dibandingkan.
 */
class LpEngineTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function snapshot(string $ternak, string $fase, array $kodeBahan, ?array $override = null): array
    {
        $f = FaseProduksi::whereHas('ternak', fn ($q) => $q->where('nama', $ternak))->where('nama_fase', $fase)->firstOrFail();
        $ids = BahanPakan::whereIn('kode', array_keys($kodeBahan))->pluck('id', 'kode');
        $in = [];
        foreach ($kodeBahan as $k => [$min, $max]) {
            $in[] = ['id' => $ids[$k], 'min' => $min, 'max' => $max];
        }

        return app(SnapshotBuilder::class)->build($f, $in, $override);
    }

    private function sapiPerah(): array
    {
        return $this->snapshot('Sapi Perah', 'Laktasi', [
            'HJ-01' => [20, null], 'HJ-03' => [null, null], 'EN-01' => [null, null], 'EN-02' => [null, 30], 'EN-04' => [null, null],
            'PR-01' => [null, null], 'PR-03' => [null, 30], 'MN-01' => [null, null], 'MN-02' => [null, null], 'TB-01' => [null, 1],
        ]);
    }

    public function test_simplex_php_menghasilkan_solusi_optimal_yang_memenuhi_semua_kendala(): void
    {
        $res = (new LpFormulator(new SimplexSolver))->optimasi($this->sapiPerah());
        $this->assertSame('optimal', $res['status']);
        $this->assertEqualsWithDelta(100, array_sum($res['komposisi']), 1e-4);
        $this->assertTrue($res['hasil']['memenuhi'], 'Semua kebutuhan harus terpenuhi');
        foreach ($res['hasil']['nutrisi'] as $n) {
            if ($n['status']) {
                $this->assertSame('ok', $n['status'], $n['nama']);
            }
        }
        // batas penggunaan bahan dipatuhi
        foreach ($res['hasil']['komposisi'] as $r) {
            if ($r['min'] !== null) {
                $this->assertGreaterThanOrEqual($r['min'] - 1e-6, $r['persen']);
            }
            if ($r['max'] !== null) {
                $this->assertLessThanOrEqual($r['max'] + 1e-6, $r['persen']);
            }
        }
        // objektif LP = biaya/kg pada basis formulasi
        $this->assertEqualsWithDelta($res['objektif'], $res['hasil']['biaya_per_kg_bk'], 1e-3);
    }

    public function test_lp_solve_dan_simplex_php_memberikan_biaya_optimal_yang_sama(): void
    {
        $cli = new LpSolveCliSolver;
        if (! $cli->isAvailable()) {
            $this->markTestSkipped('Binary lp_solve tidak terpasang.');
        }
        foreach ([$this->sapiPerah(), $this->snapshot('Ayam Broiler', 'Starter (0–3 minggu)', [
            'EN-01' => [null, null], 'EN-02' => [null, 10], 'PR-01' => [null, null], 'PR-04' => [null, 8], 'EN-06' => [null, 5],
            'MN-01' => [null, null], 'MN-02' => [null, null], 'MN-03' => [null, 0.5], 'AA-01' => [null, 0.5], 'AA-02' => [null, 0.5],
        ])] as $snap) {
            $a = (new LpFormulator($cli))->optimasi($snap);
            $b = (new LpFormulator(new SimplexSolver))->optimasi($snap);
            $this->assertSame('optimal', $a['status']);
            $this->assertSame('optimal', $b['status']);
            $this->assertEqualsWithDelta($b['objektif'], $a['objektif'], 1e-4);
            $this->assertTrue($a['hasil']['memenuhi']);
        }
    }

    public function test_infeasible_menampilkan_kendala_yang_tidak_terpenuhi(): void
    {
        // Hanya hijauan + jagung: PK 25% mustahil dicapai
        $snap = $this->snapshot('Sapi Perah', 'Laktasi', ['HJ-01' => [null, null], 'EN-01' => [null, null]], ['PK' => ['min' => 25, 'max' => null]]);
        $res = (new LpFormulator(new SimplexSolver))->optimasi($snap);
        $this->assertSame('infeasible', $res['status']);
        $this->assertNotEmpty($res['diagnosis']);
        $this->assertContains('PK', array_column($res['diagnosis'], 'kode'));
        $this->assertNotNull($res['hasil_terdekat']);
    }

    public function test_batas_bahan_tidak_konsisten_didiagnosis(): void
    {
        $snap = $this->snapshot('Sapi Perah', 'Laktasi', ['HJ-01' => [70, null], 'EN-01' => [40, null]]);
        $res = (new LpFormulator(new SimplexSolver))->optimasi($snap);
        $this->assertSame('infeasible', $res['status']);
        $this->assertStringContainsString('melebihi 100%', $res['diagnosis'][0]['pesan']);
    }

    public function test_bahan_khusus_ruminansia_ditolak_untuk_unggas(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->snapshot('Ayam Broiler', 'Starter (0–3 minggu)', ['TB-01' => [null, null], 'EN-01' => [null, null]]);
    }

    public function test_snapshot_hanya_memuat_nutrisi_yang_berlaku_untuk_spesies(): void
    {
        $rum = $this->sapiPerah();
        $this->assertArrayHasKey('TDN', $rum['nutrisi']);
        $this->assertArrayNotHasKey('EMU', $rum['nutrisi']);
        $ung = $this->snapshot('Ayam Petelur', 'Layer (masa produksi)', ['EN-01' => [null, null]]);
        $this->assertArrayHasKey('EMU', $ung['nutrisi']);
        $this->assertArrayNotHasKey('TDN', $ung['nutrisi']);
    }
}
