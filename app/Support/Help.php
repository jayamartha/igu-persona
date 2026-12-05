<?php

namespace App\Support;

/** Mengambil teks bantuan layar dari config/persona_help.php berdasarkan nama rute. */
class Help
{
    public static function for(?string $route): ?array
    {
        $all = config('persona_help');
        if (! $route || ! isset($all[$route])) {
            return null;
        }
        $h = $all[$route];
        if (isset($h['ref'])) {
            $h = array_merge($all[$h['ref']], array_diff_key($h, ['ref' => 1]));
        }

        return $h;
    }
}
