<?php

namespace App\Http\Controllers;

use App\Models\Nutrisi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NutrisiController extends Controller
{
    public function index()
    {
        return view('nutrisi.index', ['nutrisi' => Nutrisi::urut()->withCount('komposisi')->get()]);
    }

    public function create()
    {
        return view('nutrisi.form', ['nutrisi' => new Nutrisi(['berlaku_untuk' => 'semua', 'kelompok' => 'proksimat', 'urutan' => Nutrisi::max('urutan') + 1])]);
    }

    public function store(Request $request)
    {
        Nutrisi::create($this->validasi($request));

        return redirect()->route('nutrisi.index')->with('sukses', 'Atribut nutrisi ditambahkan.');
    }

    public function edit(Nutrisi $nutrisi)
    {
        return view('nutrisi.form', compact('nutrisi'));
    }

    public function update(Request $request, Nutrisi $nutrisi)
    {
        $data = $this->validasi($request, $nutrisi);
        if ($nutrisi->kode === Nutrisi::KODE_BK) {
            $data['kode'] = Nutrisi::KODE_BK; // kode BK dipakai mesin konversi
        }
        $nutrisi->update($data);

        return redirect()->route('nutrisi.index')->with('sukses', 'Atribut nutrisi diperbarui.');
    }

    private function validasi(Request $request, ?Nutrisi $n = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_]+$/', Rule::unique('nutrisi', 'kode')->ignore($n?->id)],
            'nama' => 'required|string|max:255',
            'satuan' => 'required|string|max:20',
            'berlaku_untuk' => 'required|in:semua,ruminansia,non_ruminansia',
            'kelompok' => 'required|string|max:30',
            'urutan' => 'required|integer|min:0',
            'keterangan' => 'nullable|string|max:1000',
        ], ['kode.regex' => 'Kode hanya huruf kapital, angka, dan garis bawah.']);
    }
}
