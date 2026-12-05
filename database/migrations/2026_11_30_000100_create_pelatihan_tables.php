<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('persons', function (Blueprint $table) {
            $table->text('domicile_address')->nullable(); // alamat domisili (tempat tinggal saat ini), bisa berbeda dari alamat KTP
        });

        Schema::create('trainings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->nullable()->unique();
            $table->string('title');
            $table->string('category', 30)->default('internal'); // internal, eksternal, sertifikasi, wajib
            $table->string('provider')->nullable();               // penyelenggara / lembaga
            $table->string('trainer')->nullable();                // narasumber / instruktur
            $table->string('location')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->decimal('hours', 6, 1)->nullable();
            $table->unsignedBigInteger('cost')->nullable();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('status', 20)->default('rencana');     // rencana, berjalan, selesai, batal
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source', 20)->default('manual');
            $table->timestamps();
        });

        Schema::create('training_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->string('status', 20)->default('terdaftar'); // terdaftar, hadir, tidak_hadir, lulus, tidak_lulus
            $table->decimal('score', 5, 1)->nullable();
            $table->string('certificate_no')->nullable();
            $table->date('certificate_expires_on')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->unique(['training_id', 'person_id']);
        });

        Schema::create('training_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('disk', 20)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 120);
            $table->unsignedBigInteger('size');
            $table->string('sha256', 64);
            $table->boolean('shared_with_participants')->default(true);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_materials');
        Schema::dropIfExists('training_participants');
        Schema::dropIfExists('trainings');
        Schema::table('persons', fn (Blueprint $table) => $table->dropColumn('domicile_address'));
    }
};
