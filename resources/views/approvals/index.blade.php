@php use App\Support\Persona; @endphp
<x-layout title="Persetujuan">
    <x-slot:header>Kotak persetujuan</x-slot:header>
    <x-slot:sub>Hanya langkah yang menjadi wewenang peran Anda ({{ auth()->user()->role_label }}). Penandatangan berkonflik kepentingan tidak menjadi satu-satunya penyetuju.</x-slot:sub>
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 space-y-4">
            @forelse($mine as $a)
                @php $step = $a->steps->firstWhere('step_no', $a->current_step); @endphp
                <div class="card">
                    <div class="card-h"><div><span class="b-yellow mr-1">{{ str_replace('_', ' ', $a->type) }}</span> <span class="font-medium">{{ $a->title }}</span><div class="text-xs text-slate-500">{{ $a->code }} · diajukan {{ $a->requester?->name }} · {{ $a->created_at->locale('id')->diffForHumans() }}</div></div>
                        @if($a->subject instanceof \App\Models\Contract)<a href="{{ route('kontrak.show', $a->subject) }}" class="btn-light btn-sm">Buka kontrak</a>@elseif($a->subject instanceof \App\Models\PayrollRun)<a href="{{ route('payroll.show', $a->subject) }}" class="btn-light btn-sm">Buka payroll</a>@endif</div>
                    <div class="card-b">
                        <div class="flex flex-wrap gap-2 mb-3">@foreach($a->steps as $s)<span class="{{ $s->decision === 'disetujui' ? 'b-green' : ($s->step_no === $a->current_step ? 'b-yellow' : 'b-gray') }}">{{ $s->step_no }}. {{ $s->label }}</span>@endforeach</div>
                        @if($a->snapshot)<div class="text-xs bg-slate-50 rounded p-2 mb-3 grid grid-cols-2 md:grid-cols-3 gap-1">@foreach($a->snapshot as $k => $v)<div><span class="text-slate-500">{{ str_replace('_',' ',$k) }}:</span> {{ is_array($v) ? json_encode($v) : (is_numeric($v) && $v > 10000 ? Persona::rupiah($v) : $v) }}</div>@endforeach</div>@endif
                        <form method="post" action="{{ route('persetujuan.putus', $a) }}" class="flex flex-wrap gap-2">@csrf
                            <input name="note" class="input flex-1 min-w-[200px]" placeholder="Catatan / evaluasi (wajib bila menolak)">
                            <button name="decision" value="disetujui" class="btn-success">Setujui – {{ $step->label }}</button>
                            <button name="decision" value="ditolak" class="btn-danger">Tolak</button>
                        </form>
                    </div>
                </div>
            @empty
                @if($self->flatten()->isEmpty())<div class="card p-8 text-center text-slate-500">Tidak ada pengajuan yang menunggu Anda. 🎉</div>@endif
            @endforelse

            @foreach($self as $type => $items)
                @if($items->count())
                <div class="card"><div class="card-h"><span class="card-t">Pengajuan {{ ['cuti' => 'cuti', 'lembur' => 'lembur', 'koreksi' => 'koreksi kehadiran', 'tugas_luar' => 'izin tugas luar', 'reimburse' => 'reimbursement'][$type] }}</span><span class="b-yellow">{{ $items->count() }}</span></div>
                    <table class="tbl"><tbody>
                    @foreach($items as $it)
                        <tr><td><span class="font-medium">{{ $it->person->legal_name }}</span><div class="text-xs text-slate-500">{{ $it->reason ?? $it->description }}</div></td>
                            <td class="text-sm">
                                @if($type === 'cuti'){{ $it->leaveType->name }} · {{ Persona::tgl($it->start_date, 'd M') }} – {{ Persona::tgl($it->end_date) }} ({{ $it->days }} hr)
                                @elseif($type === 'lembur'){{ Persona::tgl($it->work_date) }} · {{ substr($it->start_time,0,5) }}–{{ substr($it->end_time,0,5) }} ({{ round($it->minutes/60,1) }} jam)
                                @elseif($type === 'tugas_luar'){{ Persona::tgl($it->work_date) }}@if($it->end_date && ! $it->end_date->isSameDay($it->work_date)) – {{ Persona::tgl($it->end_date) }}@endif · {{ substr($it->requested_in,0,5) }}–{{ substr($it->requested_out,0,5) }}<div class="text-xs text-slate-500">Tujuan: {{ $it->destination }}</div>
                                @elseif($type === 'koreksi'){{ Persona::tgl($it->work_date) }} · masuk {{ substr($it->requested_in,0,5) ?: '—' }} pulang {{ substr($it->requested_out,0,5) ?: '—' }}<div class="text-xs text-slate-500">nilai lama: {{ $it->old_values ?? 'tidak ada' }}</div>
                                @else {{ str_replace('_',' ',$it->category) }} · {{ Persona::rupiah($it->amount) }} · {{ Persona::tgl($it->expense_date) }} @endif
                            </td>
                            <td class="text-right whitespace-nowrap"><form method="post" action="{{ route('persetujuan.mandiri', [$type, $it->id]) }}" class="inline-flex gap-1">@csrf<button name="decision" value="disetujui" class="btn-success btn-sm">Setujui</button><button name="decision" value="ditolak" class="btn-light btn-sm">Tolak</button></form></td></tr>
                    @endforeach
                    </tbody></table></div>
                @endif
            @endforeach
        </div>
        <div class="card h-fit"><div class="card-h"><span class="card-t">Riwayat pengajuan</span></div>
            <ul class="divide-y">@foreach($history as $h)<li class="px-4 py-2.5 text-sm"><div class="flex justify-between gap-2"><span class="truncate">{{ $h->title }}</span><span class="{{ $h->status === 'disetujui' ? 'b-green' : ($h->status === 'ditolak' ? 'b-red' : 'b-yellow') }}">{{ $h->status }}</span></div><div class="text-xs text-slate-500">{{ $h->code }} · langkah {{ $h->current_step }}/{{ $h->steps->count() }}</div></li>@endforeach</ul></div>
    </div>
</x-layout>
