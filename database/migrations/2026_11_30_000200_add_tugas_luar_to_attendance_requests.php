<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_requests', function (Blueprint $table) {
            $table->string('kind', 20)->default('koreksi')->after('attendance_id'); // koreksi, tugas_luar
            $table->date('end_date')->nullable()->after('work_date');              // tugas luar lebih dari satu hari
            $table->string('destination')->nullable()->after('requested_out');     // tujuan tugas luar
        });
    }

    public function down(): void
    {
        Schema::table('attendance_requests', fn (Blueprint $table) => $table->dropColumn(['kind', 'end_date', 'destination']));
    }
};
