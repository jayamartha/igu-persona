@php use App\Support\Persona; @endphp
<x-layout title="Onboarding & offboarding">
    <x-slot:header>Onboarding & offboarding</x-slot:header>
    <x-slot:sub>Checklist digital untuk karyawan masuk dan keluar, dibuat dari template.</x-slot:sub>
    @if(auth()->user()->canDo('personel.kelola'))
    <form method="post" action="{{ route('checklist.store') }}" class="card p-4 mb-5 grid md:grid-cols-4 gap-2">@csrf
        <select name="person_id" class="input">@foreach($persons as $p)<option value="{{ $p->id }}">{{ $p->legal_name }}</option>@endforeach</select>
        <select name="kind" class="input"><option value="onboarding">Onboarding</option><option value="offboarding">Offboarding</option></select>
        <input type="date" name="target_date" class="input" required><button class="btn-primary justify-center">Buat checklist</button>
    </form>
    @endif
    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach($lists as $cl)
            @php $done = $cl->items->where('done', true)->count(); $tot = $cl->items->count(); @endphp
            <div class="card">
                <div class="card-h"><div><a href="{{ route('personel.show', $cl->person) }}" class="font-medium hover:underline">{{ $cl->person->legal_name }}</a><div class="text-xs text-slate-500">{{ $cl->person->department?->name }} · target {{ Persona::tgl($cl->target_date) }}</div></div><span class="{{ $cl->kind === 'onboarding' ? 'b-green' : 'b-red' }}">{{ $cl->kind }}</span></div>
                <div class="px-5 pt-3"><div class="h-1.5 bg-slate-100 rounded-full overflow-hidden"><div class="h-full bg-brand-500" style="width: {{ $tot ? 100*$done/$tot : 0 }}%"></div></div><div class="text-xs text-slate-500 mt-1">{{ $done }}/{{ $tot }} selesai</div></div>
                <ul class="p-3">
                    @foreach($cl->items as $it)
                        <li><form method="post" action="{{ route('checklist.item', $it) }}">@csrf<button class="w-full flex items-center gap-2 text-left text-sm px-2 py-1.5 rounded hover:bg-slate-50"><span class="grid place-items-center w-4 h-4 rounded border {{ $it->done ? 'bg-emerald-500 border-emerald-500 text-white' : 'border-slate-300' }} text-[10px]">{{ $it->done ? '✓' : '' }}</span><span class="flex-1 {{ $it->done ? 'line-through text-slate-400' : '' }}">{{ $it->task }}</span><span class="text-[10px] uppercase text-slate-400">{{ $it->owner_role }}</span></button></form></li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
</x-layout>
