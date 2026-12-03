<?php

namespace Database\Seeders;

use App\Models\BahanPakan;
use App\Models\FaseProduksi;
use App\Models\User;
use App\Services\FormulasiService;
use App\Services\LpFormulator;
use App\Services\SnapshotBuilder;
use Illuminate\Database\Seeder;

/** Contoh formulasi agar dashboard, riwayat & perbandingan langsung terisi. */
class DemoFormulasiSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'nutrisionis@feedformulation.test')->first();
        if (! $user) {
            return;
        }
        $builder = app(SnapshotBuilder::class);
        $lp = app(LpFormulator::class);
        $svc = app(FormulasiService::class);

        $contoh = [
            ['Sapi Perah', 'Laktasi', ['HJ-01' => [null, null], 'HJ-03' => [null, null], 'EN-01' => [null, null], 'EN-02' => [null, 30], 'EN-04' => [null, null],
                'PR-01' => [null, null], 'PR-03' => [null, 30], 'EN-05' => [null, 10], 'MN-01' => [null, null], 'MN-02' => [null, null], 'TB-01' => [null, 1]],
                ['HJ-01' => 30, 'HJ-03' => 20, 'EN-01' => 18, 'EN-02' => 10, 'EN-04' => 6, 'PR-01' => 10, 'PR-03' => 4, 'EN-05' => 0.5, 'MN-01' => 1.0, 'MN-02' => 0.5]],
            ['Ayam Broiler', 'Starter (0–3 minggu)', ['EN-01' => [null, null], 'EN-02' => [null, 10], 'PR-01' => [null, null], 'PR-04' => [null, 8], 'EN-06' => [null, 5],
                'MN-01' => [null, null], 'MN-02' => [null, null], 'MN-03' => [null, 0.5], 'AA-01' => [null, 0.5], 'AA-02' => [null, 0.5]],
                ['EN-01' => 52, 'EN-02' => 5, 'PR-01' => 33, 'PR-04' => 5, 'EN-06' => 2.5, 'MN-01' => 1.0, 'MN-02' => 1.0, 'MN-03' => 0.3, 'AA-01' => 0.2]],
        ];

        foreach ($contoh as [$ternak, $fase, $bahan, $trial]) {
            $f = FaseProduksi::whereHas('ternak', fn ($q) => $q->where('nama', $ternak))->where('nama_fase', $fase)->first();
            if (! $f) {
                continue;
            }
            $ids = BahanPakan::whereIn('kode', array_keys($bahan))->pluck('id', 'kode');
            $input = [];
            foreach ($bahan as $kode => [$min, $max]) {
                $input[] = ['id' => $ids[$kode], 'min' => $min, 'max' => $max];
            }
            $snap = $builder->build($f, $input);

            $res = $lp->optimasi($snap, 1000);
            if ($res['komposisi']) {
                $svc->simpan($user, $snap, 'LP', $res['komposisi'], [
                    'nama' => "{$ternak} {$fase} – LP biaya minimum", 'status' => $res['status'], 'solver' => $res['solver'], 'total_berat' => 1000,
                    'lp' => ['objektif' => $res['objektif'], 'durasi_ms' => $res['durasi_ms'], 'jumlah_variabel' => $res['jumlah_variabel'], 'jumlah_kendala' => $res['jumlah_kendala']],
                ]);
            }
            $komp = [];
            foreach ($trial as $kode => $p) {
                $komp[$ids[$kode]] = $p;
            }
            $sisa = 100 - array_sum($komp);
            $komp[array_key_first($komp)] += $sisa;
            $svc->simpan($user, $snap, 'TRIAL', $komp, ['nama' => "{$ternak} {$fase} – Trial manual", 'total_berat' => 1000,
                'catatan' => 'Contoh komposisi trial & error untuk dibandingkan dengan hasil LP.']);
        }
    }
}
