<?php

namespace App\Http\Controllers;

use App\Services\Import\P3ubImporter;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImporController extends Controller
{
    /** Unggah lembar kerja P3UB (.xlsx/.xlsm) → bahan pakan & kebutuhan unggas. */
    public function p3ub(Request $request, P3ubImporter $importer)
    {
        $request->validate(['file' => 'required|file|max:20480|extensions:xlsx,xlsm']);

        try {
            $data = $importer->baca($request->file('file')->getRealPath());
            $data['sumber'] = $request->file('file')->getClientOriginalName();
            $r = $importer->simpan($data, $request->user()->id);
        } catch (Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['file' => 'Gagal mengimpor: '.$e->getMessage()]);
        }

        $pesan = "Impor P3UB selesai: {$r['bahan']} bahan pakan ({$r['nilai']} nilai nutrisi), {$r['fase']} fase kebutuhan"
            .($r['ternak_baru'] ? ", {$r['ternak_baru']} ternak baru" : '')
            .". {$r['nol_diabaikan']} angka 0 pada bahan organik dianggap data kosong. Semua data berstatus belum diverifikasi.";

        return redirect()->route('bahan.index', ['q' => 'P3UB'])
            ->with('sukses', $pesan)
            ->with('impor_catatan', array_merge($r['koreksi'], $r['peringatan']));
    }
}
