@php use App\Support\Persona;
$rows = $people->map(function ($p) use ($sched, $att, $leaves) {
    $s = $sched[$p->id] ?? null; $a = $att[$p->id] ?? null; $l = $leaves[$p->id] ?? null;
    $state = $a ? $a->status : ($l ? 'cuti' : ($s && $s->shift->is_off ? 'libur' : ($s ? 'belum' : 'tanpa_jadwal')));
    return compact('p', 's', 'a', 'l', 'state');
});
$count = $rows->countBy('state');
@endphp
<x-layout title="Kehadiran hari ini">
    <x-slot:header>Live attendance</x-slot:header>
    <x-slot:sub>{{ Persona::tgl($date, 'l, d F Y') }} · absen dari ponsel dengan GPS & geofence, mesin absensi, atau input manual.</x-slot:sub>
    <x-slot:actions><form class="flex gap-2"><input type="date" name="tanggal" value="{{ $date->format('Y-m-d') }}" class="input"><select name="departemen" class="input"><option value="">Semua departemen</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('departemen') == $d->id)>{{ $d->name }}</option>@endforeach</select><button class="btn-light">Lihat</button></form></x-slot:actions>
    @include('attendance._tabs')
    <div class="grid grid-cols-2 md:grid-cols-6 gap-3 mb-5">
        @foreach([['Tepat waktu', 'hadir', 'text-emerald-600'], ['Terlambat', 'terlambat', 'text-amber-600'], ['Belum absen', 'belum', 'text-slate-700'], ['Cuti / izin', 'cuti', 'text-sky-600'], ['Libur', 'libur', 'text-slate-500'], ['Alpa', 'alpa', 'text-rose-600']] as [$l, $k, $c])
            <div class="stat"><div class="text-xs text-slate-500">{{ $l }}</div><div class="text-2xl font-semibold {{ $c }}">{{ $count[$k] ?? 0 }}</div></div>
        @endforeach
    </div>
    <div class="card overflow-x-auto">
        <table class="tbl"><thead><tr><th>Personel</th><th>Shift</th><th>Masuk</th><th>Pulang</th><th>Lokasi absen</th><th>Metode</th><th>Status</th></tr></thead><tbody>
        @foreach($rows->sortBy(fn($r) => ['terlambat' => 0, 'belum' => 1, 'alpa' => 2, 'hadir' => 3, 'cuti' => 4, 'libur' => 5, 'tanpa_jadwal' => 6][$r['state']] ?? 9) as $r)
            <tr>
                <td><a href="{{ route('personel.show', $r['p']) }}" class="font-medium hover:underline">{{ $r['p']->legal_name }}</a><div class="text-xs text-slate-500">{{ $r['p']->position?->name }} · {{ $r['p']->department?->code }}</div></td>
                <td>@if($r['s'])<span class="badge text-white" style="background: {{ $r['s']->shift->color }}">{{ $r['s']->shift->name }}</span><div class="text-[11px] text-slate-500">{{ substr($r['s']->shift->start_time,0,5) }}–{{ substr($r['s']->shift->end_time,0,5) }}</div>@else<span class="text-xs text-slate-400">—</span>@endif</td>
                <td>{{ $r['a']?->clock_in?->format('H:i') ?? '—' }}@if($r['a']?->late_minutes)<div class="text-[11px] text-amber-600">+{{ $r['a']->late_minutes }} mnt</div>@endif</td>
                <td>{{ $r['a']?->clock_out?->format('H:i') ?? '—' }}</td>
                <td class="text-xs">@if($r['a']?->in_distance_m !== null)<span class="inline-flex items-center gap-1 {{ $r['a']->in_geofence ? 'text-emerald-600' : 'text-rose-600' }}"><x-icon name="map" class="w-3.5 h-3.5"/> {{ $r['a']->in_distance_m }} m {{ $r['a']->in_geofence ? 'dalam area' : 'luar area' }}</span>@else — @endif</td>
                <td class="text-xs">{{ $r['a']?->method ?? '' }}</td>
                <td>@switch($r['state'])
                    @case('hadir')<span class="b-green">Hadir</span>@break
                    @case('terlambat')<span class="b-yellow">Terlambat</span>@break
                    @case('belum')<span class="b-gray">Belum absen</span>@break
                    @case('cuti')<span class="b-blue">{{ $r['l']?->leaveType->name ?? 'Cuti' }}</span>@break
                    @case('libur')<span class="b-gray">Libur</span>@break
                    @case('alpa')<span class="b-red">Alpa</span>@break
                    @default<span class="text-xs text-slate-400">Tanpa jadwal</span>
                @endswitch</td>
            </tr>
        @endforeach
        </tbody></table>
    </div>
</x-layout>
