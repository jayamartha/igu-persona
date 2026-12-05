@php use App\Support\Persona; @endphp
<x-layout title="Daily Worker">
    <x-slot:header>Daily Worker</x-slot:header>
    <x-slot:sub>Personel harian memiliki profil dan perjanjian tertulis. Ketersediaan dalam daftar tidak berarti sedang ditugaskan.</x-slot:sub>
    <x-slot:actions>@if(auth()->user()->canDo('personel.kelola'))<a href="{{ route('personel.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/> Registrasi daily worker</a>@endif</x-slot:actions>
    @include('dw._tabs')
    <form class="card p-4 mb-4 flex flex-wrap gap-3">
        <input name="q" value="{{ request('q') }}" class="input flex-1 min-w-[200px]" placeholder="Cari nama atau keterampilan…">
        <select name="ketersediaan" class="input w-48"><option value="">Semua ketersediaan</option>@foreach(['tersedia','terbatas','tidak_tersedia'] as $a)<option value="{{ $a }}" @selected(request('ketersediaan') === $a)>{{ str_replace('_',' ',$a) }}</option>@endforeach</select>
        <button class="btn-primary">Cari</button>
    </form>
    <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach($people as $p)
            @php $m = $month[$p->id] ?? ['actual' => 0, 'scheduled' => 0]; $c = $p->currentContract; $lvl = \App\Services\DwDayCounter::level($m['actual'], $m['scheduled']); @endphp
            <div class="card p-4">
                <div class="flex items-start gap-3">
                    <x-avatar :p="$p" class="w-10 h-10 text-xs" tone="bg-violet-100 text-violet-700"/>
                    <div class="flex-1 min-w-0">
                        <a href="{{ route('personel.show', $p) }}" class="font-medium hover:underline">{{ $p->legal_name }}</a>
                        <div class="text-xs text-slate-500">{{ $p->employee_no }} · {{ $p->position?->name ?? 'Jabatan belum terbaca' }}</div>
                    </div>
                    @if(isset($todayAssigned[$p->id]))<span class="b-blue">Bertugas hari ini</span>@else<span class="{{ $p->availability === 'tersedia' ? 'b-green' : 'b-gray' }}">{{ str_replace('_', ' ', $p->availability ?? 'tersedia') }}</span>@endif
                </div>
                <div class="text-xs text-slate-600 mt-3">{{ $p->skills ?? 'Keterampilan belum diisi' }}</div>
                <div class="mt-3 flex justify-between text-xs"><span>Hari kerja {{ $today->locale('id')->translatedFormat('F') }}</span><span class="font-semibold {{ ['melewati' => 'text-rose-600', 'proyeksi_melewati' => 'text-rose-600', 'mendekati' => 'text-amber-600', 'aman' => 'text-slate-700'][$lvl] }}">{{ $m['actual'] }} aktual + {{ $m['scheduled'] }} jadwal / 21</span></div>
                <div class="h-1.5 rounded-full bg-slate-100 mt-1 overflow-hidden flex"><div class="bg-violet-500" style="width: {{ min(100, 100 * $m['actual'] / 21) }}%"></div><div class="bg-violet-200" style="width: {{ min(100, 100 * $m['scheduled'] / 21) }}%"></div></div>
                <div class="mt-3 text-xs text-slate-500 flex justify-between">
                    <span>Perjanjian: {{ $c?->number ?? '—' }}</span>
                    <span>s.d. {{ Persona::tgl($c?->end_date) }}</span>
                </div>
            </div>
        @endforeach
    </div>
</x-layout>
