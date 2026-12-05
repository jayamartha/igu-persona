<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('category', 30); // seragam, kunci, id_card, elektronik, perlengkapan
            $table->string('serial_no')->nullable();
            $table->string('condition', 20)->default('baik');
            $table->foreignId('person_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->date('assigned_date')->nullable();
            $table->date('returned_date')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('asset_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->string('action', 20); // diserahkan, dikembalikan, rusak, hilang
            $table->date('date');
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete(); // null = semua
            $table->boolean('pinned')->default(false);
            $table->date('publish_date');
            $table->date('expire_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('letter_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('number_format'); // {seq}/{code}/HRD-{pt}/{roman}/{year}
            $table->longText('body'); // placeholder {{nama}}, {{jabatan}}, ...
            $table->string('version', 10)->default('1.0');
            $table->string('status', 20)->default('disetujui');
            $table->timestamps();
        });

        Schema::create('letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_template_id')->constrained();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->string('number')->unique();
            $table->unsignedInteger('sequence');
            $table->date('issued_date');
            $table->longText('rendered_body');
            $table->string('purpose')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('checklist_templates', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 12); // onboarding, offboarding
            $table->string('task');
            $table->string('owner_role', 20)->default('hr');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->string('kind', 12);
            $table->date('target_date');
            $table->string('status', 20)->default('berjalan'); // berjalan, selesai
            $table->timestamps();
        });

        Schema::create('checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checklist_id')->constrained()->cascadeOnDelete();
            $table->string('task');
            $table->string('owner_role', 20)->default('hr');
            $table->boolean('done')->default(false);
            $table->timestamp('done_at')->nullable();
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('reimbursements', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->string('category', 30); // kesehatan, transport, perjalanan_dinas, lainnya
            $table->date('expense_date');
            $table->unsignedBigInteger('amount');
            $table->string('description');
            $table->string('status', 20)->default('menunggu'); // menunggu, disetujui, ditolak, dibayar
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('payroll_run_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['reimbursements', 'checklist_items', 'checklists', 'checklist_templates', 'letters', 'letter_templates', 'announcements', 'asset_histories', 'assets'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
