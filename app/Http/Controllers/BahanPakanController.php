<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BahanPakan;
use App\Models\KategoriBahan;
use App\Models\KomposisiNutrisiBahan;
use App\Models\Nutrisi;
use App\Models\Referensi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BahanPakanController extends Controller
{
    public function index(Request $request)
    {
        $nutrisiTampil = Nutrisi::whereIn('kode', ['BK', 'PK', 'LK', 'SK', 'TDN', 'EMU', 'CA', 'P'])->urut()->get();
        $bahan = BahanPakan::with('kategori', 'referensi', 'komposisi.nutrisi')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$s}%")->orWhere('kode', 'like', "%{$s}%")->orWhere('nama_latin', 'like', "%{$s}%")))
            ->when($request->kategori, fn ($q, $k) => $q->where('kategori_id', $k))
            ->when($request->peruntukan, fn ($q, $p) => $q->where('peruntukan', $p))
            ->when($request->status === 'terverifikasi', fn ($q) => $q->where('terverifikasi', true))
            ->when($request->status === 'belum', fn ($q) => $q->where('terverifikasi', false))
            ->orderBy('kode')->paginate(30)->withQueryString();

        return view('bahan.index', [
            'bahan' => $bahan, 'kategori' => KategoriBahan::orderBy('id')->get(), 'nutrisiTampil' => $nutrisiTampil,
            'jumlahBelum' => BahanPakan::where('terverifikasi', false)->count(),
        ]);
    }

    public function show(BahanPakan $bahan)
    {
        $bahan->load('kategori', 'referensi', 'verifikator', 'komposisi.nutrisi', 'komposisi.referensi');
        $nutrisi = Nutrisi::urut()->get();
        $komposisi = $bahan->komposisi->keyBy(fn ($k) => $k->nutrisi->kode);
        $log = AuditLog::with('user')->where('model_type', 'BahanPakan')->where('model_id', $bahan->id)->latest('created_at')->limit(10)->get();

        return view('bahan.show', compact('bahan', 'nutrisi', 'komposisi', 'log'));
    }

    public function create()
    {
        return view('bahan.form', $this->formData(new BahanPakan(['basis' => 'DM', 'peruntukan' => 'semua', 'satuan_default' => 'kg'])));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $bahan = DB::transaction(function () use ($request, $data) {
            $bahan = BahanPakan::create($data['bahan'] + ['created_by' => $request->user()->id]);
            $this->simpanNutrisi($bahan, $data['nilai'], $data['nref'], $data['ket']);

            return $bahan;
        });

        return redirect()->route('bahan.show', $bahan)->with('sukses', 'Bahan pakan berhasil ditambahkan.');
    }

    public function edit(BahanPakan $bahan)
    {
        return view('bahan.form', $this->formData($bahan->load('komposisi.nutrisi')));
    }

    public function update(Request $request, BahanPakan $bahan)
    {
        $data = $this->validasi($request, $bahan);
        DB::transaction(function () use ($bahan, $data) {
            $lama = $bahan->nilaiNutrisi();
            $bahan->update($data['bahan']);
            $this->simpanNutrisi($bahan, $data['nilai'], $data['nref'], $data['ket']);
            $baru = $bahan->fresh()->nilaiNutrisi();
            if ($lama != $baru) {
                AuditLog::catat('updated', $bahan, 'Mengubah nilai nutrisi '.$bahan->nama, $lama, $baru);
                if ($bahan->terverifikasi && ! request()->user()->can('data.verifikasi')) {
                    $bahan->update(['terverifikasi' => false, 'diverifikasi_oleh' => null, 'diverifikasi_pada' => null]);
                }
            }
        });

        return redirect()->route('bahan.show', $bahan)->with('sukses', 'Bahan pakan berhasil diperbarui.');
    }

    public function destroy(BahanPakan $bahan)
    {
        $bahan->delete();

        return redirect()->route('bahan.index')->with('sukses', "Bahan {$bahan->nama} dihapus (arsip). Formulasi lama tetap dapat direproduksi dari snapshot.");
    }

    public function verifikasi(Request $request, BahanPakan $bahan)
    {
        $status = ! $bahan->terverifikasi;
        $bahan->update(['terverifikasi' => $status, 'diverifikasi_oleh' => $status ? $request->user()->id : null, 'diverifikasi_pada' => $status ? now() : null]);
        $bahan->komposisi()->update(['terverifikasi' => $status]);
        AuditLog::catat($status ? 'verified' : 'unverified', $bahan, ($status ? 'Memverifikasi' : 'Membatalkan verifikasi').' data '.$bahan->nama);

        return back()->with('sukses', $status ? "Data {$bahan->nama} ditandai terverifikasi." : "Verifikasi {$bahan->nama} dibatalkan.");
    }

    public function verifikasiMassal(Request $request)
    {
        $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer|exists:bahan_pakan,id', 'konfirmasi' => 'accepted'],
            ['konfirmasi.accepted' => 'Centang pernyataan bahwa data telah dicocokkan dengan sumber aslinya.', 'ids.required' => 'Pilih minimal satu bahan.']);
        $n = 0;
        foreach (BahanPakan::whereIn('id', $request->ids)->where('terverifikasi', false)->get() as $b) {
            $b->update(['terverifikasi' => true, 'diverifikasi_oleh' => $request->user()->id, 'diverifikasi_pada' => now()]);
            $b->komposisi()->update(['terverifikasi' => true]);
            AuditLog::catat('verified', $b, 'Memverifikasi data '.$b->nama.' (massal)');
            $n++;
        }

        return back()->with('sukses', "{$n} bahan ditandai terverifikasi.");
    }

    private function formData(BahanPakan $bahan): array
    {
        return [
            'bahan' => $bahan,
            'kategori' => KategoriBahan::orderBy('id')->get(),
            'referensi' => Referensi::orderBy('kode')->get(),
            'nutrisi' => Nutrisi::urut()->get(),
            'komposisi' => $bahan->exists ? $bahan->komposisi->keyBy(fn ($k) => $k->nutrisi->kode) : collect(),
        ];
    }

    private function validasi(Request $request, ?BahanPakan $bahan = null): array
    {
        $kodeNutrisi = Nutrisi::pluck('kode')->all();
        $v = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('bahan_pakan', 'kode')->ignore($bahan?->id)],
            'nama' => 'required|string|max:255',
            'nama_latin' => 'nullable|string|max:255',
            'kategori_id' => 'required|exists:kategori_bahan,id',
            'referensi_id' => 'nullable|exists:referensi,id',
            'sumber' => 'nullable|string|max:1000|required_without:referensi_id',
            'tahun' => 'nullable|integer|min:1900|max:'.(date('Y') + 1),
            'basis' => 'required|in:DM,AF',
            'peruntukan' => 'required|in:semua,ruminansia,non_ruminansia',
            'harga' => 'required|numeric|min:0|max:100000000',
            'maks_saran' => 'nullable|numeric|min:0|max:100',
            'deskripsi' => 'nullable|string|max:2000',
            'nilai' => 'array',
            'nilai.BK' => 'required|numeric|gt:0|max:100',
            'nilai.*' => 'nullable|numeric|min:0|max:100000',
            'nref' => 'array',
            'nref.*' => 'nullable|exists:referensi,id',
            'ket' => 'array',
            'ket.*' => 'nullable|string|max:255',
        ], [
            'sumber.required_without' => 'Isi sumber data atau pilih referensi ilmiah (wajib, NF-05).',
            'nilai.BK.required' => 'Kadar Bahan Kering (BK) wajib diisi untuk konversi As-Fed ↔ BK.',
        ], ['nilai.BK' => 'Bahan Kering']);

        $nilai = array_intersect_key(array_filter($request->input('nilai', []), fn ($x) => $x !== null && $x !== ''), array_flip($kodeNutrisi));
        // Persentase proksimat pada basis BK tidak boleh melebihi 100%
        $proks = array_sum(array_intersect_key($nilai, array_flip(['PK', 'LK', 'SK', 'ABU'])));
        $batas = $v['basis'] === 'DM' ? 100 : (float) $nilai['BK'];
        $npn = (float) ($nilai['PK'] ?? 0) > 100; // NPN (mis. urea) memiliki setara PK > 100%
        if (! $npn && $proks > $batas + 0.5) {
            throw \Illuminate\Validation\ValidationException::withMessages(['nilai.PK' => "Jumlah PK + LK + SK + Abu ({$proks}%) melebihi {$batas}% — periksa basis data."]);
        }

        $bahanData = collect($v)->only(['kode', 'nama', 'nama_latin', 'kategori_id', 'referensi_id', 'sumber', 'tahun', 'basis', 'peruntukan', 'harga', 'maks_saran', 'deskripsi'])->all();
        if ($request->user()->can('data.verifikasi')) {
            $bahanData['terverifikasi'] = $request->boolean('terverifikasi');
            if ($bahanData['terverifikasi'] && ! $bahan?->terverifikasi) {
                $bahanData['diverifikasi_oleh'] = $request->user()->id;
                $bahanData['diverifikasi_pada'] = now();
            }
        }

        return ['bahan' => $bahanData, 'nilai' => $nilai, 'nref' => $request->input('nref', []), 'ket' => $request->input('ket', [])];
    }

    private function simpanNutrisi(BahanPakan $bahan, array $nilai, array $nref, array $ket): void
    {
        $nut = Nutrisi::pluck('id', 'kode');
        $bahan->komposisi()->whereNotIn('nutrisi_id', collect($nilai)->keys()->map(fn ($k) => $nut[$k])->all())->delete();
        foreach ($nilai as $kode => $v) {
            KomposisiNutrisiBahan::updateOrCreate(['bahan_id' => $bahan->id, 'nutrisi_id' => $nut[$kode]], [
                'nilai' => (float) $v,
                'referensi_id' => ($nref[$kode] ?? null) ?: $bahan->referensi_id,
                'sumber_ref' => $ket[$kode] ?? null,
                'terverifikasi' => (bool) $bahan->terverifikasi,
            ]);
        }
    }
}
