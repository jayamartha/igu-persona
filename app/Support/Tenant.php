<?php

namespace App\Support;

use App\Models\Employer;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Pemisahan data per perusahaan (PT) dalam satu grup usaha.
 *
 * - Pengguna dengan employer_id kosong = tingkat grup: boleh melihat semua PT dan memilih PT aktif.
 * - Pengguna dengan employer_id terisi hanya melihat PT itu (beserta PT penyedia tenaga yang melayaninya).
 * - Di luar permintaan web (perintah artisan, antrean) tidak ada pembatasan.
 */
class Tenant
{
    /** @return array<int>|null  null = tanpa pembatasan */
    public static function ids(): ?array
    {
        if (! app()->bound('request')) {
            return null;
        }
        $r = request();
        if ($r->attributes->has('persona.tenant')) {
            return $r->attributes->get('persona.tenant');
        }
        if (! $r->hasSession() || ! ($u = auth()->user())) {
            return null;
        }
        $sel = self::selectedId($u);
        $ids = $sel ? self::withHosted([$sel]) : null;
        $r->attributes->set('persona.tenant', $ids);

        return $ids;
    }

    /** PT aktif: PT milik pengguna, atau PT yang dipilih pengguna tingkat grup (0 = semua PT). */
    public static function selectedId(User $u): int
    {
        if ($u->employer_id) {
            return (int) $u->employer_id;
        }
        $sel = (int) (request()->hasSession() ? request()->session()->get('persona.pt', 0) : 0);

        return $sel && Employer::whereKey($sel)->exists() ? $sel : 0;
    }

    public static function current(): ?Employer
    {
        $u = auth()->user();

        return $u && ($id = self::selectedId($u)) ? Employer::find($id) : null;
    }

    /** Daftar PT grup (bukan vendor) yang boleh dipilih pengguna. */
    public static function choices(User $u): Collection
    {
        $q = Employer::where('is_vendor', false)->whereNull('host_employer_id')->where('is_active', true)->orderBy('name');
        if ($u->employer_id) {
            $q->whereKey($u->employer_id);
        }

        return $q->get();
    }

    /** Tambahkan PT penyedia tenaga (vendor/outsourcing) yang ditautkan ke PT yang dipilih. */
    public static function withHosted(array $ids): array
    {
        return array_values(array_unique(array_map('intval', array_merge($ids, Employer::whereIn('host_employer_id', $ids)->pluck('id')->all()))));
    }

    /** Pengguna boleh melihat data PT ini? */
    public static function allows(?int $employerId): bool
    {
        $ids = self::ids();

        return $ids === null || $employerId === null || in_array($employerId, $ids, true);
    }

    public static function groupName(): string
    {
        try {
            return (string) (Setting::get('group_name') ?: config('app.name'));
        } catch (\Throwable $e) {
            return (string) config('app.name'); // basis data belum dimigrasi
        }
    }

    /** Nama yang tampil di bawah logo: PT aktif, atau nama grup. */
    public static function label(): string
    {
        $e = self::current();

        return $e ? $e->name : self::groupName();
    }

    /** PT yang boleh dipakai pada form (PT grup dan penyedia tenaga yang terlihat). */
    public static function employerOptions(): Collection
    {
        return Employer::where('is_active', true)->when(self::ids(), fn ($q, $ids) => $q->whereIn('id', $ids))->orderBy('is_vendor')->orderBy('name')->get();
    }
}
