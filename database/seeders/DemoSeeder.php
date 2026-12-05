<?php

namespace Database\Seeders;

use App\Http\Controllers\ContractController;
use App\Http\Controllers\HrAdminController;
use App\Http\Controllers\PayrollController;
use App\Models\Announcement;
use App\Models\Asset;
use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\AttendanceRequest;
use App\Models\AuditEvent;
use App\Models\Checklist;
use App\Models\ChecklistTemplate;
use App\Models\Contract;
use App\Models\DailyRate;
use App\Models\Department;
use App\Models\Document;
use App\Models\EmployeeComponent;
use App\Models\Employer;
use App\Models\Employment;
use App\Models\Finding;
use App\Models\Holiday;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Letter;
use App\Models\LetterTemplate;
use App\Models\Location;
use App\Models\OvertimeRequest;
use App\Models\Payment;
use App\Models\PayrollComponent;
use App\Models\PayrollRun;
use App\Models\Person;
use App\Models\Placement;
use App\Models\Position;
use App\Models\Reimbursement;
use App\Models\Shift;
use App\Models\Training;
use App\Models\TrainingParticipant;
use App\Models\User;
use App\Models\WorkRequest;
use App\Services\ApprovalService;
use App\Services\AttendanceService;
use App\Services\ComplianceEngine;
use App\Services\DemoPhoto;
use App\Services\DocumentStore;
use App\Services\PayrollCalculator;
use App\Services\ReminderService;
use App\Support\DemoPdf;
use App\Support\Persona;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * DATA CONTOH untuk demo: satu grup usaha fiktif ("Grup Arunika") dengan tiga perusahaan
 * dan satu vendor. Semua nama orang, perusahaan, alamat, dan nomor identitas adalah fiktif.
 * Setiap catatan diberi source = 'contoh' dan perusahaan ditandai "DATA CONTOH" pada catatan,
 * sehingga terhapus seluruhnya oleh perintah persona:produksi.
 */
class DemoSeeder extends Seeder
{
    public const GROUP = 'Grup Arunika';

    protected CarbonImmutable $T;
    /** @var array<string, User> */
    protected array $u = [];
    /** Data per PT: employer, depts, positions, locations, people, users. */
    protected array $pt = [];
    protected array $usedNames = [];
    protected array $seq = [];
    protected int $n = 0;

    protected const MALE = ['Adi', 'Agung', 'Andri', 'Arief', 'Asep', 'Bagus', 'Budi', 'Cecep', 'Dadan', 'Dedi', 'Deni', 'Dimas', 'Eko', 'Fajar', 'Farhan', 'Galih',
        'Gilang', 'Hadi', 'Hari', 'Ilham', 'Iwan', 'Jajang', 'Joko', 'Kurnia', 'Luthfi', 'Maman', 'Nanang', 'Oki', 'Pandu', 'Raka', 'Rendi', 'Rizal', 'Sandi',
        'Taufik', 'Ujang', 'Wahyu', 'Yayan', 'Yogi', 'Zaki', 'Bima', 'Ferry', 'Hendri', 'Irfan', 'Rangga', 'Teguh', 'Wawan'];
    protected const FEMALE = ['Ayu', 'Anisa', 'Citra', 'Dewi', 'Dina', 'Eka', 'Fitri', 'Gita', 'Hana', 'Indah', 'Intan', 'Lina', 'Maya', 'Mega', 'Nia', 'Novi',
        'Putri', 'Rani', 'Rina', 'Sari', 'Siska', 'Tari', 'Tia', 'Vina', 'Wulan', 'Yanti', 'Yuli', 'Zahra', 'Laras', 'Melati', 'Neng', 'Rosa', 'Sinta', 'Tika'];
    protected const LAST = ['Permana', 'Hidayat', 'Saputra', 'Kusuma', 'Rahayu', 'Nugraha', 'Setiadi', 'Gumilar', 'Sulaeman', 'Hermawan', 'Suryana', 'Firmansyah',
        'Ramdani', 'Sopandi', 'Maulana', 'Wijaya', 'Pratama', 'Lestari', 'Anggraeni', 'Handayani', 'Purnama', 'Rachman', 'Kurniasih', 'Santosa', 'Fauzi',
        'Iskandar', 'Mulyadi', 'Sudrajat', 'Wibowo', 'Hakim', 'Kartika', 'Nurhasanah', 'Susanti', 'Ardiansyah', 'Mahendra'];

    protected function rnd(int $a, int $b): int { return mt_rand($a, $b); }

    protected function pick(array $a) { return $a[mt_rand(0, count($a) - 1)]; }

    public function run(): void
    {
        mt_srand(2026);
        $this->T = Persona::today();
        DB::table('settings')->updateOrInsert(['key' => 'group_name'], ['value' => json_encode(self::GROUP), 'description' => 'Nama grup usaha yang tampil di aplikasi', 'updated_at' => now()]);

        foreach ($this->companies() as $code => $spec) {
            $this->company($code, $spec);
        }
        $this->vendor();
        $this->users();
        foreach (array_keys($this->pt) as $code) {
            $this->staffContracts($code);
        }
        $this->contractWorkflows();
        $this->dailyWorkers();
        $this->schedulesAndAttendance();
        $this->leavesAndOvertime();
        $this->payroll();
        $this->trainings();
        $this->hrAdmin();

        Auth::login($this->u['hr']);
        foreach (Contract::where('type', 'PKWT')->active()->get() as $c) {
            app(ContractController::class)->estimateCompensation($c);
        }
        ComplianceEngine::run();
        $this->manualFindings();
        ReminderService::generate();
        ReminderService::dispatch();
        $this->auditSamples();
        Auth::logout();
    }

    // ------------------------------------------------------------------
    // Struktur perusahaan
    // ------------------------------------------------------------------
    /**
     * Struktur demo mengikuti pola grup ritel gaya hidup: perusahaan department store & fashion,
     * perusahaan ritel olahraga, dan perusahaan kafe & restoran; kantor pusat, pusat distribusi,
     * dan gerai di beberapa kota. Mayoritas karyawan staf toko berstatus kontrak (PKWT).
     * Semua nama (grup, PT, gerai, orang) fiktif.
     */
    protected function companies(): array
    {
        $store = fn (array $locs, array $rows) => collect($locs)->flatMap(fn ($l) => array_map(fn ($r) => [$r[0], $r[1], $r[2], $l], $rows))->all();

        return [
            'AMI' => [
                'employer' => ['name' => 'PT Arunika Mode Indonesia', 'short_name' => 'Arunika Mode', 'legal_form' => 'PT', 'city' => 'Jakarta',
                    'address' => 'Jl. Contoh Sudirman Kav. 10, Jakarta Selatan', 'signatory' => 'Direktur Operasional', 'jkk_rate' => 0.24, 'umk' => 5396761,
                    'nik' => '3174', 'npwp' => '01.234.567.8-012.000', 'kind' => 'Department store & fashion'],
                'locations' => [
                    'ho' => ['Kantor Pusat Arunika Mode', 'Jl. Contoh Sudirman Kav. 10, Jakarta Selatan', -6.2297000, 106.8083000, 150],
                    'dc' => ['Pusat Distribusi Cikarang', 'Kawasan industri (contoh), Cikarang', -6.3070000, 107.1530000, 250],
                    'jks' => ['Gerai Arunika Mode – Jakarta Selatan', 'Mal contoh, Jakarta Selatan', -6.2441000, 106.7991000, 120],
                    'bdg' => ['Gerai Arunika Mode – Bandung', 'Mal contoh, Kota Bandung', -6.9175000, 107.6050000, 120],
                    'sby' => ['Gerai Arunika Mode – Surabaya', 'Mal contoh, Surabaya', -7.2905000, 112.7340000, 120],
                ],
                'depts' => [
                    'DIR' => ['Direksi & Umum', [['Direktur Operasional', 'manajemen', 1, 'ho'], ['Sekretaris Direksi', 'staf', 1, 'ho']]],
                    'OPS' => ['Operasional Gerai', array_merge([['Area Manager', 'manajemen', 1, 'ho']],
                        $store(['jks', 'bdg', 'sby'], [['Store Manager', 'supervisor', 1], ['Department Supervisor', 'supervisor', 1], ['Sales Associate', 'staf', 5], ['Kasir', 'staf', 2]]),
                        [['Management Trainee', 'magang', 1, 'jks'], ['Management Trainee', 'magang', 1, 'bdg']])],
                    'VM' => ['Visual Merchandising', [['VM Supervisor', 'supervisor', 1, 'ho'], ['Visual Merchandiser', 'staf', 2, 'ho']]],
                    'MD' => ['Merchandising', [['Merchandising Manager', 'manajemen', 1, 'ho'], ['Buyer', 'staf', 2, 'ho']]],
                    'SCM' => ['Gudang & Distribusi', [['Warehouse Supervisor', 'supervisor', 1, 'dc'], ['Warehouse Staff', 'staf', 5, 'dc'], ['Driver', 'staf', 2, 'dc']]],
                    'HRD' => ['Human Capital', [['Human Capital Manager', 'manajemen', 1, 'ho'], ['Human Capital Officer', 'staf', 2, 'ho']]],
                    'FIN' => ['Keuangan', [['Finance Manager', 'manajemen', 1, 'ho'], ['Accountant', 'staf', 2, 'ho']]],
                ],
                'office' => ['DIR', 'VM', 'MD', 'HRD', 'FIN'], 'store' => ['OPS'], 'rotating' => [],
                'dw' => [['OPS', 'SPG Harian', 8], ['SCM', 'Helper Gudang Harian', 4]],
                'events' => ['Midnight Sale Akhir Tahun', 'Grand Opening Gerai', 'Bazar Ramadan', 'Stock Opname', 'Operasional harian'],
                'users' => ['hr' => ['HRD', 'Human Capital Officer'], 'hod' => 'OPS', 'hod2' => 'SCM', 'staff' => 'Sales Associate'],
                'newHire' => ['OPS', 'Sales Associate', 'jks'], 'sales' => true, 'service' => 0,
            ],
            'AAS' => [
                'employer' => ['name' => 'PT Arunika Aktif Sportindo', 'short_name' => 'Arunika Aktif', 'legal_form' => 'PT', 'city' => 'Jakarta',
                    'address' => 'Jl. Contoh Panjang No. 5, Jakarta Barat', 'signatory' => 'General Manager', 'jkk_rate' => 0.24, 'umk' => 5396761,
                    'nik' => '3173', 'npwp' => '02.345.678.9-031.000', 'kind' => 'Ritel olahraga & outdoor'],
                'locations' => [
                    'ho' => ['Kantor Arunika Aktif', 'Jl. Contoh Panjang No. 5, Jakarta Barat', -6.1767000, 106.7905000, 150],
                    'jkb' => ['Gerai Arunika Aktif – Jakarta Barat', 'Mal contoh, Jakarta Barat', -6.1880000, 106.7390000, 120],
                    'bdg' => ['Gerai Arunika Aktif – Bandung', 'Mal contoh, Kota Bandung', -6.8930000, 107.6100000, 120],
                    'yog' => ['Gerai Arunika Aktif – Yogyakarta', 'Mal contoh, Yogyakarta', -7.7830000, 110.4010000, 120],
                ],
                'depts' => [
                    'DIR' => ['Direksi & Umum', [['General Manager', 'manajemen', 1, 'ho'], ['Admin Umum', 'staf', 1, 'ho']]],
                    'OPS' => ['Operasional Gerai', array_merge([['Area Manager', 'manajemen', 1, 'ho']],
                        $store(['jkb', 'bdg', 'yog'], [['Store Manager', 'supervisor', 1], ['Sales Associate', 'staf', 4], ['Product Specialist', 'staf', 1], ['Kasir', 'staf', 1]]),
                        [['Management Trainee', 'magang', 1, 'jkb']])],
                    'MKT' => ['Marketing & E-Commerce', [['Marketing Manager', 'manajemen', 1, 'ho'], ['E-Commerce Specialist', 'staf', 2, 'ho'], ['Content Creator', 'staf', 1, 'ho']]],
                    'SCM' => ['Inventori', [['Inventory Supervisor', 'supervisor', 1, 'ho'], ['Inventory Staff', 'staf', 3, 'ho']]],
                    'HRD' => ['Human Capital', [['Human Capital Supervisor', 'supervisor', 1, 'ho'], ['Human Capital Admin', 'staf', 1, 'ho']]],
                    'FIN' => ['Keuangan', [['Finance Supervisor', 'supervisor', 1, 'ho'], ['Accountant', 'staf', 1, 'ho']]],
                ],
                'office' => ['DIR', 'MKT', 'SCM', 'HRD', 'FIN'], 'store' => ['OPS'], 'rotating' => [],
                'dw' => [['OPS', 'SPG Harian', 6], ['SCM', 'Helper Stock Opname', 3]],
                'events' => ['Fun Run Komunitas', 'Peluncuran Sepatu Lari', 'Midnight Sale', 'Stock Opname', 'Operasional harian'],
                'users' => ['hr' => ['HRD', null], 'hod' => 'OPS', 'staff' => 'Sales Associate'],
                'newHire' => ['OPS', 'Sales Associate', 'bdg'], 'sales' => true, 'service' => 0,
            ],
            'ABK' => [
                'employer' => ['name' => 'PT Arunika Boga Kafe', 'short_name' => 'Arunika Kafe', 'legal_form' => 'PT', 'city' => 'Jakarta',
                    'address' => 'Jl. Contoh Kemang Raya No. 7, Jakarta Selatan', 'signatory' => 'Direktur Operasional', 'jkk_rate' => 0.54, 'umk' => 5396761,
                    'nik' => '3174', 'npwp' => '03.456.789.0-015.000', 'kind' => 'Kafe & restoran'],
                'locations' => [
                    'ho' => ['Kantor Arunika Kafe', 'Jl. Contoh Kemang Raya No. 7, Jakarta Selatan', -6.2615000, 106.8106000, 150],
                    'ck' => ['Dapur Pusat Tangerang', 'Kawasan pergudangan (contoh), Tangerang', -6.2290000, 106.6540000, 200],
                    'jkp' => ['Kafe Arunika – Jakarta Pusat', 'Gedung perkantoran contoh, Jakarta Pusat', -6.1950000, 106.8230000, 120],
                    'bdg' => ['Kafe Arunika – Bandung Dago', 'Jl. Contoh Dago, Bandung', -6.8853000, 107.6135000, 120],
                    'sby' => ['Kafe Arunika – Surabaya', 'Mal contoh, Surabaya', -7.2650000, 112.7420000, 120],
                ],
                'depts' => [
                    'DIR' => ['Direksi & Umum', [['Direktur Operasional', 'manajemen', 1, 'ho'], ['Admin Umum', 'staf', 1, 'ho']]],
                    'OPS' => ['Operasional Kafe', array_merge([['Area Manager', 'manajemen', 1, 'ho']],
                        $store(['jkp', 'bdg', 'sby'], [['Store Manager', 'supervisor', 1], ['Shift Supervisor', 'supervisor', 1], ['Barista', 'staf', 3], ['Crew Dapur', 'staf', 2], ['Kasir', 'staf', 1]]),
                        [['Trainee Barista', 'magang', 1, 'jkp'], ['Trainee Barista', 'magang', 1, 'sby']])],
                    'CK' => ['Dapur Pusat', [['Head Chef', 'manajemen', 1, 'ck'], ['Cook', 'staf', 4, 'ck'], ['Kitchen Helper', 'staf', 2, 'ck']]],
                    'QA' => ['Quality & Higiene', [['QA Supervisor', 'supervisor', 1, 'ck'], ['QC Staff', 'staf', 1, 'ck']]],
                    'HRD' => ['Human Capital', [['Human Capital Supervisor', 'supervisor', 1, 'ho'], ['Human Capital Admin', 'staf', 1, 'ho']]],
                    'FIN' => ['Keuangan', [['Finance Supervisor', 'supervisor', 1, 'ho'], ['Admin Finance', 'staf', 1, 'ho']]],
                ],
                'office' => ['DIR', 'HRD', 'FIN', 'QA'], 'store' => [], 'rotating' => [],
                'dw' => [['OPS', 'Crew Harian', 6], ['CK', 'Kitchen Helper Harian', 3]],
                'events' => ['Katering Acara Kantor', 'Pop-up Kafe Festival', 'Peluncuran Menu Musiman', 'Operasional harian'],
                'users' => ['hr' => ['HRD', null], 'hod' => 'OPS', 'finance' => 'FIN', 'staff' => 'Barista'],
                'newHire' => ['OPS', 'Barista', 'bdg'], 'sales' => false, 'service' => 300000,
            ],
        ];
    }

