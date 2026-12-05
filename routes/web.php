<?php

use App\Http\Controllers as C;
use Illuminate\Support\Facades\Route;

Route::get('/masuk', [C\AuthController::class, 'form'])->name('login');
Route::post('/masuk', [C\AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/keluar', [C\AuthController::class, 'logout'])->name('logout');

Route::get('/', [C\AuthController::class, 'landing'])->name('beranda');

Route::middleware('auth')->group(function () {
    Route::post('/pt', [C\OrganizationController::class, 'switchPt'])->name('pt.pilih');
    Route::get('/panduan', [C\GuideController::class, 'index'])->name('panduan');
    Route::get('/peran', [C\GuideController::class, 'roles'])->name('peran');
    Route::get('/panduan/gambar/{name}', [C\GuideController::class, 'image'])->where('name', '[a-z0-9-]+')->name('panduan.gambar');
    Route::get('/personel/{person}/foto', [C\PhotoController::class, 'show'])->name('personel.foto');
    Route::post('/personel/{person}/foto', [C\PhotoController::class, 'store'])->name('personel.foto.simpan');
    Route::get('/notifikasi', [C\DashboardController::class, 'notifications'])->name('notifikasi');

    // Layanan mandiri
    Route::prefix('saya')->name('saya')->group(function () {
        Route::get('/', [C\SelfServiceController::class, 'index']);
        Route::post('/absen', [C\SelfServiceController::class, 'clock'])->name('.absen');
        Route::post('/cuti', [C\SelfServiceController::class, 'leave'])->name('.cuti');
        Route::post('/lembur', [C\SelfServiceController::class, 'overtime'])->name('.lembur');
        Route::post('/koreksi', [C\SelfServiceController::class, 'correction'])->name('.koreksi');
        Route::post('/tugas-luar', [C\SelfServiceController::class, 'fieldDuty'])->name('.tugasluar');
        Route::post('/reimburse', [C\SelfServiceController::class, 'reimburse'])->name('.reimburse');
        Route::post('/penugasan/{assignment}/terima', [C\SelfServiceController::class, 'acceptAssignment'])->name('.terima');
    });

    // Berkas (otorisasi per berkas di controller)
    Route::get('/berkas/{version}/lihat', [C\DocumentController::class, 'preview'])->name('berkas.lihat');
    Route::get('/berkas/{version}/unduh', [C\DocumentController::class, 'download'])->name('berkas.unduh');
    Route::get('/slip/{payslip}', [C\PayrollController::class, 'slip'])->name('slip');

    Route::middleware('perm:personel.lihat')->group(function () {
        Route::get('/organisasi', [C\OrganizationController::class, 'index'])->name('organisasi');
        Route::post('/organisasi/lokasi', [C\OrganizationController::class, 'storeLocation'])->name('lokasi.store')->middleware('perm:personel.kelola');
        Route::put('/organisasi/lokasi/{location}', [C\OrganizationController::class, 'updateLocation'])->name('lokasi.update')->middleware('perm:personel.kelola');
        Route::post('/organisasi/pt', [C\OrganizationController::class, 'storeEmployer'])->name('pt.store')->middleware('perm:pengaturan.kelola,personel.kelola');
        Route::put('/organisasi/pt/{employer}', [C\OrganizationController::class, 'updateEmployer'])->name('pt.update')->middleware('perm:pengaturan.kelola,personel.kelola');
        Route::get('/personel', [C\PersonController::class, 'index'])->name('personel.index');
        Route::get('/personel/baru', [C\PersonController::class, 'create'])->name('personel.create')->middleware('perm:personel.kelola');
        Route::post('/personel', [C\PersonController::class, 'store'])->name('personel.store')->middleware('perm:personel.kelola');
        Route::get('/personel/{person}', [C\PersonController::class, 'show'])->name('personel.show');
        Route::get('/personel/{person}/ubah', [C\PersonController::class, 'edit'])->name('personel.edit')->middleware('perm:personel.kelola');
        Route::put('/personel/{person}', [C\PersonController::class, 'update'])->name('personel.update')->middleware('perm:personel.kelola');
        Route::post('/personel/{person}/mutasi', [C\PersonController::class, 'placement'])->name('personel.mutasi')->middleware('perm:personel.kelola');
        Route::post('/personel/{person}/nik', [C\PersonController::class, 'revealNik'])->name('personel.nik')->middleware('perm:personel.sensitif');
        Route::get('/pengumuman', [C\HrAdminController::class, 'announcements'])->name('pengumuman.index');
        Route::post('/pengumuman', [C\HrAdminController::class, 'storeAnnouncement'])->name('pengumuman.store')->middleware('perm:personel.kelola');
        Route::get('/onboarding', [C\HrAdminController::class, 'checklists'])->name('checklist.index');
        Route::post('/onboarding', [C\HrAdminController::class, 'storeChecklist'])->name('checklist.store')->middleware('perm:personel.kelola');
        Route::post('/onboarding/item/{item}', [C\HrAdminController::class, 'toggleItem'])->name('checklist.item');
    });

    Route::get('/pelatihan/materi/{material}', [C\TrainingController::class, 'downloadMaterial'])->name('pelatihan.materi');
    Route::middleware('perm:pelatihan.lihat')->group(function () {
        Route::get('/pelatihan', [C\TrainingController::class, 'index'])->name('pelatihan.index');
        Route::get('/pelatihan/{training}', [C\TrainingController::class, 'show'])->name('pelatihan.show');
        Route::middleware('perm:pelatihan.kelola')->group(function () {
            Route::post('/pelatihan', [C\TrainingController::class, 'store'])->name('pelatihan.store');
            Route::put('/pelatihan/{training}', [C\TrainingController::class, 'update'])->name('pelatihan.update');
            Route::post('/pelatihan/{training}/peserta', [C\TrainingController::class, 'addParticipants'])->name('pelatihan.peserta');
            Route::put('/pelatihan/{training}/peserta', [C\TrainingController::class, 'updateParticipants'])->name('pelatihan.peserta.simpan');
            Route::delete('/pelatihan/{training}/peserta/{participant}', [C\TrainingController::class, 'removeParticipant'])->name('pelatihan.peserta.hapus');
            Route::post('/pelatihan/{training}/materi', [C\TrainingController::class, 'uploadMaterial'])->name('pelatihan.materi.unggah');
            Route::delete('/pelatihan/materi/{material}', [C\TrainingController::class, 'deleteMaterial'])->name('pelatihan.materi.hapus');
        });
    });

    Route::middleware('perm:personel.kelola')->group(function () {
        Route::get('/aset', [C\HrAdminController::class, 'assets'])->name('aset.index');
        Route::post('/aset', [C\HrAdminController::class, 'storeAsset'])->name('aset.store');
        Route::post('/aset/{asset}/serah', [C\HrAdminController::class, 'moveAsset'])->name('aset.serah');
        Route::get('/surat', [C\HrAdminController::class, 'letters'])->name('surat.index');
        Route::post('/surat', [C\HrAdminController::class, 'storeLetter'])->name('surat.store');
        Route::get('/surat/{letter}', [C\HrAdminController::class, 'showLetter'])->name('surat.show');
    });

    Route::middleware('perm:berkas.baca')->group(function () {
        Route::get('/dokumen', [C\DocumentController::class, 'index'])->name('dokumen.index');
    });
    Route::middleware('perm:berkas.unggah')->group(function () {
        Route::post('/dokumen', [C\DocumentController::class, 'store'])->name('dokumen.store');
        Route::post('/dokumen/{document}/versi', [C\DocumentController::class, 'addVersion'])->name('dokumen.versi');
        Route::post('/dokumen/{document}/legal-hold', [C\DocumentController::class, 'legalHold'])->name('dokumen.hold');
        Route::post('/dokumen/{document}/rilis', [C\DocumentController::class, 'release'])->name('dokumen.rilis');
    });
    Route::get('/berkas/{version}/verifikasi', [C\DocumentController::class, 'verify'])->name('berkas.verifikasi')->middleware('perm:berkas.baca');

    Route::middleware('perm:kontrak.lihat')->group(function () {
        Route::get('/kontrak', [C\ContractController::class, 'index'])->name('kontrak.index');
        Route::get('/kontrak/baru', [C\ContractController::class, 'create'])->name('kontrak.create')->middleware('perm:kontrak.kelola');
        Route::post('/kontrak', [C\ContractController::class, 'store'])->name('kontrak.store')->middleware('perm:kontrak.kelola');
        Route::get('/kontrak/{contract}', [C\ContractController::class, 'show'])->name('kontrak.show');
        Route::post('/kontrak/{contract}/status', [C\ContractController::class, 'status'])->name('kontrak.status')->middleware('perm:kontrak.kelola');
        Route::post('/kontrak/{contract}/addendum', [C\ContractController::class, 'amendment'])->name('kontrak.addendum')->middleware('perm:kontrak.kelola');
        Route::post('/kontrak/{contract}/tutup', [C\ContractController::class, 'close'])->name('kontrak.tutup')->middleware('perm:kontrak.kelola');
        Route::post('/kontrak/{contract}/arsip', [C\ContractController::class, 'archive'])->name('kontrak.arsip')->middleware('perm:kontrak.kelola');
        Route::post('/kontrak/{contract}/ajukan', [C\ContractController::class, 'submit'])->name('kontrak.ajukan')->middleware('perm:kontrak.kelola');
    });

    Route::middleware('perm:dw.lihat')->prefix('daily-worker')->name('dw.')->group(function () {
        Route::get('/', [C\DailyWorkerController::class, 'index'])->name('index');
        Route::get('/hari-kerja', [C\DailyWorkerController::class, 'days'])->name('hari');
        Route::get('/penugasan', [C\DailyWorkerController::class, 'assignments'])->name('penugasan');
        Route::post('/penugasan', [C\DailyWorkerController::class, 'storeAssignment'])->name('penugasan.store')->middleware('perm:dw.kelola');
        Route::post('/penugasan/{assignment}/hadir', [C\DailyWorkerController::class, 'verify'])->name('penugasan.hadir')->middleware('perm:dw.verifikasi');
        Route::get('/kebutuhan', [C\DailyWorkerController::class, 'requests'])->name('kebutuhan');
        Route::post('/kebutuhan', [C\DailyWorkerController::class, 'storeRequest'])->name('kebutuhan.store')->middleware('perm:dw.kelola');
        Route::get('/pembayaran', [C\DailyWorkerController::class, 'payments'])->name('pembayaran');
        Route::post('/pembayaran', [C\DailyWorkerController::class, 'storePayment'])->name('pembayaran.store')->middleware('perm:bayar.kelola');
        Route::post('/pembayaran/{payment}/proses', [C\DailyWorkerController::class, 'processPayment'])->name('pembayaran.proses')->middleware('perm:bayar.kelola');
    });

    Route::middleware('perm:dw.lihat')->prefix('kehadiran')->name('kehadiran.')->group(function () {
        Route::get('/', [C\AttendanceController::class, 'live'])->name('live');
        Route::get('/jadwal', [C\AttendanceController::class, 'schedule'])->name('jadwal');
        Route::post('/jadwal', [C\AttendanceController::class, 'storeSchedule'])->name('jadwal.store')->middleware('perm:dw.kelola');
        Route::get('/rekap', [C\AttendanceController::class, 'recap'])->name('rekap');
        Route::get('/cuti-lembur', [C\AttendanceController::class, 'leaves'])->name('cuti');
    });

    Route::middleware('perm:hak.lihat')->group(function () {
        Route::get('/payroll', [C\PayrollController::class, 'index'])->name('payroll.index');
        Route::post('/payroll', [C\PayrollController::class, 'store'])->name('payroll.store')->middleware('perm:bayar.kelola');
        Route::get('/payroll/komponen', [C\PayrollController::class, 'components'])->name('payroll.komponen');
        Route::get('/payroll/{run}', [C\PayrollController::class, 'show'])->name('payroll.show');
        Route::post('/payroll/{run}/hitung', [C\PayrollController::class, 'calculate'])->name('payroll.hitung')->middleware('perm:bayar.kelola');
        Route::post('/payroll/{run}/status', [C\PayrollController::class, 'status'])->name('payroll.status');
        Route::get('/payroll/{run}/bank', [C\PayrollController::class, 'bankFile'])->name('payroll.bank')->middleware('perm:bayar.kelola');
        Route::get('/hak', [C\ObligationController::class, 'index'])->name('hak.index');
        Route::post('/hak/{obligation}', [C\ObligationController::class, 'update'])->name('hak.update');
        Route::get('/reimbursement', [C\HrAdminController::class, 'reimbursements'])->name('reimburse.index');
    });

    Route::middleware('perm:persetujuan.lihat')->group(function () {
        Route::get('/persetujuan', [C\ApprovalController::class, 'index'])->name('persetujuan.index');
        Route::post('/persetujuan/{approval}', [C\ApprovalController::class, 'decide'])->name('persetujuan.putus');
        Route::post('/persetujuan/mandiri/{type}/{id}', [C\ApprovalController::class, 'decideSelfService'])->name('persetujuan.mandiri');
    });

    Route::middleware('perm:kepatuhan.lihat')->group(function () {
        Route::get('/kepatuhan', [C\ComplianceController::class, 'index'])->name('kepatuhan.index');
        Route::post('/kepatuhan/jalankan', [C\ComplianceController::class, 'run'])->name('kepatuhan.run')->middleware('perm:kepatuhan.kelola');
        Route::get('/kepatuhan/{finding}', [C\ComplianceController::class, 'show'])->name('kepatuhan.show');
        Route::post('/kepatuhan/{finding}', [C\ComplianceController::class, 'update'])->name('kepatuhan.update')->middleware('perm:kepatuhan.kelola');
    });

    Route::middleware('perm:peraturan.lihat')->group(function () {
        Route::get('/peraturan', [C\RegulationController::class, 'index'])->name('peraturan.index');
        Route::get('/peraturan/aturan-aplikasi', [C\RegulationController::class, 'rules'])->name('peraturan.aturan');
        Route::get('/peraturan/{regulation}', [C\RegulationController::class, 'show'])->name('peraturan.show');
    });

    Route::middleware('perm:laporan.lihat')->group(function () {
        Route::get('/laporan', [C\ReportController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/{key}', [C\ReportController::class, 'show'])->name('laporan.show');
    });

    Route::middleware('perm:impor.kelola')->group(function () {
        Route::get('/impor', [C\ImportController::class, 'index'])->name('impor.index');
        Route::post('/impor', [C\ImportController::class, 'store'])->name('impor.store');
        Route::get('/impor/{batch}', [C\ImportController::class, 'show'])->name('impor.show');
    });
    Route::middleware('perm:pengaturan.kelola')->prefix('pengaturan')->name('pengaturan.')->group(function () {
        Route::get('/', [C\SettingsController::class, 'index'])->name('index');
        Route::post('/pengguna', [C\SettingsController::class, 'storeUser'])->name('pengguna');
        Route::post('/pengguna/{user}/status', [C\SettingsController::class, 'toggleUser'])->name('pengguna.status');
        Route::post('/pengingat', [C\SettingsController::class, 'reminders'])->name('pengingat');
        Route::get('/impor/{batch}', [C\SettingsController::class, 'batch'])->name('impor');
    });
    Route::get('/audit', [C\SettingsController::class, 'audit'])->name('audit')->middleware('perm:audit.lihat');
});
