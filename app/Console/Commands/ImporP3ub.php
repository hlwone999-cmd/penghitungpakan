<?php

namespace App\Console\Commands;

use App\Services\Import\P3ubImporter;
use Illuminate\Console\Command;

class ImporP3ub extends Command
{
    protected $signature = 'pakan:impor-p3ub
        {file? : File .xlsx/.xlsm P3UB (default: database/data/p3ub.json)}
        {--json= : Simpan hasil pembacaan ke file JSON (tanpa menulis ke database)}';

    protected $description = 'Impor tabel bahan pakan & kebutuhan unggas dari lembar kerja P3UB (Fapet UB)';

    public function handle(P3ubImporter $importer): int
    {
        $file = $this->argument('file');
        if ($file && ! str_ends_with(strtolower($file), '.json')) {
            $data = $importer->baca($file);
        } else {
            $file ??= database_path('data/p3ub.json');
            $data = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        }
        $this->info(sprintf('Terbaca %d bahan pakan dan %d baris kebutuhan.', count($data['bahan']), count($data['kebutuhan'])));

        if ($out = $this->option('json')) {
            file_put_contents($out, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION)."\n");
            $this->info("JSON ditulis ke {$out}");

            return self::SUCCESS;
        }

        $r = $importer->simpan($data);
        $this->table(['Hasil', 'Jumlah'], [
            ['Bahan pakan', $r['bahan']], ['Nilai nutrisi', $r['nilai']], ['Angka 0 dianggap data kosong', $r['nol_diabaikan']],
            ['Ternak baru', $r['ternak_baru']], ['Fase produksi', $r['fase']], ['Kebutuhan nutrisi', $r['kebutuhan']],
        ]);
        foreach ($r['koreksi'] as $k) {
            $this->warn('Koreksi: '.$k);
        }
        foreach ($r['peringatan'] as $p) {
            $this->warn('Peringatan: '.$p);
        }
        $this->line('Semua data hasil impor berstatus BELUM TERVERIFIKASI.');

        return self::SUCCESS;
    }
}
