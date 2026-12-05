<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------- Daily worker ----------
        Schema::create('daily_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('role')->nullable();
            $table->unsignedBigInteger('amount');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('work_requests', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('department_id')->constrained();
            $table->string('event_name');
            $table->date('work_date');
            $table->date('work_date_end')->nullable();
            $table->string('shift', 20)->default('pagi');
            $table->string('role');
            $table->unsignedSmallInteger('headcount');
            $table->unsignedBigInteger('budget')->nullable();
            $table->string('status', 20)->default('diajukan'); // diajukan, disetujui, terpenuhi, ditolak, selesai
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('employer_id')->constrained();
            $table->foreignId('work_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->constrained();
            $table->date('work_date');
            $table->string('shift', 20)->default('pagi'); // pagi, siang, malam
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('role');
            $table->string('event_name')->nullable();
            $table->unsignedBigInteger('rate');
            $table->string('status', 20)->default('terjadwal'); // terjadwal, diterima, hadir, tidak_hadir, dibatalkan
            $table->string('attendance_status', 20)->nullable(); // hadir, tidak_hadir, terlambat
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('supervisor_name')->nullable();
            $table->string('source', 20)->default('manual');
            $table->timestamps();
            $table->index(['person_id', 'work_date']);
        });

        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->string('field', 30);
            $table->string('old_value')->nullable();
            $table->string('new_value')->nullable();
            $table->string('reason');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('diajukan');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->string('period_label');
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedBigInteger('gross_amount');
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->string('status', 20)->default('diajukan'); // diajukan, disetujui, dibayar, dibayar_sebagian, ditolak
            $table->string('method', 20)->nullable();
            $table->date('paid_at')->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->string('source', 20)->default('manual');
            $table->timestamps();
        });

        Schema::create('payment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignment_id')->unique()->constrained()->cascadeOnDelete(); // cegah bayar dua kali (DW 07)
            $table->unsignedBigInteger('amount');
            $table->timestamps();
        });

        // ---------- Persetujuan ----------
        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('type', 30); // kontrak_baru, perpanjangan, addendum, penugasan, koreksi_kehadiran, pembayaran, perubahan_data, kebutuhan_tenaga
            $table->nullableMorphs('subject');
            $table->string('title');
            $table->json('snapshot')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('menunggu'); // menunggu, disetujui, ditolak, dibatalkan
            $table->unsignedSmallInteger('current_step')->default(1);
            $table->timestamps();
        });

        Schema::create('approval_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_request_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('step_no');
            $table->string('label');
            $table->string('approver_role', 30);
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 20)->nullable(); // disetujui, ditolak
            $table->text('note')->nullable();
            $table->string('delegated_from')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        // ---------- Peraturan ----------
        Schema::create('regulations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('category', 30); // UU, PP, Permenaker, Putusan MK, SE Menaker, Kepgub, Kebijakan Internal
            $table->string('number');
            $table->unsignedSmallInteger('year');
            $table->string('title');
            $table->string('issuer');
            $table->string('region')->default('Nasional');
            $table->date('enacted_date')->nullable();
            $table->date('effective_date')->nullable();
            $table->string('official_url')->nullable();
            $table->char('checksum', 64)->nullable();
            $table->string('status', 30)->default('belum_ditelaah'); // belum_ditelaah, ditelaah, berlaku, diubah_sebagian, dicabut
            $table->text('summary')->nullable();
            $table->string('reviewed_by')->nullable();
            $table->date('recorded_date')->nullable(); // kapan dicatat (bitemporal)
            $table->timestamps();
        });

        Schema::create('regulation_relations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_regulation_id')->constrained('regulations')->cascadeOnDelete();
            $table->foreignId('to_regulation_id')->constrained('regulations')->cascadeOnDelete();
            $table->string('relation', 20); // mengubah, mencabut, mengganti, memaknai, melaksanakan
            $table->string('article')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('regulation_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regulation_id')->constrained()->cascadeOnDelete();
            $table->string('edition');
            $table->date('obtained_date')->nullable();
            $table->string('checked_by')->nullable();
            $table->string('change_note')->nullable();
            $table->timestamps();
        });

        Schema::create('impact_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regulation_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('article')->nullable();
            $table->text('before_text')->nullable();
            $table->text('after_text')->nullable();
            $table->text('reason')->nullable();
            $table->string('affected_groups')->nullable();
            $table->string('affected_items')->nullable();
            $table->string('pic')->nullable();
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('draf'); // draf, ditinjau, disetujui, diterapkan
            $table->timestamps();
        });

        Schema::create('app_rules', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20);
            $table->string('name');
            $table->foreignId('regulation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source_article')->nullable();
            $table->string('region')->default('Nasional');
            $table->string('worker_category')->nullable();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('version', 20);
            $table->json('parameters')->nullable();
            $table->text('example')->nullable();
            $table->string('status', 20)->default('aktif'); // draf, uji, aktif, nonaktif
            $table->string('approved_by')->nullable();
            $table->date('approved_date')->nullable();
            $table->timestamps();
            $table->unique(['code', 'version']);
        });

        // ---------- Kepatuhan ----------
        Schema::create('findings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('title');
            $table->text('facts');
            $table->string('rule_code', 20)->nullable();
            $table->string('basis')->nullable();
            $table->string('risk', 10)->default('sedang'); // rendah, sedang, tinggi
            $table->nullableMorphs('subject');
            $table->foreignId('person_id')->nullable()->constrained('persons')->cascadeOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('terbuka'); // terbuka, dalam_proses, menunggu_verifikasi, ditutup
            $table->text('follow_up')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->string('origin', 20)->default('sistem'); // sistem, manual
            $table->string('dedupe_key')->nullable()->unique();
            $table->timestamps();
        });

        // ---------- Audit & impor ----------
        Schema::create('audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 40); // lihat, unduh, pratinjau, buat, ubah, hapus, setujui, tolak, ekspor, masuk, impor
            $table->nullableMorphs('subject');
            $table->string('description');
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index('action');
        });

        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->string('source_name');
            $table->string('sheet')->nullable();
            $table->char('source_sha256', 64);
            $table->string('kind', 20); // pkwt, dw
            $table->string('status', 20)->default('staging'); // staging, dipromosikan
            $table->unsignedInteger('rows_total')->default(0);
            $table->unsignedInteger('rows_flagged')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('promoted_at')->nullable();
            $table->timestamps();
            $table->unique(['source_sha256', 'kind']);
        });

        Schema::create('import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_batch_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->json('raw');
            $table->json('normalized')->nullable();
            $table->json('issues')->nullable();
            $table->string('status', 20)->default('valid'); // valid, perlu_koreksi, dilewati
            $table->foreignId('person_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value');
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'import_rows', 'import_batches', 'audit_events', 'findings', 'app_rules', 'impact_reviews', 'regulation_versions', 'regulation_relations', 'regulations', 'approval_steps', 'approval_requests', 'payment_items', 'payments', 'attendance_corrections', 'assignments', 'work_requests', 'daily_rates'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