    protected function name(string $g): string
    {
        do {
            $n = $this->pick($g === 'L' ? self::MALE : self::FEMALE).' '.$this->pick(self::LAST);
        } while (isset($this->usedNames[$n]));
        $this->usedNames[$n] = true;

        return $n;
    }

    protected function company(string $code, array $spec): void
    {
        $e = $spec['employer'];
        $emp = Employer::create(['code' => $code, 'name' => $e['name'], 'short_name' => $e['short_name'], 'legal_form' => $e['legal_form'], 'city' => $e['city'],
            'address' => $e['address'], 'signatory' => $e['signatory'], 'employee_prefix' => $code, 'contract_code' => 'HRD-'.$code, 'jkk_rate' => $e['jkk_rate'],
            'umk' => $e['umk'], 'npwp' => $e['npwp'], 'bpjs_tk_no' => '1800'.$this->rnd(1000000, 9999999), 'bpjs_kes_no' => '0'.$this->rnd(10000000, 99999999),
            'is_active' => true, 'notes' => 'DATA CONTOH – perusahaan fiktif untuk demo PERSONA. UMK & tarif JKK contoh, perlu verifikasi.']);
        $locs = [];
        foreach ($spec['locations'] as $k => [$n, $addr, $lat, $lng, $r]) {
            $locs[$k] = Location::create(['employer_id' => $emp->id, 'name' => $n, 'address' => $addr, 'latitude' => $lat, 'longitude' => $lng, 'radius_m' => $r]);
        }
        $this->pt[$code] = ['emp' => $emp, 'spec' => $spec, 'locs' => $locs, 'depts' => [], 'people' => [], 'dw' => []];

        $top = null;
        foreach ($spec['depts'] as $dc => [$dname, $positions]) {
            $dept = Department::create(['employer_id' => $emp->id, 'code' => $dc, 'name' => $dname]);
            $this->pt[$code]['depts'][$dc] = $dept;
            $head = null;
            foreach ($positions as $row) {
                [$pname, $lvl, $count] = $row;
                $locKey = $row[3] ?? 'ho';
                $pos = Position::firstOrCreate(['department_id' => $dept->id, 'name' => $pname], ['level' => $lvl === 'magang' ? 'staf' : $lvl]);
                for ($i = 0; $i < $count; $i++) {
                    $p = $this->newPerson($code, $dept, $pos, $lvl, $locs[$locKey]);
                    $head ??= $p;
                    if ($top && $p->id !== $head->id) { $p->update(['supervisor_id' => $head->id]); }
                    $top ??= $p;
                }
            }
            $dept->update(['head_person_id' => $head?->id]);
            // staf gerai melapor ke Store Manager di gerai yang sama
            $inDept = collect($this->pt[$code]['people'])->where('department_id', $dept->id);
            foreach ($inDept->filter(fn ($p) => $p->position->name === 'Store Manager') as $sm) {
                $inDept->where('location_id', $sm->location_id)->where('id', '!=', $sm->id)->each(fn ($p) => $p->update(['supervisor_id' => $sm->id]));
            }
            if ($head && $top && $head->id !== $top->id) { $head->update(['supervisor_id' => $top->id]); }
        }
        // Contoh mutasi antargerai dengan riwayat penempatan
        $ops = $this->pt[$code]['depts']['OPS'];
        $m = collect($this->pt[$code]['people'])->first(fn ($p) => $p->department_id === $ops->id && $p->category === 'PKWT' && $p->position->level === 'staf' && $p->first_join_date->lt('2026-01-01'));
        $sm = $m ? collect($this->pt[$code]['people'])->first(fn ($p) => $p->position->name === 'Store Manager' && $p->location_id !== $m->location_id) : null;
        if ($m && $sm) {
            $from = Location::find($m->location_id)->name;
            $to = Location::find($sm->location_id);
            Placement::create(['person_id' => $m->id, 'employment_id' => $m->employments()->value('id'), 'department_id' => $ops->id, 'position_id' => $m->position_id,
                'effective_date' => '2026-09-01', 'movement' => 'mutasi', 'notes' => "Contoh mutasi antarlokasi: {$from} → {$to->name}", 'source' => 'contoh']);
            $m->update(['location_id' => $to->id, 'supervisor_id' => $sm->id]);
        }
    }

