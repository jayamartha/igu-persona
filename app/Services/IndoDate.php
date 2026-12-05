<?php

namespace App\Services;

use Carbon\CarbonImmutable;

/**
 * Normalisasi tanggal berformat campuran dari Excel sumber
 * ("14 Maret 25", "1 Okt 2026", "21Jul26", "15 Mar-14 Juni 2026", serial Excel, dll).
 */
class IndoDate
{
    const MONTHS = [
        'jan' => 1, 'januari' => 1, 'feb' => 2, 'februari' => 2, 'peb' => 2, 'mar' => 3, 'maret' => 3,
        'apr' => 4, 'april' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'juni' => 6, 'june' => 6,
        'jul' => 7, 'juli' => 7, 'july' => 7, 'ags' => 8, 'agu' => 8, 'agt' => 8, 'agustus' => 8, 'aug' => 8,
        'sep' => 9, 'sept' => 9, 'september' => 9, 'okt' => 10, 'oktober' => 10, 'oct' => 10,
        'nov' => 11, 'nopember' => 11, 'november' => 11, 'des' => 12, 'desember' => 12, 'dec' => 12,
    ];

    /** @return array{0:?int,1:?int,2:?int} [day, month, year] — bagian yang hilang = null */
    public static function parts(string $s): array
    {
        $s = strtolower(trim($s));
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $s, $m)) {
            return [(int) $m[3], (int) $m[2], (int) $m[1]];
        }
        if (! preg_match('/^(\d{1,2})?\s*([a-z]+)\.?\s*(\d{2,4})?$/', $s, $m)) {
            return [null, null, null];
        }
        $month = self::MONTHS[$m[2]] ?? null;
        $year = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : null;
        if ($year !== null && $year < 100) {
            $year += 2000;
        }

        return [isset($m[1]) && $m[1] !== '' ? (int) $m[1] : null, $month, $year];
    }

    public static function single($value): ?CarbonImmutable
    {
        if ($value instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($value)->startOfDay();
        }
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        [$d, $mo, $y] = self::parts((string) $value);

        return ($d && $mo && $y) ? CarbonImmutable::create($y, $mo, $d) : null;
    }

    /**
     * Parse rentang "6 April 26-13 Mar 27". Tahun yang hilang di awal diambil dari akhir.
     * @return array{start:?CarbonImmutable,end:?CarbonImmutable,issues:array}
     */
    public static function range($value): array
    {
        $issues = [];
        if ($value instanceof \DateTimeInterface) {
            return ['start' => CarbonImmutable::instance($value)->startOfDay(), 'end' => null, 'issues' => ['Hanya satu tanggal; tanggal akhir tidak tercantum']];
        }
        $raw = trim((string) $value);
        if ($raw === '') {
            return ['start' => null, 'end' => null, 'issues' => ['Periode kontrak kosong']];
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return ['start' => CarbonImmutable::parse($raw), 'end' => null, 'issues' => ['Hanya satu tanggal; tanggal akhir tidak tercantum']];
        }
        // sisipkan spasi antara angka-huruf: "21Jul26" -> "21 Jul 26"
        $norm = preg_replace('/(\d)([a-zA-Z])/', '$1 $2', $raw);
        $norm = preg_replace('/([a-zA-Z])(\d)/', '$1 $2', $norm);
        $pieces = array_map('trim', explode('-', $norm, 2));
        $a = self::parts($pieces[0]);
        $b = isset($pieces[1]) && $pieces[1] !== '' ? self::parts($pieces[1]) : [null, null, null];
        if (! isset($pieces[1]) || $pieces[1] === '') {
            $issues[] = 'Tanggal akhir kosong (periode terbuka)';
        }
        if ($a[2] === null && $b[2] !== null) {
            $a[2] = $b[1] !== null && $a[1] !== null && $a[1] > $b[1] ? $b[2] - 1 : $b[2];
            $issues[] = 'Tahun mulai disimpulkan dari tanggal akhir';
        }
        $start = ($a[0] && $a[1] && $a[2]) ? CarbonImmutable::create($a[2], $a[1], $a[0]) : null;
        $end = ($b[0] && $b[1] && $b[2]) ? CarbonImmutable::create($b[2], $b[1], $b[0]) : null;
        if (! $start) {
            $issues[] = 'Tanggal mulai tidak dapat dibaca';
        }

        return ['start' => $start, 'end' => $end, 'issues' => $issues];
    }
}
