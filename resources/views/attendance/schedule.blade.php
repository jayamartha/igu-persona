@php use App\Support\Persona; @endphp
<x-layout title="Jadwal shift">
    <x-slot:header>Jadwal shift</x-slot:header>
    <x-slot:sub>Minggu {{ Persona::tgl($start) }} – {{ Persona::tgl($start->addDays(6)) }} · shift malam melewati tengah malam dicatat ke tanggal mulai shift.</x-slot:sub>
    <x-slot:actions>
        <a href="{{ route('kehadiran.jadwal', ['minggu' => $start->subWeek()->format('Y-m-d'), 'departemen' => request('departemen')]) }}" class="btn-light">‹ Minggu lalu</a>
        <a href="{{ route('kehadiran.jadwal', ['minggu' => $start->addWeek()->format('Y-m-d'), 'departemen' => request('departemen')]) }}" class="btn-light">Minggu depan ›</a>
    </x-slot:actions>
    @include('attendance._tabs')
    <div class="flex flex-wrap gap-2 mb-4 items-center">
        <form class="flex gap-2"><input type="hidden" name="minggu" value="{{ $start->format('Y-m-d') }}"><select name="departemen" class="input" onchange="this.form.submit()"><option value="">Semua departemen</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('departemen') == $d->id)>{{ $d->name }}</option>@endforeach</select></form>
        @foreach($shifts as $s)<span class="badge text-white" style="background: {{ $s->color }}">{{ $s->code }} · {{ $s->name }} {{ $s->is_off ? '' : substr($s->start_time,0,5).'–'.substr($s->end_time,0,5) }}</span>@endforeach
    </div>
    @if(auth()->user()->canDo('dw.kelola'))
    <details class="card mb-4"><summary class="px-5 py-3 cursor-pointer font-medium text-sm">+ Atur jadwal massal</summary>
        <form method="post" action="{{ route('kehadiran.jadwal.store') }}" class="p-5 pt-0 grid md:grid-cols-5 gap-3">@csrf
            <select name="person_ids[]" multiple class="input md:col-span-2 h-32">@foreach($people as $p)<option value="{{ $p->id }}">{{ $p->legal_name }} ({{ $p->department?->code }})</option>@endforeach</select>
            <div class="space-y-2"><select name="shift_id" class="input">@foreach($shifts as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select><label class="text-xs flex gap-1"><input type="checkbox" name="skip_weekend" value="1" checked> Lewati hari Minggu</label></div>
            <div class="space-y-2"><input type="date" name="from" value="{{ $start->format('Y-m-d') }}" class="input"><input type="date" name="to" value="{{ $start->addDays(6)->format('Y-m-d') }}" class="input"></div>
            <button class="btn-primary justify-center h-fit">Simpan jadwal</button>
        </form>
    </details>
    @endif
    <div class="card overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Personel</th>@foreach($days as $d)<th class="text-center {{ isset($holidays[$d->toDateString()]) ? 'text-rose-600' : '' }}">{{ $d->locale('id')->translatedFormat('D d/m') }}@if(isset($holidays[$d->toDateString()]))<div class="text-[10px] normal-case font-normal">{{ $holidays[$d->toDateString()]->name }}</div>@endif</th>@endforeach</tr></thead>
            <tbody>
            @foreach($people as $p)
                <tr><td class="whitespace-nowrap"><span class="font-medium">{{ $p->legal_name }}</span><div class="text-xs text-slate-500">{{ $p->department?->code }} · {{ $p->position?->name }}</div></td>
                    @foreach($days as $d)
                        @php $s = $sched[$p->id][$d->toDateString()] ?? null; @endphp
                        <td class="text-center">@if($s)<span class="inline-block w-9 rounded py-1 text-xs font-semibold text-white" style="background: {{ $s->shift->color }}" title="{{ $s->shift->name }}">{{ $s->shift->code }}</span>@else<span class="text-slate-300">·</span>@endif</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-layout>
