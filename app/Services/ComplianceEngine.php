<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Finding;
use App\Models\Person;
use App\Models\User;
use App\Support\Persona;

/**
 * Pemeriksaan kepatuhan otomatis (PAT 01–07, DW 05). Menghasilkan TEMUAN/TUGAS, tidak pernah
 * mengubah status hubungan kerja atau menetapkan akibat hukum secara otomatis (PAT 06).
 */
class ComplianceEngine
{
    public static function run(): int
    {
        $n = 0;
        $hr = User::where('role', 'hr')->first();
        $legal = User::where('role', 'legal')->first();
        $today = Persona::today();

        // PAT 01: rangkaian PKWT melebihi 5 tahun (Putusan MK 168/PUU-XXI/2023)
        foreach (Person::where('category', 'PKWT')->whereNotNull('first_join_date')->get() as $p) {
            $years = $p->first_join_date->diffInYears($today);
            if ($years >= 5) {
                $n += self::make("PAT01:{$p->id}", [
                    'title' => "Masa kerja PKWT {$p->legal_name} ± ".floor($years).' tahun',
                    'facts' => "Tanggal masuk tercatat ".Persona::tgl($p->first_join_date)." dan personel masih berstatus PKWT. Total rangkaian PKWT berpotensi melebihi batas paling lama 5 tahun termasuk perpanjangan.",
                    'rule_code' => 'PAT 01', 'basis' => 'PP 35/2021 Pasal 6–8; Putusan MK 168/PUU-XXI/2023',
                    'risk' => 'tinggi', 'person_id' => $p->id, 'subject_type' => Person::class, 'subject_id' => $p->id,
                    'pic_id' => $legal?->id, 'due_date' => $today->addDays(30),
                ]);
            }
        }

        foreach (Contract::with('person')->active()->get() as $c) {
            $name = $c->person->legal_name;
            // PAT 02: klausul masa percobaan pada PKWT
            if ($c->type === 'PKWT' && $c->has_probation_clause) {
                $n += self::make("PAT02:{$c->id}", [
                    'title' => "Klausul masa percobaan pada PKWT {$name}", 'rule_code' => 'PAT 02',
                    'facts' => "Kontrak {$c->number} memuat klausul masa percobaan. PKWT tidak dapat mensyaratkan masa percobaan.",
                    'basis' => 'PP 35/2021 Pasal 12', 'risk' => 'tinggi', 'person_id' => $c->person_id,
                    'subject_type' => Contract::class, 'subject_id' => $c->id, 'pic_id' => $legal?->id, 'due_date' => $today->addDays(14),
                ]);
            }
            // PAT 03: kontrak tanpa scan bertanda tangan
            if ($c->evidence_status === 'tanpa_scan' && in_array($c->type, ['PKWT', 'HARIAN'])) {
                $n += self::make("PAT03:{$c->id}", [
                    'title' => "Kontrak {$name} belum memiliki scan bertanda tangan", 'rule_code' => 'PAT 03',
                    'facts' => 'Jadwal kontrak mencantumkan periode, tetapi arsip naskah bertanda tangan belum diunggah. Status dokumen dan status hubungan kerja ditampilkan terpisah.',
                    'basis' => 'PP 35/2021 Pasal 13–14 (unsur & pencatatan)', 'risk' => 'sedang', 'person_id' => $c->person_id,
                    'subject_type' => Contract::class, 'subject_id' => $c->id, 'pic_id' => $hr?->id, 'due_date' => $today->addDays(21),
                ]);
            }
            // PAT 06: tanggal akhir terlewati -> tugas pemeriksaan
            if ($c->timeStatus() === 'terlewati') {
                $n += self::make("PAT06:{$c->id}", [
                    'title' => "Tanggal akhir kontrak {$name} terlewati", 'rule_code' => 'PAT 06',
                    'facts' => "Kontrak berakhir ".Persona::tgl($c->end_date).' ('.abs($c->daysLeft()).' hari lalu) tanpa perpanjangan atau penutupan tercatat. Periksa apakah personel masih bekerja; sistem tidak menerbitkan PHK otomatis.',
                    'basis' => 'Kebijakan internal; PP 35/2021 Pasal 15–17', 'risk' => 'tinggi', 'person_id' => $c->person_id,
                    'subject_type' => Contract::class, 'subject_id' => $c->id, 'pic_id' => $hr?->id, 'due_date' => $today->addDays(7),
                ]);
            }
            // PAT 05: periode belum lengkap
            if (! $c->end_date && $c->type !== 'PKWTT') {
                $n += self::make("PAT05:{$c->id}", [
                    'title' => "Periode kontrak {$name} belum lengkap", 'rule_code' => 'PAT 05',
                    'facts' => "Sumber migrasi mencantumkan \"{$c->period_raw}\". Tanggal akhir tidak dapat dipastikan dan masuk antrean koreksi; sistem tidak membuat tanggal rekaan.",
                    'basis' => 'Rancangan bab 8 – Migrasi Excel', 'risk' => 'sedang', 'person_id' => $c->person_id,
                    'subject_type' => Contract::class, 'subject_id' => $c->id, 'pic_id' => $hr?->id, 'due_date' => $today->addDays(14),
                ]);
            }
        }

        // DW 05: ≥21 hari selama 3 bulan berturut-turut
        foreach (Person::where('category', 'HARIAN')->get() as $p) {
            $s = DwDayCounter::personSummary($p->id);
            if ($s['max_consecutive_21'] >= 3) {
                $months = $s['months']->filter(fn ($v) => $v['actual'] >= 21)->keys()->implode(', ');
                $n += self::make("DW05:{$p->id}", [
                    'title' => "Daily worker {$p->legal_name} bekerja ≥21 hari selama 3 bulan berturut-turut",
                    'facts' => "Hari kerja aktual unik ≥21 pada bulan: {$months}. Ketentuan perjanjian harian berpotensi berubah menjadi PKWTT demi hukum; akibat ini tidak menunggu persetujuan di aplikasi.",
                    'rule_code' => 'DW 05', 'basis' => 'PP 35/2021 Pasal 10 ayat (3)–(4)', 'risk' => 'tinggi', 'person_id' => $p->id,
                    'subject_type' => Person::class, 'subject_id' => $p->id, 'pic_id' => $legal?->id, 'due_date' => $today->addDays(7),
                ]);
            }
        }

        return $n;
    }

    protected static function make(string $key, array $attrs): int
    {
        if (Finding::where('dedupe_key', $key)->exists()) {
            return 0;
        }
        $seq = Finding::withoutGlobalScopes()->count() + 1;
        Finding::create($attrs + ['dedupe_key' => $key, 'code' => 'TMN-'.Persona::today()->format('Y').'-'.str_pad($seq, 4, '0', STR_PAD_LEFT), 'origin' => 'sistem']);

        return 1;
    }
}
