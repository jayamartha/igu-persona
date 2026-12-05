<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Location;
use App\Models\Person;
use App\Models\Schedule;
use Carbon\CarbonImmutable;

class AttendanceService
{
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return (int) round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    /** Shift malam yang melewati tengah malam: absen pulang dini hari dicatat ke tanggal kerja sebelumnya. */
    public static function workDateFor(Person $p, CarbonImmutable $at): CarbonImmutable
    {
        if ((int) $at->format('H') < 8) {
            $prev = Schedule::with('shift')->where('person_id', $p->id)->whereDate('work_date', $at->subDay())->first();
            if ($prev && $prev->shift->crosses_midnight) {
                return $at->subDay()->startOfDay();
            }
        }

        return $at->startOfDay();
    }

    public static function clock(Person $p, string $type, CarbonImmutable $at, ?float $lat, ?float $lng): Attendance
    {
        $date = self::workDateFor($p, $at);
        $schedule = Schedule::with('shift', 'location')->where('person_id', $p->id)->whereDate('work_date', $date)->first();
        $att = Attendance::firstOrNew(['person_id' => $p->id, 'work_date' => $date->toDateString()]);
        $att->shift_id = $schedule?->shift_id;
        $att->method = 'mobile';
        $locs = self::locationsFor($p, $schedule?->location);

        if ($type === 'in') {
            $att->clock_in = $at;
            $att->in_lat = $lat; $att->in_lng = $lng;
            if ($lat !== null && $locs->isNotEmpty()) {
                // Lokasi terdekat milik unit usaha karyawan; sah bila berada di dalam radius salah satunya.
                $best = $locs->map(fn ($l) => ['l' => $l, 'd' => self::distance($lat, $lng, (float) $l->latitude, (float) $l->longitude)])->sortBy('d')->first();
                $att->in_distance_m = $best['d'];
                $att->in_geofence = $locs->contains(fn ($l) => self::distance($lat, $lng, (float) $l->latitude, (float) $l->longitude) <= $l->radius_m);
                $att->location_id = $best['l']->id;
            }
            $att->status = 'hadir';
            if ($schedule) {
                $start = $date->setTimeFromTimeString($schedule->shift->start_time);
                $late = (int) $start->diffInMinutes($at, false);
                $att->late_minutes = max($late, 0);
                if ($late > $schedule->shift->late_tolerance_minutes) {
                    $att->status = 'terlambat';
                }
            }
        } else {
            $att->clock_out = $at;
            $att->out_lat = $lat; $att->out_lng = $lng;
            if ($att->clock_in) {
                $att->work_minutes = max(0, (int) CarbonImmutable::parse($att->clock_in)->diffInMinutes($at) - ($schedule?->shift->break_minutes ?? 0));
            }
            if ($schedule) {
                $end = $date->setTimeFromTimeString($schedule->shift->end_time);
                if ($schedule->shift->crosses_midnight) {
                    $end = $end->addDay();
                }
                $att->early_leave_minutes = max(0, (int) $at->diffInMinutes($end, false));
            }
        }
        $att->save();

        return $att;
    }

    /**
     * Lokasi kerja yang sah untuk absen seorang karyawan:
     * lokasi di jadwal, lalu lokasi tetap di profil, lalu semua lokasi milik unit usahanya
     * (termasuk PT grup yang dilayani bila ia tenaga dari PT penyedia).
     */
    public static function locationsFor(Person $p, ?Location $scheduled = null)
    {
        $pick = fn ($l) => $l && $l->latitude !== null && $l->longitude !== null;
        if ($pick($scheduled)) {
            return collect([$scheduled]);
        }
        $own = $p->location_id ? Location::withoutGlobalScopes()->find($p->location_id) : null;
        if ($pick($own)) {
            return collect([$own]);
        }
        $emp = \App\Models\Employer::find($p->employer_id);
        $ids = array_filter([$p->employer_id, $emp?->host_employer_id]);

        return Location::withoutGlobalScopes()->whereIn('employer_id', $ids)->whereNotNull('latitude')->whereNotNull('longitude')->get();
    }
}
