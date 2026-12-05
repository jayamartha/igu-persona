<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ReferenceSeeder::class);
        if (! app()->environment('production') || env('PERSONA_SEED_DEMO', false)) {
            // Demo: grup usaha fiktif dengan tiga perusahaan (semua data contoh).
            $this->call(DemoSeeder::class);
        } else {
            // Produksi: impor Excel dari PERSONA_IMPORT_DIR bila tersedia (PT harus sudah dibuat).
            $this->call(ImportSeeder::class);
        }
        // PERSONA_TANPA_ADMIN=1: admin dibuat kemudian oleh persona:produksi (dipakai scripts/pasang.sh).
        if (\App\Models\User::count() === 0 && ! env('PERSONA_TANPA_ADMIN')) {
            $pw = \Illuminate\Support\Str::password(14, symbols: false);
            \App\Models\User::create(['name' => 'Administrator', 'email' => 'admin@persona.local', 'password' => bcrypt($pw), 'role' => 'admin', 'is_active' => true]);
            $this->command?->warn("Akun admin@persona.local dibuat dengan kata sandi: {$pw} — segera ganti setelah masuk.");
        }
    }
}
