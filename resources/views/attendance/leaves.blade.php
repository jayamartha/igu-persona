@php use App\Support\Persona; $st = fn($s) => ['disetujui' => 'b-green', 'ditolak' => 'b-red'][$s] ?? 'b-yellow'; @endphp
<x-layout title="Cuti & lembur">
    <x-slot:header>Cuti, lembur & koreksi kehadiran</x-slot:header>
    <x-slot:sub>Pengajuan dari layanan mandiri; persetujuan oleh HOD/HR di menu Persetujuan.</x-slot:sub>
    <x-slot:actions><a href="{{ route('persetujuan.index') }}" class="btn-primary">Buka kotak persetujuan</a></x-slot:actions>
    @include('attendance._tabs')
    <div class="grid lg:grid-cols-2 gap-5">
        <div class="card"><div class="card-h"><span class="card-t">Pengajuan cuti</span></div>
            <table class="tbl"><thead><tr><th>Personel</th><th>Jenis</th><th>Tanggal</th><th>Status</th></tr></thead><tbody>
            @foreach($leaves as $l)<tr><td>{{ $l->person->legal_name }}<div class="text-xs text-slate-500">{{ $l->reason }}</div></td><td>{{ $l->leaveType->name }}</td><td class="text-xs whitespace-nowrap">{{ Persona::tgl($l->start_date, 'd M') }} – {{ Persona::tgl($l->end_date) }}<div>{{ $l->days }} hari</div></td><td><span class="{{ $st($l->status) }}">{{ $l->status }}</span><div class="text-[11px] text-slate-500">{{ $l->reviewer?->name }}</div></td></tr>@endforeach
            </tbody></table></div>
        <div class="card"><div class="card-h"><span class="card-t">Pengajuan lembur</span><span class="text-xs text-slate-500">upah dihitung otomatis di payroll</span></div>
            <table class="tbl"><thead><tr><th>Personel</th><th>Tanggal</th><th>Durasi</th><th class="text-right">Upah</th><th>Status</th></tr></thead><tbody>
            @foreach($overtimes as $o)<tr><td>{{ $o->person->legal_name }}<div class="text-xs text-slate-500">{{ $o->reason }}</div></td><td class="text-xs whitespace-nowrap">{{ Persona::tgl($o->work_date) }}{{ $o->is_holiday ? ' (libur)' : '' }}<div>{{ substr($o->start_time,0,5) }}–{{ substr($o->end_time,0,5) }}</div></td><td>{{ round($o->minutes/60, 1) }} jam</td><td class="text-right">{{ Persona::rupiah($o->amount) }}</td><td><span class="{{ $st($o->status) }}">{{ $o->status }}</span></td></tr>@endforeach
            </tbody></table></div>
        <div class="card"><div class="card-h"><span class="card-t">Koreksi kehadiran</span></div>
            <table class="tbl"><thead><tr><th>Personel</th><th>Tanggal</th><th>Nilai lama → baru</th><th>Status</th></tr></thead><tbody>
            @foreach($corrections as $c)<tr><td>{{ $c->person->legal_name }}<div class="text-xs text-slate-500">{{ $c->reason }}</div></td><td>{{ Persona::tgl($c->work_date) }}</td><td class="text-xs">{{ $c->old_values ?? '—' }} → {{ substr($c->requested_in,0,5) }}/{{ substr($c->requested_out,0,5) }}</td><td><span class="{{ $st($c->status) }}">{{ $c->status }}</span></td></tr>@endforeach
            </tbody></table></div>
        <div class="card"><div class="card-h"><span class="card-t">Hari libur & cuti bersama</span></div>
            <ul class="divide-y">@foreach($holidays as $h)<li class="px-5 py-2 text-sm flex justify-between"><span>{{ $h->name }}</span><span class="text-slate-500">{{ Persona::tgl($h->date, 'D, d M Y') }}</span></li>@endforeach</ul></div>
    </div>
</x-layout>
