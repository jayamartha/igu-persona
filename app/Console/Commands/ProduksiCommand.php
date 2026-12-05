<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Audit;
use App\Services\ComplianceEngine;
use App\Services\ReminderService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Transisi dari mode pelatihan/demo ke mode produksi.
 *
 * Data asli (hasil impor/input: personel, kontrak, dokumen, hubungan kerja, PT yang bukan contoh) dan
 * data referensi (shift, jenis cuti, komponen gaji, peraturan) dipertahankan. Data contoh, termasuk
 * perusahaan fiktif beserta departemen & lokasinya, serta seluruh aktivitas latihan dihapus.
 */
class ProduksiCommand extends Command
{
    protected $signature = 'persona:produksi
        {--jalankan : Benar-benar menghapus (tanpa opsi ini hanya pratinjau)}
        {--kecuali= : Kelompok yang TIDAK dibersihkan, pisahkan dengan koma (kehadiran,payroll,pelatihan,administrasi,kontrak,karyawan,log,akun)}
        {--admin-email= : Email akun admin baru untuk produksi}
        {--admin-nama=Administrator : Nama akun admin baru}
        {--grup= : Nama grup usaha yang tampil di aplikasi (mis. "Grup Usaha ABC")}
        {--force : Lewati ketik konfirmasi (untuk terminal non-interaktif)}';

    protected $description = 'Bersihkan data contoh/latihan dan siapkan PERSONA untuk produksi';

    /** Akun demo bawaan (@persona.test). */
    private function demoUsers()
    {
        return DB::table('users')->where('email', 'like', '%@'.config('persona.demo_domain'));
    }

    /** Perusahaan contoh: ditandai "DATA CONTOH" di catatan (atau "(contoh)" di nama, versi lama). */
    private function demoEmployers($q)
    {
        return $q->where(fn ($w) => $w->where('notes', 'like', '%DATA CONTOH%')->orWhere('name', 'like', '%(contoh)%'));
    }

