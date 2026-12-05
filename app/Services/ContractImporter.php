<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Department;
use App\Models\Document;
use App\Models\Employer;
use App\Models\Employment;
use App\Models\ImportBatch;
use App\Models\ImportRow;
use App\Models\Person;
use App\Models\Placement;
use App\Models\Position;
use App\Support\Persona;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlDate;

/**
 * Migrasi Excel data kontrak (format standar PERSONA) (rancangan bab 8): impor ke staging tanpa mengubah sumber, simpan nilai asli tiap sel,
 * nomor baris, hasil normalisasi dan catatan masalah; lalu promosikan sebagai satu batch yang dapat ditelusuri.
 * Impor ulang file identik (hash sama) tidak menggandakan data.
 */
class ContractImporter
{
    /** Pemetaan bagian (header pemisah) di sheet ke kode departemen. */
    const SECTION = [
        'A&G' => 'AG', 'F&B DEPARTEMEN' => 'FB', 'SALES & MARKETING' => 'SM', 'ENGINEERING' => 'ENG',
        'HRD' => 'HRD', 'ACCOUNTING' => 'ACC', 'HOUSEKEEPING' => 'HK', 'FRONT OFFICE' => 'FO',
    ];

    /** Jabatan manajerial di bagian A&G dipetakan ke departemen fungsionalnya. */
    const MANAGER_DEPT = [
        'chief accountant' => 'ACC', 'f&b manager' => 'FB', 's&m manager' => 'SM', 'front office manager' => 'FO',
        'exc. housekeeper' => 'HK', 'chief engineering' => 'ENG', 'hrm' => 'HRD', 'purchasing mng.' => 'ACC',
        'banquet sales mng.' => 'SM',
    ];

    /** Nama berkas PDF yang tidak cocok otomatis dengan nama di jadwal. */
    const PDF_OVERRIDE = ['52' => 'Danni Luppi', '53' => 'M. Dodi P', '57' => 'Rizki'];

    const DW_DEPT = [
        'steward' => 'FB', 'waiter' => 'FB', 'housekeeping' => 'HK', 'admin engineering' => 'ENG',
        'front office' => 'FO', 'gsa' => 'FO', 'engineering attendant' => 'ENG', 'security' => 'SEC', 'satpam' => 'SEC',
    ];

    public array $log = [];

    protected function say(string $m): void { $this->log[] = $m; }

