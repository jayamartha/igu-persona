<?php

namespace Database\Seeders;

use App\Services\ContractImporter;
use Illuminate\Database\Seeder;

/** Impor data kontrak (format Excel standar) dari folder PERSONA_IMPORT_DIR (default storage/app/import). */
class ImportSeeder extends Seeder
{
    public function run(): void
    {
        $dir = base_path(config('persona.import_dir'));
        $find = fn ($pattern) => collect(glob($dir.'/'.$pattern))->first();
        $imp = new ContractImporter;
        if (! \App\Models\Employer::where('is_vendor', false)->exists()) {
            $this->command?->warn('Belum ada PT/unit usaha; impor dilewati. Tambahkan PT di menu Organisasi lalu impor dari menu Impor.');

            return;
        }

        $pkwtXlsx = $find('Kontrak*Karyawan*.xlsx');
        $dwXlsx = $find('*Daily*Worker*.xlsx');
        if (! $pkwtXlsx || ! $dwXlsx) {
            $this->command?->warn("File Excel sumber tidak ditemukan di $dir — impor dilewati.");

            return;
        }
        $pkwtZip = $find('*PKWT*.zip') ?? (is_dir($dir.'/pkwt') ? $dir.'/pkwt' : null);
        $dwZip = $find('*DW*.zip') ?? (is_dir($dir.'/dw') ? $dir.'/dw' : null);
        if (! $pkwtZip || ! $dwZip) {
            $this->command?->warn('ZIP kontrak tidak ditemukan; data diimpor tanpa berkas PDF.');
        }
        $imp->importPkwt($pkwtXlsx, $pkwtZip);
        $imp->importDw($dwXlsx, $dwZip);
        foreach ($imp->log as $l) {
            $this->command?->info($l);
        }
    }
}
