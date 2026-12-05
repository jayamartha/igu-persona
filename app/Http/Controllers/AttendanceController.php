<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\AttendanceRequest;
use App\Models\Person;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\Holiday;
use App\Services\Audit;
use App\Support\Persona;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    protected function staff(Request $r)
    {
        $q = Person::with('department', 'position')->whereIn('category', ['PKWT', 'PKWTT', 'BELUM', 'MAGANG', 'VENDOR'])->whereIn('status', ['aktif', 'perlu_verifikasi']);
        if ($r->user()->role === 'hod') { $q->where('department_id', $r->user()->department_id); }
        if ($r->departemen) { $q->where('department_id', $r->departemen); }

        return $q->orderBy('department_id')->orderBy('legal_name');
    }

    public function live(Request $r)
    {
        $date = $r->tanggal ? CarbonImmutable::parse($r->tanggal) : Persona::today();
        $people = $this->staff($r)->get();
        $sched = Schedule::with('shift')->whereDate('work_date', $date)->whereIn('person_id', $people->pluck('id'))->get()->keyBy('person_id');
        $att = Attendance::whereDate('work_date', $date)->whereIn('person_id', $people->pluck('id'))->get()->keyBy('person_id');
        $leaves = LeaveRequest::with('leaveType')->where('status', 'disetujui')->where('start_date', '<=', $date)->where('end_date', '>=', $date)->get()->keyBy('person_id');

        return view('attendance.live', compact('people', 'sched', 'att', 'leaves', 'date') + ['departments' => Department::orderBy('name')->get()]);
    }

    public function schedule(Request $r)
    {
        $start = ($r->minggu ? CarbonImmutable::parse($r->minggu) : Persona::today())->startOfWeek();
        $days = collect(range(0, 6))->map(fn ($i) => $start->addDays($i));
        $people = $this->staff($r)->get();
        $sched = Schedule::with('shift')->whereBetween('work_date', [$start, $start->addDays(6)])->whereIn('person_id', $people->pluck('id'))->get()
            ->groupBy('person_id')->map(fn ($g) => $g->keyBy(fn ($s) => $s->work_date->toDateString()));

        return view('attendance.schedule', ['days' => $days, 'people' => $people, 'sched' => $sched, 'shifts' => Shift::all(), 'start' => $start,
            'holidays' => Holiday::whereBetween('date', [$start, $start->addDays(6)])->get()->keyBy(fn ($h) => $h->date->toDateString()),
            'departments' => Department::orderBy('name')->get()]);
    }

    public function storeSchedule(Request $r)
    {
        $d = $r->validate(['person_ids' => 'required|array', 'person_ids.*' => 'exists:persons,id', 'shift_id' => 'required|exists:shifts,id', 'from' => 'required|date', 'to' => 'required|date|after_or_equal:from', 'skip_weekend' => 'nullable']);
        $n = 0;
        for ($day = CarbonImmutable::parse($d['from']); $day->lte(CarbonImmutable::parse($d['to'])); $day = $day->addDay()) {
            if (! empty($d['skip_weekend']) && $day->isSunday()) { continue; }
            foreach ($d['person_ids'] as $pid) {
                Schedule::updateOrCreate(['person_id' => $pid, 'work_date' => $day->toDateString()], ['shift_id' => $d['shift_id'], 'location_id' => 1]);
                $n++;
            }
        }
        Audit::log('ubah', null, "Mengatur {$n} jadwal shift");

        return back()->with('ok', "{$n} jadwal shift disimpan.");
    }

    public function recap(Request $r)
    {
        $month = $r->bulan ? CarbonImmutable::parse($r->bulan.'-01') : Persona::today()->startOfMonth();
        $end = $month->endOfMonth()->min(Persona::today());
        $people = $this->staff($r)->get();
        $att = Attendance::whereBetween('work_date', [$month, $end])->whereIn('person_id', $people->pluck('id'))->get()->groupBy('person_id');
        $sched = Schedule::whereBetween('work_date', [$month, $end])->whereHas('shift', fn ($q) => $q->where('is_off', false))->whereIn('person_id', $people->pluck('id'))
            ->selectRaw('person_id, count(*) n')->groupBy('person_id')->pluck('n', 'person_id');
        $ot = OvertimeRequest::where('status', 'disetujui')->whereBetween('work_date', [$month, $month->endOfMonth()])->selectRaw('person_id, sum(minutes) m')->groupBy('person_id')->pluck('m', 'person_id');
        if ($r->export === 'csv') {
            Audit::log('ekspor', null, 'Ekspor rekap kehadiran '.$month->format('Y-m'));
            $rows = $people->map(fn ($p) => [$p->employee_no, $p->legal_name, $p->department?->name, $sched[$p->id] ?? 0, ($att[$p->id] ?? collect())->where('status', 'hadir')->count(),
                ($att[$p->id] ?? collect())->where('status', 'terlambat')->count(), ($att[$p->id] ?? collect())->sum('late_minutes'), ($att[$p->id] ?? collect())->whereIn('status', ['cuti', 'sakit', 'izin'])->count(), round(($ot[$p->id] ?? 0) / 60, 1)]);

            return ReportController::csv('rekap-kehadiran-'.$month->format('Y-m').'.csv', ['No', 'Nama', 'Departemen', 'Jadwal', 'Hadir', 'Terlambat', 'Menit terlambat', 'Cuti/sakit/izin', 'Lembur (jam)'], $rows);
        }

        return view('attendance.recap', compact('people', 'att', 'sched', 'ot', 'month') + ['departments' => Department::orderBy('name')->get()]);
    }

    public function leaves(Request $r)
    {
        return view('attendance.leaves', [
            'leaves' => LeaveRequest::with('person', 'leaveType', 'reviewer')->latest()->take(40)->get(),
            'overtimes' => OvertimeRequest::with('person', 'reviewer')->latest('work_date')->take(40)->get(),
            'corrections' => AttendanceRequest::with('person', 'reviewer')->latest()->take(30)->get(),
            'holidays' => Holiday::orderBy('date')->get(),
        ]);
    }
}