    private function groups(): array
    {
        $cnt = fn ($t, $w = null) => ($w ? $w(DB::table($t)) : DB::table($t))->count();
        $contoh = fn ($q) => $q->where('source', 'contoh');

        return [
            'kehadiran' => ['Kehadiran, jadwal, cuti & lembur latihan', [
                'Jadwal shift contoh' => $cnt('schedules', $contoh),
                'Kehadiran contoh' => $cnt('attendances', $contoh),
                'Pengajuan koreksi & izin tugas luar' => $cnt('attendance_requests') + $cnt('attendance_corrections'),
                'Pengajuan cuti' => $cnt('leave_requests'),
                'Pengajuan lembur' => $cnt('overtime_requests'),
                'Saldo cuti (dipakai di-nol-kan, kuota tetap)' => $cnt('leave_balances', fn ($q) => $q->where('used', '>', 0)),
            ]],
            'payroll' => ['Payroll & pembayaran latihan', [
                'Periode payroll (beserta slip gaji)' => $cnt('payroll_runs'),
                'Komponen gaji per karyawan (contoh)' => $cnt('employee_components', $contoh),
                'Reimbursement' => $cnt('reimbursements'),
                'Penugasan daily worker contoh' => $cnt('assignments', $contoh),
                'Pembayaran daily worker contoh' => $cnt('payments', $contoh),
                'Permintaan tenaga (kebutuhan tenaga)' => $cnt('work_requests'),
                'Tarif harian contoh' => $cnt('daily_rates', fn ($q) => $q->where('notes', 'like', '%contoh%')),
                'Estimasi kompensasi PKWT dari gaji contoh (dikosongkan)' => $cnt('obligations', fn ($q) => $q->where('kind', 'kompensasi_pkwt')->where('source', '!=', 'contoh')->whereIn('status', ['estimasi', 'diverifikasi_hr'])),
            ]],
            'pelatihan' => ['Pelatihan contoh', [
                'Kegiatan pelatihan contoh (beserta peserta & materi)' => $cnt('trainings', $contoh),
            ]],
            'administrasi' => ['Administrasi HR latihan', [
                'Pengumuman' => $cnt('announcements'),
                'Surat' => $cnt('letters'),
                'Aset karyawan' => $cnt('assets'),
                'Checklist onboarding/offboarding' => $cnt('checklists'),
                'Pengajuan persetujuan' => $cnt('approval_requests'),
            ]],
            'kontrak' => ['Kontrak & dokumen contoh', [
                'Kontrak contoh (termasuk perpanjangan DW contoh)' => $cnt('contracts', $contoh),
                'Adendum contoh' => $cnt('amendments', $contoh),
                'Dokumen contoh (beserta berkasnya)' => $cnt('documents', $contoh),
                'Kontrak asli yang ditandai "diperpanjang" oleh demo (dipulihkan)' => $cnt('contracts', fn ($q) => $q->where('verification_notes', 'like', '%CONTOH demo%')),
            ]],
            'karyawan' => ['Karyawan fiktif', [
                'Karyawan fiktif' => $cnt('persons', $contoh),
                'Riwayat penempatan contoh' => $cnt('placements', $contoh),
                'Perusahaan contoh (beserta departemen, jabatan & lokasinya)' => $cnt('employers', fn ($q) => $this->demoEmployers($q)),
                'Departemen milik perusahaan contoh' => $cnt('departments', fn ($q) => $q->whereIn('employer_id', $this->demoEmployers(DB::table('employers'))->select('id'))),
                'Lokasi kerja milik perusahaan contoh' => $cnt('locations', fn ($q) => $q->whereIn('employer_id', $this->demoEmployers(DB::table('employers'))->select('id'))),
            ]],
            'log' => ['Log, pengingat & temuan latihan', [
                'Jejak audit' => $cnt('audit_events'),
                'Log notifikasi' => $cnt('notification_logs'),
                'Pengingat (dibuat ulang dari data asli)' => $cnt('reminders'),
                'Temuan kepatuhan (dibuat ulang dari data asli)' => $cnt('findings'),
                'Kewajiban kompensasi contoh' => $cnt('obligations', $contoh),
                'Sesi login aktif' => $cnt('sessions'),
            ]],
            'akun' => ['Akun demo', [
                'Akun demo @'.config('persona.demo_domain').' (dinonaktifkan, kata sandi diacak)' => $this->demoUsers()->where('is_active', true)->count(),
            ]],
        ];
    }

