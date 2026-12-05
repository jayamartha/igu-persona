<?php

use App\Services\Audit;
use App\Services\ComplianceEngine;
use App\Services\ContractImporter;
use App\Services\ReminderService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('persona:import {pkwt : Excel Kontrak Karyawan} {dw : Excel Daily Worker} {--pkwt-pdf= : ZIP/folder PDF PKWT} {--dw-pdf= : ZIP/folder PDF DW}', function () {
    $imp = new ContractImporter;
    $imp->importPkwt($this->argument('pkwt'), $this->option('pkwt-pdf'));
    $imp->importDw($this->argument('dw'), $this->option('dw-pdf'));
    foreach ($imp->log as $l) {
        $this->info($l);
    }
    $this->comment('Batch impor yang sama (hash SHA-256 identik) tidak diproses dua kali. Tinjau hasil di Pengaturan › Impor.');
})->purpose('Impor data kontrak PKWT & Daily Worker ke area staging');

Artisan::command('persona:compliance', function () {
    $n = ComplianceEngine::run();
    Audit::log('jalankan', null, "Pemeriksaan kepatuhan terjadwal: {$n} temuan baru");
    $this->info("Pemeriksaan kepatuhan selesai: {$n} temuan baru.");
})->purpose('Menjalankan aturan PAT/DW terhadap data kontrak & hari kerja');

Artisan::command('persona:reminders', function () {
    $new = ReminderService::generate();
    $sent = ReminderService::dispatch();
    $this->info("Pengingat baru: {$new}; terkirim: {$sent['sent']}; duplikat dicegah: {$sent['skipped']}.");
})->purpose('Membuat & mengirim pengingat H-90/60/30/14/7/H+0');

Schedule::command('persona:compliance')->dailyAt('06:00')->timezone('Asia/Jakarta');
Schedule::command('persona:reminders')->dailyAt('06:15')->timezone('Asia/Jakarta');
