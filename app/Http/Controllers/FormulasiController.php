<?php

namespace App\Http\Controllers;

use App\Models\BahanPakan;
use App\Models\FaseProduksi;
use App\Models\Formulasi;
use App\Models\Nutrisi;
use App\Models\Ternak;
use App\Services\BasisConverter;
use App\Services\FormulasiService;
use App\Services\LpFormulator;
use App\Services\NutritionCalculator;
use App\Services\SnapshotBuilder;
use Illuminate\Http\Request;

class FormulasiController extends Controller
{
    public function __construct(
        private SnapshotBuilder $builder,
        private LpFormulator $lp,
        private NutritionCalculator $calc,
        private FormulasiService $service,
    ) {}

    /** Riwayat formulasi */
    public function index(Request $request)
    {
        $user = $request->user();
        $formulasi = Formulasi::with('ternak', 'fase', 'user')
            ->when(! $user->can('formulasi.lihat-semua'), fn ($q) => $q->where('user_id', $user->id))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$s}%")->orWhere('kode', 'like', "%{$s}%")))
            ->when($request->ternak, fn ($q, $t) => $q->where('ternak_id', $t))
            ->when($request->metode, fn ($q, $m) => $q->where('metode', $m))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate(20)->withQueryString();

        return view('formulasi.index', ['formulasi' => $formulasi, 'ternak' => Ternak::orderBy('nama')->get()]);
    }

    /** Workspace formulasi (LP & Trial and Error) */
    public function create(Request $request)
    {
        $ternak = Ternak::with('fase')->orderBy('jenis_ternak')->orderBy('nama')->get()->map(fn ($t) => [
            'id' => $t->id, 'nama' => $t->nama, 'jenis' => $t->jenis_ternak, 'jenis_label' => $t->jenisLabel(),
            'fase' => $t->fase->map(fn ($f) => ['id' => $f->id, 'nama' => $f->nama_fase, 'basis' => $f->basis, 'asumsi' => $f->asumsi])->values(),
        ]);

        $template = null;
        if ($request->dari && ($src = Formulasi::find($request->dari)) && $request->user()->can('view', $src)) {
            $snap = $src->snapshot_data;
            $template = [
                'id' => $src->id, 'kode' => $src->kode, 'fase_id' => $src->fase_id, 'total_berat' => $src->total_berat,
                'bahan' => collect($snap['bahan'])->map(fn ($b) => ['id' => $b['id'], 'harga' => $b['harga'], 'min' => $b['min'], 'max' => $b['max']])->values(),
                'kebutuhan' => $snap['kebutuhan'],
                'komposisi' => FormulasiService::komposisiDari($src),
                'tab' => $src->metode === 'LP' ? 'lp' : 'trial',
            ];
        }

        return view('formulasi.workspace', [
            'ternak' => $ternak, 'template' => $template,
            'faseAwal' => $request->integer('fase') ?: null,
            'bolehSimpan' => $request->user()->can('formulasi.simpan'),
        ]);
    }

    /** Data untuk workspace: kebutuhan & bahan yang boleh dipakai (sudah dikonversi ke basis fase). */
    public function data(FaseProduksi $fase)
    {
        $fase->load('ternak', 'kebutuhan.nutrisi', 'kebutuhan.referensi');
        $jenis = $fase->ternak->jenis_ternak;
        $nutrisi = Nutrisi::urut()->untukJenis($jenis)->get();
        $bahan = BahanPakan::with('kategori', 'komposisi.nutrisi', 'referensi')->untukJenis($jenis)->orderBy('kategori_id')->orderBy('kode')->get();

        return response()->json([
            'fase' => ['id' => $fase->id, 'nama' => $fase->nama_fase, 'basis' => $fase->basis, 'asumsi' => $fase->asumsi],
            'ternak' => ['id' => $fase->ternak->id, 'nama' => $fase->ternak->nama, 'jenis' => $jenis],
            'nutrisi' => $nutrisi->map(fn ($n) => ['kode' => $n->kode, 'nama' => $n->nama, 'satuan' => $n->satuan])->values(),
            'kebutuhan' => $fase->kebutuhan->filter(fn ($k) => $k->nutrisi->berlakuUntuk($jenis))->mapWithKeys(fn ($k) => [$k->nutrisi->kode => [
                'min' => $k->min_nilai, 'max' => $k->max_nilai, 'sumber' => $k->referensi?->kode ?? $k->sumber, 'terverifikasi' => $k->terverifikasi,
            ]]),
            'bahan' => $bahan->map(function ($b) use ($nutrisi, $fase) {
                $nilai = $b->nilaiNutrisi();
                $bk = $nilai[Nutrisi::KODE_BK] ?? null;
                $basisFase = [];
                if ($bk) {
                    foreach ($nutrisi as $n) {
                        if (array_key_exists($n->kode, $nilai)) {
                            $basisFase[$n->kode] = round(BasisConverter::konversi($nilai[$n->kode], $b->basis, $fase->basis, $bk, $n->kode), 6);
                        }
                    }
                }

                return [
                    'id' => $b->id, 'kode' => $b->kode, 'nama' => $b->nama, 'kategori' => $b->kategori?->nama, 'kategori_kode' => $b->kategori?->kode,
                    'basis' => $b->basis, 'bk' => $bk, 'harga' => (float) $b->harga, 'maks_saran' => $b->maks_saran,
                    'terverifikasi' => $b->terverifikasi, 'sumber' => $b->referensi?->kode ?? $b->sumber,
                    'nilai' => $basisFase,
                ];
            })->filter(fn ($b) => $b['bk'])->values(),
        ]);
    }

    private function validasiInput(Request $request): array
    {
        return $request->validate([
            'fase_id' => 'required|exists:fase_produksi,id',
            'bahan' => 'required|array|min:1|max:60',
            'bahan.*.id' => 'required|integer|distinct|exists:bahan_pakan,id',
            'bahan.*.harga' => 'required|numeric|min:0|max:100000000',
            'bahan.*.min' => 'nullable|numeric|min:0|max:100',
            'bahan.*.max' => 'nullable|numeric|min:0|max:100',
            'kebutuhan' => 'nullable|array',
            'kebutuhan.*.min' => 'nullable|numeric|min:0',
            'kebutuhan.*.max' => 'nullable|numeric|min:0',
            'total_berat' => 'nullable|numeric|gt:0|max:1000000',
        ], ['bahan.required' => 'Pilih minimal satu bahan pakan.']);
    }

    /** POST /formulasi/optimasi — jalankan LP (JSON) */
    public function optimasi(Request $request)
    {
        $in = $this->validasiInput($request);
        $snapshot = $this->builder->build(FaseProduksi::findOrFail($in['fase_id']), $in['bahan'], $in['kebutuhan'] ?? null);

        return response()->json($this->lp->optimasi($snapshot, (float) ($in['total_berat'] ?? 100)));
    }

    /** POST /formulasi/hitung — verifikasi perhitungan trial di server (JSON) */
    public function hitung(Request $request)
    {
        $in = $this->validasiInput($request);
        $request->validate(['komposisi' => 'required|array', 'komposisi.*' => 'numeric|min:0|max:100']);
        $snapshot = $this->builder->build(FaseProduksi::findOrFail($in['fase_id']), $in['bahan'], $in['kebutuhan'] ?? null);

        return response()->json($this->calc->hitung($snapshot, $request->input('komposisi'), (float) ($in['total_berat'] ?? 100)));
    }

    /** POST /formulasi — simpan formulasi beserta snapshot */
    public function store(Request $request)
    {
        $in = $this->validasiInput($request);
        $meta = $request->validate([
            'metode' => 'required|in:LP,TRIAL',
            'nama' => 'nullable|string|max:255',
            'catatan' => 'nullable|string|max:2000',
            'komposisi' => 'required_if:metode,TRIAL|array',
            'komposisi.*' => 'numeric|min:0|max:100',
            'sumber_formulasi_id' => 'nullable|exists:formulasi,id',
        ]);
        $snapshot = $this->builder->build(FaseProduksi::findOrFail($in['fase_id']), $in['bahan'], $in['kebutuhan'] ?? null);
        $berat = (float) ($in['total_berat'] ?? 100);
        $opsi = ['nama' => $meta['nama'] ?? null, 'catatan' => $meta['catatan'] ?? null, 'total_berat' => $berat, 'sumber_formulasi_id' => $meta['sumber_formulasi_id'] ?? null];

        if ($meta['metode'] === 'LP') {
            // hasil LP dihitung ulang di server dari snapshot (otoritatif)
            $res = $this->lp->optimasi($snapshot, $berat);
            if (! $res['komposisi']) {
                return response()->json(['message' => 'Formulasi LP tidak layak sehingga tidak dapat disimpan. Perbaiki kendala terlebih dahulu.', 'diagnosis' => $res['diagnosis']], 422);
            }
            $komposisi = $res['komposisi'];
            $opsi += ['status' => $res['status'], 'solver' => $res['solver'], 'lp' => [
                'objektif' => $res['objektif'], 'durasi_ms' => $res['durasi_ms'], 'jumlah_variabel' => $res['jumlah_variabel'], 'jumlah_kendala' => $res['jumlah_kendala'],
            ]];
        } else {
            $komposisi = array_map('floatval', $meta['komposisi']);
            if (abs(array_sum($komposisi) - 100) > 0.01) {
                return response()->json(['message' => 'Total komposisi harus 100% sebelum disimpan (saat ini '.round(array_sum($komposisi), 4).'%).'], 422);
            }
        }

        $f = $this->service->simpan($request->user(), $snapshot, $meta['metode'], $komposisi, $opsi);

        return response()->json(['id' => $f->id, 'redirect' => route('formulasi.show', $f), 'message' => "Formulasi {$f->kode} tersimpan."]);
    }

    public function show(Formulasi $formulasi)
    {
        $this->authorize('view', $formulasi);
        $formulasi->load('ternak', 'fase', 'user', 'detail.bahan', 'sumber', 'laporan');
        $lain = Formulasi::where('user_id', $formulasi->user_id)->where('fase_id', $formulasi->fase_id)->where('id', '!=', $formulasi->id)->latest()->limit(5)->get();

        return view('formulasi.show', ['f' => $formulasi, 'h' => $formulasi->hasil, 's' => $formulasi->snapshot_data, 'lain' => $lain]);
    }

    public function update(Request $request, Formulasi $formulasi)
    {
        $this->authorize('view', $formulasi);
        abort_unless($formulasi->user_id === $request->user()->id || $request->user()->can('formulasi.lihat-semua'), 403);
        $formulasi->update($request->validate(['nama' => 'required|string|max:255', 'catatan' => 'nullable|string|max:2000']));

        return back()->with('sukses', 'Informasi formulasi diperbarui.');
    }

    public function destroy(Formulasi $formulasi)
    {
        $this->authorize('delete', $formulasi);
        $formulasi->delete();

        return redirect()->route('formulasi.index')->with('sukses', "Formulasi {$formulasi->kode} dihapus.");
    }

    /**
     * Reproduksi: hitung ulang (dan optimasi ulang untuk LP) hanya dari snapshot tersimpan,
     * lalu bandingkan dengan hasil yang tersimpan.
     */
    public function reproduksi(Formulasi $formulasi)
    {
        $this->authorize('view', $formulasi);
        $snap = $formulasi->snapshot_data;
        $tersimpan = $formulasi->hasil;
        if ($formulasi->metode === 'LP') {
            $res = $this->lp->optimasi($snap, $formulasi->total_berat);
            $ulang = $res['hasil'];
            $info = 'Optimasi LP dijalankan ulang memakai snapshot ('.$res['solver'].', '.$res['durasi_ms'].' ms).';
        } else {
            $ulang = $this->calc->hitung($snap, FormulasiService::komposisiDari($formulasi), $formulasi->total_berat);
            $info = 'Perhitungan nutrisi & biaya diulang memakai snapshot.';
        }
        $selisih = [];
        if ($ulang) {
            $selisih['Biaya/kg (as-fed)'] = abs($ulang['biaya_per_kg_af'] - $tersimpan['biaya_per_kg_af']);
            $selisih['Total biaya'] = abs($ulang['total_biaya'] - $tersimpan['total_biaya']);
            foreach ($tersimpan['nutrisi'] as $k => $n) {
                $selisih[$n['nama']] = abs(($ulang['nutrisi'][$k]['nilai'] ?? 0) - $n['nilai']);
            }
            foreach ($tersimpan['komposisi'] as $i => $r) {
                $selisih['% '.$r['nama']] = abs(($ulang['komposisi'][$i]['persen'] ?? 0) - $r['persen']);
            }
        }
        $maks = $selisih ? max($selisih) : null;

        return back()->with('reproduksi', [
            'berhasil' => $maks !== null && $maks < 1e-3,
            'info' => $info,
            'maks_selisih' => $maks,
            'detail' => collect($selisih)->sortDesc()->take(5)->all(),
        ]);
    }

    public function modelLp(Formulasi $formulasi)
    {
        $this->authorize('view', $formulasi);
        $teks = $this->lp->buildModel($formulasi->snapshot_data)->toLpFormat();

        return response($teks, 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="'.$formulasi->kode.'.lp"']);
    }
}