    public function handle(): int
    {
        $skip = array_filter(array_map('trim', explode(',', (string) $this->option('kecuali'))));
        $groups = $this->groups();
        if ($bad = array_diff($skip, array_keys($groups))) {
            $this->error('Kelompok tidak dikenal: '.implode(', ', $bad));

            return self::FAILURE;
        }

        $this->newLine();
        $this->line('<options=bold>PERSONA · Transisi ke mode produksi</>');
        $this->line('Dipertahankan: '.DB::table('persons')->where('source', '!=', 'contoh')->count().' personel asli, '
            .DB::table('contracts')->where('source', '!=', 'contoh')->count().' kontrak asli, '
            .DB::table('documents')->where('source', '!=', 'contoh')->count().' dokumen asli, serta organisasi, lokasi, shift, jenis cuti, komponen gaji, dan peraturan.');
        $this->newLine();

        $rows = [];
        foreach ($groups as $key => [$label, $items]) {
            $first = true;
            foreach ($items as $name => $n) {
                $rows[] = [$first ? $key : '', $first ? (in_array($key, $skip, true) ? 'DILEWATI' : 'bersihkan') : '', $name, $n];
                $first = false;
            }
        }
        $this->table(['Kelompok', 'Tindakan', 'Data', 'Jumlah'], $rows);

        $this->warnEnv();

        if (! $this->option('jalankan')) {
            $this->info('Ini baru PRATINJAU, belum ada yang dihapus.');
            $this->line('Jalankan: php artisan persona:produksi --jalankan --admin-email=email@asli.com');

            return self::SUCCESS;
        }

        $adminEmail = $this->option('admin-email');
        if (! in_array('akun', $skip, true)) {
            if (! $adminEmail || ! filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || str_ends_with($adminEmail, '@'.config('persona.demo_domain'))) {
                $this->error('Isi --admin-email dengan email asli (bukan akun demo) agar tetap ada akun admin setelah akun demo dinonaktifkan.');

                return self::FAILURE;
            }
        }

        $this->error(' PERHATIAN: penghapusan ini tidak bisa dibatalkan. Pastikan database & folder storage/app sudah di-backup. ');
        if (! $this->option('force') && $this->ask('Ketik PRODUKSI untuk melanjutkan') !== 'PRODUKSI') {
            $this->warn('Dibatalkan.');

            return self::FAILURE;
        }

        $files = [];
        $password = null;
        DB::transaction(function () use ($skip, $adminEmail, &$files, &$password) {
            $run = fn ($k) => ! in_array($k, $skip, true);

            if ($run('kehadiran')) {
                DB::table('attendance_requests')->delete();
                DB::table('attendance_corrections')->delete();
                DB::table('leave_requests')->delete();
                DB::table('overtime_requests')->delete();
                DB::table('schedules')->where('source', 'contoh')->delete();
                DB::table('attendances')->where('source', 'contoh')->delete();
                DB::table('leave_balances')->update(['used' => 0]);
            }

            if ($run('payroll')) {
                DB::table('reimbursements')->delete();
                DB::table('payroll_runs')->delete();          // slip gaji ikut terhapus (cascade)
                DB::table('employee_components')->where('source', 'contoh')->delete();
                DB::table('payments')->where('source', 'contoh')->delete();
                DB::table('assignments')->where('source', 'contoh')->delete();
                DB::table('work_requests')->delete();
                DB::table('daily_rates')->where('notes', 'like', '%contoh%')->delete();
                // Estimasi kompensasi dihitung dari gaji contoh: kosongkan sampai komponen upah asli diinput.
                DB::table('obligations')->where('kind', 'kompensasi_pkwt')->whereIn('status', ['estimasi', 'diverifikasi_hr'])
                    ->update(['estimated_amount' => null, 'approved_amount' => null, 'status' => 'estimasi', 'calculation' => 'Komponen upah belum diinput']);
            }

            if ($run('pelatihan')) {
                $ids = DB::table('trainings')->where('source', 'contoh')->pluck('id');
                foreach (DB::table('training_materials')->whereIn('training_id', $ids)->get(['disk', 'path']) as $m) {
                    $files[] = [$m->disk, $m->path];
                }
                DB::table('trainings')->whereIn('id', $ids)->delete();
            }

            if ($run('administrasi')) {
                DB::table('approval_requests')->delete();
                DB::table('announcements')->delete();
                DB::table('letters')->delete();
                DB::table('assets')->delete();
                DB::table('checklists')->delete();
            }

            if ($run('kontrak') || $run('karyawan')) {
                // Orang yang kontrak contohnya dihapus: masa kerja dipulihkan ke kontrak aslinya.
                $touched = DB::table('contracts')->where('source', 'contoh')->pluck('person_id')->unique();

                $docIds = DB::table('documents')->where('source', 'contoh')->pluck('id');
                if ($run('karyawan')) {
                    $fict = DB::table('persons')->where('source', 'contoh')->pluck('id');
                    $docIds = $docIds->merge(DB::table('documents')->whereIn('person_id', $fict)->pluck('id'))->unique();
                }
                foreach (DB::table('document_versions')->whereIn('document_id', $docIds)->get(['disk', 'path']) as $v) {
                    $files[] = [$v->disk, $v->path];
                }
                $verIds = DB::table('document_versions')->whereIn('document_id', $docIds)->pluck('id');
                DB::table('persons')->whereIn('photo_version_id', $verIds)->update(['photo_version_id' => null]);
                DB::table('documents')->whereIn('id', $docIds)->delete();

                DB::table('amendments')->where('source', 'contoh')->delete();
                DB::table('contracts')->where('source', 'contoh')->delete();

                foreach (DB::table('contracts')->where('verification_notes', 'like', '%CONTOH demo%')->get(['id', 'verification_notes']) as $c) {
                    $note = trim(str_replace(['| Diperpanjang oleh perjanjian CONTOH demo.', 'Diperpanjang oleh perjanjian CONTOH demo.'], '', $c->verification_notes));
                    DB::table('contracts')->where('id', $c->id)->update(['closure_status' => null, 'verification_notes' => $note ?: null]);
                }
                DB::table('contracts')->where('next_action', 'like', '%(H-5)%')->update(['next_action' => null]);
                foreach ($touched as $pid) {
                    $end = DB::table('contracts')->where('person_id', $pid)->max('end_date');
                    if ($end) {
                        DB::table('employments')->where('person_id', $pid)->where('source', '!=', 'contoh')->update(['end_date' => $end]);
                    }
                }
                DB::table('persons')->where('experience', 'like', '%(contoh)%')->update(['skills' => null, 'availability' => null, 'experience' => null]);
            }

            if ($run('karyawan')) {
                // Penempatan contoh pada orang asli: kembalikan departemen/jabatan ke penempatan asli terakhir.
                $moved = DB::table('placements')->where('source', 'contoh')->pluck('person_id')->unique();
                DB::table('placements')->where('source', 'contoh')->delete();
                foreach ($moved as $pid) {
                    if ($pl = DB::table('placements')->where('person_id', $pid)->orderByDesc('effective_date')->orderByDesc('id')->first()) {
                        DB::table('persons')->where('id', $pid)->update(['department_id' => $pl->department_id, 'position_id' => $pl->position_id]);
                    }
                }
                $fict = DB::table('persons')->where('source', 'contoh')->pluck('id');
                DB::table('users')->whereIn('person_id', $fict)->update(['person_id' => null]);
                DB::table('departments')->whereIn('head_person_id', $fict)->update(['head_person_id' => null]);
                DB::table('persons')->whereIn('supervisor_id', $fict)->update(['supervisor_id' => null]);
                DB::table('persons')->whereIn('id', $fict)->delete();
                // Perusahaan contoh: vendor dulu (menunjuk PT induk), lalu PT; hanya bila tidak lagi dipakai data asli.
                foreach ($this->demoEmployers(DB::table('employers'))->orderByDesc('is_vendor')->orderByDesc('id')->pluck('id') as $eid) {
                    $used = DB::table('persons')->where('employer_id', $eid)->exists() || DB::table('employments')->where('employer_id', $eid)->exists()
                        || DB::table('contracts')->where('employer_id', $eid)->exists() || DB::table('assignments')->where('employer_id', $eid)->exists()
                        || DB::table('payroll_runs')->where('employer_id', $eid)->exists() || DB::table('employers')->where('host_employer_id', $eid)->exists();
                    if ($used) {
                        continue;
                    }
                    foreach (DB::table('departments')->where('employer_id', $eid)->pluck('id') as $did) {
                        $deptUsed = DB::table('persons')->where('department_id', $did)->exists() || DB::table('contracts')->where('department_id', $did)->exists();
                        if (! $deptUsed) {
                            foreach (['trainings', 'announcements', 'work_requests', 'daily_rates'] as $t) {
                                DB::table($t)->where('department_id', $did)->update(['department_id' => null]);
                            }
                            DB::table('users')->where('department_id', $did)->update(['department_id' => null]);
                            DB::table('positions')->where('department_id', $did)->delete();
                            DB::table('departments')->where('id', $did)->delete();
                        }
                    }
                    foreach (DB::table('locations')->where('employer_id', $eid)->pluck('id') as $lid) {
                        if (! DB::table('persons')->where('location_id', $lid)->exists()) {
                            DB::table('schedules')->where('location_id', $lid)->update(['location_id' => null]);
                            DB::table('attendances')->where('location_id', $lid)->update(['location_id' => null]);
                            DB::table('locations')->where('id', $lid)->delete();
                        }
                    }
                    DB::table('users')->where('employer_id', $eid)->update(['employer_id' => null]);
                    DB::table('employers')->where('id', $eid)->delete();
                }
                if ($grup = $this->option('grup')) {
                    DB::table('settings')->where('key', 'group_name')->update(['value' => json_encode($grup)]);
                } elseif (json_decode((string) DB::table('settings')->where('key', 'group_name')->value('value')) === \Database\Seeders\DemoSeeder::GROUP) {
                    DB::table('settings')->where('key', 'group_name')->update(['value' => json_encode('Grup Usaha')]);
                }
            }

            if ($run('log')) {
                DB::table('notification_logs')->delete();
                DB::table('reminders')->delete();
                DB::table('findings')->delete();
                DB::table('obligations')->where('source', 'contoh')->delete();
                DB::table('audit_events')->delete();
                DB::table('sessions')->delete();
            }

            if ($run('akun')) {
                $demoIds = $this->demoUsers()->pluck('id');
                DB::table('contracts')->whereIn('reviewer_id', $demoIds)->update(['reviewer_id' => null]);
                foreach ($demoIds as $id) {
                    DB::table('users')->where('id', $id)->update(['is_active' => false, 'employer_id' => null, 'remember_token' => null, 'password' => bcrypt(Str::random(40))]);
                }
                $password = Str::password(14, symbols: false);
                $admin = User::where('email', $adminEmail)->first() ?? new User(['email' => $adminEmail]);
                $admin->fill(['name' => $this->option('admin-nama'), 'role' => 'admin', 'employer_id' => null, 'is_active' => true, 'password' => $password]);
                $admin->save();
                auth()->setUser($admin);
            }
        });

        foreach ($files as [$disk, $path]) {
            try {
                Storage::disk($disk ?: 'local')->delete($path);
            } catch (\Throwable $e) {
                // berkas sudah tidak ada: abaikan
            }
        }
        foreach (Storage::disk('local')->directories('training') as $dir) {
            if (! Storage::disk('local')->allFiles($dir)) {
                Storage::disk('local')->deleteDirectory($dir);
            }
        }

        if (! in_array('log', $skip, true)) {
            $f = ComplianceEngine::run();
            $r = ReminderService::generate();
            $this->line("Temuan kepatuhan dibuat ulang dari data asli: {$f}. Pengingat kontrak dibuat ulang: {$r}.");
        }
        Audit::log('produksi', null, 'Transisi ke mode produksi: data contoh/latihan dibersihkan'.($skip ? ' (kecuali '.implode(', ', $skip).')' : ''));

        $this->newLine();
        $this->info('Selesai. PERSONA siap dipakai untuk produksi.');
        $this->line('Berkas yang dihapus dari penyimpanan: '.count($files));
        if ($password) {
            $this->newLine();
            $this->line('<options=bold>Akun admin produksi</>');
            $this->line("  Email      : {$adminEmail}");
            $this->line("  Kata sandi : {$password}");
            $this->warn('  Catat sekarang (tidak ditampilkan lagi) dan ganti setelah masuk. Lalu buat akun HR, pimpinan, dan karyawan di menu Pengaturan › Pengguna.');
        }
        $this->warnEnv();

        return self::SUCCESS;
    }

    private function warnEnv(): void
    {
        $todo = [];
        if (config('app.debug')) { $todo[] = 'APP_DEBUG=false'; }
        if (! app()->environment('production')) { $todo[] = 'APP_ENV=production'; }
        if (config('persona.demo_login')) { $todo[] = 'PERSONA_DEMO_LOGIN=false (sembunyikan akun demo di halaman depan)'; }
        if (config('persona.today')) { $todo[] = 'hapus baris PERSONA_DEMO_TODAY (tanggal palsu untuk demo)'; }
        if ($todo) {
            $this->newLine();
            $this->warn('Masih perlu diubah di file .env lalu jalankan php artisan optimize:clear:');
            foreach ($todo as $t) {
                $this->line('  - '.$t);
            }
            $this->newLine();
        }
    }
}
