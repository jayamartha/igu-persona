<?php

namespace App\Http\Controllers;

use App\Models\Employer;
use App\Models\EmployeeComponent;
use App\Models\PayrollComponent;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\Person;
use App\Services\ApprovalService;
use App\Services\Audit;
use App\Services\PayrollCalculator;
use App\Support\Persona;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function index()
    {
        return view('payroll.index', ['runs' => PayrollRun::with('employer', 'approver')->latest('period')->latest('id')->get(), 'employers' => \App\Support\Tenant::employerOptions()->where('is_vendor', false)]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['period' => 'required|date_format:Y-m', 'kind' => 'required|in:reguler,thr', 'employer_id' => 'required|exists:employers,id', 'pay_date' => 'required|date']);
        abort_unless(\App\Support\Tenant::allows((int) $d['employer_id']), 403, 'PT tidak dapat dipilih.');
        $m = CarbonImmutable::parse($d['period'].'-01');
        // cut-off 21 bulan lalu s.d. 20 bulan berjalan
        $run = PayrollRun::create($d + ['code' => strtoupper($d['kind'] === 'thr' ? 'THR' : 'PR').'-'.$m->format('Ym').'-'.str_pad(PayrollRun::withoutGlobalScopes()->count() + 1, 2, '0', STR_PAD_LEFT),
            'cutoff_start' => $m->subMonth()->day(21), 'cutoff_end' => $m->day(20), 'status' => 'draf', 'created_by' => auth()->id()]);
        Audit::log('buat', $run, 'Membuat payroll '.$run->code);

        return redirect()->route('payroll.show', $run)->with('ok', 'Periode payroll dibuat. Klik "Hitung" untuk menghitung gaji dari data kehadiran.');
    }

    public static function eligible(PayrollRun $run)
    {
        return Person::with('currentContract')->where('employer_id', $run->employer_id)->whereIn('category', ['PKWT', 'PKWTT', 'MAGANG'])
            ->whereIn('status', ['aktif', 'perlu_verifikasi'])->whereHas('components')
            ->where(fn ($q) => $q->whereNull('first_join_date')->orWhereDate('first_join_date', '<=', $run->cutoff_end))->get();
    }

    public function calculate(PayrollRun $run)
    {
        abort_unless(in_array($run->status, ['draf', 'dihitung']), 422, 'Payroll yang sudah diajukan/disetujui tidak dihitung ulang.');
        PayrollCalculator::run($run, self::eligible($run));
        Audit::log('hitung', $run, 'Menghitung payroll '.$run->code);

        return back()->with('ok', "Payroll dihitung untuk {$run->fresh()->employee_count} karyawan (parameter {$run->fresh()->rule_version}).");
    }

    public function status(Request $r, PayrollRun $run)
    {
        $to = $r->validate(['to' => 'required|in:diajukan,dibayar'])['to'];
        if ($to === 'diajukan') {
            abort_unless($run->status === 'dihitung' && $r->user()->canDo('bayar.kelola'), 403);
            $run->update(['status' => 'diajukan']);
            ApprovalService::open('payroll', $run, "Payroll {$run->code} ({$run->employee_count} karyawan, ".Persona::rupiah($run->total_net).')', $run->only(['period', 'kind', 'total_gross', 'total_tax', 'total_net', 'rule_version']));
        } else {
            abort_unless($run->status === 'disetujui' && $r->user()->role === 'finance', 403, 'Hanya Finance yang mencatat pembayaran payroll yang telah disetujui.');
            $run->update(['status' => 'dibayar']);
            $run->payslips()->update(['released' => true]);
        }
        Audit::log('ubah', $run, 'Status payroll → '.$to);

        return back()->with('ok', $to === 'diajukan' ? 'Payroll diajukan: HR → Finance → Pemilik/OR.' : 'Payroll ditandai dibayar; slip gaji dirilis ke layanan mandiri.');
    }

    public function show(PayrollRun $run)
    {
        return view('payroll.show', ['run' => $run->load('employer', 'creator', 'approver'), 'slips' => $run->payslips()->with('person.department')->get()->sortBy('person.legal_name'),
            'approval' => \App\Models\ApprovalRequest::with('steps.approver')->where('subject_type', PayrollRun::class)->where('subject_id', $run->id)->latest()->first()]);
    }

    public function bankFile(PayrollRun $run)
    {
        abort_unless(in_array($run->status, ['disetujui', 'dibayar']), 422, 'File transfer hanya untuk payroll yang telah disetujui.');
        Audit::log('ekspor', $run, 'Unduh file transfer bank '.$run->code);
        $rows = $run->payslips()->with('person')->get()->map(fn ($s) => [$s->person->employee_no, $s->person->legal_name, $s->person->bank_name ?? '-', $s->person->bank_account ?? '-', $s->net, 'Gaji '.$run->period]);

        return ReportController::csv("transfer-{$run->code}.csv", ['No Personel', 'Nama', 'Bank', 'No Rekening', 'Jumlah', 'Keterangan'], $rows);
    }

    public function slip(Payslip $payslip)
    {
        $u = auth()->user();
        $own = $u->person_id === $payslip->person_id && $payslip->released;
        abort_unless($own || in_array($u->role, ['hr', 'finance', 'owner']), 403);
        Audit::log('lihat', $payslip->person, 'Membuka slip gaji '.$payslip->run->code);

        return view('payroll.slip', ['s' => $payslip->load('run.employer', 'person.department', 'person.position')]);
    }

    public function components()
    {
        $comps = PayrollComponent::orderBy('sort')->get();
        $people = Person::with(['components.component', 'department'])->whereHas('components')->orderBy('legal_name')->get();

        return view('payroll.components', compact('comps', 'people'));
    }
}
