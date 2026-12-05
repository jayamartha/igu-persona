<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\EmployeeComponent;
use App\Models\OvertimeRequest;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\Person;
use App\Models\Reimbursement;
use App\Models\Schedule;
use Carbon\CarbonImmutable;

class PayrollCalculator
{
    public static function terCategory(?string $ptkp): string
    {
        return config('persona_payroll.ter_category.'.($ptkp ?: 'TK/0'), 'A');
    }

    public static function terRate(string $cat, int $gross): float
    {
        foreach (config("persona_payroll.ter.$cat") as [$max, $rate]) {
            if ($gross <= $max) {
                return (float) $rate;
            }
        }

        return 34.0;
    }

    /** Upah lembur per permintaan (pola PP 35/2021: hari kerja jam ke-1 1,5x, berikutnya 2x; hari libur 2x/3x/4x). */
    public static function overtimePay(int $minutes, bool $holiday, int $monthlyWage): int
    {
        $hourly = $monthlyWage / config('persona_payroll.overtime_divisor');
        $h = $minutes / 60;
        if (! $holiday) {
            $mult = min($h, 1) * 1.5 + max($h - 1, 0) * 2;
        } else {
            $mult = min($h, 8) * 2 + min(max($h - 8, 0), 1) * 3 + max($h - 9, 0) * 4;
        }

        return (int) round($hourly * $mult);
    }

