<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->string('number')->nullable();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->foreignId('employment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('employer_id')->constrained();
            $table->string('type', 20); // PKWT, PKWTT, HARIAN, MAGANG, VENDOR
            $table->string('job_title')->nullable();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->date('drafted_date')->nullable();
            $table->date('signed_date')->nullable();
            $table->date('effective_date')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('period_raw')->nullable();
            $table->string('completion_basis')->nullable(); // untuk PKWTT / selesainya pekerjaan
            $table->unsignedSmallInteger('max_days_per_month')->nullable(); // harian
            $table->unsignedBigInteger('wage_min')->nullable();
            $table->unsignedBigInteger('wage_max')->nullable();
            $table->string('document_status', 30)->default('draf');
            // draf, diperiksa, disetujui_ttd, menunggu_ttd, bertanda_tangan, digantikan, dibatalkan, diarsipkan
            $table->string('evidence_status', 30)->default('belum_lengkap'); // lengkap, belum_lengkap, tanpa_scan
            $table->boolean('has_probation_clause')->default(false);
            $table->string('registration_status', 30)->default('belum'); // belum, tidak_wajib, tercatat
            $table->date('registration_due')->nullable();
            $table->string('registration_ref')->nullable();
            $table->foreignId('parent_contract_id')->nullable()->constrained('contracts')->nullOnDelete(); // perpanjangan dari
            $table->unsignedSmallInteger('sequence')->default(1);
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('next_action')->nullable();
            $table->string('closure_status', 30)->nullable(); // selesai_tindak_lanjut, diperpanjang, berakhir
            $table->string('archive_building')->nullable();
            $table->string('archive_room')->nullable();
            $table->string('archive_cabinet')->nullable();
            $table->string('archive_folder')->nullable();
            $table->string('archive_custodian')->nullable();
            $table->string('source', 20)->default('manual'); // impor, contoh, manual
            $table->string('source_file')->nullable();
            $table->text('verification_notes')->nullable();
            $table->string('rule_version')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['type', 'end_date']);
        });

        Schema::create('amendments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->string('number');
            $table->date('signed_date')->nullable();
            $table->date('effective_date');
            $table->string('changed_clauses');
            $table->text('description')->nullable();
            $table->string('document_status', 30)->default('bertanda_tangan');
            $table->string('source', 20)->default('manual');
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->morphs('documentable'); // contract, amendment, person, regulation, payment
            $table->foreignId('person_id')->nullable()->constrained('persons')->cascadeOnDelete();
            $table->string('category', 40);
            // naskah_ttd, lampiran, bukti_pencatatan, bukti_serah_terima, draf, identitas, sertifikat, surat_pengangkatan, surat_keterangan, bpjs, npwp, rekening, bukti_bayar, naskah_peraturan, foto
            $table->string('title');
            $table->string('classification', 20)->default('terbatas'); // umum, internal, terbatas, rahasia
            $table->string('status', 20)->default('aktif'); // aktif, digantikan, diarsipkan
            $table->boolean('released_to_owner')->default(false); // dirilis ke layanan mandiri
            $table->string('retention_rule')->nullable();
            $table->date('retain_until')->nullable();
            $table->boolean('legal_hold')->default(false);
            $table->string('legal_hold_reason')->nullable();
            $table->date('expires_on')->nullable(); // misal sertifikat
            $table->string('source', 20)->default('manual');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version_no');
            $table->string('disk', 20)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 100);
            $table->unsignedBigInteger('size');
            $table->char('sha256', 64);
            $table->boolean('is_signed_copy')->default(false);
            $table->string('signature_kind', 20)->nullable(); // scan, basah, elektronik
            $table->string('reason')->nullable();
            $table->foreignId('previous_version_id')->nullable()->constrained('document_versions')->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['document_id', 'version_no']);
        });

        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->nullable()->constrained('persons')->cascadeOnDelete();
            $table->string('kind', 40); // H-90, H-60, H-30, H-14, H-7, H+0, ttd_tertunda, bukti_kurang, dokumen_kedaluwarsa
            $table->date('due_on');
            $table->string('recipient_role', 30)->default('hr');
            $table->string('status', 20)->default('terjadwal'); // terjadwal, terkirim, gagal, dibaca, selesai
            $table->timestamp('sent_at')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('message');
            $table->string('dedupe_key')->unique();
            $table->timestamps();
        });

        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reminder_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 20)->default('aplikasi');
            $table->string('status', 20); // terkirim, gagal, dilewati_duplikat
            $table->string('detail')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('obligations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 40); // kompensasi_pkwt, thr, bpjs_tk, bpjs_kes, upah_harian, lainnya
            $table->string('period_label')->nullable();
            $table->unsignedBigInteger('estimated_amount')->nullable();
            $table->unsignedBigInteger('approved_amount')->nullable();
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->string('status', 30)->default('estimasi'); // estimasi, diverifikasi_hr, disetujui_finance, dibayar_sebagian, dibayar, tidak_berlaku
            $table->date('due_date')->nullable();
            $table->string('basis')->nullable();
            $table->text('calculation')->nullable();
            $table->string('rule_version')->nullable();
            $table->string('source', 20)->default('manual');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['obligations', 'notification_logs', 'reminders', 'document_versions', 'documents', 'amendments', 'contracts'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
