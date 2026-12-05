<x-layout title="Hari kerja daily worker">
    <x-slot:header>Hari kerja daily worker per bulan</x-slot:header>
    <x-slot:sub>DW 04/05 · Hari kerja aktual unik per orang, pemberi kerja dan bulan kalender, lintas departemen/event. Angka kecil = proyeksi terjadwal (terpisah dari aktual).</x-slot:sub>
    @include('dw._tabs')
    <div class="flex flex-wrap gap-3 mb-4 text-xs">
        <span class="b-gray">&lt; 18 aman</span><span class="b-yellow">18–20 mendekati batas</span><span class="b-red">≥ 21 hari</span><span class="badge bg-rose-600 text-white">3 bulan berturut ≥ 21 → indikator PKWTT demi hukum</span>
    </div>
    <div class="card overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Personel</th>@foreach($months as $m)<th class="text-center">{{ \Carbon\Carbon::parse($m.'-01')->locale('id')->translatedFormat('M Y') }}</th>@endforeach<th>Rangkaian ≥21</th></tr></thead>
            <tbody>
            @foreach($people as $p)
                <tr class="{{ $streaks[$p->id] >= 3 ? 'bg-rose-50' : '' }}">
                    <td><a href="{{ route('personel.show', $p) }}" class="font-medium hover:underline">{{ $p->legal_name }}</a><div class="text-xs text-slate-500">{{ $p->employee_no }}</div></td>
                    @foreach($months as $m)
                        @php $v = $grid[$p->id][$m] ?? null; $a = $v['actual'] ?? 0; @endphp
                        <td class="text-center">
                            @if($v)<span class="inline-block min-w-[2.2rem] rounded-md px-1.5 py-0.5 font-semibold {{ $a >= 21 ? 'bg-rose-100 text-rose-700' : ($a >= 18 ? 'bg-amber-100 text-amber-800' : 'text-slate-700') }}">{{ $a }}</span>@if($v['scheduled'])<div class="text-[11px] text-slate-400">+{{ $v['scheduled'] }}</div>@endif
                            @else<span class="text-slate-300">·</span>@endif
                        </td>
                    @endforeach
                    <td>@if($streaks[$p->id] >= 3)<span class="badge bg-rose-600 text-white">{{ $streaks[$p->id] }} bulan</span>@elseif($streaks[$p->id])<span class="b-yellow">{{ $streaks[$p->id] }} bulan</span>@else<span class="text-slate-400">–</span>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @if($double->count())
    <div class="card mt-5"><div class="card-h"><span class="card-t">Bukti tanpa hitungan ganda</span></div>
        <div class="card-b text-sm text-slate-600">Penugasan di dua departemen/event pada tanggal yang sama dihitung <b>satu hari kerja</b>:
            <ul class="list-disc pl-5 mt-2">@foreach($double as $d)<li>{{ $d->person->legal_name }} · {{ \App\Support\Persona::tgl($d->work_date) }} · {{ $d->n }} penugasan → 1 hari</li>@endforeach</ul></div></div>
    @endif
</x-layout>
