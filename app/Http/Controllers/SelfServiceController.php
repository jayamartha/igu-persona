<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\AttendanceRequest;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\Reimbursement;
use App\Models\Schedule;
use App\Services\AttendanceService;
use App\Services\Audit;
use App\Services\DwDayCounter;
use App\Support\Persona;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class SelfServiceController extends Controller
{
    protected function me(Request $r)
    {
        $p = $r->user()->person;
        abort_unless($p, 403, 'Akun ini belum ditautkan ke data personel. Hubungi HR.');

        return $p;
    }

    public function index(Request $r)
    {
        $p = $this->me($r)->load('department', 'position', 'employer', 'supervisor', 'location');
        $today = Persona::today();
        $data = [
            'p' => $p, 'today' => $today,
            'todayAtt' => Attendance::where('person_id', $p->id)->whereDate('work_date', $today)->first(),
            'todaySched' => Schedule::with('shift', 'location')->where('person_id', $p->id)->whereDate('work_date', $today)->first(),
            'week' => Schedule::with('shift')->where('person_id', $p->id)->whereBetween('work_date', [$today, $today->addDays(13)])->orderBy('work_date')->get(),
            'history' => Attendance::with('shift')->where('person_id', $p->id)->where('work_date', '<=', $today)->orderByDesc('work_date')->take(14)->get(),
            'contracts' => $p->contracts()->with(['documents' => fn ($q) => $q->where('released_to_owner', true)->with('latestVersion')])->get(),
            'documents' => $p->documents()->where('released_to_owner', true)->with('latestVersion')->get(),
            'payslips' => $p->payslips()->with('run')->where('released', true)->take(12)->get(),
            'trainings' => $p->trainingParticipations()->with(['training.materials' => fn ($q) => $q->where('shared_with_participants', true)])->get(),
            'balances' => LeaveBalance::with('leaveType')->where('person_id', $p->id)->where('year', $today->year)->get(),
            'leaveTypes' => LeaveType::all(),
            'requests' => collect()
                ->concat(LeaveRequest::with('leaveType')->where('person_id', $p->id)->latest()->take(10)->get()->map(fn ($x) => ['Cuti '.$x->leaveType->name, Persona::tgl($x->start_date, 'd M').' – '.Persona::tgl($x->end_date, 'd M'), $x->status, $x->created_at]))
                ->concat(OvertimeRequest::where('person_id', $p->id)->latest()->take(10)->get()->map(fn ($x) => ['Lembur '.round($x->minutes / 60, 1).' jam', Persona::tgl($x->work_date, 'd M'), $x->status, $x->created_at]))
                ->concat(AttendanceRequest::where('person_id', $p->id)->latest()->take(10)->get()->map(fn ($x) => [$x->kind === 'tugas_luar' ? 'Tugas luar · '.$x->destination : 'Koreksi absen', Persona::tgl($x->work_date, 'd M').($x->end_date && ! $x->end_date->isSameDay($x->work_date) ? ' – '.Persona::tgl($x->end_date, 'd M') : ''), $x->status, $x->created_at]))
                ->concat(Reimbursement::where('person_id', $p->id)->latest()->take(10)->get()->map(fn ($x) => ['Reimburse '.Persona::rupiah($x->amount), Persona::tgl($x->expense_date, 'd M'), $x->status, $x->created_at]))
                ->sortByDesc(fn ($x) => $x[3])->take(12),
            'announcements' => Announcement::where('publish_date', '<=', $today)->where(fn ($q) => $q->whereNull('expire_date')->orWhere('expire_date', '>=', $today))
                ->where(fn ($q) => $q->whereNull('department_id')->orWhere('department_id', $p->department_id))->orderByDesc('pinned')->latest('publish_date')->take(5)->get(),
            'assignments' => Assignment::with('department')->where('person_id', $p->id)->where('work_date', '>=', $today->subDays(7))->orderBy('work_date')->take(20)->get(),
            'dwMonth' => $p->category === 'HARIAN' ? (DwDayCounter::monthly([$p->id], $today->startOfMonth(), $today->endOfMonth())->first() ?? ['actual' => 0, 'scheduled' => 0]) : null,
            'assets' => $p->assets()->get(),
        ];
        Audit::log('lihat', $p, 'Membuka layanan mandiri');

        return view('self.index', $data);
    }

    public function clock(Request $r)
    {
        $p = $this->me($r);
        $d = $r->validate(['type' => 'required|in:in,out', 'lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180']);
        $at = Persona::today()->setTimeFrom(now());
        $att = AttendanceService::clock($p, $d['type'], CarbonImmutable::instance($at), $d['lat'] ?? null, $d['lng'] ?? null);
        Audit::log('absen', $p, ($d['type'] === 'in' ? 'Absen masuk' : 'Absen pulang').' via ponsel'.($att->in_distance_m !== null ? " ({$att->in_distance_m} m dari lokasi)" : ''));
        $msg = ($d['type'] === 'in' ? 'Absen masuk ' : 'Absen pulang ').$at->format('H:i').' tercatat.';
        if ($d['type'] === 'in' && $att->in_geofence === false) { $msg .= ' Lokasi Anda di luar area kantor ('.$att->in_distance_m.' m) — tercatat untuk ditinjau atasan.'; }
        if ($d['type'] === 'in' && $att->status === 'terlambat') { $msg .= " Terlambat {$att->late_minutes} menit."; }

        return redirect()->route('saya')->with('ok', $msg);
    }

    public function leave(Request $r)
    {
        $p = $this->me($r);
        $d = $r->validate(['leave_type_id' => 'required|exists:leave_types,id', 'start_date' => 'required|date', 'end_date' => 'required|date|after_or_equal:start_date', 'reason' => 'required|string|max:255']);
        $days = CarbonImmutable::parse($d['start_date'])->diffInDays($d['end_date']) + 1;
        $bal = LeaveBalance::where(['person_id' => $p->id, 'leave_type_id' => $d['leave_type_id'], 'year' => CarbonImmutable::parse($d['start_date'])->year])->first();
        if ($bal && $bal->quota && ($bal->quota - $bal->used) < $days) {
            return back()->with('err', 'Saldo cuti tidak mencukupi (sisa '.($bal->quota - $bal->used).' hari).');
        }
        LeaveRequest::create($d + ['person_id' => $p->id, 'days' => $days, 'status' => 'menunggu']);

        return redirect()->route('saya', ['#ajukan'])->with('ok', "Pengajuan cuti {$days} hari terkirim ke atasan.");
    }

    public function overtime(Request $r)
    {
        $p = $this->me($r);
        $d = $r->validate(['work_date' => 'required|date', 'start_time' => 'required|date_format:H:i', 'end_time' => 'required|date_format:H:i', 'reason' => 'required|string|max:255']);
        $s = CarbonImmutable::parse($d['work_date'].' '.$d['start_time']);
        $e = CarbonImmutable::parse($d['work_date'].' '.$d['end_time']);
        if ($e->lte($s)) { $e = $e->addDay(); }
        OvertimeRequest::create($d + ['person_id' => $p->id, 'minutes' => $s->diffInMinutes($e), 'is_holiday' => \App\Models\Holiday::whereDate('date', $d['work_date'])->exists() || $s->isSunday(), 'status' => 'menunggu']);

        return redirect()->route('saya')->with('ok', 'Pengajuan lembur terkirim.');
    }

    public function correction(Request $r)
    {
        $p = $this->me($r);
        $d = $r->validate(['work_date' => 'required|date|before_or_equal:today', 'requested_in' => 'nullable|date_format:H:i', 'requested_out' => 'nullable|date_format:H:i', 'reason' => 'required|string|max:255']);
        $att = Attendance::where('person_id', $p->id)->whereDate('work_date', $d['work_date'])->first();
        AttendanceRequest::create($d + ['person_id' => $p->id, 'attendance_id' => $att?->id, 'status' => 'menunggu',
            'old_values' => $att ? ($att->clock_in?->format('H:i') ?? '—').' / '.($att->clock_out?->format('H:i') ?? '—').' ('.$att->status.')' : null]);

        return redirect()->route('saya')->with('ok', 'Pengajuan koreksi kehadiran terkirim. Nilai lama tetap disimpan.');
    }

    /** Izin tugas luar: karyawan bekerja di luar lokasi; disetujui HRD lalu kehadiran tercatat hadir. */
    public function fieldDuty(Request $r)
    {
        $p = $this->me($r);
        $d = $r->validate([
            'work_date' => 'required|date', 'end_date' => 'nullable|date|after_or_equal:work_date',
            'requested_in' => 'required|date_format:H:i', 'requested_out' => 'required|date_format:H:i',
            'destination' => 'required|string|max:200', 'reason' => 'required|string|max:255',
        ], [], ['work_date' => 'tanggal', 'end_date' => 'sampai tanggal', 'requested_in' => 'jam masuk', 'requested_out' => 'jam keluar', 'destination' => 'tujuan', 'reason' => 'keperluan']);
        if (! empty($d['end_date']) && \Carbon\Carbon::parse($d['work_date'])->diffInDays($d['end_date']) > 30) {
            return back()->with('err', 'Izin tugas luar paling lama 31 hari per pengajuan.');
        }
        AttendanceRequest::create($d + ['person_id' => $p->id, 'kind' => 'tugas_luar', 'status' => 'menunggu']);

        return redirect()->route('saya')->with('ok', 'Izin tugas luar terkirim ke HRD untuk disetujui.');
    }

    public function reimburse(Request $r)
    {
        $p = $this->me($r);
        $d = $r->validate(['category' => 'required|in:kesehatan,transport,perjalanan_dinas,lainnya', 'expense_date' => 'required|date', 'amount' => 'required|integer|min:1000', 'description' => 'required|string|max:255']);
        Reimbursement::create($d + ['person_id' => $p->id, 'code' => 'RMB-'.Persona::today()->format('ym').'-'.str_pad(Reimbursement::withoutGlobalScopes()->count() + 1, 4, '0', STR_PAD_LEFT), 'status' => 'menunggu']);

        return redirect()->route('saya')->with('ok', 'Reimbursement diajukan ke Finance.');
    }

    public function acceptAssignment(Request $r, Assignment $assignment)
    {
        abort_unless($assignment->person_id === $this->me($r)->id, 403);
        $assignment->update(['status' => 'diterima']);

        return redirect()->route('saya')->with('ok', 'Penugasan diterima.');
    }
}
