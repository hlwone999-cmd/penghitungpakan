<?php

namespace App\Http\Controllers;

use App\Models\BahanPakan;
use App\Models\Formulasi;
use App\Models\Ternak;
use App\Services\LP\SolverFactory;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $q = Formulasi::query()->when(! $user->can('formulasi.lihat-semua'), fn ($q) => $q->where('user_id', $user->id));

        $stat = [
            'bahan' => BahanPakan::count(),
            'bahan_verif' => BahanPakan::where('terverifikasi', true)->count(),
            'ternak' => Ternak::count(),
            'formulasi' => (clone $q)->count(),
            'lp' => (clone $q)->where('metode', 'LP')->count(),
            'trial' => (clone $q)->where('metode', 'TRIAL')->count(),
            'rata_biaya' => (clone $q)->avg('biaya_per_kg'),
            'termurah' => (clone $q)->whereIn('status', ['optimal', 'feasible'])->orderBy('biaya_per_kg')->with('ternak', 'fase')->first(),
        ];
        $terbaru = (clone $q)->with('ternak', 'fase', 'user')->latest()->limit(6)->get();
        $grafik = (clone $q)->with('fase')->latest()->limit(12)->get()->reverse()->values()->map(fn ($f) => [
            'label' => $f->kode, 'biaya' => $f->biaya_per_kg, 'metode' => $f->metode, 'nama' => $f->nama,
        ]);
        $perTernak = (clone $q)->join('ternak', 'ternak.id', '=', 'formulasi.ternak_id')
            ->selectRaw('ternak.nama as nama, count(*) as jumlah, avg(formulasi.biaya_per_kg) as rata')->groupBy('ternak.nama')->get();
        $solver = SolverFactory::make();

        return view('dashboard', compact('stat', 'terbaru', 'grafik', 'perTernak', 'solver'));
    }
}
