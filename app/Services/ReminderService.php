<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\NotificationLog;
use App\Models\Reminder;
use App\Models\Setting;
use App\Models\User;
use App\Support\Persona;

/** KON 10: pengingat H-90/60/30/14/7, tanda tangan tertunda, bukti kurang. Dedupe via dedupe_key. */
class ReminderService
{
    public static function generate(): int
    {
        $days = Setting::get('reminder_days', config('persona.reminder_days'));
        $n = 0;
        $contracts = Contract::with('person')->active()->get();
        foreach ($contracts as $c) {
            $name = $c->person->display_name ?? $c->person->legal_name;
            if ($c->end_date) {
                foreach ($days as $d) {
                    $due = $c->end_date->copy()->subDays($d);
                    $n += self::make($c, "H-$d", $due, "Kontrak {$name} berakhir ".Persona::tgl($c->end_date)." (H-$d). Siapkan evaluasi HOD dan keputusan perpanjangan.");
                }
                $n += self::make($c, 'H+0', $c->end_date, "Tanggal akhir kontrak {$name} tercapai. Buat tugas pemeriksaan (bukan PHK otomatis).");
            }
            if ($c->document_status === 'menunggu_ttd') {
                $n += self::make($c, 'ttd_tertunda', Persona::today(), "Kontrak {$name} menunggu tanda tangan para pihak.");
            }
            if ($c->evidence_status !== 'lengkap') {
                $n += self::make($c, 'bukti_kurang', Persona::today()->startOfMonth(), "Bukti kontrak {$name} belum lengkap (".Persona::label('evidence_status', $c->evidence_status).').');
            }
        }

        return $n;
    }

    protected static function make(Contract $c, string $kind, $due, string $msg): int
    {
        $key = "contract:{$c->id}:{$kind}:".($c->end_date?->toDateString() ?? 'na');
        $r = Reminder::firstOrCreate(['dedupe_key' => $key], [
            'contract_id' => $c->id, 'person_id' => $c->person_id, 'kind' => $kind,
            'due_on' => $due, 'message' => $msg, 'recipient_role' => 'hr',
        ]);

        return $r->wasRecentlyCreated ? 1 : 0;
    }

    /** Kirim pengingat jatuh tempo ke kotak notifikasi aplikasi. Retry tidak mengirim ulang yang sudah terkirim. */
    public static function dispatch(): array
    {
        $sent = 0; $skipped = 0;
        $recipients = User::where('is_active', true)->whereIn('role', ['hr'])->get();
        foreach (Reminder::where('status', 'terjadwal')->where('due_on', '<=', Persona::today())->get() as $r) {
            foreach ($recipients as $u) {
                $exists = NotificationLog::where('reminder_id', $r->id)->where('user_id', $u->id)->where('status', 'terkirim')->exists();
                if ($exists) {
                    NotificationLog::create(['reminder_id' => $r->id, 'user_id' => $u->id, 'status' => 'dilewati_duplikat', 'detail' => 'Sudah terkirim sebelumnya']);
                    $skipped++;
                    continue;
                }
                NotificationLog::create(['reminder_id' => $r->id, 'user_id' => $u->id, 'status' => 'terkirim', 'channel' => 'aplikasi']);
                $sent++;
            }
            $r->update(['status' => 'terkirim', 'sent_at' => now(), 'attempts' => $r->attempts + 1]);
        }

        return compact('sent', 'skipped');
    }
}