    protected function newPerson(string $code, Department $dept, Position $pos, string $lvl, Location $loc, ?string $cat = null, ?Employer $employer = null): Person
    {
        $this->n++;
        $i = $this->n;
        $emp = $employer ?? $this->pt[$code]['emp'];
        $g = $this->rnd(1, 100) <= 55 ? 'L' : 'P';
        if (preg_match('/Security|Driver|Technician|Engineer|Gardener|Helper Teknik|Lifeguard|Bellboy/i', $pos->name)) { $g = 'L'; }
        $name = $this->name($g);
        $cat ??= match (true) {
            $lvl === 'magang' => 'MAGANG',
            $lvl === 'manajemen' => 'PKWTT',
            $lvl === 'supervisor' => $this->rnd(1, 100) <= 55 ? 'PKWTT' : 'PKWT',
            default => $this->rnd(1, 100) <= 12 ? 'PKWTT' : 'PKWT',
        };
        $join = match ($cat) {
            'MAGANG' => CarbonImmutable::parse('2026-09-15'),
            'PKWTT' => CarbonImmutable::create($this->rnd(2009, 2021), $this->rnd(1, 12), $this->rnd(1, 28)),
            'HARIAN' => CarbonImmutable::parse('2026-05-15'),
            'VENDOR' => CarbonImmutable::create($this->rnd(2024, 2026), $this->rnd(1, 6), 1),
            default => CarbonImmutable::create($this->rnd(2023, 2026), $this->rnd(1, 12), 1),
        };
        if ($join->gt($this->T->subMonths(2)) && $cat === 'PKWT') { $join = $join->subYear(); }
        $prefix = $cat === 'VENDOR' ? 'VND' : $emp->employee_prefix.($cat === 'HARIAN' ? '-D' : '-P');
        $no = $prefix.str_pad(Person::where('employee_no', 'like', $prefix.'%')->count() + 1, 4, '0', STR_PAD_LEFT);
        $nik = $this->pt[$code]['spec']['employer']['nik'].str_pad((string) (100000000000 + $i * 7919), 12, '0', STR_PAD_LEFT);
        $married = $this->rnd(1, 100) <= 55;
        $p = Person::create([
            'employee_no' => $no, 'legal_name' => $name, 'nik' => $nik, 'nik_last4' => substr($nik, -4), 'gender' => $g,
            'birth_place' => $this->pick(['Bandung', 'Cimahi', 'Garut', 'Sumedang', 'Tasikmalaya', 'Cianjur', 'Subang', 'Purwakarta']),
            'birth_date' => CarbonImmutable::create($this->rnd(1975, 2005), $this->rnd(1, 12), $this->rnd(1, 28)),
            'phone' => '0812-'.str_pad((string) $this->rnd(1000, 9999), 4, '0').'-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            'email' => Str::slug($name, '.').'@contoh.example', 'address' => 'Jl. Contoh '.$this->pick(['Melati', 'Kenanga', 'Cempaka', 'Anggrek', 'Mawar', 'Flamboyan']).' No. '.$this->rnd(1, 120).', '.$this->pick(['Bandung', 'Cimahi', 'Lembang', 'Soreang']),
            'emergency_name' => $this->name($g === 'L' ? 'P' : 'L'), 'emergency_phone' => '0813-0000-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT), 'emergency_relation' => $married ? ($g === 'L' ? 'Istri' : 'Suami') : 'Orang tua',
            'first_join_date' => $join, 'category' => $cat, 'status' => 'aktif', 'department_id' => $dept->id, 'position_id' => $pos->id, 'employer_id' => $emp->id,
            'location_id' => $loc->id, 'bank_name' => $this->pick(['BJB', 'BRI', 'BNI', 'Mandiri', 'BCA']), 'bank_account' => (string) $this->rnd(1000000000, 1999999999),
            'npwp' => $cat === 'MAGANG' ? null : '09.'.str_pad((string) $i, 3, '0', STR_PAD_LEFT).'.000.0-424.000', 'bpjs_tk_no' => in_array($cat, ['MAGANG', 'HARIAN']) ? null : '2600'.(1000000 + $i),
            'bpjs_kes_no' => $cat === 'HARIAN' ? null : '0001'.(2000000 + $i), 'ptkp_status' => $married ? 'K/'.$this->rnd(0, 3) : 'TK/0',
            'religion' => $this->rnd(1, 100) <= 88 ? 'Islam' : $this->pick(['Kristen', 'Katolik', 'Hindu', 'Buddha']), 'marital_status' => $married ? 'kawin' : 'belum_kawin',
            'domicile_address' => $this->rnd(1, 4) === 1 ? 'Kos dekat lokasi kerja (contoh)' : null,
            'source' => 'contoh', 'verification_notes' => 'Personel fiktif untuk demonstrasi (DATA CONTOH).',
        ]);
        $e = Employment::create(['person_id' => $p->id, 'employer_id' => $emp->id, 'type' => $cat, 'start_date' => $join, 'status' => 'aktif', 'basis' => 'Data contoh', 'source' => 'contoh']);
        Placement::create(['person_id' => $p->id, 'employment_id' => $e->id, 'department_id' => $dept->id, 'position_id' => $pos->id, 'effective_date' => $join, 'movement' => 'penempatan_awal', 'source' => 'contoh']);

        // dokumen pribadi: pas foto, KTP, BPJS, rekening
        $foto = Document::create(['documentable_type' => Person::class, 'documentable_id' => $p->id, 'person_id' => $p->id, 'category' => 'pas_foto', 'title' => 'Pas foto '.$name,
            'classification' => 'internal', 'released_to_owner' => true, 'source' => 'contoh', 'retention_rule' => 'Masa hubungan kerja + 2 tahun']);
        $fv = DocumentStore::addVersion($foto, DemoPhoto::file($i, $g), ['original_name' => 'pas-foto.jpg', 'reason' => 'Data contoh demo (ilustrasi siluet)']);
        $p->update(['photo_version_id' => $fv->id]);
        if ($cat !== 'VENDOR' && $this->rnd(1, 100) <= 85) {
            $this->attach($p, $p, 'identitas', 'KTP '.$name, ['Nama: '.$name, 'NIK: '.$nik, 'Tempat/Tgl lahir: '.$p->birth_place.', '.$p->birth_date->format('d-m-Y')], 'rahasia');
        }
        if ($p->bpjs_tk_no && $this->rnd(1, 100) <= 60) { $this->attach($p, $p, 'bpjs', 'Kartu BPJS Ketenagakerjaan '.$name, ['No. KPJ: '.$p->bpjs_tk_no]); }
        if ($this->rnd(1, 100) <= 40) { $this->attach($p, $p, 'rekening', 'Buku rekening '.$p->bank_name.' '.$name, ['Bank '.$p->bank_name, 'No. rekening: '.$p->bank_account], 'rahasia', ['released_to_owner' => false]); }

        if ($cat === 'HARIAN') { $this->pt[$code]['dw'][] = $p; } else { $this->pt[$code]['people'][] = $p; }

        return $p;
    }

    protected function vendor(): void
    {
        $ami = $this->pt['AMI'];
        $v = Employer::create(['code' => 'GSN', 'name' => 'PT Garda Satria Nusantara', 'short_name' => 'Garda Satria', 'legal_form' => 'PT', 'is_vendor' => true,
            'host_employer_id' => $ami['emp']->id, 'city' => 'Jakarta', 'address' => 'Jl. Contoh Gatot Subroto No. 300, Jakarta', 'signatory' => 'Direktur', 'employee_prefix' => 'VND',
            'contract_code' => 'GSN', 'is_active' => true, 'notes' => 'DATA CONTOH – vendor jasa keamanan fiktif. Tenaga vendor tidak otomatis dianggap karyawan langsung PT yang dilayani.']);
        $ops = $ami['depts']['OPS'];
        $pos = Position::create(['department_id' => $ops->id, 'name' => 'Security Guard', 'level' => 'staf']);
        foreach (['jks', 'jks', 'bdg', 'sby'] as $i => $lk) {
            $p = $this->newPerson('AMI', $ops, $pos, 'staf', $ami['locs'][$lk], 'VENDOR', $v);
            $p->update(['supervisor_id' => $ops->head_person_id]);
            Contract::create(['number' => 'GSN/SEC/2026/'.str_pad($i + 1, 3, '0', STR_PAD_LEFT), 'person_id' => $p->id, 'employment_id' => $p->employments()->value('id'), 'employer_id' => $v->id,
                'type' => 'VENDOR', 'job_title' => 'Security Guard', 'department_id' => $ops->id, 'start_date' => $p->first_join_date, 'end_date' => '2027-06-30', 'effective_date' => $p->first_join_date,
                'document_status' => 'bertanda_tangan', 'evidence_status' => 'belum_lengkap', 'registration_status' => 'tidak_wajib', 'source' => 'contoh',
                'completion_basis' => 'Mengikuti kontrak jasa keamanan gerai dengan PT Arunika Mode Indonesia', 'verification_notes' => 'Penugasan dari vendor; pemberi kerja adalah vendor.']);
            if ($i === 0) { $this->attach($p, $p, 'sertifikat', 'Sertifikat Gada Pratama - '.$p->legal_name, ['Berlaku s.d. 15-11-2026'], 'internal', ['expires_on' => '2026-11-15']); }
        }
    }

    /** Lokasi kerja yang paling banyak dipakai personel departemen (gerai/gudang), untuk pekerja harian. */
    protected function deptLocations(string $code, string $dc): array
    {
        $ids = collect($this->pt[$code]['people'])->where('department_id', $this->pt[$code]['depts'][$dc]->id)->pluck('location_id')->unique()->values();
        $ho = $this->pt[$code]['locs']['ho']->id;
        $ids = $ids->count() > 1 ? $ids->reject(fn ($id) => $id === $ho)->values() : $ids;

        return Location::whereIn('id', $ids->all() ?: [$ho])->get()->all();
    }

    protected function headOf(string $code, string $dept): ?Person
    {
        return Person::find($this->pt[$code]['depts'][$dept]->head_person_id);
    }

    protected function firstWith(string $code, string $position, ?string $cat = null): ?Person
    {
        return collect($this->pt[$code]['people'])->first(fn ($p) => $p->position?->name === $position && (! $cat || $p->category === $cat));
    }

    protected const LABEL = ['AMI' => ['mode', 'Arunika Mode'], 'AAS' => ['aktif', 'Arunika Aktif'], 'ABK' => ['kafe', 'Arunika Kafe']];

    protected function users(): void
    {
        $mk = function ($k, $name, $email, $role, ?Person $person = null, ?string $pt = null, ?string $dept = null) {
            $this->u[$k] = User::create(['name' => $name, 'email' => $email.'@'.config('persona.demo_domain'), 'password' => 'password', 'role' => $role,
                'person_id' => $person?->id, 'employer_id' => $pt ? $this->pt[$pt]['emp']->id : null,
                'department_id' => $dept ? $this->pt[$pt]['depts'][$dept]->id : null, 'is_active' => true]);
        };
        // tingkat grup (semua PT)
        $mk('admin', 'Administrator Sistem', 'admin', 'admin');
        $mk('owner', 'Direksi '.self::GROUP, 'direksi', 'owner');
        $hrm = $this->headOf('AMI', 'HRD');
        $mk('hr', $hrm->legal_name.' (HR Grup)', 'hr', 'hr', $hrm);
        $fin = $this->headOf('AMI', 'FIN');
        $mk('finance', $fin->legal_name.' (Finance Grup)', 'finance', 'finance', $fin);
        $mk('legal', 'Tim Legal & Compliance Grup', 'legal', 'legal');
        // per PT
        foreach (self::LABEL as $code => [$slug, $label]) {
            $u = $this->pt[$code]['spec']['users'];
            [$hrDept, $hrPos] = $u['hr'];
            $p = $hrPos ? $this->firstWith($code, $hrPos) : $this->headOf($code, $hrDept);
            $mk('hr.'.$code, $p->legal_name." (HR {$label})", 'hr.'.$slug, 'hr', $p, $code);
            $p = $this->headOf($code, $u['hod']);
            $mk('hod.'.$code, $p->legal_name.' (Kepala '.$this->pt[$code]['depts'][$u['hod']]->name." {$label})", 'hod.'.$slug, 'hod', $p, $code, $u['hod']);
            if ($d2 = $u['hod2'] ?? null) {
                $p = $this->headOf($code, $d2);
                $mk('hod2.'.$code, $p->legal_name.' (Kepala '.$this->pt[$code]['depts'][$d2]->name." {$label})", 'hod.gudang.'.$slug, 'hod', $p, $code, $d2);
            }
            if ($fd = $u['finance'] ?? null) {
                $p = $this->headOf($code, $fd);
                $mk('finance.'.$code, $p->legal_name." (Finance {$label})", 'finance.'.$slug, 'finance', $p, $code);
            }
            $p = $this->firstWith($code, $u['staff'], 'PKWT') ?? $this->firstWith($code, $u['staff']);
            $mk('staff.'.$code, $p->legal_name, 'staf.'.$slug, 'personel', $p, $code);
        }
    }

    // ------------------------------------------------------------------
    // Kontrak staf
    // ------------------------------------------------------------------
    protected function number(string $code, CarbonImmutable $start, string $kind = 'KK'): string
    {
        $y = $start->year;
        $this->seq[$code][$kind][$y] = ($this->seq[$code][$kind][$y] ?? 0) + 1;

        return $this->seq[$code][$kind][$y].'/'.$kind.'/HRD-'.$code.'/'.Persona::roman($start->month).'/'.$y;
    }

