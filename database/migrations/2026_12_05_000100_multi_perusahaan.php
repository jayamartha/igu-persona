<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employers', function (Blueprint $t) {
            $t->unsignedBigInteger('host_employer_id')->nullable()->after('is_vendor'); // PT penyedia tenaga yang melayani PT grup ini
            $t->string('short_name', 60)->nullable()->after('name');
            $t->string('city', 80)->nullable()->after('address');
            $t->string('employee_prefix', 20)->nullable();   // awalan nomor personel, mis. AHB → AHB-P0001
            $t->string('contract_code', 40)->nullable();     // kode di nomor kontrak, mis. HRD-AHB
            $t->decimal('jkk_rate', 5, 2)->nullable();       // tarif JKK sesuai kelompok risiko PT (%), kosong = parameter umum
            $t->unsignedBigInteger('umk')->nullable();       // upah minimum kota/kabupaten lokasi PT
            $t->string('npwp', 30)->nullable();
            $t->string('bpjs_tk_no', 40)->nullable();
            $t->string('bpjs_kes_no', 40)->nullable();
            $t->boolean('is_active')->default(true);
        });
        Schema::table('users', fn (Blueprint $t) => $t->unsignedBigInteger('employer_id')->nullable()->after('role')); // kosong = semua PT (tingkat grup)
        Schema::table('departments', fn (Blueprint $t) => $t->unsignedBigInteger('employer_id')->nullable()->after('id'));
        Schema::table('locations', fn (Blueprint $t) => $t->unsignedBigInteger('employer_id')->nullable()->after('id'));

        // Data lama (satu perusahaan): departemen & lokasi menjadi milik perusahaan utama; penomoran memakai kodenya.
        $main = DB::table('employers')->where('is_vendor', false)->orderBy('id')->first();
        if ($main) {
            DB::table('departments')->whereNull('employer_id')->update(['employer_id' => $main->id]);
            DB::table('locations')->whereNull('employer_id')->update(['employer_id' => $main->id]);
            DB::table('employers')->whereNull('employee_prefix')->update(['employee_prefix' => DB::raw('code'), 'contract_code' => DB::raw('code')]);
            DB::table('employers')->where('is_vendor', true)->whereNull('host_employer_id')->update(['host_employer_id' => $main->id]);
        }
        if (! DB::table('settings')->where('key', 'group_name')->exists()) {
            DB::table('settings')->insert(['key' => 'group_name', 'value' => json_encode('Grup Usaha'), 'description' => 'Nama grup usaha yang tampil di aplikasi', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('employers', fn (Blueprint $t) => $t->dropColumn(['host_employer_id', 'short_name', 'city', 'employee_prefix', 'contract_code', 'jkk_rate', 'umk', 'npwp', 'bpjs_tk_no', 'bpjs_kes_no', 'is_active']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('employer_id'));
        Schema::table('departments', fn (Blueprint $t) => $t->dropColumn('employer_id'));
        Schema::table('locations', fn (Blueprint $t) => $t->dropColumn('employer_id'));
        DB::table('settings')->where('key', 'group_name')->delete();
    }
};
