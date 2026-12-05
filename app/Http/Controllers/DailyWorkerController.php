<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Contract;
use App\Models\DailyRate;
use App\Models\Department;
use App\Models\Payment;
use App\Models\Person;
use App\Models\WorkRequest;
use App\Services\ApprovalService;
use App\Services\Audit;
use App\Services\DwDayCounter;
use App\Support\Persona;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DailyWorkerController extends Controller
{
    public function index(Request $r)
    {
        $today = Persona::today();
        $q = Person::with(['currentContract', 'department', 'position'])->where('category', 'HARIAN')->whereIn('status', ['aktif', 'perlu_verifikasi']);
        if ($r->q) { $q->where(fn ($w) => $w->where('legal_name', 'like', "%{$r->q}%")->orWhere('skills', 'like', "%{$r->q}%")); }
        if ($r->ketersediaan) { $q->where('availability', $r->ketersediaan); }
        $people = $q->orderBy('legal_name')->get();
        $month = DwDayCounter::monthly($people->pluck('id')->all(), $today->startOfMonth(), $today->endOfMonth())
            ->mapWithKeys(fn ($v, $k) => [explode('|', $k)[0] => $v]);
        $todayAssigned = Assignment::whereDate('work_date', $today)->whereNot('status', 'dibatalkan')->pluck('person_id')->flip();

        return view('dw.index', compact('people', 'month', 'todayAssigned', 'today'));
    }

    public function days(Request $r)
    {
        $today = Persona::today();
        $end = $r->sampai ? CarbonImmutable::parse($r->sampai.'-01')->endOfMonth() : $today->endOfMonth();
        $months = collect(range(5, 0))->map(fn ($i) => $end->startOfMonth()->subMonths($i)->format('Y-m'));
        $people = Person::where('category', 'HARIAN')->orderBy('legal_name')->get();
        $data = DwDayCounter::monthly(null, CarbonImmutable::parse($months->first().'-01'), $end);
        $grid = [];
        foreach ($data as $k => $v) {
            [$pid, $eid, $ym] = explode('|', $k);
            $grid[$pid][$ym] = $v;
        }
        $streaks = $people->mapWithKeys(fn ($p) => [$p->id => DwDayCounter::personSummary($p->id)['max_consecutive_21']]);
        // contoh pembuktian tanpa hitungan ganda: penugasan > hari unik
        $double = Assignment::select('person_id', 'work_date', DB::raw('count(*) n'))->groupBy('person_id', 'work_date')->having('n', '>', 1)->with('person')->take(5)->get();

        return view('dw.days', compact('months', 'people', 'grid', 'streaks', 'double'));
    }

    public function assignments(Request $r)
    {
        $today = Persona::today();
        $from = $r->dari ? CarbonImmutable::parse($r->dari) : $today->subDays(3);
        $to = $r->sampai ? CarbonImmutable::parse($r->sampai) : $today->addDays(7);
        $q = Assignment::with('person', 'department', 'paymentItem')->whereBetween('work_date', [$from, $to]);
        if ($r->user()->role === 'hod') { $q->where('department_id', $r->user()->department_id); }
        if ($r->departemen) { $q->where('department_id', $r->departemen); }

        return view('dw.assignments', [
            'rows' => $q->orderBy('work_date')->orderBy('shift')->get()->groupBy(fn ($a) => $a->work_date->toDateString()),
            'from' => $from, 'to' => $to, 'departments' => Department::orderBy('name')->get(),
            'workers' => Person::where('category', 'HARIAN')->where('status', 'aktif')->orderBy('legal_name')->get(),
            'requests' => WorkRequest::whereIn('status', ['disetujui'])->where('work_date', '>=', $today->subDays(7))->get(),
            'today' => $today,
        ]);
    }

    public function storeAssignment(Request $r)
    {
        $d = $r->validate(['person_id' => 'required|exists:persons,id', 'work_date' => 'required|date', 'shift' => 'required|in:pagi,siang,malam',
            'department_id' => 'required|exists:departments,id', 'role' => 'required|string|max:80', 'event_name' => 'nullable|string|max:150',
            'work_request_id' => 'nullable|exists:work_requests,id', 'rate' => 'nullable|integer|min:0']);
        $date = CarbonImmutable::parse($d['work_date']);
        $p = Person::findOrFail($d['person_id']);
        // periksa perjanjian
        $contract = Contract::where('person_id', $p->id)->where('type', 'HARIAN')->whereNotIn('document_status', ['dibatalkan', 'digantikan'])
            ->where('start_date', '<=', $date)->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $date))->latest('start_date')->first();
        if (! $contract) {
            return back()->withInput()->with('err', "{$p->legal_name} tidak memiliki perjanjian harian yang berlaku pada ".Persona::tgl($date).'. Buat/perpanjang perjanjian terlebih dahulu.');
        }
        // benturan jadwal
        if (Assignment::where('person_id', $p->id)->whereDate('work_date', $date)->where('shift', $d['shift'])->whereNot('status', 'dibatalkan')->exists()) {
            return back()->withInput()->with('err', 'Benturan jadwal: personel sudah ditugaskan pada tanggal & shift yang sama.');
        }
        // DW 06: tarif per periode
        $rate = $d['rate'] ?? DailyRate::where('effective_from', '<=', $date)->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date))
            ->where(fn ($q) => $q->whereNull('department_id')->orWhere('department_id', $d['department_id']))->orderByDesc('department_id')->value('amount') ?? $contract->wage_min;
        $a = Assignment::create($d + ['contract_id' => $contract->id, 'employer_id' => $contract->employer_id, 'rate' => $rate, 'status' => 'terjadwal',
            'start_time' => ['pagi' => '07:00', 'siang' => '15:00', 'malam' => '23:00'][$d['shift']], 'end_time' => ['pagi' => '15:00', 'siang' => '23:00', 'malam' => '07:00'][$d['shift']]]);
        Audit::log('buat', $a, "Penugasan {$p->legal_name} {$date->format('d/m/Y')} ({$d['role']})");
        $m = DwDayCounter::monthly([$p->id], $date->startOfMonth(), $date->endOfMonth())->first();
        $total = ($m['actual'] ?? 0) + ($m['scheduled'] ?? 0);
        $msg = "Penugasan dibuat. Proyeksi hari kerja {$p->legal_name} bulan ini: {$total} hari.";

        return back()->with($total >= 21 ? 'err' : 'ok', $total >= 21 ? "PERINGATAN DW 05: proyeksi {$total} hari ≥ 21 pada ".$date->locale('id')->translatedFormat('F Y').'. '.$msg : $msg);
    }

    /** DW 03: verifikasi kehadiran aktual oleh supervisor/HOD. */
    public function verify(Request $r, Assignment $assignment)
    {
        $d = $r->validate(['attendance_status' => 'required|in:hadir,tidak_hadir']);
        $old = $assignment->attendance_status;
        if ($old && $old !== $d['attendance_status']) {
            $assignment->corrections()->create(['field' => 'attendance_status', 'old_value' => $old, 'new_value' => $d['attendance_status'], 'reason' => $r->input('reason', 'Koreksi supervisor'), 'requested_by' => auth()->id(), 'reviewed_by' => auth()->id(), 'status' => 'disetujui']);
        }
        $assignment->update(['attendance_status' => $d['attendance_status'], 'status' => $d['attendance_status'] === 'hadir' ? 'hadir' : 'tidak_hadir', 'verified_by' => auth()->id(), 'verified_at' => now(),
            'check_in' => $d['attendance_status'] === 'hadir' ? ($assignment->check_in ?? $assignment->start_time) : null, 'check_out' => $d['attendance_status'] === 'hadir' ? ($assignment->check_out ?? $assignment->end_time) : null]);
        Audit::log('verifikasi', $assignment, 'Verifikasi kehadiran: '.$d['attendance_status']);

        return back()->with('ok', 'Kehadiran diverifikasi.');
    }

    public function requests()
    {
        return view('dw.requests', [
            'requests' => WorkRequest::with('department', 'assignments.person', 'requester')->latest('work_date')->paginate(20),
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function storeRequest(Request $r)
    {
        $d = $r->validate(['department_id' => 'required|exists:departments,id', 'event_name' => 'required|string|max:150', 'work_date' => 'required|date', 'shift' => 'required|in:pagi,siang,malam',
            'role' => 'required|string|max:80', 'headcount' => 'required|integer|min:1|max:200', 'budget' => 'nullable|integer', 'notes' => 'nullable|string|max:500']);
        $w = WorkRequest::create($d + ['code' => 'KTN-'.Persona::today()->format('ym').'-'.str_pad(WorkRequest::withoutGlobalScopes()->count() + 1, 3, '0', STR_PAD_LEFT), 'status' => 'diajukan', 'requested_by' => auth()->id()]);
        ApprovalService::open('kebutuhan_tenaga', $w, "Kebutuhan {$w->headcount} {$w->role} – {$w->event_name}", $d);
        Audit::log('buat', $w, 'Pengajuan kebutuhan tenaga '.$w->code);

        return back()->with('ok', 'Kebutuhan tenaga diajukan untuk persetujuan HR & Finance.');
    }

    public function payments()
    {
        $unpaid = Assignment::with('person', 'department')->where('attendance_status', 'hadir')->whereDoesntHave('paymentItem')->orderBy('work_date')->get()->groupBy('person_id');

        return view('dw.payments', ['payments' => Payment::with('person', 'items', 'preparer', 'approver')->latest('period_start')->paginate(25), 'unpaid' => $unpaid]);
    }

    /** DW 06/07: pembayaran dari penugasan terverifikasi; satu penugasan hanya dapat dibayar sekali (unique). */
    public function storePayment(Request $r)
    {
        $d = $r->validate(['person_id' => 'required|exists:persons,id']);
        $items = Assignment::where('person_id', $d['person_id'])->where('attendance_status', 'hadir')->whereDoesntHave('paymentItem')->get();
        abort_if($items->isEmpty(), 422, 'Tidak ada penugasan terverifikasi yang belum dibayar.');
        $pay = DB::transaction(function () use ($items, $d) {
            $pay = Payment::create(['code' => 'PAY-DW-'.Persona::today()->format('ym').'-'.str_pad(Payment::withoutGlobalScopes()->count() + 1, 4, '0', STR_PAD_LEFT), 'person_id' => $d['person_id'],
                'period_label' => $items->min('work_date')->format('d/m').' – '.$items->max('work_date')->format('d/m/Y'), 'period_start' => $items->min('work_date'), 'period_end' => $items->max('work_date'),
                'gross_amount' => $items->sum('rate'), 'status' => 'diajukan', 'prepared_by' => auth()->id()]);
            foreach ($items as $a) { $pay->items()->create(['assignment_id' => $a->id, 'amount' => $a->rate]); }
            ApprovalService::open('pembayaran', $pay, "Pembayaran upah harian {$pay->person->legal_name} {$pay->period_label}", ['jumlah' => $pay->gross_amount, 'hari' => $items->count()]);

            return $pay;
        });
        Audit::log('buat', $pay, 'Pengajuan pembayaran '.$pay->code);

        return back()->with('ok', "Pengajuan {$pay->code} dibuat ({$items->count()} hari, ".Persona::rupiah($pay->gross_amount).'). Persetujuan oleh Finance; pembuat tidak dapat menyetujui sendiri.');
    }

    public function processPayment(Request $r, Payment $payment)
    {
        $d = $r->validate(['amount' => 'required|integer|min:1', 'method' => 'required|in:transfer,tunai']);
        abort_unless(in_array($payment->status, ['disetujui', 'dibayar_sebagian']), 422, 'Pembayaran harus disetujui terlebih dahulu.');
        $paid = min($payment->gross_amount, $payment->paid_amount + $d['amount']);
        $payment->update(['paid_amount' => $paid, 'status' => $paid >= $payment->gross_amount ? 'dibayar' : 'dibayar_sebagian', 'method' => $d['method'], 'paid_at' => Persona::today()]);
        Audit::log('bayar', $payment, 'Pembayaran '.Persona::rupiah($d['amount']).' ('.$d['method'].')');

        return back()->with('ok', 'Pembayaran dicatat. Sisa bayar: '.Persona::rupiah($payment->gross_amount - $paid));
    }
}
