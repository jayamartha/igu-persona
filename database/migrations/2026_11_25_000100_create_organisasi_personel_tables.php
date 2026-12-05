<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('legal_form', 30)->nullable(); // PT, Hotel/Unit, Vendor
            $table->boolean('is_vendor')->default(false);
            $table->string('address')->nullable();
            $table->string('signatory')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address')->nullable();
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->unsignedBigInteger('head_person_id')->nullable();
            $table->timestamps();
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('level', 30)->nullable(); // manajemen, supervisor, staf, harian
            $table->timestamps();
            $table->unique(['department_id', 'name']);
        });

        Schema::create('persons', function (Blueprint $table) {
            $table->id();
            $table->string('employee_no', 20)->unique();
            $table->string('legal_name');
            $table->string('display_name')->nullable();
            $table->string('alias_names')->nullable(); // nama di sumber lain (jadwal, berkas)
            $table->text('nik')->nullable(); // terenkripsi
            $table->string('nik_last4', 4)->nullable();
            $table->string('gender', 1)->nullable();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('emergency_name')->nullable();
            $table->string('emergency_phone', 30)->nullable();
            $table->string('emergency_relation', 50)->nullable();
            $table->date('first_join_date')->nullable();
            $table->string('first_join_raw')->nullable();
            $table->string('category', 20); // PKWT, PKWTT, HARIAN, MAGANG, VENDOR, BELUM
            $table->string('status', 20)->default('aktif'); // aktif, nonaktif, perlu_verifikasi
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('employer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            // administrasi terbatas (terenkripsi)
            $table->text('bank_account')->nullable();
            $table->string('bank_name', 50)->nullable();
            $table->text('npwp')->nullable();
            $table->string('bpjs_tk_no')->nullable();
            $table->string('bpjs_kes_no')->nullable();
            // daily worker
            $table->string('skills')->nullable();
            $table->string('availability', 20)->nullable(); // tersedia, terbatas, tidak_tersedia
            $table->text('experience')->nullable();
            $table->string('source', 20)->default('manual'); // impor, contoh, manual
            $table->text('verification_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['category', 'status']);
        });

        Schema::create('employments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->foreignId('employer_id')->constrained();
            $table->string('type', 20); // PKWT, PKWTT, HARIAN, MAGANG, VENDOR, BELUM
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status', 20)->default('aktif'); // aktif, berakhir, perlu_verifikasi
            $table->string('basis')->nullable(); // dasar dokumen
            $table->string('change_reason')->nullable();
            $table->string('source', 20)->default('manual');
            $table->timestamps();
        });

        Schema::create('placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->foreignId('employment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->date('effective_date')->nullable();
            $table->string('movement', 30)->default('penempatan_awal'); // penempatan_awal, mutasi, promosi, koreksi
            $table->string('notes')->nullable();
            $table->string('source', 20)->default('manual');
            $table->timestamps();
        });

        Schema::create('pay_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->foreignId('employment_id')->nullable()->constrained()->nullOnDelete();
            $table->date('effective_date');
            $table->string('basis', 20)->default('bulanan'); // bulanan, harian
            $table->unsignedBigInteger('base_amount')->nullable();
            $table->unsignedBigInteger('fixed_allowance')->nullable();
            $table->unsignedBigInteger('daily_rate_min')->nullable();
            $table->unsignedBigInteger('daily_rate_max')->nullable();
            $table->string('notes')->nullable();
            $table->string('source', 20)->default('manual');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['pay_terms', 'placements', 'employments', 'persons', 'positions', 'departments', 'locations', 'employers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
