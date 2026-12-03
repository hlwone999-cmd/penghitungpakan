<?php

namespace Database\Seeders;

use App\Services\Import\P3ubImporter;
use Illuminate\Database\Seeder;

/** Data P3UB (Program Penyusunan Pakan Unggas, Fapet UB) — hasil `php artisan pakan:impor-p3ub file.xlsm --json=…`. */
class P3ubSeeder extends Seeder
{
    public function run(P3ubImporter $importer): void
    {
        $data = json_decode(file_get_contents(database_path('data/p3ub.json')), true, flags: JSON_THROW_ON_ERROR);
        $importer->simpan($data);
    }
}
