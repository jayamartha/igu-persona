<?php

namespace App\Services;

use App\Models\Assignment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * DW 04/05: hitung hari kerja aktual UNIK per orang, pemberi kerja dan bulan kalender,
 * lintas seluruh departemen/event. Proyeksi (terjadwal) dipisah dari aktual.
 */
class DwDayCounter
{
    const LIMIT = 21;

    /** @return Collection keyed "person_id|employer_id|Y-m" => ['actual'=>int,'scheduled'=>int,'assignments'=>int] */
    public static function monthly(?array $personIds = null, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): Collection
    {
        $q = Assignment::query()->whereNot('status', 'dibatalkan');
        if ($personIds) { $q->whereIn('person_id', $personIds); }
        if ($from) { $q->where('work_date', '>=', $from); }
        if ($to) { $q->where('work_date', '<=', $to); }
        $rows = $q->get(['person_id', 'employer_id', 'work_date', 'status', 'attendance_status']);

        return $rows->groupBy(fn ($a) => $a->person_id.'|'.$a->employer_id.'|'.$a->work_date->format('Y-m'))
            ->map(function ($g) {
                $actual = $g->filter(fn ($a) => $a->attendance_status === 'hadir' || $a->status === 'hadir')
                    ->map(fn ($a) => $a->work_date->toDateString())->unique()->count();
                $scheduled = $g->filter(fn ($a) => in_array($a->status, ['terjadwal', 'diterima'], true))
                    ->map(fn ($a) => $a->work_date->toDateString())->unique()->count();

                return ['actual' => $actual, 'scheduled' => $scheduled, 'assignments' => $g->count()];
            });
    }

    /** Ringkasan per orang: bulan-bulan dengan ≥21 hari dan rangkaian bulan berturut-turut terpanjang. */
    public static function personSummary(int $personId): array
    {
        $m = self::monthly([$personId])->mapWithKeys(fn ($v, $k) => [explode('|', $k)[2] => $v])->sortKeys();
        $streak = 0; $best = 0; $prev = null;
        foreach ($m as $ym => $v) {
            $ok = $v['actual'] >= self::LIMIT;
            if ($ok && $prev && CarbonImmutable::parse($prev.'-01')->addMonth()->format('Y-m') === $ym) {
                $streak++;
            } else {
                $streak = $ok ? 1 : 0;
            }
            $best = max($best, $streak);
            $prev = $ok ? $ym : null;
        }

        return ['months' => $m, 'max_consecutive_21' => $best];
    }

    public static function level(int $actual, int $projected = 0): string
    {
        $t = $actual + $projected;
        if ($actual >= self::LIMIT) { return 'melewati'; }
        if ($t >= self::LIMIT) { return 'proyeksi_melewati'; }
        if ($t >= self::LIMIT - 3) { return 'mendekati'; }

        return 'aman';
    }
}