    protected function staffContracts(string $code): void
    {
        $emp = $this->pt[$code]['emp'];
        $hr = $this->u['hr.'.$code];
        $pkwt = collect($this->pt[$code]['people'])->where('category', 'PKWT')->values();
        $soon = $pkwt->slice(1, 4)->pluck('id')->all();        // berakhir ≤ 30 hari
        $expired = $pkwt->slice(6, 1)->pluck('id')->all();     // sudah lewat, belum ditindaklanjuti
        $veteran = $pkwt->slice(8, 1)->pluck('id')->all();     // masuk 2014 masih PKWT → temuan PAT 01
        foreach ($this->pt[$code]['people'] as $idx => $p) {
            $empl = $p->employments()->first();
            $base = ['person_id' => $p->id, 'employment_id' => $empl->id, 'employer_id' => $emp->id, 'job_title' => $p->position->name, 'department_id' => $p->department_id,
                'source' => 'contoh', 'archive_building' => 'Kantor '.$emp->short_name, 'archive_room' => 'Ruang HRD', 'archive_custodian' => 'HR Officer'];
            if ($p->category === 'PKWTT') {
                $s = CarbonImmutable::parse($p->first_join_date);
                $lengkap = $this->rnd(1, 100) <= 75;
                $c = Contract::create($base + ['number' => $this->number($code, $s), 'type' => 'PKWTT', 'drafted_date' => $s->subDays(10), 'signed_date' => $s->subDays(4), 'effective_date' => $s,
                    'start_date' => $s, 'completion_basis' => 'Tidak ditentukan (PKWTT)', 'document_status' => 'bertanda_tangan', 'evidence_status' => $lengkap ? 'lengkap' : 'tanpa_scan',
                    'registration_status' => 'tidak_wajib', 'archive_cabinet' => 'Lemari PKWTT', 'archive_folder' => 'Map '.$p->department->name, 'rule_version' => 'PAT-2026.1']);
                if ($lengkap) { $this->attach($p, $c, 'naskah_ttd', 'PKWTT '.$p->legal_name, ['Nomor: '.$c->number, 'Jabatan: '.$c->job_title, 'Mulai: '.$s->format('d-m-Y'), 'Jangka waktu: tidak tertentu'], 'rahasia'); }
                continue;
            }
            if ($p->category === 'MAGANG') {
                $c = Contract::create($base + ['number' => 'MG-'.str_pad((string) $p->id, 3, '0', STR_PAD_LEFT).'/HRD-'.$code.'/IX/2026', 'type' => 'MAGANG', 'start_date' => '2026-09-15', 'end_date' => '2026-12-14',
                    'effective_date' => '2026-09-15', 'signed_date' => '2026-09-10', 'document_status' => 'bertanda_tangan', 'evidence_status' => 'lengkap', 'registration_status' => 'tidak_wajib',
                    'completion_basis' => 'Perjanjian pemagangan dengan SMK Pariwisata (contoh)']);
                $this->attach($p, $c, 'naskah_ttd', 'Perjanjian pemagangan '.$p->legal_name, ['Pemagangan 15-09-2026 s.d. 14-12-2026', 'Lembaga: SMK Pariwisata (contoh)']);
                continue;
            }
            // PKWT: rangkaian kontrak dihitung mundur dari tanggal akhir kontrak berjalan
            if (in_array($p->id, $veteran)) {
                $p->update(['first_join_date' => '2014-03-01']);
                $empl->update(['start_date' => '2014-03-01']);
            }
            $join = CarbonImmutable::parse($p->fresh()->first_join_date);
            $end = match (true) {
                in_array($p->id, $soon) => $this->T->addDays([5, 12, 21, 28][array_search($p->id, $soon)]),
                in_array($p->id, $expired) => $this->T->subDays(4),
                default => $this->T->addDays($this->rnd(40, 330)),
            };
            $months = $join->gt('2026-01-01') ? 6 : 12;
            $periods = [];
            while (true) {
                $start = $end->subMonths($months)->addDay();
                if ($start->lte($join)) { $periods[] = [$join, $end]; break; }
                $periods[] = [$start, $end];
                $end = $start->subDay();
            }
            $periods = array_reverse(array_slice($periods, 0, 3));
            $prev = null;
            foreach ($periods as $k => [$s, $e]) {
                $last = $k === count($periods) - 1;
                $ev = $last ? ($this->rnd(1, 100) <= 65 ? 'lengkap' : ($this->rnd(0, 1) ? 'tanpa_scan' : 'belum_lengkap')) : 'lengkap';
                $reg = $last && $this->rnd(1, 100) <= 25 ? 'belum' : 'tercatat';
                $c = Contract::create($base + ['number' => $this->number($code, $s), 'type' => 'PKWT', 'drafted_date' => $s->subDays(14), 'signed_date' => $ev === 'tanpa_scan' ? null : $s->subDays(3),
                    'effective_date' => $s, 'start_date' => $s, 'end_date' => $e, 'document_status' => 'bertanda_tangan', 'evidence_status' => $ev,
                    'registration_status' => $reg, 'registration_ref' => $reg === 'tercatat' ? 'Disnaker/PKWT/'.$s->year.'/'.$this->rnd(1000, 9999) : null,
                    'registration_due' => $reg === 'belum' ? $s->addDays(3) : null, 'parent_contract_id' => $prev?->id, 'sequence' => count($periods) > 1 ? $k + 1 : 1,
                    'closure_status' => $last ? null : 'diperpanjang', 'reviewer_id' => $last ? $hr->id : null, 'archive_cabinet' => 'Lemari PKWT', 'archive_folder' => 'Map '.$p->department->name,
                    'rule_version' => 'PAT-'.$s->year.'.1', 'created_by' => $hr->id,
                    'next_action' => $ev === 'tanpa_scan' ? 'Unggah scan kontrak bertanda tangan' : ($reg === 'belum' ? 'Catatkan ke Disnaker' : null)]);
                if ($last && $ev !== 'tanpa_scan') {
                    $this->attach($p, $c, 'naskah_ttd', 'PKWT '.$p->legal_name.' '.$s->format('Y'), ['Nomor: '.$c->number, 'Jabatan: '.$c->job_title, 'Periode: '.$s->format('d-m-Y').' s.d. '.$e->format('d-m-Y')], 'rahasia');
                    if ($ev === 'lengkap') { $this->attach($p, $c, 'bukti_serah_terima', 'Tanda terima salinan PKWT - '.$p->legal_name, ['Salinan diterima pekerja '.$s->subDays(3)->format('d-m-Y')], 'rahasia'); }
                }
                $prev = $c;
            }
            $empl->update(['end_date' => $prev->end_date]);
        }
    }

    protected function contractWorkflows(): void
    {
        foreach (array_keys(self::LABEL) as $code) {
            $emp = $this->pt[$code]['emp'];
            $hr = $this->u['hr.'.$code];
            $hod = $this->u['hod.'.$code];
            // perpanjangan dalam persetujuan untuk kontrak yang segera berakhir
            $c = Contract::where('employer_id', $emp->id)->where('type', 'PKWT')->active()->whereBetween('end_date', [$this->T, $this->T->addDays(14)])->orderBy('end_date')->first();
            if ($c) {
                $s = CarbonImmutable::parse($c->end_date)->addDay();
                $p = $c->person;
                $new = Contract::create(['number' => $this->number($code, CarbonImmutable::parse($s)), 'person_id' => $p->id, 'employment_id' => $c->employment_id, 'employer_id' => $emp->id, 'type' => 'PKWT',
                    'job_title' => $c->job_title, 'department_id' => $c->department_id, 'drafted_date' => $this->T->subDays(6), 'start_date' => $s, 'end_date' => $s->addYear()->subDay(), 'effective_date' => $s,
                    'document_status' => 'diperiksa', 'evidence_status' => 'tanpa_scan', 'registration_status' => 'belum', 'registration_due' => $s->addDays(3), 'parent_contract_id' => $c->id,
                    'sequence' => ($c->sequence ?: 1) + 1, 'source' => 'contoh', 'archive_building' => $c->archive_building, 'archive_room' => $c->archive_room, 'archive_cabinet' => $c->archive_cabinet, 'archive_folder' => $c->archive_folder, 'archive_custodian' => $c->archive_custodian, 'rule_version' => 'PAT-2026.1', 'next_action' => 'Menunggu pemeriksaan Legal', 'created_by' => $hr->id]);
                $this->attach($p, $new, 'draf', 'Draf perpanjangan PKWT '.$p->legal_name, ['Draf perpanjangan', 'Periode '.$s->format('d-m-Y').' s.d. '.$s->addYear()->subDay()->format('d-m-Y')], 'rahasia', ['released_to_owner' => false]);
                Auth::login($hr);
                $a = ApprovalService::open('perpanjangan', $new, "Perpanjangan {$p->legal_name} ({$new->number})", ['nomor' => $new->number, 'jenis' => 'PKWT', 'mulai' => $s->toDateString()], $hr);
                $a->steps()->where('step_no', 1)->update(['approver_id' => $hod->id, 'decision' => 'disetujui', 'note' => 'Kinerja baik, layak diperpanjang (evaluasi HOD).', 'decided_at' => $this->T->subDays(3)->setTime(10, 15)]);
                $a->update(['current_step' => 2]);
            }
            if ($code === 'ABK') { continue; }
            // karyawan baru: kontrak sudah disetujui, menunggu tanda tangan
            [$ndc, $npos, $nloc] = $this->pt[$code]['spec']['newHire'];
            $dept = $this->pt[$code]['depts'][$ndc];
            $pos = Position::where('department_id', $dept->id)->where('name', $npos)->first();
            $p = $this->newPerson($code, $dept, $pos, 'staf', $this->pt[$code]['locs'][$nloc], 'PKWT');
            $join = $this->T->subDays(5);
            $p->update(['first_join_date' => $join, 'supervisor_id' => $dept->head_person_id]);
            $p->employments()->update(['start_date' => $join]);
            $p->placements()->update(['effective_date' => $join]);
            $cb = Contract::create(['number' => $this->number($code, $join), 'person_id' => $p->id, 'employment_id' => $p->employments()->value('id'), 'employer_id' => $emp->id, 'type' => 'PKWT',
                'job_title' => $npos, 'department_id' => $dept->id, 'drafted_date' => $this->T->subDays(15), 'start_date' => $join, 'end_date' => $join->addMonths(6)->subDay(), 'effective_date' => $join,
                'has_probation_clause' => $code === 'AMI', 'document_status' => 'menunggu_ttd', 'evidence_status' => 'tanpa_scan', 'registration_status' => 'belum', 'registration_due' => $join->addDays(3),
                'source' => 'contoh', 'rule_version' => 'PAT-2026.1', 'next_action' => 'Tanda tangan para pihak & unggah scan', 'created_by' => $hr->id,
                'verification_notes' => $code === 'AMI' ? 'Draf dari template lama memuat klausul masa percobaan 3 bulan – ditandai untuk penelaahan (PAT 02).' : null]);
            $a = ApprovalService::open('kontrak_baru', $cb, "Kontrak baru {$p->legal_name} ({$cb->number})", ['nomor' => $cb->number, 'jenis' => 'PKWT', 'jabatan' => $npos], $hr);
            foreach ([[1, $hod, 'Tambahan tenaga untuk musim belanja akhir tahun.'], [2, $this->u['legal'], 'Disetujui dengan catatan: periksa klausul sebelum ditandatangani.'], [3, $this->u['owner'], 'Setuju.']] as [$s, $usr, $note]) {
                $a->steps()->where('step_no', $s)->update(['approver_id' => $usr->id, 'decision' => 'disetujui', 'note' => $note, 'decided_at' => $this->T->subDays(14 - $s * 2)->setTime(9 + $s, 0)]);
            }
            $a->update(['status' => 'disetujui', 'current_step' => 3]);
            $this->pt[$code]['newHire'] = $p;
        }
        Auth::logout();
    }

