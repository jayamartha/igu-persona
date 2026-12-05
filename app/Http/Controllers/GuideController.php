<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRequest;
use App\Models\Attendance;
use App\Models\Contract;
use App\Models\Department;
use App\Models\ImportBatch;
use App\Models\ImportRow;
use App\Models\LeaveRequest;
use App\Models\Location;
use App\Models\OvertimeRequest;
use App\Models\PayrollRun;
use App\Models\Person;
use App\Models\Reimbursement;
use App\Models\Schedule;
use App\Models\User;
use App\Support\Persona;
use Illuminate\Http\Request;

/**
 * Menu Panduan: panduan penggunaan, persiapan data awal, dan persiapan setiap periode payroll.
 * Setiap langkah persiapan menampilkan pemeriksaan langsung dari database (hanya untuk peran yang berwenang).
 */
class GuideController extends Controller
{
    public const IMAGES = ['beranda', 'masuk', 'personel', 'profil', 'organisasi', 'dokumen', 'kontrak', 'kontrak-berkas', 'kontrak-baru',
        'dw-penugasan', 'dw-hari', 'kehadiran', 'jadwal', 'cuti', 'payroll', 'payroll-detail', 'komponen', 'slip', 'surat', 'aset', 'onboarding',
        'kepatuhan', 'persetujuan', 'laporan', 'impor', 'impor-hasil', 'pengaturan', 'bantuan', 'hp-beranda', 'hp-pengajuan', 'pelatihan', 'pelatihan-detail'];

    public function index(Request $r)
    {
        $u = $r->user();
        $tab = in_array($r->query('tab'), ['penggunaan', 'data-awal', 'payroll']) ? $r->query('tab') : 'penggunaan';

        return view('guide.index', [
            'tab' => $tab,
            'help' => collect(config('persona_help'))->except(['saya'])->filter(fn ($h) => ! isset($h['ref'])),
            'setup' => $tab === 'data-awal' ? $this->setupChecks($u) : [],
            'pay' => $tab === 'payroll' ? $this->payrollChecks($u) : null,
        ]);
    }

    /** Menu Peran & Tugas: tugas pokok, fungsi, dan panduan penggunaan per kelompok pengguna. */
    public function roles(Request $r)
    {
        $roles = config('persona_roles');
        $mine = $r->user()->role;
        $active = array_key_exists($r->query('peran'), $roles) ? $r->query('peran') : (array_key_exists($mine, $roles) ? $mine : array_key_first($roles));
        $demo = AuthController::demoAccounts()->groupBy('role');

        return view('guide.roles', compact('roles', 'mine', 'active', 'demo'));
    }

