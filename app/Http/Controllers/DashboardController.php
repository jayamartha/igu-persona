<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\Contract;
use App\Models\Finding;
use App\Models\NotificationLog;
use App\Models\Person;
use App\Models\Reminder;
use App\Models\Schedule;
use App\Services\DwDayCounter;
use App\Support\Nav;
use App\Support\Persona;

class DashboardController extends Controller
{
    public function index()
    {
        $u = auth()->user();
        if ($u->role === 'personel') {
            return redirect()->route('saya');
        }
        $today = Persona::today();
        $persons = Person::visibleTo($u)->whereIn('status', ['aktif', 'perlu_verifikasi']);
        $byCategory = (clone $persons)->selectRaw('category, count(*) n')->groupBy('category')->pluck('n', 'category');

        $contracts = Contract::with('person.department')->visibleTo($u)->active()->whereNotNull('end_date');
        if ($u->role === 'hod') {
            $contracts = Contract::with('person.department')->active()->whereNotNull('end_date')->whereHas('person', fn ($q) => $q->where('department_id', $u->department_id));
        }
        $ending = (clone $contracts)->whereBetween('end_date', [$today, $today->addDays(90)])->orderBy('end_date')->get();
        $expired = (clone $contracts)->where('end_date', '<', $today)->orderBy('end_date')->get();

        // grafik akhir kontrak 12 bulan
        $months = collect(range(0, 11))->map(fn ($i) => $today->startOfMonth()->addMonths($i));
        $endCounts = (clone $contracts)->whereBetween('end_date', [$today->startOfMonth(), $today->startOfMonth()->addMonths(12)])
            ->get()->groupBy(fn ($c) => $c->end_date->format('Y-m'))->map->count();

        // DW bulan berjalan
        $dwMonth = DwDayCounter::monthly(null, $today->startOfMonth(), $today->endOfMonth());
        $dwRisk = $dwMonth->filter(fn ($v) => $v['actual'] + $v['scheduled'] >= 18)->sortByDesc(fn ($v) => $v['actual'] + $v['scheduled'])->take(8)
            ->map(function ($v, $k) { $v['person'] = Person::find(explode('|', $k)[0]); return $v; });
        $dwToday = Assignment::with('person', 'department')->whereDate('work_date', $today)->whereNot('status', 'dibatalkan')->get();

        $att = Attendance::whereDate('work_date', $today)->get();
        $scheduled = Schedule::whereDate('work_date', $today)->whereHas('shift', fn ($q) => $q->where('is_off', false))->count();

        return view('dashboard', [
            'byCategory' => $byCategory, 'totalPersons' => (clone $persons)->count(),
            'ending' => $ending, 'expired' => $expired, 'months' => $months, 'endCounts' => $endCounts,
            'pending' => Nav::pendingFor($u),
            'findings' => Finding::whereNot('status', 'ditutup')->get(),
            'dwRisk' => $dwRisk, 'dwToday' => $dwToday,
            'att' => $att, 'scheduled' => $scheduled,
            'announcements' => Announcement::where('publish_date', '<=', $today)->where(fn ($q) => $q->whereNull('expire_date')->orWhere('expire_date', '>=', $today))
                ->where(fn ($q) => $q->whereNull('department_id')->orWhere('department_id', $u->department_id))->orderByDesc('pinned')->latest('publish_date')->take(3)->get(),
            'reminders' => Reminder::with('person')->whereIn('status', ['terkirim', 'terjadwal'])->where('due_on', '<=', $today)->where('due_on', '>=', $today->subDays(30))
                ->whereIn('kind', ['H-90', 'H-60', 'H-30', 'H-14', 'H-7', 'H+0', 'ttd_tertunda'])->orderByDesc('due_on')->take(6)->get(),
            'noScan' => Contract::active()->where('evidence_status', 'tanpa_scan')->count(),
            'today' => $today,
        ]);
    }

    public function notifications()
    {
        $logs = NotificationLog::with('reminder.contract.person')->where('user_id', auth()->id())->where('status', 'terkirim')->latest()->paginate(30);
        NotificationLog::where('user_id', auth()->id())->whereNull('read_at')->update(['read_at' => now()]);
        $all = NotificationLog::with('reminder', 'user')->latest()->take(20)->get();

        return view('notifications', compact('logs', 'all'));
    }
}