    // ------------------------------------------------------------------
    // Pekerja harian
    // ------------------------------------------------------------------
    protected function dailyWorkers(): void
    {
        DailyRate::create(['amount' => 125000, 'effective_from' => '2026-05-01', 'effective_to' => '2026-10-31', 'notes' => 'Tarif umum grup (contoh)']);
        DailyRate::create(['amount' => 135000, 'effective_from' => '2026-11-01', 'notes' => 'Tarif umum grup baru (contoh) – tidak menimpa penugasan lama']);
        $skills = ['Banquet service & set-up', 'Steward, pencucian peralatan', 'Housekeeping kamar & public area', 'Teknik dasar, listrik', 'Pemandu kegiatan luar ruang', 'Kitchen helper', 'Bongkar muat & distribusi', 'Laundry'];
        $start = CarbonImmutable::parse('2026-08-17');
        $endA = $this->T->addDays(14);
        foreach ($this->pt as $code => $pt) {
            $hr = $this->u['hr.'.$code];
            $hod = $this->u['hod.'.$code];
            $mainDept = $pt['spec']['dw'][0][0];
            DailyRate::create(['department_id' => $pt['depts'][$mainDept]->id, 'amount' => 135000, 'effective_from' => '2026-05-01', 'effective_to' => '2026-10-31', 'notes' => 'Tarif '.$pt['depts'][$mainDept]->name.' '.$code.' (contoh)']);
            DailyRate::create(['department_id' => $pt['depts'][$mainDept]->id, 'amount' => 145000, 'effective_from' => '2026-11-01', 'notes' => 'Tarif '.$pt['depts'][$mainDept]->name.' '.$code.' (contoh)']);
            foreach ($pt['spec']['dw'] as [$dc, $role, $count]) {
                $dept = $pt['depts'][$dc];
                $pos = Position::firstOrCreate(['department_id' => $dept->id, 'name' => $role], ['level' => 'staf']);
                for ($i = 0; $i < $count; $i++) {
                    $locs = $this->deptLocations($code, $dc);
                    $p = $this->newPerson($code, $dept, $pos, 'staf', $locs[$i % count($locs)], 'HARIAN');
                    $p->update(['skills' => $skills[$this->rnd(0, count($skills) - 1)], 'availability' => $this->rnd(1, 8) === 1 ? 'terbatas' : 'tersedia',
                        'experience' => $this->rnd(1, 5).' tahun sebagai tenaga harian (contoh)', 'supervisor_id' => $dept->head_person_id]);
                }
            }
            $people = $this->pt[$code]['dw'];
            foreach ($people as $k => $p) {
                $empl = $p->employments()->first();
                $prev = null;
                $periods = [['2026-05-15', '2026-08-14'], ['2026-08-15', '2026-11-14'], ['2026-11-15', '2027-02-14']];
                $notRenewed = $k === count($people) - 1;
                if ($notRenewed) { array_pop($periods); }
                foreach ($periods as $j => [$s, $e]) {
                    $sd = CarbonImmutable::parse($s);
                    $last = $j === count($periods) - 1;
                    $c = Contract::create(['number' => $this->number($code, $sd, 'DW'), 'person_id' => $p->id, 'employment_id' => $empl->id, 'employer_id' => $pt['emp']->id, 'type' => 'HARIAN',
                        'job_title' => $p->position->name, 'department_id' => $p->department_id, 'start_date' => $s, 'end_date' => $e, 'effective_date' => $s, 'signed_date' => $sd->subDays(2),
                        'max_days_per_month' => 21, 'wage_min' => $sd->gte('2026-11-01') ? 135000 : 125000, 'wage_max' => 145000, 'document_status' => 'bertanda_tangan',
                        'evidence_status' => $last ? 'belum_lengkap' : 'lengkap', 'registration_status' => 'tidak_wajib', 'parent_contract_id' => $prev?->id, 'sequence' => $j + 1,
                        'closure_status' => $last ? null : 'diperpanjang', 'source' => 'contoh', 'rule_version' => 'DW-2026.1', 'reviewer_id' => $last ? $hr->id : null,
                        'archive_building' => 'Kantor '.$pt['emp']->short_name, 'archive_room' => 'Ruang HRD', 'archive_cabinet' => 'Lemari Arsip DW', 'archive_folder' => 'Map DW '.Persona::roman($sd->month).' '.$sd->year]);
                    if ($last) { $this->attach($p, $c, 'naskah_ttd', 'Perjanjian harian '.$p->legal_name.' '.Persona::roman($sd->month).'/'.$sd->year, ['Nomor: '.$c->number, "Periode: $s s.d. $e", 'Paling banyak 21 hari dalam sebulan'], 'rahasia'); }
                    $prev = $c;
                }
                $empl->update(['end_date' => $prev->end_date]);
            }

            if ($code === 'AMI') {
                $this->u['dw.AMI'] = User::create(['name' => $people[1]->legal_name.' (Pekerja harian)', 'email' => 'harian.mode@'.config('persona.demo_domain'), 'password' => 'password',
                    'role' => 'personel', 'person_id' => $people[1]->id, 'employer_id' => $pt['emp']->id, 'is_active' => true]);
            }

            // penugasan harian
            $heavy = $code === 'AMI' ? [$people[0]->id] : [];
            $near = [$people[1]->id];
            $depts = collect($pt['spec']['dw'])->pluck(0)->unique()->values()->all();
            $rows = [];
            foreach ($people as $p) {
                $contracts = Contract::where('person_id', $p->id)->orderBy('start_date')->get();
                $homeCode = collect($pt['depts'])->search(fn ($d) => $d->id === $p->department_id);
                for ($m = $start->startOfMonth(); $m->lte($endA); $m = $m->addMonth()) {
                    $target = in_array($p->id, $near) && $m->format('Y-m') === $this->T->format('Y-m') ? 18 : $this->rnd(6, 16);
                    $days = collect(range(1, $m->daysInMonth))->shuffle()->take($target);
                    if (in_array($p->id, $heavy)) { $days = collect(range(1, min(26, $m->daysInMonth)))->reject(fn ($x) => $x % 7 === 0); }
                    foreach ($days as $dd) {
                        $date = $m->day($dd);
                        if ($date->lt($start) || $date->gt($endA)) { continue; }
                        $c = $contracts->first(fn ($c) => $c->start_date->lte($date) && (! $c->end_date || $c->end_date->gte($date)));
                        if (! $c) { continue; }
                        $dc = $this->rnd(1, 10) <= 8 ? $homeCode : $this->pick($depts);
                        $past = $date->lt($this->T);
                        $isToday = $date->isSameDay($this->T);
                        $absent = $past && ! in_array($p->id, $heavy) && $this->rnd(1, 40) === 1;
                        $sh = $this->pick(['pagi', 'pagi', 'siang', 'malam']);
                        [$st, $et] = ['pagi' => ['07:00', '15:00'], 'siang' => ['15:00', '23:00'], 'malam' => ['23:00', '07:00']][$sh];
                        $rows[] = ['person_id' => $p->id, 'contract_id' => $c->id, 'employer_id' => $c->employer_id, 'department_id' => $pt['depts'][$dc]->id, 'work_date' => $date->toDateString(),
                            'shift' => $sh, 'start_time' => $st, 'end_time' => $et, 'role' => $p->position->name, 'event_name' => $this->pick($pt['spec']['events']),
                            'rate' => ($dc === $mainDept ? 145000 : 135000) - ($date->lt('2026-11-01') ? 10000 : 0),
                            'status' => $past ? ($absent ? 'tidak_hadir' : 'hadir') : ($isToday || $this->rnd(0, 1) ? 'diterima' : 'terjadwal'),
                            'attendance_status' => $past ? ($absent ? 'tidak_hadir' : 'hadir') : null, 'verified_at' => $past ? $date->setTime(16, 0)->toDateTimeString() : null,
                            'verified_by' => $past ? $hod->id : null, 'check_in' => $past && ! $absent ? substr($st, 0, 3).'5'.$this->rnd(0, 9) : null,
                            'check_out' => $past && ! $absent ? substr($et, 0, 3).'0'.$this->rnd(0, 9) : null, 'supervisor_name' => 'Supervisor '.$pt['depts'][$dc]->name,
                            'source' => 'contoh', 'created_at' => now(), 'updated_at' => now()];
                    }
                }
            }
            foreach (array_chunk($rows, 500) as $chunk) { DB::table('assignments')->insert($chunk); }

            // kebutuhan tenaga
            $events = $pt['spec']['events'];
            foreach ([[$mainDept, $events[0], $this->T->addDays(9), 'pagi', 10, 'diajukan'], [$mainDept, $events[1], $this->T->addDays(3), 'pagi', 6, 'disetujui'],
                [$depts[1] ?? $mainDept, $events[2], $this->T->subDays(10), 'pagi', 4, 'selesai']] as $i => [$dc, $ev, $dt, $sh, $hc, $st]) {
                $w = WorkRequest::create(['code' => 'KTN-'.$code.'-'.$dt->format('ym').'-'.str_pad($i + 1, 3, '0', STR_PAD_LEFT), 'department_id' => $pt['depts'][$dc]->id, 'event_name' => $ev, 'work_date' => $dt,
                    'shift' => $sh, 'role' => 'Tenaga harian', 'headcount' => $hc, 'budget' => $hc * 145000, 'status' => $st, 'requested_by' => $hod->id, 'notes' => 'Data contoh']);
                Assignment::where('employer_id', $pt['emp']->id)->where('event_name', $ev)->whereDate('work_date', $dt)->update(['work_request_id' => $w->id]);
                if ($st === 'diajukan') {
                    ApprovalService::open('kebutuhan_tenaga', $w, "Kebutuhan {$hc} tenaga harian – {$ev} ({$pt['emp']->short_name})", ['tanggal' => $dt->toDateString(), 'jumlah' => $hc, 'anggaran' => $hc * 145000], $hod);
                }
            }

            // pembayaran upah harian
            $byPerson = Assignment::where('employer_id', $pt['emp']->id)->where('attendance_status', 'hadir')->where('work_date', '<', '2026-11-01')->get()
                ->groupBy(fn ($a) => $a->person_id.'|'.$a->work_date->format('Y-m'));
            $n = 0;
            foreach ($byPerson as $key => $items) {
                [$pid, $ym] = explode('|', $key);
                $n++;
                $pay = Payment::create(['code' => 'PAY-'.$code.'-'.str_replace('-', '', substr($ym, 2)).'-'.str_pad($n, 4, '0', STR_PAD_LEFT), 'person_id' => $pid,
                    'period_label' => CarbonImmutable::parse($ym.'-01')->locale('id')->translatedFormat('F Y'), 'period_start' => $items->min('work_date'), 'period_end' => $items->max('work_date'),
                    'gross_amount' => $items->sum('rate'), 'paid_amount' => $items->sum('rate'), 'status' => 'dibayar', 'method' => 'transfer',
                    'paid_at' => CarbonImmutable::parse($ym.'-01')->endOfMonth()->addDays(5), 'prepared_by' => $hr->id, 'approved_by' => $this->u['finance']->id, 'source' => 'contoh']);
                foreach ($items as $a) { $pay->items()->create(['assignment_id' => $a->id, 'amount' => $a->rate]); }
            }
            Auth::login($hr);
            foreach (array_slice($people, 0, 3) as $i => $p) {
                $items = Assignment::where('person_id', $p->id)->where('attendance_status', 'hadir')->whereDoesntHave('paymentItem')->where('work_date', '<=', '2026-11-15')->get();
                if ($items->isEmpty()) { continue; }
                $pay = Payment::create(['code' => 'PAY-'.$code.'-2611-'.str_pad((string) (900 + $i), 4, '0', STR_PAD_LEFT), 'person_id' => $p->id, 'period_label' => '1 – 15 November 2026',
                    'period_start' => $items->min('work_date'), 'period_end' => $items->max('work_date'), 'gross_amount' => $items->sum('rate'),
                    'paid_amount' => $i === 2 ? (int) ($items->sum('rate') / 2) : 0, 'status' => ['diajukan', 'disetujui', 'dibayar_sebagian'][$i], 'prepared_by' => $hr->id,
                    'approved_by' => $i ? $this->u['finance']->id : null, 'method' => $i === 2 ? 'transfer' : null, 'paid_at' => $i === 2 ? $this->T->subDays(3) : null, 'source' => 'contoh',
                    'notes' => $i === 2 ? 'Pembayaran parsial – sisa menunggu konfirmasi kehadiran' : null]);
                foreach ($items as $a) { $pay->items()->create(['assignment_id' => $a->id, 'amount' => $a->rate]); }
                if ($i === 0) { ApprovalService::open('pembayaran', $pay, "Pembayaran upah harian {$p->legal_name} 1–15 Nov 2026", ['jumlah' => $pay->gross_amount, 'hari' => $items->count()], $hr); }
            }
            Auth::logout();
        }
    }

