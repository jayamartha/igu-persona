<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', fn (Blueprint $t) => $t->unsignedBigInteger('location_id')->nullable()->after('shift_id')); // lokasi kerja terdekat saat absen masuk
    }

    public function down(): void
    {
        Schema::table('attendances', fn (Blueprint $t) => $t->dropColumn('location_id'));
    }
};
