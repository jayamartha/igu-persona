<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kode departemen cukup unik di dalam satu PT (mis. setiap unit punya "FB").
        Schema::table('departments', function (Blueprint $t) {
            $t->dropUnique('departments_code_unique');
            $t->unique(['employer_id', 'code']);
        });
        // Akun HOD & karyawan yang sudah ada diikat ke PT departemen/personelnya.
        foreach (DB::table('users')->whereNull('employer_id')->whereIn('role', ['hod', 'personel'])->get() as $u) {
            $emp = $u->person_id ? DB::table('persons')->where('id', $u->person_id)->value('employer_id') : null;
            $emp ??= $u->department_id ? DB::table('departments')->where('id', $u->department_id)->value('employer_id') : null;
            if ($emp) {
                DB::table('users')->where('id', $u->id)->update(['employer_id' => $emp]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $t) {
            $t->dropUnique(['employer_id', 'code']);
            $t->unique('code');
        });
    }
};