    // ------------------------------------------------------------------
    // Jadwal & kehadiran (GPS di lokasi kerja masing-masing PT)
    // ------------------------------------------------------------------
    protected function schedulesAndAttendance(): void
    {
        $shifts = Shift::all()->keyBy('code');
        $holidays = Holiday::pluck('date')->map(fn ($d) => $d->toDateString())->all();
        $from = CarbonImmutable::parse('2026-08-21');
        $to = $this->T->addDays(13);
        $nowH = 15;
        $demo = collect($this->u)->filter(fn ($u) => $u->role === 'personel')->pluck('person_id')->all();
        $locs = Location::all()->keyBy('id');
        foreach ($this->pt as $code => $pt) {
            $staff = Person::with('position', 'department')->where('employer_id', $pt['emp']->id)->whereNotIn('category', ['HARIAN'])->get()
                ->merge(Person::with('position', 'department')->where('category', 'VENDOR')->whereIn('department_id', collect($pt['depts'])->pluck('id'))->get());
            $sched = [];
            $att = [];
            foreach ($staff as $idx => $p) {
                $loc = $locs[$p->location_id];
                $dc = $p->department?->code;
                $office = in_array($dc, $pt['spec']['office']) || $p->position?->level === 'manajemen';
                $rot = in_array($dc, $pt['spec']['rotating']);
                $storeShift = in_array($dc, $pt['spec']['store']);
                $start = $p->first_join_date && $p->first_join_date->gt($from) ? CarbonImmutable::parse($p->first_join_date) : $from;
                $isDemo = in_array($p->id, $demo);
                for ($d = $start; $d->lte($to); $d = $d->addDay()) {
                    if ($office) {
                        $code2 = $d->isSunday() || ($d->isSaturday() && $idx % 2) ? 'L' : 'N';
                    } elseif ($rot) {
                        $cycle = (intdiv((int) $from->diffInDays($d), 7) + $idx) % 3;
                        $code2 = ($d->dayOfWeek + $idx) % 7 === 0 ? 'L' : ['P', 'S', 'M'][$cycle];
                    } else {
                        $alt = ($idx + intdiv((int) $from->diffInDays($d), 7)) % 2;
                        $code2 = ($d->dayOfWeek + $idx) % 7 === 0 ? 'L' : ($storeShift ? ($alt ? 'TS' : 'TP') : ($alt ? 'S' : 'P'));
                    }
                    if ($office && in_array($d->toDateString(), $holidays)) { $code2 = 'L'; }
                    if ($isDemo && $d->isSameDay($this->T)) { $code2 = $storeShift ? 'TP' : 'P'; }
                    $sh = $shifts[$code2];
                    $sched[] = ['person_id' => $p->id, 'work_date' => $d->toDateString(), 'shift_id' => $sh->id, 'location_id' => $loc->id, 'source' => 'contoh', 'created_at' => now(), 'updated_at' => now()];
                    if ($sh->is_off || $d->gt($this->T)) { continue; }
                    $isToday = $d->isSameDay($this->T);
                    if ($isToday && (int) substr($sh->start_time, 0, 2) > $nowH) { continue; }
                    $r = $this->rnd(1, 100);
                    if ($isToday && ($r <= 8 || $isDemo)) { continue; }
                    $row = ['person_id' => $p->id, 'work_date' => $d->toDateString(), 'shift_id' => $sh->id, 'location_id' => null, 'clock_in' => null, 'clock_out' => null, 'in_lat' => null, 'in_lng' => null,
                        'out_lat' => null, 'out_lng' => null, 'in_distance_m' => null, 'in_geofence' => null, 'method' => 'manual', 'status' => 'hadir', 'late_minutes' => 0, 'work_minutes' => 0,
                        'notes' => null, 'source' => 'contoh', 'created_at' => now(), 'updated_at' => now()];
                    if ($r <= 2 && ! $isToday) { $att[] = ['status' => 'alpa'] + $row; continue; }
                    if ($r <= 4 && ! $isToday) { $att[] = ['status' => 'sakit', 'notes' => 'Surat dokter'] + $row; continue; }
                    $late = $r <= 12 ? $this->rnd(12, 45) : 0;
                    $in = $d->setTimeFromTimeString($sh->start_time)->subMinutes($late ? 0 : $this->rnd(3, 20))->addMinutes($late);
                    $outBase = $d->setTimeFromTimeString($sh->end_time);
                    if ($sh->crosses_midnight) { $outBase = $outBase->addDay(); }
                    $out = ($isToday && ($outBase->hour > $nowH || $sh->crosses_midnight)) ? null : $outBase->addMinutes($this->rnd(0, 25));
                    $far = $this->rnd(1, 50) === 1;
                    $lat = (float) $loc->latitude + ($far ? 0.0055 : $this->rnd(-8, 8) / 10000);
                    $lng = (float) $loc->longitude + ($far ? 0.0021 : $this->rnd(-8, 8) / 10000);
                    $dist = AttendanceService::distance($lat, $lng, (float) $loc->latitude, (float) $loc->longitude);
                    $att[] = array_merge($row, ['location_id' => $loc->id, 'clock_in' => $in->toDateTimeString(), 'clock_out' => $out?->toDateTimeString(), 'in_lat' => $lat, 'in_lng' => $lng,
                        'out_lat' => $out ? $lat : null, 'out_lng' => $out ? $lng : null, 'in_distance_m' => $dist, 'in_geofence' => $dist <= $loc->radius_m,
                        'method' => $p->category === 'VENDOR' ? 'mesin' : ($this->rnd(1, 5) === 1 ? 'mesin' : 'mobile'), 'status' => $late > $sh->late_tolerance_minutes ? 'terlambat' : 'hadir',
                        'late_minutes' => $late, 'work_minutes' => $out ? max(0, (int) $in->diffInMinutes($out) - $sh->break_minutes) : 0]);
                }
            }
            foreach (array_chunk($sched, 500) as $c) { DB::table('schedules')->insert($c); }
            foreach (array_chunk($att, 500) as $c) { DB::table('attendances')->insert($c); }
        }
    }

    protected function leavesAndOvertime(): void
    {
        $ct = LeaveType::where('code', 'CT')->first();
        $T = $this->T;
        foreach ($this->pt as $code => $pt) {
            $hod = $this->u['hod.'.$code];
            $hr = $this->u['hr.'.$code];
            $staff = Person::where('employer_id', $pt['emp']->id)->whereIn('category', ['PKWT', 'PKWTT'])->where('status', 'aktif')->get();
            foreach ($staff as $p) {
                LeaveBalance::create(['person_id' => $p->id, 'leave_type_id' => $ct->id, 'year' => 2026, 'quota' => 12, 'used' => $this->rnd(0, 7)]);
            }
            $pool = $staff->where('first_join_date', '<', '2026-06-01')->shuffle()->values();
            $staffUser = Person::find($this->u['staff.'.$code]->person_id);
            $mk = function (Person $p, $type, $s, $e, $reason, $status, $rev) use ($T) {
                $lt = LeaveType::where('code', $type)->first();
                LeaveRequest::create(['person_id' => $p->id, 'leave_type_id' => $lt->id, 'start_date' => $s, 'end_date' => $e, 'days' => (int) $s->diffInDays($e) + 1, 'reason' => $reason,
                    'status' => $status, 'reviewed_by' => $status !== 'menunggu' ? $rev->id : null, 'reviewed_at' => $status !== 'menunggu' ? now() : null]);
                if ($status === 'disetujui') {
                    for ($d = $s; $d->lte($e) && $d->lte($T); $d = $d->addDay()) {
                        Attendance::updateOrCreate(['person_id' => $p->id, 'work_date' => $d->toDateString()], ['status' => $type === 'CS' ? 'sakit' : 'cuti', 'clock_in' => null, 'clock_out' => null,
                            'in_lat' => null, 'in_lng' => null, 'in_distance_m' => null, 'in_geofence' => null, 'method' => 'manual', 'notes' => 'Cuti disetujui', 'source' => 'contoh']);
                    }
                }
            };
            $mk($pool[0], 'CT', $T->addDays(8), $T->addDays(10), 'Acara keluarga di Garut', 'menunggu', $hod);
            $mk($pool[1], 'CT', $T->addDays(15), $T->addDays(16), 'Keperluan pribadi', 'menunggu', $hod);
            $mk($staffUser, 'CT', $T->subDays(9), $T->subDays(8), 'Menghadiri pernikahan saudara', 'disetujui', $hod);
            $mk($pool[2], 'CS', $T->subDays(12), $T->subDays(11), 'Demam, surat dokter terlampir', 'disetujui', $hod);
            $mk($pool[3], 'CK', $T->subDays(20), $T->subDays(18), 'Pernikahan', 'disetujui', $hr);
            $mk($pool[4], 'CT', $T->subDays(6), $T->subDays(6), 'Keperluan pribadi', 'ditolak', $hr);

            $ot = function (Person $p, $date, $s, $e, $reason, $status) use ($hod) {
                $st = CarbonImmutable::parse("$date $s");
                $en = CarbonImmutable::parse("$date $e");
                OvertimeRequest::create(['person_id' => $p->id, 'work_date' => $date, 'start_time' => $s, 'end_time' => $e, 'minutes' => (int) $st->diffInMinutes($en), 'reason' => $reason, 'status' => $status,
                    'is_holiday' => CarbonImmutable::parse($date)->isSunday(), 'reviewed_by' => $status !== 'menunggu' ? $hod->id : null, 'reviewed_at' => $status !== 'menunggu' ? now() : null]);
            };
            $reasons = $pt['spec']['events'];
            foreach ($pool->slice(5, 6)->values() as $i => $p) {
                $ot($p, $T->subDays(8 + $i)->toDateString(), '15:00', '18:00', 'Persiapan '.$reasons[$i % count($reasons)], 'disetujui');
                $ot($p, $T->subDays(38 + $i)->toDateString(), '15:00', '17:00', $reasons[($i + 1) % count($reasons)], 'disetujui');
            }
            $ot($pool[11], $T->subDays(2)->toDateString(), '17:00', '20:00', 'Perbaikan peralatan', 'menunggu');
            $ot($staffUser, $T->subDays(1)->toDateString(), '15:00', '19:00', $reasons[0], 'menunggu');

            foreach ([[$pool[12], 3, '07:02', '15:10', 'Lupa absen pulang, HP habis baterai'], [$pool[13], 5, '06:55', null, 'Aplikasi error saat absen masuk']] as [$p, $ago, $in, $out, $why]) {
                $a = Attendance::where('person_id', $p->id)->whereDate('work_date', $T->subDays($ago))->first();
                AttendanceRequest::create(['person_id' => $p->id, 'attendance_id' => $a?->id, 'work_date' => $T->subDays($ago), 'requested_in' => $in, 'requested_out' => $out, 'reason' => $why, 'status' => 'menunggu',
                    'old_values' => $a ? ($a->clock_in?->format('H:i') ?? '—').' / '.($a->clock_out?->format('H:i') ?? '—').' ('.$a->status.')' : null]);
            }
            AttendanceRequest::create(['person_id' => $staffUser->id, 'kind' => 'tugas_luar', 'work_date' => $T->addDays(2), 'requested_in' => '08:00', 'requested_out' => '15:00',
                'destination' => 'Kantor klien (contoh)', 'reason' => 'Mendampingi survei lokasi acara', 'status' => 'menunggu']);
        }
    }

