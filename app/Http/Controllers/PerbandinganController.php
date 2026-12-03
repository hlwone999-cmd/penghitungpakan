<?php

namespace App\Http\Controllers;

use App\Models\Formulasi;
use App\Models\Perbandingan;
use App\Services\PerbandinganService;
use Illuminate\Http\Request;

class PerbandinganController extends Controller
{
    public function __construct(private PerbandinganService $svc) {}

    /** Daftar grup perbandingan tersimpan + pemilih formulasi */
    public function index(Request $request)
    {
        $user = $request->user();
        $grup = Perbandingan::where('user_id', $user->id)->latest()->get();
        $formulasi = Formulasi::with('ternak', 'fase')
            ->when(! $user->can('formulasi.lihat-semua'), fn ($q) => $q->where('user_id', $user->id))
            ->latest()->limit(100)->get();

        return view('perbandingan.index', compact('grup', 'formulasi'));
    }

    /** GET /perbandingan/lihat?ids[]=1&ids[]=2 */
    public function lihat(Request $request)
    {
        $request->validate(['ids' => 'required|array|min:2|max:6', 'ids.*' => 'integer|exists:formulasi,id'],
            ['ids.required' => 'Pilih minimal dua formulasi.', 'ids.min' => 'Pilih minimal dua formulasi.', 'ids.max' => 'Maksimal enam formulasi sekaligus.']);

        return $this->tampil($request->ids, null);
    }

    public function show(Perbandingan $perbandingan)
    {
        abort_unless($perbandingan->user_id === auth()->id() || auth()->user()->can('formulasi.lihat-semua'), 403);

        return $this->tampil($perbandingan->formulasi_ids, $perbandingan);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255', 'catatan' => 'nullable|string|max:2000',
            'ids' => 'required|array|min:2|max:6', 'ids.*' => 'integer|exists:formulasi,id',
        ]);
        foreach (Formulasi::whereIn('id', $data['ids'])->get() as $f) {
            $this->authorize('view', $f);
        }
        $p = Perbandingan::create(['user_id' => $request->user()->id, 'nama' => $data['nama'], 'catatan' => $data['catatan'] ?? null,
            'formulasi_ids' => array_map('intval', $data['ids'])]);

        return redirect()->route('perbandingan.show', $p)->with('sukses', 'Grup perbandingan disimpan.');
    }

    public function destroy(Perbandingan $perbandingan)
    {
        abort_unless($perbandingan->user_id === auth()->id(), 403);
        $perbandingan->delete();

        return redirect()->route('perbandingan.index')->with('sukses', 'Grup perbandingan dihapus.');
    }

    private function tampil(array $ids, ?Perbandingan $p)
    {
        $formulasi = Formulasi::with('ternak', 'fase', 'user')->whereIn('id', $ids)->get()
            ->sortBy(fn ($f) => array_search($f->id, $ids))->values();
        foreach ($formulasi as $f) {
            $this->authorize('view', $f);
        }
        if ($formulasi->count() < 2) {
            return redirect()->route('perbandingan.index')->with('gagal', 'Minimal dua formulasi yang dapat diakses untuk dibandingkan.');
        }

        return view('perbandingan.show', $this->svc->susun($formulasi) + ['p' => $p, 'ids' => $formulasi->pluck('id')->all()]);
    }
}