    public static function pdfList(?string $zipOrDir): array
    {
        if (! $zipOrDir || ! file_exists($zipOrDir)) {
            return [];
        }
        $dir = $zipOrDir;
        if (is_file($zipOrDir)) {
            $dir = storage_path('app/import-extract/'.md5_file($zipOrDir));
            if (! is_dir($dir)) {
                $zip = new \ZipArchive;
                $zip->open($zipOrDir);
                @mkdir($dir, 0775, true);
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $name = $zip->getNameIndex($i);
                    // hanya PDF datar, cegah path traversal
                    if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'pdf' || str_contains($name, '..')) {
                        continue;
                    }
                    file_put_contents($dir.'/'.basename($name), $zip->getFromIndex($i));
                }
                $zip->close();
            }
        }

        return glob($dir.'/*.pdf') ?: [];
    }

    protected static function tokens(string $name): array
    {
        $name = strtolower(preg_replace('/\(.*?\)/', '', $name));

        return array_values(array_filter(preg_split('/[\s.]+/', $name)));
    }

    protected static function namesMatch(string $a, string $b): bool
    {
        $ta = self::tokens($a); $tb = self::tokens($b);
        $n = min(count($ta), count($tb));
        if ($n === 0) { return false; }
        for ($i = 0; $i < $n; $i++) {
            if (! str_starts_with($ta[$i], $tb[$i]) && ! str_starts_with($tb[$i], $ta[$i])) {
                return false;
            }
        }

        return true;
    }

    protected ?int $deptEmployerId = null;

    /** PT tujuan bila tidak dipilih: perusahaan aktif pertama yang bukan vendor/penyedia tenaga. */
    public static function defaultEmployer(): Employer
    {
        return Employer::where('is_vendor', false)->whereNull('host_employer_id')->where('is_active', true)->orderBy('id')->firstOr(
            fn () => throw new \RuntimeException('Belum ada PT/unit usaha. Tambahkan dulu di menu Organisasi.'));
    }

    public static function prefixFor(Employer $e): string
    {
        return strtoupper($e->employee_prefix ?: $e->code);
    }

    protected function dept(string $code): Department
    {
        $names = ['AG' => 'Administration & General', 'FB' => 'Food & Beverage', 'SM' => 'Sales & Marketing', 'ENG' => 'Engineering',
            'HRD' => 'Human Resources', 'ACC' => 'Accounting', 'HK' => 'Housekeeping', 'FO' => 'Front Office', 'SEC' => 'Security'];

        return Department::withoutGlobalScopes()->firstOrCreate(['code' => $code, 'employer_id' => $this->deptEmployerId], ['name' => $names[$code] ?? $code]);
    }

    protected function position(Department $d, string $name, string $level = 'staf'): Position
    {
        return Position::firstOrCreate(['department_id' => $d->id, 'name' => $name], ['level' => $level]);
    }

    protected function cellRaw($cell)
    {
        $v = $cell->getValue();
        if (is_numeric($v) && XlDate::isDateTime($cell)) {
            return XlDate::excelToDateTimeObject($v)->format('Y-m-d');
        }

        return $v === null ? null : trim((string) $cell->getFormattedValue());
    }

    // =====================================================================
    public function importPkwt(string $xlsx, ?string $pdfSource, ?int $employerId = null): ?ImportBatch
    {
        $sha = hash_file('sha256', $xlsx);
        if ($b = ImportBatch::where(['source_sha256' => $sha, 'kind' => 'pkwt'])->first()) {
            $this->say("Batch PKWT dengan hash sama sudah ada (#{$b->id}); impor ulang dilewati tanpa menggandakan data.");

            return $b;
        }
        $ws = IOFactory::load($xlsx)->getSheetByName('2026') ?? IOFactory::load($xlsx)->getActiveSheet();
        $employer = $employerId ? Employer::findOrFail($employerId) : self::defaultEmployer();
        $this->deptEmployerId = $employer->host_employer_id ?: $employer->id;
        $pfx = self::prefixFor($employer);
        $batch = ImportBatch::create(['source_name' => basename($xlsx), 'sheet' => $ws->getTitle(), 'source_sha256' => $sha, 'kind' => 'pkwt', 'created_by' => auth()->id()]);
        $pdfs = self::pdfList($pdfSource);
        $monthCols = ['E' => '2026-08', 'F' => '2026-09', 'G' => '2026-10', 'H' => '2026-11', 'I' => '2026-12', 'J' => '2027-01', 'K' => '2027-02', 'L' => '2027-03', 'M' => '2027-04', 'N' => '2027-05', 'O' => '2027-06', 'P' => '2027-07', 'Q' => '2027-08', 'R' => '2027-09', 'S' => '2027-10', 'T' => '2027-11', 'U' => '2027-12'];

        $section = null; $sectionSeen = [];
        $rows = [];
        foreach ($ws->getRowIterator() as $row) {
            $r = $row->getRowIndex();
            $raw = [];
            foreach (range('A', 'V') as $col) {
                $raw[$col] = $this->cellRaw($ws->getCell($col.$r));
            }
            $a = $raw['A']; $b = $raw['B'];
            // header pemisah departemen
            if ($a && ! $b && isset(self::SECTION[strtoupper(trim($a))])) {
                $section = strtoupper(trim($a));
                $sectionSeen[$section] = ($sectionSeen[$section] ?? 0) + 1;
                continue;
            }
            if (! is_numeric($a) || ! $b) {
                continue; // judul, header berulang, catatan kaki
            }
            $rows[] = [$r, $raw, $section, $sectionSeen[$section] ?? 1];
        }

        DB::transaction(function () use ($rows, $batch, $employer, $pdfs, $monthCols, $pfx) {
            $seq = Person::withoutGlobalScopes()->where('employee_no', 'like', $pfx.'-P%')->count();
            $usedPdf = [];
            $flagged = 0;
            foreach ($rows as [$r, $raw, $section, $occurrence]) {
                $issues = [];
                $name = trim(preg_replace('/\s+/', ' ', $raw['B']));
                $positionName = trim($raw['C']);
                $deptCode = self::SECTION[$section] ?? 'AG';
                if ($section === 'A&G' && isset(self::MANAGER_DEPT[strtolower($positionName)])) {
                    $deptCode = self::MANAGER_DEPT[strtolower($positionName)];
                    $issues[] = "Bagian sheet A&G; dipetakan ke departemen fungsional ({$deptCode}) berdasarkan jabatan";
                } elseif ($section === 'A&G' && $occurrence > 1) {
                    $deptCode = 'ENG';
                    $issues[] = 'Header A&G kedua di bawah Engineering; dipetakan ke Engineering, perlu verifikasi HR';
                }
                $join = IndoDate::single($raw['D']);
                if (! $join) {
                    $issues[] = 'Tanggal masuk tidak dapat dibaca';
                }
                $range = IndoDate::range($raw['V']);
                $issues = array_merge($issues, $range['issues']);
                $marks = array_values(array_filter(array_keys($monthCols), fn ($c) => strtolower(trim((string) $raw[$c])) === 'x'));
                $markMonth = $marks ? $monthCols[$marks[0]] : null;
                if ($markMonth && $range['end'] && $range['end']->format('Y-m') !== $markMonth) {
                    $issues[] = "Penanda x ({$markMonth}) berbeda dengan bulan akhir kontrak (".$range['end']->format('Y-m').')';
                }
                if ($join && $range['start'] && $join->gt($range['start'])) {
                    $issues[] = 'Tanggal masuk setelah tanggal mulai kontrak';
                }

                // cocokkan PDF
                $pdf = null; $pdfNo = null; $pdfName = null;
                foreach ($pdfs as $path) {
                    if (in_array($path, $usedPdf, true)) { continue; }
                    $base = pathinfo($path, PATHINFO_FILENAME);
                    if (! preg_match('/^(\d+)\.\s*Kontrak Kerja\s+(?:PKWT\s+)?(.+)$/i', $base, $m)) { continue; }
                    $candidate = self::PDF_OVERRIDE[$m[1]] ?? $m[2];
                    $exact = isset(self::PDF_OVERRIDE[$m[1]]) ? strcasecmp($candidate, $name) === 0 : self::namesMatch($candidate, $name);
                    if ($exact) {
                        $pdf = $path; $pdfNo = $m[1]; $pdfName = trim(preg_replace('/\(.*?\)/', '', $m[2]));
                        $usedPdf[] = $path;
                        break;
                    }
                }
                if (! $pdf) {
                    $issues[] = 'Tidak ada scan kontrak di ZIP';
                }

                $legal = $pdfName && strlen($pdfName) > strlen($name) ? $pdfName : $name;
                $status = $issues && collect($issues)->contains(fn ($i) => ! str_starts_with($i, 'Bagian sheet A&G')) ? 'perlu_koreksi' : 'valid';
                if ($status === 'perlu_koreksi') { $flagged++; }

                $dept = $this->dept($deptCode);
                $level = preg_match('/manager|mng|chief|hrm|exc\.|accountant/i', $positionName) ? 'manajemen' : (preg_match('/spv|leader|coordinator|cdp|senior/i', $positionName) ? 'supervisor' : 'staf');
                $pos = $this->position($dept, $positionName, $level);
                $seq++;
                $person = Person::create([
                    'employee_no' => $pfx.'-P'.str_pad($seq, 4, '0', STR_PAD_LEFT),
                    'legal_name' => $legal, 'display_name' => $name !== $legal ? $name : null,
                    'alias_names' => collect([$name, $pdfName])->filter()->unique()->implode('; '),
                    'first_join_date' => $join, 'first_join_raw' => (string) $raw['D'],
                    'category' => $pdf ? 'PKWT' : 'BELUM',
                    'status' => $pdf ? 'aktif' : 'perlu_verifikasi',
                    'department_id' => $dept->id, 'position_id' => $pos->id, 'employer_id' => $employer->id,
                    'source' => 'impor',
                    'verification_notes' => $pdf ? 'Status PKWT didukung scan "Perjanjian Kerja untuk Waktu Tertentu". NIK & alamat perlu diinput HR dari naskah.' : 'Kategori belum dipastikan: tercantum di jadwal kontrak tanpa scan. Sistem tidak menetapkan PKWT hanya dari jadwal.',
                ]);
                $employment = Employment::create([
                    'person_id' => $person->id, 'employer_id' => $employer->id, 'type' => $person->category,
                    'start_date' => $range['start'] ?? $join, 'end_date' => $range['end'],
                    'status' => $pdf ? 'aktif' : 'perlu_verifikasi',
                    'basis' => $pdf ? 'Scan kontrak no. berkas '.$pdfNo : 'Jadwal perpanjangan kontrak 2026 (Excel)', 'source' => 'impor',
                ]);
                Placement::create([
                    'person_id' => $person->id, 'employment_id' => $employment->id, 'department_id' => $dept->id,
                    'position_id' => $pos->id, 'effective_date' => $range['start'] ?? $join, 'movement' => 'penempatan_awal',
                    'notes' => 'Dari impor jadwal kontrak 2026', 'source' => 'impor',
                ]);
                $contract = null;
                if ($range['start'] || $raw['V']) {
                    $start = $range['start'];
                    $contract = Contract::create([
                        'number' => $pdfNo && $start ? sprintf('%s/KK/%s/%s/%s', $pdfNo, $employer->contract_code ?: $employer->code, Persona::roman($start->month), $start->year) : null,
                        'person_id' => $person->id, 'employment_id' => $employment->id, 'employer_id' => $employer->id,
                        'type' => $person->category === 'BELUM' ? 'PKWT' : $person->category, 'job_title' => $positionName, 'department_id' => $dept->id,
                        'start_date' => $start, 'end_date' => $range['end'], 'effective_date' => $start, 'signed_date' => $pdf ? $start : null,
                        'period_raw' => (string) $raw['V'],
                        'document_status' => $pdf ? 'bertanda_tangan' : 'diarsipkan',
                        'evidence_status' => $pdf ? 'belum_lengkap' : 'tanpa_scan',
                        'registration_status' => 'belum',
                        'source' => 'impor', 'source_file' => $pdf ? basename($pdf) : null,
                        'archive_building' => 'Kantor '.($employer->short_name ?: $employer->name), 'archive_room' => 'Ruang HRD', 'archive_cabinet' => 'Lemari Arsip PKWT',
                        'archive_folder' => 'Map '.$dept->name, 'archive_custodian' => 'HR Coordinator',
                        'verification_notes' => trim(($pdf ? "Nomor dinormalisasi dari nomor berkas {$pdfNo}; tanggal tanda tangan diasumsikan sama dengan tanggal mulai, cocokkan dengan naskah. " : '').'Bukti penyerahan salinan & pencatatan belum diunggah.'),
                        'next_action' => $pdf ? 'Unggah bukti penyerahan salinan' : 'Unggah scan kontrak bertanda tangan',
                        'rule_version' => 'PAT-2026.1',
                    ]);
                    if ($pdf) {
                        $doc = Document::create([
                            'documentable_type' => Contract::class, 'documentable_id' => $contract->id, 'person_id' => $person->id,
                            'category' => 'naskah_ttd', 'title' => 'Scan PKWT '.$legal, 'classification' => 'rahasia',
                            'retention_rule' => 'Masa hubungan kerja + 10 tahun', 'retain_until' => $range['end']?->addYears(10),
                            'released_to_owner' => true, 'source' => 'impor',
                        ]);
                        DocumentStore::addVersion($doc, $pdf, ['original_name' => basename($pdf), 'is_signed_copy' => true, 'signature_kind' => 'scan', 'reason' => 'Arsip migrasi dari ZIP Kontrak Kerja PKWT']);
                    }
                }
                ImportRow::create([
                    'import_batch_id' => $batch->id, 'row_number' => $r, 'raw' => $raw,
                    'normalized' => [
                        'nama' => $name, 'nama_legal' => $legal, 'jabatan' => $positionName, 'bagian_sheet' => $section,
                        'departemen' => $deptCode, 'tanggal_masuk' => $join?->toDateString(),
                        'mulai' => $range['start']?->toDateString(), 'akhir' => $range['end']?->toDateString(),
                        'penanda_bulan' => $markMonth, 'pdf' => $pdf ? basename($pdf) : null,
                    ],
                    'issues' => $issues ?: null, 'status' => $status, 'person_id' => $person->id,
                ]);
            }
            $batch->update(['rows_total' => count($rows), 'rows_flagged' => $flagged, 'status' => 'dipromosikan', 'promoted_at' => now()]);
            $unused = array_diff($pdfs, $usedPdf);
            $this->say('PKWT: '.count($rows).' baris, '.count($usedPdf).' PDF tertaut, '.$flagged.' baris perlu koreksi.'.($unused ? ' PDF tak tertaut: '.implode(', ', array_map('basename', $unused)) : ''));
        });
        Audit::log('impor', $batch, 'Impor & promosi batch jadwal kontrak PKWT 2026');

        return $batch;
    }

    // =====================================================================
    public function importDw(string $xlsx, ?string $pdfSource, ?int $employerId = null): ?ImportBatch
    {
        $sha = hash_file('sha256', $xlsx);
        if ($b = ImportBatch::where(['source_sha256' => $sha, 'kind' => 'dw'])->first()) {
            $this->say("Batch DW dengan hash sama sudah ada (#{$b->id}); dilewati.");

            return $b;
        }
        $ws = IOFactory::load($xlsx)->getActiveSheet();
        $employer = $employerId ? Employer::findOrFail($employerId) : self::defaultEmployer();
        // Daily worker bekerja di departemen PT yang dilayani (PT induk bila pemberi kerjanya penyedia tenaga).
        $this->deptEmployerId = $employer->host_employer_id ?: $employer->id;
        $pfx = self::prefixFor(Employer::find($this->deptEmployerId) ?? $employer);
        $batch = ImportBatch::create(['source_name' => basename($xlsx), 'sheet' => $ws->getTitle(), 'source_sha256' => $sha, 'kind' => 'dw', 'created_by' => auth()->id()]);
        $pdfs = collect(self::pdfList($pdfSource))->keyBy(fn ($p) => basename($p));

        DB::transaction(function () use ($ws, $batch, $employer, $pdfs, $pfx) {
            $seq = Person::withoutGlobalScopes()->where('employee_no', 'like', $pfx.'-D%')->count();
            $count = 0; $flagged = 0;
            foreach ($ws->getRowIterator() as $row) {
                $r = $row->getRowIndex();
                $raw = [];
                foreach (range('A', 'N') as $col) {
                    $raw[$col] = $this->cellRaw($ws->getCell($col.$r));
                }
                if (! is_numeric($raw['A']) || ! $raw['B']) {
                    continue;
                }
                $count++;
                $issues = array_values(array_filter(array_map('trim', explode(';', (string) $raw['M']))));
                $name = trim(preg_replace('/\s+/', ' ', $raw['B']));
                $role = trim((string) $raw['D']);
                $deptCode = self::DW_DEPT[strtolower($role)] ?? null;
                $dept = $deptCode ? $this->dept($deptCode) : null;
                $pos = $dept ? $this->position($dept, $role ?: 'Daily Worker', 'harian') : null;
                $start = IndoDate::single($raw['E']);
                $end = IndoDate::single($raw['F']);
                $pdfName = (string) $raw['N'];
                $pdf = $pdfs->get($pdfName);
                if (! $pdf) {
                    $issues[] = 'PDF sumber tidak ditemukan di ZIP';
                }
                if ($issues) { $flagged++; }
                $seq++;
                $person = Person::create([
                    'employee_no' => $pfx.'-D'.str_pad($seq, 4, '0', STR_PAD_LEFT), 'legal_name' => $name,
                    'first_join_date' => $start, 'first_join_raw' => (string) $raw['E'], 'category' => 'HARIAN', 'status' => 'aktif',
                    'department_id' => $dept?->id, 'position_id' => $pos?->id, 'employer_id' => $employer->id,
                    'availability' => 'tersedia', 'source' => 'impor',
                    'verification_notes' => 'NIK, alamat & identitas tulisan tangan dibiarkan kosong untuk verifikasi HR dari naskah.'.($role ? '' : ' Jabatan belum terbaca.'),
                ]);
                $employment = Employment::create([
                    'person_id' => $person->id, 'employer_id' => $employer->id, 'type' => 'HARIAN', 'start_date' => $start,
                    'end_date' => $end, 'status' => 'aktif', 'basis' => 'Perjanjian kerja harian '.$raw['C'], 'source' => 'impor',
                ]);
                $contract = Contract::create([
                    'number' => $raw['C'], 'person_id' => $person->id, 'employment_id' => $employment->id, 'employer_id' => $employer->id,
                    'type' => 'HARIAN', 'job_title' => $role ?: null, 'department_id' => $dept?->id,
                    'start_date' => $start, 'end_date' => $end, 'effective_date' => $start, 'period_raw' => $raw['E'].' s.d. '.$raw['F'],
                    'max_days_per_month' => (int) $raw['I'] ?: 21,
                    'wage_min' => $raw['G'] ? (int) str_replace(['.', ','], '', $raw['G']) : null,
                    'wage_max' => $raw['H'] ? (int) str_replace(['.', ','], '', $raw['H']) : null,
                    'document_status' => $pdf ? 'bertanda_tangan' : 'diarsipkan', 'evidence_status' => $pdf ? 'belum_lengkap' : 'tanpa_scan',
                    'registration_status' => 'tidak_wajib', 'source' => 'impor', 'source_file' => $pdfName,
                    'archive_building' => 'Kantor '.($employer->short_name ?: $employer->name), 'archive_room' => 'Ruang HRD', 'archive_cabinet' => 'Lemari Arsip DW', 'archive_folder' => 'Map DW Mei 2026',
                    'archive_custodian' => 'HR Coordinator',
                    'verification_notes' => 'Nomor dinormalisasi dari nama berkas. Upah tercantum berupa kisaran, bukan tarif pasti. '.implode('; ', $issues),
                    'rule_version' => 'DW-2026.1',
                ]);
                Placement::create(['person_id' => $person->id, 'employment_id' => $employment->id, 'department_id' => $dept?->id, 'position_id' => $pos?->id,
                    'effective_date' => $start, 'movement' => 'penempatan_awal', 'notes' => 'Impor kontrak DW', 'source' => 'impor']);
                if ($pdf) {
                    $doc = Document::create([
                        'documentable_type' => Contract::class, 'documentable_id' => $contract->id, 'person_id' => $person->id,
                        'category' => 'naskah_ttd', 'title' => 'Scan perjanjian harian '.$name, 'classification' => 'rahasia',
                        'retention_rule' => 'Masa hubungan kerja + 10 tahun', 'retain_until' => $end?->addYears(10), 'released_to_owner' => true, 'source' => 'impor',
                    ]);
                    DocumentStore::addVersion($doc, $pdf, ['original_name' => $pdfName, 'is_signed_copy' => true, 'signature_kind' => 'scan', 'reason' => 'Arsip migrasi dari ZIP Kontrak Kerja DW']);
                }
                ImportRow::create([
                    'import_batch_id' => $batch->id, 'row_number' => $r, 'raw' => $raw,
                    'normalized' => ['nama' => $name, 'nomor' => $raw['C'], 'jabatan' => $role, 'mulai' => $start?->toDateString(), 'akhir' => $end?->toDateString(), 'pdf' => $pdf ? $pdfName : null],
                    'issues' => $issues ?: null, 'status' => $issues ? 'perlu_koreksi' : 'valid', 'person_id' => $person->id,
                ]);
            }
            $batch->update(['rows_total' => $count, 'rows_flagged' => $flagged, 'status' => 'dipromosikan', 'promoted_at' => now()]);
            $this->say("DW: {$count} baris, {$flagged} perlu verifikasi.");
        });
        Audit::log('impor', $batch, 'Impor & promosi batch kontrak daily worker 2026');

        return $batch;
    }
}
