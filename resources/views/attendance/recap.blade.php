@php use App\Support\Persona; @endphp
<x-layout title="Rekap kehadiran">
    <x-slot:header>Rekap kehadiran {{ $month->locale('id')->translatedFormat('F Y') }}</x-slot:header>
    <x-slot:sub>Data ini dipakai otomatis oleh payroll (tunjangan kehadiran, lembur, prorata).</x-slot:sub>
    <x-slot:actions>
        <form class="flex gap-2"><input type="month" name="bulan" value="{{ $month->format('Y-m') }}" class="input"><select name="departemen" class="input"><option value="">Semua</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('departemen') == $d->id)>{{ $d->name }}</option>@endforeach</select><button class="btn-light">Lihat</button></form>
        <a href="{{ route('kehadiran.rekap', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/> CSV</a>
    </x-slot:actions>
    @include('attendance._tabs')
    <div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>Personel</th><th class="text-center">Jadwal kerja</th><th class="text-center">Hadir</th><th class="text-center">Terlambat</th><th class="text-center">Menit terlambat</th><th class="text-center">Cuti/sakit/izin</th><th class="text-center">Alpa</th><th class="text-center">Lembur (jam)</th><th>Tingkat kehadiran</th></tr></thead><tbody>
    @foreach($people as $p)
        @php $a = $att[$p->id] ?? collect(); $s = $sched[$p->id] ?? 0; $h = $a->whereIn('status', ['hadir','terlambat'])->count(); $pct = $s ? round(100 * $h / $s) : null; @endphp
        <tr><td><a href="{{ route('personel.show', $p) }}" class="font-medium hover:underline">{{ $p->legal_name }}</a><div class="text-xs text-slate-500">{{ $p->department?->name }}</div></td>
            <td class="text-center">{{ $s }}</td><td class="text-center">{{ $a->where('status', 'hadir')->count() }}</td><td class="text-center {{ $a->where('status','terlambat')->count() ? 'text-amber-600 font-medium' : '' }}">{{ $a->where('status', 'terlambat')->count() }}</td>
            <td class="text-center">{{ $a->sum('late_minutes') }}</td><td class="text-center">{{ $a->whereIn('status', ['cuti','sakit','izin'])->count() }}</td><td class="text-center {{ $a->where('status','alpa')->count() ? 'text-rose-600 font-medium' : '' }}">{{ $a->where('status', 'alpa')->count() }}</td>
            <td class="text-center">{{ round(($ot[$p->id] ?? 0) / 60, 1) }}</td>
            <td>@if($pct !== null)<div class="flex items-center gap-2"><div class="w-24 h-1.5 bg-slate-100 rounded-full overflow-hidden"><div class="h-full {{ $pct >= 95 ? 'bg-emerald-500' : ($pct >= 85 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ min(100,$pct) }}%"></div></div><span class="text-xs">{{ $pct }}%</span></div>@endif</td></tr>
    @endforeach
    </tbody></table></div>
</x-layout>
