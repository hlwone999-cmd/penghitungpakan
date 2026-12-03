<?php

namespace App\Services;

use App\Models\DetailFormulasi;
use App\Models\Formulasi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menyimpan formulasi beserta snapshot data (R-10) dan detail per bahan.
 */
class FormulasiService
{
    public function __construct(private NutritionCalculator $calc) {}

    public function simpan(User $user, array $snapshot, string $metode, array $komposisi, array $meta = []): Formulasi
    {
        $totalBerat = (float) ($meta['total_berat'] ?? 100);
        $hasil = $this->calc->hitung($snapshot, $komposisi, $totalBerat);
        $status = $meta['status'] ?? ($hasil['memenuhi'] ? 'feasible' : 'infeasible');
        if ($metode === 'LP' && $status === 'optimal' && ! $hasil['memenuhi']) {
            $status = 'feasible';
        }
        if (! empty($meta['lp'])) {
            $hasil['lp'] = $meta['lp'];
        }

        return DB::transaction(function () use ($user, $snapshot, $metode, $komposisi, $meta, $hasil, $status, $totalBerat) {
            $f = Formulasi::create([
                'kode' => $this->kodeBaru($metode),
                'nama' => $meta['nama'] ?? ($snapshot['ternak']['nama'].' – '.$snapshot['fase']['nama']),
                'user_id' => $user->id,
                'ternak_id' => $snapshot['ternak']['id'],
                'fase_id' => $snapshot['fase']['id'],
                'metode' => $metode,
                'tanggal' => now()->toDateString(),
                'basis' => $snapshot['basis'],
                'total_berat' => $totalBerat,
                'total_biaya' => $hasil['total_biaya'],
                'biaya_per_kg' => $hasil['biaya_per_kg_af'],
                'biaya_per_kg_bk' => $hasil['biaya_per_kg_bk'],
                'status' => $status,
                'solver' => $meta['solver'] ?? ($metode === 'TRIAL' ? 'manual' : null),
                'snapshot_data' => $snapshot,
                'hasil' => $hasil,
                'catatan' => $meta['catatan'] ?? null,
                'sumber_formulasi_id' => $meta['sumber_formulasi_id'] ?? null,
            ]);
            foreach ($hasil['komposisi'] as $r) {
                if ($r['persen'] <= 0 && empty($meta['simpan_nol'])) {
                    continue;
                }
                DetailFormulasi::create([
                    'formulasi_id' => $f->id,
                    'bahan_id' => $r['bahan_id'],
                    'persentase' => $r['persen'],
                    'persentase_af' => $r['persen_af'],
                    'persentase_bk' => $r['persen_bk'],
                    'berat' => $r['berat'],
                    'min_persen' => $r['min'],
                    'max_persen' => $r['max'],
                    'biaya_per_kg' => $r['harga'],
                    'total_biaya' => $r['biaya'],
                ]);
            }

            return $f;
        });
    }

    /** Komposisi tersimpan: bahan_id => persen (basis formulasi). */
    public static function komposisiDari(Formulasi $f): array
    {
        $out = [];
        foreach ($f->hasil['komposisi'] ?? [] as $r) {
            $out[$r['bahan_id']] = (float) $r['persen'];
        }

        return $out;
    }

    private function kodeBaru(string $metode): string
    {
        return 'F'.now()->format('ymd').'-'.$metode.'-'.Str::upper(Str::random(5));
    }
}
