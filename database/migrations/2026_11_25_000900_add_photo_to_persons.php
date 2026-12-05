<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('persons', function (Blueprint $table) {
            // versi dokumen "Pas foto" yang dipakai sebagai foto profil
            $table->unsignedBigInteger('photo_version_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('persons', fn (Blueprint $table) => $table->dropColumn('photo_version_id'));
    }
};
