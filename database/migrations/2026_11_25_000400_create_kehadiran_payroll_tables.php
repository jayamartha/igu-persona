<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('radius_m')->default(150);
        });

        Schema::table('persons', function (Blueprint $table) {
            $table->string('ptkp_status', 5)->nullable(); // TK/0, K/1, ...
            $table->string('religion', 20)->nullable();
            $table->string('marital_status', 20)->nullable();
        });

        // ---------- Kehadiran ----------
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('crosses_midnight')->default(false);
            $table->unsignedSmallInteger('break_minutes')->default(60);
            $table->unsignedSmallInteger('late_tolerance_minutes')->default(10);
            $table->string('color', 10)->default('#2563eb');
            $table->boolean('is_off')->default(false);
            $table->timestamps();
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name');
            $table->boolean('is_collective_leave')->default(false);
            $table->timestamps();
        });

        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->date('work_date');
            $table->foreignId('shift_id')->constrained();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 20)->default('manual');
            $table->timestamps();
            $table->unique(['person_id', 'work_date']);
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->date('work_date');
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('clock_in')->nullable();
            $table->dateTime('clock_out')->nullable();
            $table->decimal('in_lat', 10, 7)->nullable();
            $table->decimal('in_lng', 10, 7)->nullable();
            $table->decimal('out_lat', 10, 7)->nullable();
            $table->decimal('out_lng', 10, 7)->nullable();
            $table->unsignedInteger('in_distance_m')->nullable();
            $table->boolean('in_geofence')->nullable();
            $table->string('method', 20)->default('mobile'); // mobile, mesin, manual, impor
            $table->string('status', 20)->default('hadir'); // hadir, terlambat, alpa, cuti, izin, sakit, libur
            $table->unsignedSmallInteger('late_minutes')->default(0);
            $table->unsignedSmallInteger('early_leave_minutes')->default(0);
            $table->unsignedSmallInteger('work_minutes')->default(0);
            $table->string('notes')->nullable();
            $table->string('source', 20)->default('manual');
            $table->timestamps();
            $table->unique(['person_id', 'work_date']);
        });

        Schema::create('attendance_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained()->nullOnDelete();
            $table->date('work_date');
            $table->time('requested_in')->nullable();
            $table->time('requested_out')->nullable();
            $table->string('old_values')->nullable();
            $table->string('reason');
            $table->string('status', 20)->default('menunggu'); // menunggu, disetujui, ditolak
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('overtime_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->date('work_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('minutes');
            $table->boolean('is_holiday')->default(false);
            $table->string('reason');
            $table->string('status', 20)->default('menunggu');
            $table->unsignedBigInteger('amount')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->unsignedSmallInteger('annual_quota')->default(0);
            $table->boolean('is_paid')->default(true);
            $table->boolean('needs_attachment')->default(false);
            $table->timestamps();
        });

        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained();
            $table->unsignedSmallInteger('year');
            $table->unsignedSmallInteger('quota');
            $table->unsignedSmallInteger('used')->default(0);
            $table->timestamps();
            $table->unique(['person_id', 'leave_type_id', 'year']);
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('days');
            $table->string('reason');
            $table->string('status', 20)->default('menunggu');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        // ---------- Payroll ----------
        Schema::create('payroll_components', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('type', 12); // pendapatan, potongan
            $table->boolean('is_fixed')->default(true); // tetap / tidak tetap
            $table->boolean('taxable')->default(true);
            $table->boolean('bpjs_base')->default(false); // masuk dasar BPJS
            $table->unsignedSmallInteger('sort')->default(50);
            $table->timestamps();
        });

        Schema::create('employee_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->foreignId('payroll_component_id')->constrained();
            $table->unsignedBigInteger('amount');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('source', 20)->default('manual');
            $table->timestamps();
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('kind', 12)->default('reguler'); // reguler, thr
            $table->string('period', 7); // YYYY-MM
            $table->foreignId('employer_id')->constrained();
            $table->date('cutoff_start');
            $table->date('cutoff_end');
            $table->date('pay_date');
            $table->string('status', 20)->default('draf'); // draf, dihitung, diajukan, disetujui, dibayar
            $table->unsignedInteger('employee_count')->default(0);
            $table->unsignedBigInteger('total_gross')->default(0);
            $table->unsignedBigInteger('total_deduction')->default(0);
            $table->unsignedBigInteger('total_tax')->default(0);
            $table->unsignedBigInteger('total_net')->default(0);
            $table->unsignedBigInteger('total_employer_cost')->default(0);
            $table->string('rule_version')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('notes')->nullable();
            $table->string('source', 20)->default('manual');
            $table->timestamps();
        });

        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->string('ptkp_status', 5)->nullable();
            $table->string('ter_category', 1)->nullable();
            $table->unsignedSmallInteger('work_days')->default(0);
            $table->unsignedSmallInteger('present_days')->default(0);
            $table->decimal('prorate_factor', 5, 4)->default(1);
            $table->unsignedSmallInteger('overtime_minutes')->default(0);
            $table->unsignedBigInteger('gross');
            $table->unsignedBigInteger('bpjs_employee');
            $table->unsignedBigInteger('bpjs_employer');
            $table->unsignedBigInteger('tax');
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->unsignedBigInteger('other_deductions')->default(0);
            $table->unsignedBigInteger('net');
            $table->json('lines');
            $table->string('bank_name', 50)->nullable();
            $table->boolean('released')->default(false);
            $table->timestamps();
            $table->unique(['payroll_run_id', 'person_id']);
        });
    }

    public function down(): void
    {
        foreach (['payslips', 'payroll_runs', 'employee_components', 'payroll_components', 'leave_requests', 'leave_balances', 'leave_types', 'overtime_requests', 'attendance_requests', 'attendances', 'schedules', 'holidays', 'shifts'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('persons', fn (Blueprint $t) => $t->dropColumn(['ptkp_status', 'religion', 'marital_status']));
        Schema::table('locations', fn (Blueprint $t) => $t->dropColumn(['latitude', 'longitude', 'radius_m']));
    }
};