    public static function components(Person $p, CarbonImmutable $at)
    {
        return EmployeeComponent::with('component')->where('person_id', $p->id)
            ->where('effective_from', '<=', $at)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $at))
            ->get()->sortBy('component.sort');
    }

    public static function calculate(PayrollRun $run, Person $p): Payslip
    {
        $cfg = config('persona_payroll.bpjs');
        // Tarif JKK mengikuti kelompok risiko masing-masing PT (diatur di Organisasi › PT).
        if ($run->employer?->jkk_rate !== null && $run->employer?->jkk_rate !== '') {
            $cfg['jkk_employer'] = (float) $run->employer->jkk_rate;
        }
        $start = CarbonImmutable::parse($run->cutoff_start);
        $end = CarbonImmutable::parse($run->cutoff_end);
        $comps = self::components($p, $end);
        $lines = [];

        // proporsional bila masuk/keluar di tengah periode
        $periodDays = $start->diffInDays($end) + 1;
        $from = $p->first_join_date && $p->first_join_date->gt($start) ? CarbonImmutable::parse($p->first_join_date) : $start;
        $contractEnd = optional($p->currentContract)->end_date;
        $to = $contractEnd && $contractEnd->lt($end) && $contractEnd->gte($start) ? CarbonImmutable::parse($contractEnd) : $end;
        $factor = $from->gt($to) ? 0 : round(($from->diffInDays($to) + 1) / $periodDays, 4);

        $workDays = Schedule::where('person_id', $p->id)->whereBetween('work_date', [$start, $end])
            ->whereHas('shift', fn ($q) => $q->where('is_off', false))->count();
        $att = Attendance::where('person_id', $p->id)->whereBetween('work_date', [$start, $end])->get();
        $present = $att->whereIn('status', ['hadir', 'terlambat'])->count();

        $gross = 0; $taxable = 0; $bpjsBase = 0; $wageForOt = 0; $otherDed = 0;
        foreach ($comps as $ec) {
            $c = $ec->component;
            if ($c->type === 'potongan') {
                $otherDed += $ec->amount;
                $lines[] = ['code' => $c->code, 'name' => $c->name, 'type' => 'potongan', 'amount' => $ec->amount];
                continue;
            }
            $amount = $c->code === 'T_HADIR' ? $ec->amount * $present : (int) round($ec->amount * ($c->is_fixed ? $factor : 1));
            $label = $c->code === 'T_HADIR' ? $c->name." ($present hari)" : $c->name.($factor < 1 && $c->is_fixed ? ' (prorata '.round($factor * 100).'%)' : '');
            $lines[] = ['code' => $c->code, 'name' => $label, 'type' => 'pendapatan', 'amount' => $amount];
            $gross += $amount;
            if ($c->taxable) { $taxable += $amount; }
            if ($c->bpjs_base) { $bpjsBase += $ec->amount; $wageForOt += $ec->amount; }
        }

        $otMinutes = 0;
        if ($run->kind === 'reguler') {
            foreach (OvertimeRequest::where('person_id', $p->id)->where('status', 'disetujui')->whereBetween('work_date', [$start, $end])->get() as $ot) {
                $pay = self::overtimePay($ot->minutes, $ot->is_holiday, $wageForOt);
                $ot->update(['amount' => $pay]);
                $otMinutes += $ot->minutes;
                $gross += $pay; $taxable += $pay;
                $lines[] = ['code' => 'LEMBUR', 'name' => 'Lembur '.$ot->work_date->format('d/m').' ('.round($ot->minutes / 60, 1).' jam)', 'type' => 'pendapatan', 'amount' => $pay];
            }
            foreach (Reimbursement::where('person_id', $p->id)->where('status', 'disetujui')->whereNull('payroll_run_id')->get() as $r) {
                $gross += $r->amount;
                $lines[] = ['code' => 'REIMB', 'name' => 'Reimbursement '.$r->code, 'type' => 'pendapatan', 'amount' => $r->amount, 'non_taxable' => true];
                $r->update(['payroll_run_id' => $run->id]);
            }
        }

        if ($run->kind === 'thr') {
            $months = $p->first_join_date ? CarbonImmutable::parse($p->first_join_date)->diffInMonths($run->pay_date) : 0;
            $thr = $months >= 12 ? $bpjsBase : (int) round($bpjsBase * max($months, 0) / 12);
            $lines = [['code' => 'THR', 'name' => 'THR Keagamaan ('.($months >= 12 ? 'masa kerja ≥ 12 bulan' : (int) $months.'/12 bulan').')', 'type' => 'pendapatan', 'amount' => $thr]];
            $gross = $taxable = $thr; $otherDed = 0;
            $empBpjs = $erBpjs = 0;
        } else {
            $jpBase = min($bpjsBase, $cfg['jp_wage_cap']);
            $kesBase = min($bpjsBase, $cfg['kes_wage_cap']);
            $er = [
                'JHT (perusahaan)' => $bpjsBase * $cfg['jht_employer'] / 100,
                'JP (perusahaan)' => $jpBase * $cfg['jp_employer'] / 100,
                'JKK (perusahaan)' => $bpjsBase * $cfg['jkk_employer'] / 100,
                'JKM (perusahaan)' => $bpjsBase * $cfg['jkm_employer'] / 100,
                'BPJS Kesehatan (perusahaan)' => $kesBase * $cfg['kes_employer'] / 100,
            ];
            $ee = [
                'BPJS JHT 2%' => $bpjsBase * $cfg['jht_employee'] / 100,
                'BPJS JP 1%' => $jpBase * $cfg['jp_employee'] / 100,
                'BPJS Kesehatan 1%' => $kesBase * $cfg['kes_employee'] / 100,
            ];
            foreach ($ee as $n => $v) { $lines[] = ['code' => 'BPJS', 'name' => $n, 'type' => 'potongan', 'amount' => (int) round($v)]; }
            foreach ($er as $n => $v) { $lines[] = ['code' => 'BPJS_ER', 'name' => $n, 'type' => 'perusahaan', 'amount' => (int) round($v)]; }
            $empBpjs = (int) round(array_sum($ee));
            $erBpjs = (int) round(array_sum($er));
            // natura/premi yang dibayar pemberi kerja dan menambah bruto PPh 21: JKK, JKM, BPJS Kesehatan
            $taxable += (int) round($er['JKK (perusahaan)'] + $er['JKM (perusahaan)'] + $er['BPJS Kesehatan (perusahaan)']);
        }

        $cat = self::terCategory($p->ptkp_status);
        $rate = self::terRate($cat, $taxable);
        $tax = (int) floor($taxable * $rate / 100);
        $lines[] = ['code' => 'PPH21', 'name' => "PPh 21 TER $cat ".rtrim(rtrim(number_format($rate, 2, ',', ''), '0'), ',')."% × ".\App\Support\Persona::rupiah($taxable), 'type' => 'potongan', 'amount' => $tax];

        $net = $gross - $empBpjs - $tax - $otherDed;

        return Payslip::updateOrCreate(['payroll_run_id' => $run->id, 'person_id' => $p->id], [
            'ptkp_status' => $p->ptkp_status ?: 'TK/0', 'ter_category' => $cat,
            'work_days' => $workDays, 'present_days' => $present, 'prorate_factor' => $factor,
            'overtime_minutes' => $otMinutes, 'gross' => $gross, 'bpjs_employee' => $empBpjs,
            'bpjs_employer' => $erBpjs, 'tax' => $tax, 'tax_rate' => $rate, 'other_deductions' => $otherDed,
            'net' => max($net, 0), 'lines' => $lines, 'bank_name' => $p->bank_name,
        ]);
    }

    public static function run(PayrollRun $run, $persons): PayrollRun
    {
        foreach ($persons as $p) {
            self::calculate($run, $p);
        }
        $s = $run->payslips()->get();
        $run->update([
            'status' => 'dihitung', 'employee_count' => $s->count(),
            'total_gross' => $s->sum('gross'), 'total_deduction' => $s->sum('bpjs_employee') + $s->sum('other_deductions'),
            'total_tax' => $s->sum('tax'), 'total_net' => $s->sum('net'),
            'total_employer_cost' => $s->sum('gross') + $s->sum('bpjs_employer'),
            'rule_version' => config('persona_payroll.version'),
        ]);

        return $run;
    }
}

