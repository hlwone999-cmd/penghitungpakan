<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\FaseProduksi;
use App\Models\KebutuhanNutrisi;
use App\Models\Nutrisi;
use App\Models\Referensi;
use App\Models\Ternak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TernakController extends Controller
{
    public function index()
    {
        $ternak = Ternak::withCount('fase', 'formulasi')->with('fase')->orderBy('jenis_ternak')->orderBy('nama')->get();

        return view('ternak.index', compact('ternak'));
    }

    public function show(Ternak $ternak)
    {
        $ternak->load('fase.kebutuhan.nutrisi', 'fase.kebutuhan.referensi');
        $nutrisi = Nutrisi::urut()->untukJenis($ternak->jenis_ternak)->get();

        return view('ternak.show', compact('ternak', 'nutrisi'));
    }

    public function create()
    {
        return view('ternak.form', ['ternak' => new Ternak(['jenis_ternak' => 'ruminansia'])]);
    }

    public function store(Request $request)
    {
        $ternak = Ternak::create($this->validasi($request));

        return redirect()->route('ternak.show', $ternak)->with('sukses', 'Jenis ternak ditambahkan. Silakan tambahkan fase produksi.');
    }

    public function edit(Ternak $ternak)
    {
        return view('ternak.form', compact('ternak'));
    }

    public function update(Request $request, Ternak $ternak)
    {
        $data = $this->validasi($request);
        if ($data['jenis_ternak'] !== $ternak->jenis_ternak && $ternak->fase()->exists()) {
            throw ValidationException::withMessages(['jenis_ternak' => 'Jenis ternak tidak dapat diubah karena sudah memiliki fase & kebutuhan nutrisi (mencegah generalisasi lintas spesies).']);
        }
        $ternak->update($data);

        return redirect()->route('ternak.show', $ternak)->with('sukses', 'Data ternak diperbarui.');
    }

    public function destroy(Ternak $ternak)
    {
        if ($ternak->formulasi()->exists()) {
            return back()->with('gagal', 'Ternak tidak dapat dihapus karena sudah dipakai pada formulasi.');
        }
        $ternak->delete();

        return redirect()->route('ternak.index')->with('sukses', 'Ternak dihapus.');
    }

    // ----- Fase produksi & kebutuhan nutrisi -----

    public function createFase(Ternak $ternak)
    {
        return view('ternak.fase-form', $this->faseForm($ternak, new FaseProduksi(['basis' => $ternak->jenis_ternak === 'ruminansia' ? 'DM' : 'AF'])));
    }

    public function storeFase(Request $request, Ternak $ternak)
    {
        DB::transaction(function () use ($request, $ternak) {
            $fase = $ternak->fase()->create($this->validasiFase($request) + ['urutan' => $ternak->fase()->count() + 1]);
            $this->simpanKebutuhan($request, $ternak, $fase);
        });

        return redirect()->route('ternak.show', $ternak)->with('sukses', 'Fase produksi ditambahkan.');
    }

    public function editFase(FaseProduksi $fase)
    {
        return view('ternak.fase-form', $this->faseForm($fase->ternak, $fase->load('kebutuhan.nutrisi')));
    }

    public function updateFase(Request $request, FaseProduksi $fase)
    {
        DB::transaction(function () use ($request, $fase) {
            $fase->update($this->validasiFase($request));
            $this->simpanKebutuhan($request, $fase->ternak, $fase);
        });

        return redirect()->route('ternak.show', $fase->ternak_id)->with('sukses', 'Fase & kebutuhan nutrisi diperbarui.');
    }

    public function destroyFase(FaseProduksi $fase)
    {
        if (\App\Models\Formulasi::where('fase_id', $fase->id)->exists()) {
            return back()->with('gagal', 'Fase tidak dapat dihapus karena sudah dipakai pada formulasi.');
        }
        $ternakId = $fase->ternak_id;
        $fase->delete();

        return redirect()->route('ternak.show', $ternakId)->with('sukses', 'Fase dihapus.');
    }

    private function faseForm(Ternak $ternak, FaseProduksi $fase): array
    {
        return [
            'ternak' => $ternak, 'fase' => $fase,
            'nutrisi' => Nutrisi::urut()->untukJenis($ternak->jenis_ternak)->get(),
            'kebutuhan' => $fase->exists ? $fase->kebutuhan->keyBy('nutrisi_id') : collect(),
            'referensi' => Referensi::orderBy('kode')->get(),
        ];
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => 'required|string|max:255',
            'jenis_ternak' => 'required|in:ruminansia,non_ruminansia',
            'spesies' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string|max:2000',
        ]);
    }

    private function validasiFase(Request $request): array
    {
        $request->validate([
            'nama_fase' => 'required|string|max:255',
            'basis' => 'required|in:DM,AF',
            'asumsi' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string|max:2000',
            'kebutuhan' => 'array',
            'kebutuhan.*.min' => 'nullable|numeric|min:0',
            'kebutuhan.*.max' => 'nullable|numeric|min:0',
            'kebutuhan.*.referensi_id' => 'nullable|exists:referensi,id',
        ]);

        return $request->only(['nama_fase', 'basis', 'asumsi', 'deskripsi']);
    }

    private function simpanKebutuhan(Request $request, Ternak $ternak, FaseProduksi $fase): void
    {
        $nutrisi = Nutrisi::all()->keyBy('id');
        $errors = [];
        $lama = $fase->kebutuhan()->with('nutrisi')->get()->mapWithKeys(fn ($k) => [$k->nutrisi->kode => [$k->min_nilai, $k->max_nilai]])->all();
        foreach ($request->input('kebutuhan', []) as $nid => $row) {
            $n = $nutrisi[$nid] ?? null;
            if (! $n) {
                continue;
            }
            $min = ($row['min'] ?? '') === '' ? null : (float) $row['min'];
            $max = ($row['max'] ?? '') === '' ? null : (float) $row['max'];
            if ($min === null && $max === null) {
                $fase->kebutuhan()->where('nutrisi_id', $nid)->delete();

                continue;
            }
            if (! $n->berlakuUntuk($ternak->jenis_ternak)) {
                $errors["kebutuhan.$nid.min"] = "{$n->nama} hanya berlaku untuk ".Nutrisi::BERLAKU[$n->berlaku_untuk].' — tidak boleh digeneralisasi ke '.$ternak->jenisLabel().'.';

                continue;
            }
            if ($min !== null && $max !== null && $min > $max) {
                $errors["kebutuhan.$nid.min"] = "Kebutuhan minimum {$n->nama} lebih besar dari maksimum.";

                continue;
            }
            $refId = ($row['referensi_id'] ?? null) ?: null;
            if (! $refId && empty($row['sumber'])) {
                $errors["kebutuhan.$nid.min"] = "Sumber referensi kebutuhan {$n->nama} wajib dipilih.";

                continue;
            }
            KebutuhanNutrisi::updateOrCreate(['fase_id' => $fase->id, 'nutrisi_id' => $nid], [
                'ternak_id' => $ternak->id, 'min_nilai' => $min, 'max_nilai' => $max, 'referensi_id' => $refId,
                'sumber' => $refId ? Referensi::find($refId)?->kode : ($row['sumber'] ?? null),
                'terverifikasi' => $request->user()->can('data.verifikasi') && ! empty($row['terverifikasi']),
            ]);
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        $baru = $fase->kebutuhan()->with('nutrisi')->get()->mapWithKeys(fn ($k) => [$k->nutrisi->kode => [$k->min_nilai, $k->max_nilai]])->all();
        if ($lama != $baru) {
            AuditLog::catat('updated', $fase, 'Mengubah kebutuhan nutrisi '.$ternak->nama.' – '.$fase->nama_fase, $lama, $baru);
        }
    }
}