    // ------------------------------------------------------------------
    // Payroll per PT
    // ------------------------------------------------------------------
    protected function payroll(): void
    {
        $comp = PayrollComponent::all()->keyBy('code');
        Auth::login($this->u['finance']);
        foreach ($this->pt as $code => $pt) {
            $staff = Person::with('position')->where('employer_id', $pt['emp']->id)->whereIn('category', ['PKWT', 'PKWTT', 'MAGANG'])->where('status', 'aktif')->get();
            $umk = (int) $pt['emp']->umk;
            foreach ($staff as $p) {
                $lvl = $p->position?->level ?? 'staf';
                $top = (int) $p->id === (int) collect($pt['depts'])->first()->head_person_id;
                $base = $p->category === 'MAGANG' ? 1500000 : ($top ? 24000000 : match ($lvl) {
                    'manajemen' => $this->rnd(90, 150) * 100000, 'supervisor' => $this->rnd(58, 72) * 100000, default => (int) (ceil($umk * (1 + $this->rnd(0, 15) / 100) / 10000) * 10000),
                });
                $add = fn ($c, $amt, $from = '2026-01-01') => EmployeeComponent::create(['person_id' => $p->id, 'payroll_component_id' => $comp[$c]->id, 'amount' => $amt, 'effective_from' => $from, 'source' => 'contoh']);
                $add('GAPOK', $base);
                if ($p->category === 'MAGANG') { $add('T_HADIR', 20000); continue; }
                if ($lvl === 'manajemen') { $add('T_JAB', $top ? 5000000 : $this->rnd(15, 30) * 100000); }
                if ($lvl === 'supervisor') { $add('T_JAB', 750000); }
                $add('T_TRANS', 300000);
                $add('T_HADIR', 25000);
                if ($pt['spec']['service']) { $add('SERVICE', $pt['spec']['service']); }
                if ($pt['spec']['sales'] && preg_match('/Sales|Product Specialist|Store Manager|Kasir/', $p->position?->name ?? '')) {
                    $add('INSENTIF', $this->rnd(3, 12) * 50000, '2026-11-01');
                }
                if ($p->id % 3 === 0) { $add('KOPERASI', 50000); }
                if ($p->id % 11 === 0) { $add('KASBON', 250000, '2026-11-01'); }
            }
            // contoh riwayat kenaikan gaji pokok mulai 1 Oktober
            if ($h = $staff->firstWhere('category', 'PKWTT')) {
                $old = EmployeeComponent::where('person_id', $h->id)->where('payroll_component_id', $comp['GAPOK']->id)->first();
                $old->update(['effective_to' => '2026-09-30']);
                EmployeeComponent::create(['person_id' => $h->id, 'payroll_component_id' => $comp['GAPOK']->id, 'amount' => (int) ($old->amount * 1.08 / 10000) * 10000, 'effective_from' => '2026-10-01', 'source' => 'contoh']);
            }
            $plan = ['AMI' => ['2026-09' => 'dibayar', '2026-10' => 'dibayar', '2026-11' => 'diajukan'], 'AAS' => ['2026-09' => 'dibayar', '2026-10' => 'dibayar', '2026-11' => 'diajukan'],
                'ABK' => ['2026-09' => 'dibayar', '2026-10' => 'dibayar', '2026-11' => 'dihitung']][$code];
            foreach ($plan as $period => $status) {
                $m = CarbonImmutable::parse($period.'-01');
                $run = PayrollRun::create(['code' => 'PR-'.$code.'-'.$m->format('Ym'), 'kind' => 'reguler', 'period' => $period, 'employer_id' => $pt['emp']->id, 'cutoff_start' => $m->subMonth()->day(21),
                    'cutoff_end' => $m->day(20), 'pay_date' => $m->day(25), 'status' => 'draf', 'created_by' => $this->u['finance']->id, 'source' => 'contoh']);
                if ($period === '2026-11') {
                    foreach ($staff->where('category', '!=', 'MAGANG')->shuffle()->take(2)->values() as $i => $pp) {
                        Reimbursement::create(['code' => 'RMB-'.$code.'-2611-'.str_pad((string) $pp->id, 4, '0', STR_PAD_LEFT), 'person_id' => $pp->id, 'category' => ['kesehatan', 'perjalanan_dinas'][$i],
                            'expense_date' => $this->T->subDays(12), 'amount' => [450000, 1250000][$i], 'description' => ['Rawat jalan klinik', 'Perjalanan dinas ke Jakarta'][$i],
                            'status' => 'disetujui', 'reviewed_by' => $this->u['finance']->id, 'reviewed_at' => now()]);
                    }
                }
                PayrollCalculator::run($run, PayrollController::eligible($run));
                if ($status === 'dibayar') {
                    $run->update(['status' => 'dibayar', 'approved_by' => $this->u['owner']->id, 'approved_at' => $m->day(22)]);
                    $run->payslips()->update(['released' => true]);
                    Reimbursement::where('payroll_run_id', $run->id)->update(['status' => 'dibayar']);
                } elseif ($status === 'diajukan') {
                    $run->update(['status' => 'diajukan']);
                    $a = ApprovalService::open('payroll', $run, "Payroll {$run->code} {$pt['emp']->short_name} ({$run->employee_count} karyawan, ".Persona::rupiah($run->total_net).')',
                        $run->only(['period', 'kind', 'total_gross', 'total_tax', 'total_net', 'rule_version']), $this->u['finance']);
                    if ($code === 'AMI') {
                        $a->steps()->where('step_no', 1)->update(['approver_id' => $this->u['hr']->id, 'decision' => 'disetujui', 'note' => 'Data kehadiran & lembur sesuai rekap.', 'decided_at' => now()->subHours(5)]);
                        $a->update(['current_step' => 2]);
                    }
                }
            }
            foreach ($staff->where('category', '!=', 'MAGANG')->shuffle()->take(2)->values() as $i => $pp) {
                Reimbursement::create(['code' => 'RMB-'.$code.'-2611-9'.str_pad((string) $i, 3, '0', STR_PAD_LEFT), 'person_id' => $pp->id, 'category' => ['transport', 'kesehatan'][$i],
                    'expense_date' => $this->T->subDays(2 + $i * 2), 'amount' => [85000, 320000][$i], 'description' => ['Taksi belanja bahan darurat', 'Obat & konsultasi dokter'][$i], 'status' => 'menunggu']);
            }
        }
        Auth::logout();
    }

    // ------------------------------------------------------------------
    // Pelatihan
    // ------------------------------------------------------------------
    protected function trainings(): void
    {
        $T = $this->T;
        $hr = $this->u['hr'];
        $staffOf = fn ($code, $dc) => Person::where('employer_id', $this->pt[$code]['emp']->id)->where('department_id', $this->pt[$code]['depts'][$dc]->id)
            ->whereIn('category', ['PKWT', 'PKWTT', 'MAGANG'])->orderBy('id');
        $items = [
            ['Orientasi Karyawan Baru & Budaya Layanan '.self::GROUP, 'wajib', 'Akademi Ritel Grup', 'Tim Human Capital Grup', 'Ruang pelatihan Kantor Pusat', $T->subMonths(2)->startOfMonth()->addDays(6), 0, 4, null, 'selesai', null,
                'Pengenalan grup usaha, budaya layanan, kode etik, K3 dasar, dan penggunaan aplikasi PERSONA untuk absen dan pengajuan.', fn () => Person::where('category', 'MAGANG')->get()],
            ['Customer Experience & Product Knowledge Fashion', 'internal', 'Akademi Ritel Grup', 'Learning & Development', 'Gerai Jakarta Selatan', $T->subDays(12), 1, 12, 1500000, 'selesai', ['AMI', 'OPS'],
                'Standar menyapa pelanggan, penanganan keluhan, pengetahuan produk musim baru, dan simulasi transaksi kasir.', fn () => $staffOf('AMI', 'OPS')->get()],
            ['K3 Gudang & Pengoperasian Hand Pallet', 'wajib', 'Gudang & Distribusi', 'Warehouse Supervisor', 'Pusat Distribusi Cikarang', $T->subMonths(1)->startOfMonth()->addDays(14), 0, 3, null, 'selesai', ['AMI', 'SCM'],
                'Simulasi evakuasi, penggunaan APAR, tata cara angkat-angkut, dan pelaporan insiden di gudang.', fn () => $staffOf('AMI', 'SCM')->get()],
            ['Product Knowledge Sepatu Lari & Fitting Kaki', 'sertifikasi', 'Prinsipal merek (contoh)', 'Trainer prinsipal', 'Gerai Jakarta Barat', $T->subDays(20), 1, 10, 4000000, 'selesai', ['AAS', 'OPS'],
                'Anatomi kaki, jenis langkah lari, pemilihan sepatu sesuai kebutuhan, dan uji sertifikasi product specialist.', fn () => $staffOf('AAS', 'OPS')->get()],
            ['Food Safety & HACCP Dasar', 'sertifikasi', 'Lembaga pelatihan (contoh)', 'Instruktur bersertifikat', 'Dapur Pusat Tangerang', $T->subDays(5), 1, 16, 7500000, 'selesai', ['ABK', 'CK'],
                'Higiene sanitasi, titik kendali kritis, penyimpanan bahan pangan, dan uji akhir untuk sertifikat.', fn () => $staffOf('ABK', 'CK')->get()->merge($staffOf('ABK', 'QA')->get())],
            ['Barista Basic & Standar Penyajian', 'internal', 'Akademi Ritel Grup', 'Head Barista (contoh)', 'Kafe Arunika – Jakarta Pusat', $T->addDays(10), 1, 12, 2500000, 'rencana', ['ABK', 'OPS'],
                'Kalibrasi mesin espresso, resep standar, kebersihan stasiun kerja, dan layanan pelanggan di kafe.', fn () => $staffOf('ABK', 'OPS')->get()],
            ['Kepemimpinan Kepala Gerai (School of Leadership)', 'internal', 'Akademi Ritel Grup', 'Learning & Development', 'Ruang pelatihan Kantor Pusat', $T->addDays(3), 1, 8, null, 'rencana', null,
                'Memimpin tim gerai, penjadwalan shift, persetujuan cuti/lembur di PERSONA, dan membaca laporan kehadiran.', fn () => Person::whereIn('id', Department::whereNotNull('head_person_id')->pluck('head_person_id'))->get()
                    ->merge(Person::whereIn('position_id', Position::where('name', 'Store Manager')->pluck('id'))->get())],
        ];
        foreach ($items as $i => [$title, $cat, $prov, $trainer, $loc, $start, $extra, $hours, $cost, $status, $dept, $desc, $who]) {
            $t = Training::create(['code' => 'PLT-'.$start->format('Y').'-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT), 'title' => $title, 'category' => $cat, 'provider' => $prov, 'trainer' => $trainer,
                'location' => $loc, 'start_date' => $start, 'end_date' => $start->addDays($extra), 'hours' => $hours, 'cost' => $cost, 'status' => $status,
                'department_id' => $dept ? $this->pt[$dept[0]]['depts'][$dept[1]]->id : null, 'description' => $desc, 'created_by' => $hr->id, 'source' => 'contoh']);
            foreach ($who()->unique('id')->take(16)->values() as $k => $p) {
                $st = $status === 'selesai' ? ($k % 7 === 6 ? 'tidak_hadir' : ($cat === 'sertifikasi' ? ($k % 5 === 4 ? 'tidak_lulus' : 'lulus') : 'hadir')) : 'terdaftar';
                TrainingParticipant::create(['training_id' => $t->id, 'person_id' => $p->id, 'status' => $st,
                    'score' => in_array($st, ['lulus', 'tidak_lulus', 'hadir']) && $cat !== 'wajib' ? ($st === 'tidak_lulus' ? 62 : 75 + ($k * 7) % 21) : null,
                    'certificate_no' => $st === 'lulus' ? 'SERT/'.$start->format('Y').'/'.str_pad((string) ($i * 100 + $k + 1), 4, '0', STR_PAD_LEFT) : null,
                    'certificate_expires_on' => $st === 'lulus' ? $start->addYears(3) : null]);
            }
            foreach (array_slice(['Modul '.$title, 'Daftar hadir '.$title], 0, $status === 'selesai' ? 2 : 1) as $mt) {
                $src = DemoPdf::file($mt, ['Kegiatan: '.$title, 'Narasumber: '.$trainer, 'Tempat: '.$loc, 'Tanggal: '.$t->period, '', $desc]);
                $path = 'training/'.$t->id.'/'.Str::uuid().'.pdf';
                Storage::disk('local')->put($path, file_get_contents($src));
                $t->materials()->create(['title' => $mt, 'path' => $path, 'original_name' => Str::slug($mt).'.pdf', 'mime' => 'application/pdf', 'size' => filesize($src),
                    'sha256' => hash_file('sha256', $src), 'shared_with_participants' => ! str_starts_with($mt, 'Daftar hadir'), 'uploaded_by' => $hr->id]);
                @unlink($src);
            }
        }
    }