    /** Gambar panduan disajikan lewat rute yang mewajibkan login (berisi data contoh & nama personel). */
    public function image(string $name)
    {
        abort_unless(in_array($name, self::IMAGES, true), 404);
        $p = resource_path("panduan/$name.jpg");
        abort_unless(is_file($p), 404);

        return response()->file($p, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=86400']);
    }

    protected function check(bool $allowed, int $count, string $okText, string $todoText, bool $infoOnly = false): array
    {
        if (! $allowed) {
            return ['state' => 'hidden', 'text' => 'Diperiksa oleh HR/Admin'];
        }
        if ($infoOnly) {
            return ['state' => 'info', 'text' => $okText];
        }

        return $count === 0 ? ['state' => 'ok', 'text' => $okText] : ['state' => 'todo', 'text' => str_replace(':n', number_format($count, 0, ',', '.'), $todoText)];
    }

    protected function setupChecks(User $u): array
    {
        $hr = in_array($u->role, ['hr', 'admin', 'owner']);
        $pay = $u->canDo('hak.lihat');
        $active = fn () => Person::whereIn('status', ['aktif', 'perlu_verifikasi']);
        $staff = fn () => $active()->whereIn('category', ['PKWT', 'PKWTT', 'MAGANG']);
        $today = Persona::today();

        return [
            ['Struktur organisasi & lokasi kerja', 'organisasi', 'organisasi',
                'Pastikan pemberi kerja (badan hukum), departemen, jabatan, dan kepala departemen sudah benar. Isi koordinat dan radius setiap lokasi kerja agar absen GPS dapat memeriksa jarak.',
                ['Buka menu Organisasi dan periksa daftar departemen beserta kepalanya.', 'Pada kartu Lokasi & geofence, klik "Ubah lokasi & geofence": tempel koordinat dari Google Maps atau tekan "Pakai lokasi saya sekarang", atur radius (meter), lalu Simpan.', 'Laporkan perubahan struktur ke admin bila ada departemen baru.'],
                $this->check($hr, Location::whereNull('latitude')->count() + Department::whereNull('head_person_id')->count(),
                    Department::count().' departemen dan '.Location::count().' lokasi siap',
                    ':n lokasi tanpa koordinat atau departemen tanpa kepala')],
            ['Pengguna dan peran', 'pengaturan.index', 'pengaturan',
                'Buat akun untuk setiap pengguna sesuai perannya: HR, Pemilik, Kepala Departemen, Finance, Legal, dan Admin. Kepala departemen wajib ditautkan ke departemennya.',
                ['Admin membuka Pengaturan → "+ Pengguna".', 'Isi nama, email, kata sandi awal, dan peran. Untuk HOD pilih departemennya.', 'Minta setiap pengguna mengganti kata sandi bawaan.', 'Nonaktifkan akun demo sebelum dipakai sungguhan.'],
                $this->check($hr, User::where('role', 'hod')->whereNull('department_id')->count(),
                    User::where('is_active', true)->count().' akun aktif', ':n akun HOD belum ditautkan ke departemen')],
            ['Impor data kontrak dari Excel', 'impor.index', 'impor',
                'Masukkan data kontrak karyawan dan daily worker dari Excel yang sudah ada, sekaligus PDF kontraknya dari berkas ZIP. Setiap baris disimpan bersama nilai aslinya.',
                ['Buka menu Impor Data.', 'Pilih jenis data, berkas Excel, dan ZIP PDF bila ada.', 'Klik "Impor ke staging", lalu buka hasil impor.', 'Catat baris berlatar kuning (perlu koreksi) untuk diperbaiki di langkah berikutnya.'],
                $this->check($hr, ImportBatch::count() === 0 ? 1 : ImportRow::where('status', 'perlu_koreksi')->count(),
                    ImportBatch::count().' batch impor, semua baris valid',
                    ImportBatch::count() === 0 ? 'Belum ada data yang diimpor' : ':n baris impor perlu koreksi')],
            ['Lengkapi data personel', 'personel.index', 'profil',
                'Verifikasi setiap personel hasil impor: kategori hubungan kerja, departemen, jabatan, atasan, NIK, dan kontak. Personel tanpa naskah kontrak tetap berkategori "Belum ditetapkan" sampai naskahnya diperiksa.',
                ['Buka Personel, saring status "perlu verifikasi".', 'Buka profil → "Ubah data" dan lengkapi kolom yang kosong.', 'Tetapkan kategori setelah memeriksa naskah kontrak, bukan dari jadwal.', 'Ubah status menjadi Aktif setelah data diverifikasi.'],
                $this->check($hr, $active()->where('status', 'perlu_verifikasi')->count(),
                    'Semua personel aktif sudah diverifikasi', ':n personel masih perlu verifikasi ('.$active()->where('category', 'BELUM')->count().' belum ditetapkan kategorinya)')],
            ['Unggah naskah kontrak bertanda tangan', 'kontrak.index', 'kontrak-berkas',
                'Setiap kontrak aktif sebaiknya memiliki scan naskah bertanda tangan. Berkas disimpan berversi dengan sidik jari digital, sehingga tidak bisa tertimpa diam-diam.',
                ['Buka Kontrak Kerja, saring status bukti "tanpa scan".', 'Buka kontrak → tab Berkas → kategori "Naskah bertanda tangan" → pilih PDF → Unggah.', 'Ubah status dokumen menjadi "Bertanda tangan" dan isi lokasi arsip fisik.'],
                $this->check($u->canDo('kontrak.lihat'), Contract::active()->where('evidence_status', '!=', 'lengkap')->count(),
                    'Semua kontrak aktif memiliki bukti lengkap', ':n kontrak aktif tanpa scan atau bukti belum lengkap')],
            ['Data payroll karyawan', 'payroll.komponen', 'komponen',
                'Agar gaji dapat dihitung, setiap karyawan bulanan perlu komponen gaji (gaji pokok, tunjangan), status PTKP untuk PPh 21, dan nomor rekening untuk file transfer bank.',
                ['Buka Payroll → "Komponen gaji karyawan" dan periksa nilai per karyawan.', 'Lengkapi status PTKP dan rekening bank di profil personel (Ubah data).', 'Finance memverifikasi tarif BPJS dan tabel TER di Pustaka Peraturan → Aturan aplikasi.'],
                $this->check($pay, $staff()->whereDoesntHave('components')->count() + $staff()->whereNull('ptkp_status')->count() + $staff()->whereNull('bank_account')->count(),
                    'Komponen gaji, PTKP, dan rekening lengkap',
                    $staff()->whereDoesntHave('components')->count().' tanpa komponen gaji · '.$staff()->whereNull('ptkp_status')->count().' tanpa PTKP · '.$staff()->whereNull('bank_account')->count().' tanpa rekening')],
            ['Jadwal shift', 'kehadiran.jadwal', 'jadwal',
                'Kehadiran, keterlambatan, dan lembur dihitung terhadap jadwal. Karyawan tanpa jadwal akan tercatat "tidak ada jadwal" saat absen.',
                ['Buka Jadwal Shift → "Atur jadwal massal".', 'Pilih karyawan (tahan Ctrl untuk banyak), shift, dan rentang tanggal.', 'Klik "Simpan jadwal". Ulangi per departemen atau pola shift.'],
                $this->check($u->canDo('dw.lihat'), $staff()->whereDoesntHave('schedules', fn ($q) => $q->whereBetween('work_date', [$today, $today->addDays(13)]))->count(),
                    'Semua karyawan bulanan punya jadwal 2 minggu ke depan', ':n karyawan belum punya jadwal 2 minggu ke depan')],
            ['Akun ponsel untuk karyawan', 'pengaturan.index', 'hp-beranda',
                'Karyawan dan daily worker memakai aplikasi ponsel untuk absen, melihat jadwal dan slip, serta mengajukan cuti dan lembur. Setiap akun harus ditautkan ke data personelnya.',
                ['Admin membuat akun berperan "Personel" dan memilih personel yang ditautkan.', 'Bagikan alamat aplikasi dan kata sandi awal kepada karyawan.', 'Karyawan memasang aplikasi di layar utama ponsel (petunjuk ada di tab Profil aplikasi ponsel).'],
                $this->check($hr, $active()->whereDoesntHave('user')->count(),
                    'Semua personel aktif sudah punya akun', ':n personel aktif belum punya akun ponsel')],
        ];
    }

    protected function payrollChecks(User $u): array
    {
        $allowed = $u->canDo('hak.lihat');
        $today = Persona::today();
        $period = $today->day > 20 ? $today->addMonthNoOverflow() : $today;
        $cs = $period->startOfMonth()->subMonthNoOverflow()->day(21);
        $ce = $period->startOfMonth()->day(20);
        $range = [$cs->toDateString(), $ce->toDateString()];
        $staff = fn () => Person::whereIn('status', ['aktif', 'perlu_verifikasi'])->whereIn('category', ['PKWT', 'PKWTT', 'MAGANG']);
        $run = PayrollRun::where('period', $period->format('Y-m'))->where('kind', 'reguler')->first();
        $pending = LeaveRequest::where('status', 'menunggu')->count() + OvertimeRequest::where('status', 'menunggu')->count() + AttendanceRequest::where('status', 'menunggu')->count();

        $steps = [
            ['Jadwal lengkap selama periode cut-off', 'kehadiran.jadwal', 'jadwal',
                'Gaji, tunjangan kehadiran, dan prorata dihitung dari jadwal dan absensi tanggal '.Persona::tgl($cs).' s.d. '.Persona::tgl($ce).'.',
                ['Buka Jadwal Shift dan periksa setiap minggu dalam periode cut-off.', 'Isi jadwal yang masih kosong, termasuk hari libur (shift "Libur").'],
                $this->check($allowed, $staff()->whereDoesntHave('schedules', fn ($q) => $q->whereBetween('work_date', $range))->count(),
                    'Semua karyawan bulanan memiliki jadwal di periode ini', ':n karyawan tanpa jadwal di periode ini')],
            ['Selesaikan pengajuan cuti, lembur, dan koreksi', 'persetujuan.index', 'cuti',
                'Pengajuan yang masih menunggu tidak ikut dihitung. Lembur yang belum disetujui tidak dibayar, dan koreksi absen yang belum disetujui tetap memakai data lama.',
                ['Minta kepala departemen membuka Persetujuan dan memutus semua pengajuan.', 'HR memeriksa daftar di Kehadiran → Cuti & Lembur.'],
                $this->check($allowed, $pending, 'Tidak ada pengajuan yang menunggu', ':n pengajuan cuti/lembur/koreksi masih menunggu')],
            ['Tinjau alpa dan absen di luar area', 'kehadiran.rekap', 'kehadiran',
                'Alpa memotong prorata dan tunjangan kehadiran. Pastikan setiap alpa memang benar, bukan lupa absen atau sakit yang belum dicatat.',
                ['Buka Rekap Kehadiran untuk bulan periode.', 'Konfirmasi alpa ke atasan; bila keliru, karyawan mengajukan koreksi dari ponsel.'],
                $this->check($allowed, Attendance::where('status', 'alpa')->whereBetween('work_date', $range)->count(),
                    'Tidak ada alpa di periode ini', ':n catatan alpa di periode ini perlu dikonfirmasi')],
            ['Karyawan masuk dan keluar', 'personel.index', 'profil',
                'Karyawan yang masuk atau kontraknya berakhir di tengah periode dihitung prorata. Pastikan tanggal masuk, tanggal akhir kontrak, dan tindak lanjutnya sudah benar.',
                ['Periksa personel baru: komponen gaji, PTKP, dan rekening.', 'Periksa kontrak yang berakhir: isi "Catat tindak lanjut akhir" dan hitung kompensasi di Hak & Administrasi.'],
                $this->check($allowed, 0, Person::whereBetween('first_join_date', $range)->count().' karyawan masuk · '.Contract::whereBetween('end_date', $range)->count().' kontrak berakhir di periode ini', '', true)],
            ['Komponen gaji, PTKP, dan rekening', 'payroll.komponen', 'komponen',
                'Perubahan gaji pokok atau tunjangan dicatat dengan tanggal efektif sebelum menghitung. Karyawan tanpa rekening tidak masuk file transfer bank.',
                ['Catat kenaikan gaji/tunjangan baru di Komponen gaji karyawan.', 'Lengkapi PTKP (sesuai status per 1 Januari) dan rekening di profil personel.'],
                $this->check($allowed, $staff()->whereDoesntHave('components')->count() + $staff()->whereNull('ptkp_status')->count() + $staff()->whereNull('bank_account')->count(),
                    'Data payroll seluruh karyawan lengkap',
                    $staff()->whereDoesntHave('components')->count().' tanpa komponen · '.$staff()->whereNull('ptkp_status')->count().' tanpa PTKP · '.$staff()->whereNull('bank_account')->count().' tanpa rekening')],
            ['Reimbursement yang sudah disetujui', 'reimburse.index', null,
                'Reimbursement berstatus disetujui dibayarkan bersama payroll berikutnya dan tidak dikenai pajak.',
                ['Finance memutus reimbursement yang masih menunggu.', 'Periksa bukti pengeluaran sebelum menyetujui.'],
                $this->check($allowed, Reimbursement::where('status', 'menunggu')->count(),
                    Reimbursement::where('status', 'disetujui')->count().' reimbursement disetujui siap dibayar', ':n reimbursement masih menunggu keputusan Finance')],
            ['Parameter BPJS dan PPh 21', 'peraturan.aturan', null,
                'Tarif BPJS, batas upah, PTKP, dan tabel TER PPh 21 disimpan sebagai parameter berversi. Setiap payroll menyimpan versi parameter yang dipakai.',
                ['Finance memeriksa perubahan tarif atau batas upah terbaru.', 'Bila ada perubahan, perbarui parameter sebelum menghitung payroll.'],
                $this->check($allowed, 0, 'Versi parameter: '.config('persona_payroll.version').' (wajib diverifikasi Finance sebelum produksi)', '', true)],
            ['Hitung, ajukan, bayar', 'payroll.index', 'payroll-detail',
                'Setelah semua langkah di atas selesai, buat periode payroll, hitung, periksa, lalu ajukan persetujuan HR → Finance → Pemilik.',
                ['Payroll → pilih periode '.$period->locale('id')->translatedFormat('F Y').', jenis Reguler, entitas, tanggal bayar → "Buat periode payroll".', 'Buka periode → "Hitung". Periksa karyawan dengan prorata, lembur besar, atau neto tidak wajar.', '"Ajukan persetujuan" → setelah disetujui, Finance mengunduh "File transfer bank".', 'Setelah transfer, klik "Tandai dibayar & rilis slip". Slip langsung tampil di ponsel karyawan.'],
                $this->check($allowed, 0, $run ? 'Periode '.$run->code.' berstatus '.$run->status : 'Periode '.$period->locale('id')->translatedFormat('F Y').' belum dibuat', '', true)],
        ];

        return ['period' => $period, 'cs' => $cs, 'ce' => $ce, 'run' => $run, 'steps' => $steps];
    }
}
