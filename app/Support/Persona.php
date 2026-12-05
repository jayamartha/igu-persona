<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class Persona
{
    public static function today(): CarbonImmutable
    {
        $d = config('persona.today');

        return $d ? CarbonImmutable::parse($d)->startOfDay() : CarbonImmutable::today();
    }

    public static function label(string $map, ?string $key): string
    {
        if ($key === null || $key === '') {
            return '-';
        }

        return config("persona.$map.$key", ucfirst(str_replace('_', ' ', $key)));
    }

    public static function rupiah($n): string
    {
        return $n === null ? '-' : 'Rp '.number_format((int) $n, 0, ',', '.');
    }

    public static function tgl($date, string $fmt = 'd M Y'): string
    {
        if (! $date) {
            return '-';
        }

        return CarbonImmutable::parse($date)->locale('id')->translatedFormat($fmt);
    }

    public static function can(?\App\Models\User $user, string $perm): bool
    {
        if (! $user) {
            return false;
        }

        return in_array($user->role, config("persona.permissions")[$perm] ?? [], true);
    }

    public static function roman(int $m): string
    {
        return ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$m];
    }
}
