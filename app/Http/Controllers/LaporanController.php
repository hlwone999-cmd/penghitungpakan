<?php

namespace App\Http\Controllers;

use App\Exports\FormulasiExport;
use App\Exports\PerbandinganExport;
use App\Models\AuditLog;
use App\Models\Formulasi;
use App\Models\Laporan;
use App\Models\Perbandingan;
use App\Services\PerbandinganService;
use App\Services\SvgChart;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    public function pdf(Request $request, Formulasi $formulasi)
    {
        $this->authorize('export', $formulasi);
        $formulasi->load('ternak', 'fase', 'user');
        $pdf = Pdf::loadView('laporan.formulasi-pdf', [
            'f' => $formulasi, 'h' => $formulasi->hasil, 's' => $formulasi->snapshot_data,
            'grafik' => SvgChart::dataUri(SvgChart::pemenuhan($formulasi->hasil['nutrisi'])),
        ])->setPaper('a4');
        $nama = "laporan/{$formulasi->kode}-".now()->format('YmdHis').'.pdf';
        Storage::disk('local')->put($nama, $pdf->output());

        return $this->unduh($request, $nama, 'PDF', $formulasi);
    }

    public function excel(Request $request, Formulasi $formulasi)
    {
        $this->authorize('export', $formulasi);
        $formulasi->load('ternak', 'fase', 'user');
        $nama = "laporan/{$formulasi->kode}-".now()->format('YmdHis').'.xlsx';
        Excel::store(new FormulasiExport($formulasi), $nama, 'local');

        return $this->unduh($request, $nama, 'EXCEL', $formulasi);
    }

    public function perbandinganPdf(Request $request, PerbandinganService $svc)
    {
        [$formulasi, $p] = $this->ambilPerbandingan($request);
        $data = $svc->susun($formulasi);
        $grafik = SvgChart::dataUri(SvgChart::biaya($formulasi->pluck('kode')->all(), $formulasi->pluck('biaya_per_kg')->map(fn ($x) => (float) $x)->all()));
        $pdf = Pdf::loadView('laporan.perbandingan-pdf', $data + ['grafik' => $grafik, 'p' => $p])->setPaper('a4', 'landscape');
        $nama = 'laporan/perbandingan-'.now()->format('YmdHis').'.pdf';
        Storage::disk('local')->put($nama, $pdf->output());

        return $this->unduh($request, $nama, 'PDF', null, $p);
    }

    public function perbandinganExcel(Request $request, PerbandinganService $svc)
    {
        [$formulasi, $p] = $this->ambilPerbandingan($request);
        $nama = 'laporan/perbandingan-'.now()->format('YmdHis').'.xlsx';
        Excel::store(new PerbandinganExport($svc->susun($formulasi)), $nama, 'local');

        return $this->unduh($request, $nama, 'EXCEL', null, $p);
    }

    /** Arsip laporan yang pernah dibuat */
    public function arsip(Request $request)
    {
        $laporan = Laporan::with('formulasi', 'user')
            ->when(! $request->user()->can('formulasi.lihat-semua'), fn ($q) => $q->where('user_id', $request->user()->id))
            ->latest()->paginate(25);

        return view('laporan.index', compact('laporan'));
    }

    public function unduhArsip(Request $request, Laporan $laporan)
    {
        abort_unless($laporan->user_id === $request->user()->id || $request->user()->can('formulasi.lihat-semua'), 403);
        abort_unless(Storage::disk('local')->exists($laporan->path_file), 404, 'Berkas laporan tidak ditemukan.');

        return Storage::disk('local')->download($laporan->path_file);
    }

    private function ambilPerbandingan(Request $request): array
    {
        abort_unless($request->user()->can('laporan.export'), 403);
        $p = $request->perbandingan ? Perbandingan::findOrFail($request->perbandingan) : null;
        $ids = $p ? $p->formulasi_ids : (array) $request->input('ids', []);
        $formulasi = Formulasi::with('ternak', 'fase')->whereIn('id', $ids)->get()->sortBy(fn ($f) => array_search($f->id, $ids))->values();
        abort_if($formulasi->count() < 2, 422, 'Minimal dua formulasi untuk dibandingkan.');
        foreach ($formulasi as $f) {
            $this->authorize('view', $f);
        }

        return [$formulasi, $p];
    }

    private function unduh(Request $request, string $path, string $tipe, ?Formulasi $f = null, ?Perbandingan $p = null)
    {
        Laporan::create(['user_id' => $request->user()->id, 'formulasi_id' => $f?->id, 'perbandingan_id' => $p?->id, 'tipe' => $tipe, 'path_file' => $path]);
        AuditLog::catat('export', $f ?? $p, "Export {$tipe} ".($f ? $f->kode : 'perbandingan'));

        return Storage::disk('local')->download($path, basename($path));
    }
}
