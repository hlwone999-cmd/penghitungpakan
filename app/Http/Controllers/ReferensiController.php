<?php

namespace App\Http\Controllers;

use App\Models\BahanPakan;
use App\Models\KebutuhanNutrisi;
use App\Models\KomposisiNutrisiBahan;
use App\Models\Referensi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReferensiController extends Controller
{
    public function index()
    {
        $referensi = Referensi::orderBy('kode')->get()->map(function ($r) {
            $r->jumlah_nilai = KomposisiNutrisiBahan::where('referensi_id', $r->id)->count();
            $r->jumlah_bahan = BahanPakan::where('referensi_id', $r->id)->count();
            $r->jumlah_kebutuhan = KebutuhanNutrisi::where('referensi_id', $r->id)->count();

            return $r;
        });

        return view('referensi.index', compact('referensi'));
    }

    public function create()
    {
        return view('referensi.form', ['referensi' => new Referensi(['jenis' => 'jurnal'])]);
    }

    public function store(Request $request)
    {
        Referensi::create($this->validasi($request));

        return redirect()->route('referensi.index')->with('sukses', 'Referensi ditambahkan.');
    }

    public function edit(Referensi $referensi)
    {
        return view('referensi.form', compact('referensi'));
    }

    public function update(Request $request, Referensi $referensi)
    {
        $referensi->update($this->validasi($request, $referensi));

        return redirect()->route('referensi.index')->with('sukses', 'Referensi diperbarui.');
    }

    public function destroy(Referensi $referensi)
    {
        if (KomposisiNutrisiBahan::where('referensi_id', $referensi->id)->exists() || KebutuhanNutrisi::where('referensi_id', $referensi->id)->exists()) {
            return back()->with('gagal', 'Referensi masih dipakai oleh data nutrisi/kebutuhan.');
        }
        $referensi->delete();

        return back()->with('sukses', 'Referensi dihapus.');
    }

    private function validasi(Request $request, ?Referensi $r = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_.\-]+$/', Rule::unique('referensi', 'kode')->ignore($r?->id)],
            'judul' => 'required|string|max:255',
            'penulis' => 'nullable|string|max:255',
            'tahun' => 'nullable|integer|min:1800|max:'.(date('Y') + 1),
            'penerbit' => 'nullable|string|max:255',
            'jenis' => 'required|in:'.implode(',', array_keys(Referensi::JENIS)),
            'doi' => 'nullable|string|max:255',
            'url' => 'nullable|url|max:255',
            'catatan' => 'nullable|string|max:2000',
        ]);
    }
}