    // ------------------------------------------------------------------
    // Administrasi HR
    // ------------------------------------------------------------------
    protected function hrAdmin(): void
    {
        $T = $this->T;
        Announcement::create(['title' => 'Absensi melalui aplikasi PERSONA di seluruh unit', 'body' => 'Mulai 1 Desember 2026 absen masuk/pulang di semua PT '.self::GROUP.' dilakukan melalui ponsel (PERSONA › Layanan Mandiri) dengan GPS aktif di gerai, gudang, atau kantor masing-masing. Mesin fingerprint tetap berfungsi sebagai cadangan.',
            'pinned' => true, 'publish_date' => $T->subDays(5), 'created_by' => $this->u['hr']->id]);
        Announcement::create(['title' => 'Jadwal cuti bersama Natal & Tahun Baru', 'body' => 'Cuti bersama 24 Desember 2026. Gerai dan kafe tetap buka; jadwal piket diatur kepala gerai melalui menu Jadwal.',
            'publish_date' => $T->subDays(2), 'expire_date' => $T->addDays(35), 'created_by' => $this->u['hr']->id]);
        $assetNo = 0;
        foreach ($this->pt as $code => $pt) {
            $hr = $this->u['hr.'.$code];
            $mainDept = $pt['spec']['dw'][0][0];
            Announcement::create(['title' => 'Briefing '.$pt['depts'][$mainDept]->name.' – '.$pt['emp']->short_name, 'body' => 'Briefing persiapan musim belanja akhir tahun hari Jumat pukul 09.00 sebelum gerai buka. Seluruh tim wajib hadir.',
                'department_id' => $pt['depts'][$mainDept]->id, 'publish_date' => $T->subDays(1), 'expire_date' => $T->addDays(3), 'created_by' => $this->u['hod.'.$code]->id]);

            $people = collect($pt['people'])->values();
            foreach ([['Seragam kerja (2 stel)', 'seragam'], ['ID card & akses pintu', 'id_card'], ['Laptop kantor', 'elektronik'], ['Radio HT', 'elektronik'], ['Kunci loker', 'kunci'], ['Laptop cadangan', 'elektronik']] as $k => [$name, $cat]) {
                $assetNo++;
                $p = $k < 5 ? $people[($k * 7) % $people->count()] : null;
                $a = Asset::create(['code' => 'AST-'.$code.'-'.str_pad((string) $assetNo, 3, '0', STR_PAD_LEFT), 'name' => $name, 'category' => $cat, 'serial_no' => 'SN-'.substr(md5($code.$k), 0, 8),
                    'person_id' => $p?->id, 'assigned_date' => $p?->first_join_date]);
                if ($p) { $a->histories()->create(['person_id' => $p->id, 'action' => 'diserahkan', 'date' => $a->assigned_date, 'notes' => 'Data contoh']); }
            }

            Auth::login($hr);
            $soon = Contract::where('employer_id', $pt['emp']->id)->where('type', 'PKWT')->active()->where('end_date', '>=', $T)->orderBy('end_date')->first();
            foreach ([['SKK', $people[2], 'pengajuan kredit kendaraan'], ['SKK', $people[9], 'pengajuan KPR'], ['SPK', $soon?->person, '-']] as $k => [$tc, $p, $purpose]) {
                if (! $p) { continue; }
                $t = LetterTemplate::where('code', $tc)->first();
                $p = Person::with('position', 'department', 'currentContract', 'employer')->find($p->id);
                $date = $T->subDays(10 - $k);
                $seq = HrAdminController::nextSequence($t, $p, $date->year);
                Letter::create(['letter_template_id' => $t->id, 'person_id' => $p->id, 'sequence' => $seq, 'issued_date' => $date, 'number' => HrAdminController::number($t, $p, $seq, $date),
                    'rendered_body' => HrAdminController::render($t, $p, $purpose), 'purpose' => $purpose, 'created_by' => $hr->id]);
            }
            $lists = [];
            if ($nh = $pt['newHire'] ?? null) { $lists[] = [$nh, 'onboarding', $T->addDays(10), 3]; }
            if ($mg = $people->firstWhere('category', 'MAGANG')) { $lists[] = [$mg, 'offboarding', '2026-12-14', 1]; }
            foreach ($lists as [$p, $kind, $target, $done]) {
                $cl = Checklist::create(['person_id' => $p->id, 'kind' => $kind, 'target_date' => $target]);
                foreach (ChecklistTemplate::where('kind', $kind)->orderBy('sort')->get() as $i => $tpl) {
                    $cl->items()->create(['task' => $tpl->task, 'owner_role' => $tpl->owner_role, 'done' => $i < $done, 'done_at' => $i < $done ? now() : null, 'done_by' => $i < $done ? $hr->id : null]);
                }
                $cl->update(['status' => 'berjalan']);
            }
            // sertifikat: satu akan kedaluwarsa
            $p = $people[1];
            $this->attach($p, $p, 'sertifikat', 'Sertifikat K3 umum - '.$p->legal_name, ['Berlaku s.d. 20-12-2026'], 'internal', ['expires_on' => '2026-12-20']);
            Auth::logout();
        }
    }

    protected function manualFindings(): void
    {
        $n = Finding::count();
        $hr = $this->u['hr'];
        Finding::create(['code' => 'TMN-2026-'.str_pad((string) ++$n, 4, '0', STR_PAD_LEFT), 'title' => 'Kepesertaan BPJS Ketenagakerjaan pekerja harian belum terdata', 'rule_code' => 'DW 08',
            'facts' => 'Pekerja harian di ketiga unit belum memiliki nomor BPJS Ketenagakerjaan di sistem. Label harian tidak otomatis menghapus hak jaminan sosial.',
            'basis' => 'PP 35/2021 Pasal 11; ketentuan BPJS', 'risk' => 'sedang', 'pic_id' => $hr->id, 'due_date' => $this->T->addDays(21), 'status' => 'dalam_proses', 'origin' => 'manual',
            'follow_up' => 'HR tiap unit mengumpulkan KTP & mendaftarkan bertahap (contoh).']);
        Finding::create(['code' => 'TMN-2026-'.str_pad((string) ++$n, 4, '0', STR_PAD_LEFT), 'title' => 'Template PKWT lama memuat kolom masa percobaan', 'rule_code' => 'PAT 02',
            'facts' => 'Template PKWT versi 2024 di salah satu unit memuat kolom masa percobaan. Template telah diganti versi 2026.1 tanpa kolom tersebut.', 'basis' => 'PP 35/2021 Pasal 12',
            'risk' => 'tinggi', 'pic_id' => $this->u['legal']->id, 'due_date' => $this->T->subDays(10), 'status' => 'ditutup', 'origin' => 'manual',
            'follow_up' => 'Template 2026.1 disahkan; versi lama dinonaktifkan (contoh).', 'closed_by' => $this->u['owner']->id, 'closed_at' => $this->T->subDays(12)]);
    }

    protected function auditSamples(): void
    {
        $v = \App\Models\DocumentVersion::whereHas('document', fn ($q) => $q->where('category', 'naskah_ttd'))->take(6)->get();
        foreach ($v as $i => $ver) {
            AuditEvent::create(['user_id' => [$this->u['hr']->id, $this->u['legal']->id, $this->u['owner']->id][$i % 3], 'action' => $i % 2 ? 'unduh' : 'pratinjau', 'subject_type' => Document::class,
                'subject_id' => $ver->document_id, 'description' => ($i % 2 ? 'Mengunduh ' : 'Pratinjau ').$ver->document->title.' v1', 'ip' => '10.10.1.'.(20 + $i), 'created_at' => now()->subHours(30 - $i * 4)]);
        }
        AuditEvent::create(['user_id' => $this->u['hr']->id, 'action' => 'ekspor', 'description' => 'Ekspor laporan Kontrak mendekati akhir', 'ip' => '10.10.1.21', 'created_at' => now()->subDay()]);
        AuditEvent::create(['user_id' => $this->u['hr']->id, 'action' => 'masuk', 'subject_type' => User::class, 'subject_id' => $this->u['hr']->id, 'description' => 'Masuk ke aplikasi', 'ip' => '10.10.1.21', 'created_at' => now()->subHours(3)]);
    }

    // ------------------------------------------------------------------
    protected function attach(Person $p, $owner, string $cat, string $title, array $lines, string $class = 'terbatas', array $extra = []): Document
    {
        $doc = Document::create(array_merge([
            'documentable_type' => $owner::class, 'documentable_id' => $owner->id, 'person_id' => $p->id, 'category' => $cat, 'title' => $title,
            'classification' => $class, 'released_to_owner' => true, 'source' => 'contoh', 'retention_rule' => 'Masa hubungan kerja + 2 tahun',
        ], $extra));
        DocumentStore::addVersion($doc, DemoPdf::file($title, $lines), ['original_name' => Str::slug($title).'.pdf', 'reason' => 'Data contoh demo',
            'is_signed_copy' => $cat === 'naskah_ttd', 'signature_kind' => $cat === 'naskah_ttd' ? 'scan' : null]);

        return $doc;
    }
}
