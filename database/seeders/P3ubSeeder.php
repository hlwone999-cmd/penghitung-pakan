<?php

namespace Database\Seeders;

use App\Services\Impor\P3ubImporter;
use Illuminate\Database\Seeder;

/**
 * Data workbook P3UB (Trial and Error Non Ruminansia) yang sudah dibaca oleh
 * `php artisan p3ub:impor <file> --json=database/data/p3ub.json`.
 */
class P3ubSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('data/p3ub.json')), true, flags: JSON_THROW_ON_ERROR);
        app(P3ubImporter::class)->simpan($data);
    }
}
