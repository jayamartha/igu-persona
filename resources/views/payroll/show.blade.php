@php use App\Support\Persona; $u = auth()->user(); @endphp
<x-layout :title="'Payroll '.$run->code">
    <x-slot:crumb><a href="{{ route('payroll.index') }}" class="hover:underline">Payroll</a></x-slot:crumb>
    <x-slot:header>{{ $run->code }} · {{ \Carbon\Carbon::parse($run->period.'-01')->locale('id')->translatedFormat('F Y') }} ({{ strtoupper($run->kind) }})</x-slot:header>
    <x-slot:sub>{{ $run->employer->name }} · cut-off {{ Persona::tgl($run->cutoff_start) }} – {{ Persona::tgl($run->cutoff_end) }} · bayar {{ Persona::tgl($run->pay_date) }} · parameter {{ $run->rule_version ?? '—' }}</x-slot:sub>
    <x-slot:actions>
        @if(in_array($run->status, ['draf','dihitung']) && $u->canDo('bayar.kelola'))<form method="post" action="{{ route('payroll.hitung', $run) }}">@csrf<button class="btn-light">{{ $run->status === 'draf' ? 'Hitung' : 'Hitung ulang' }}</button></form>@endif
        @if($run->status === 'dihitung' && $u->canDo('bayar.kelola'))<form method="post" action="{{ route('payroll.status', $run) }}">@csrf<input type="hidden" name="to" value="diajukan"><button class="btn-primary">Ajukan persetujuan</button></form>@endif
        @if($run->status === 'disetujui' && $u->role === 'finance')<form method="post" action="{{ route('payroll.status', $run) }}">@csrf<input type="hidden" name="to" value="dibayar"><button class="btn-success">Tandai dibayar & rilis slip</button></form>@endif
        @if(in_array($run->status, ['disetujui','dibayar']) && $u->canDo('bayar.kelola'))<a href="{{ route('payroll.bank', $run) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/> File transfer bank</a>@endif
    </x-slot:actions>
    <div class="grid grid-cols-2 md:grid-cols-6 gap-3 mb-5">
        @foreach([['Status', ucfirst($run->status)], ['Karyawan', $run->employee_count], ['Total bruto', Persona::rupiah($run->total_gross)], ['BPJS & potongan', Persona::rupiah($run->total_deduction)], ['PPh 21', Persona::rupiah($run->total_tax)], ['Total neto ditransfer', Persona::rupiah($run->total_net)]] as [$l, $v])
            <div class="stat"><div class="text-xs text-slate-500">{{ $l }}</div><div class="font-semibold mt-1">{{ $v }}</div></div>
        @endforeach
    </div>
    @if($approval)
    <div class="card p-4 mb-5"><div class="text-sm font-medium mb-2">Alur persetujuan {{ $approval->code }} <span class="{{ $approval->status === 'disetujui' ? 'b-green' : 'b-yellow' }}">{{ $approval->status }}</span></div>
        <div class="flex flex-wrap gap-2">@foreach($approval->steps as $s)<div class="rounded-lg border px-3 py-2 text-xs {{ $s->decision === 'disetujui' ? 'bg-emerald-50 border-emerald-200' : ($approval->current_step === $s->step_no && $approval->status === 'menunggu' ? 'bg-amber-50 border-amber-200' : '') }}"><b>{{ $s->step_no }}. {{ $s->label }}</b><div>{{ $s->decision ? $s->decision.' · '.$s->approver?->name : 'menunggu '.config('persona.roles.'.$s->approver_role) }}</div></div>@endforeach</div></div>
    @endif
    <div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>Karyawan</th><th>PTKP/TER</th><th class="text-center">Hadir/jadwal</th><th class="text-center">Lembur</th><th class="text-right">Bruto</th><th class="text-right">BPJS karyawan</th><th class="text-right">PPh 21</th><th class="text-right">Potongan lain</th><th class="text-right">Neto</th><th class="text-right">BPJS perusahaan</th><th></th></tr></thead><tbody>
    @forelse($slips as $s)
        <tr><td><a href="{{ route('personel.show', $s->person) }}" class="font-medium hover:underline">{{ $s->person->legal_name }}</a><div class="text-xs text-slate-500">{{ $s->person->department?->name }}{{ $s->prorate_factor < 1 ? ' · prorata '.round($s->prorate_factor*100).'%' : '' }}</div></td>
            <td class="text-xs">{{ $s->ptkp_status }} / {{ $s->ter_category }} {{ rtrim(rtrim(number_format($s->tax_rate, 2, ',', ''), '0'), ',') }}%</td><td class="text-center">{{ $s->present_days }}/{{ $s->work_days }}</td><td class="text-center">{{ $s->overtime_minutes ? round($s->overtime_minutes/60,1).' j' : '—' }}</td>
            <td class="text-right">{{ Persona::rupiah($s->gross) }}</td><td class="text-right">{{ Persona::rupiah($s->bpjs_employee) }}</td><td class="text-right">{{ Persona::rupiah($s->tax) }}</td><td class="text-right">{{ Persona::rupiah($s->other_deductions) }}</td>
            <td class="text-right font-semibold">{{ Persona::rupiah($s->net) }}</td><td class="text-right text-slate-500">{{ Persona::rupiah($s->bpjs_employer) }}</td>
            <td><a href="{{ route('slip', $s) }}" target="_blank" class="text-brand-600 text-xs">Slip</a></td></tr>
    @empty<tr><td colspan="11" class="text-center py-8 text-slate-500">Belum dihitung.</td></tr>@endforelse
    </tbody></table></div>
</x-layout>
