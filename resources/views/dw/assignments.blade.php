@php use App\Support\Persona; $u = auth()->user(); @endphp
<x-layout title="Penugasan daily worker">
    <x-slot:header>Penugasan & verifikasi kehadiran</x-slot:header>
    <x-slot:sub>Sistem memeriksa perjanjian yang berlaku, benturan jadwal dan proyeksi 21 hari sebelum penugasan disimpan.</x-slot:sub>
    @include('dw._tabs')
    @if($u->canDo('dw.kelola'))
    <form method="post" action="{{ route('dw.penugasan.store') }}" class="card p-4 mb-5 grid md:grid-cols-8 gap-2">@csrf
        <select name="person_id" class="input md:col-span-2" required><option value="">Pilih daily worker…</option>@foreach($workers as $w)<option value="{{ $w->id }}">{{ $w->legal_name }}</option>@endforeach</select>
        <input type="date" name="work_date" value="{{ $today->addDay()->format('Y-m-d') }}" class="input" required>
        <select name="shift" class="input"><option value="pagi">Pagi</option><option value="siang">Siang</option><option value="malam">Malam</option></select>
        <select name="department_id" class="input">@foreach($departments as $d)<option value="{{ $d->id }}" @selected($u->department_id == $d->id)>{{ $d->name }}</option>@endforeach</select>
        <input name="role" class="input" placeholder="Peran (Waiter…)" required>
        <input name="event_name" class="input" placeholder="Event / lokasi">
        <button class="btn-primary justify-center">Tugaskan</button>
    </form>
    @endif
    <form class="flex flex-wrap gap-2 mb-4 items-end">
        <div><label class="label">Dari</label><input type="date" name="dari" value="{{ $from->format('Y-m-d') }}" class="input"></div>
        <div><label class="label">Sampai</label><input type="date" name="sampai" value="{{ $to->format('Y-m-d') }}" class="input"></div>
        <div><label class="label">Departemen</label><select name="departemen" class="input"><option value="">Semua</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('departemen') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
        <button class="btn-light">Tampilkan</button>
    </form>
    @forelse($rows as $date => $list)
        <div class="card mb-4">
            <div class="card-h"><span class="card-t">{{ Persona::tgl($date, 'l, d F Y') }} @if($date === $today->toDateString())<span class="b-blue ml-1">Hari ini</span>@endif</span><span class="text-xs text-slate-500">{{ $list->count() }} penugasan · {{ Persona::rupiah($list->sum('rate')) }}</span></div>
            <table class="tbl"><thead><tr><th>Personel</th><th>Shift</th><th>Peran</th><th>Departemen / event</th><th>Tarif</th><th>Kehadiran</th><th>Pembayaran</th></tr></thead><tbody>
            @foreach($list as $a)
                <tr>
                    <td><a href="{{ route('personel.show', $a->person) }}" class="font-medium hover:underline">{{ $a->person->legal_name }}</a></td>
                    <td>{{ ucfirst($a->shift) }}<div class="text-xs text-slate-500">{{ substr($a->start_time, 0, 5) }}–{{ substr($a->end_time, 0, 5) }}</div></td>
                    <td>{{ $a->role }}</td>
                    <td>{{ $a->department->name }}<div class="text-xs text-slate-500">{{ $a->event_name }}</div></td>
                    <td>{{ Persona::rupiah($a->rate) }}</td>
                    <td>
                        @if($a->attendance_status)<span class="{{ $a->attendance_status === 'hadir' ? 'b-green' : 'b-red' }}">{{ str_replace('_', ' ', $a->attendance_status) }}</span><div class="text-[11px] text-slate-500">diverifikasi {{ $a->verified_at?->format('d/m H:i') }}</div>
                        @elseif($a->work_date->lte($today) && $u->canDo('dw.verifikasi'))
                            <div class="flex gap-1">
                                <form method="post" action="{{ route('dw.penugasan.hadir', $a) }}">@csrf<input type="hidden" name="attendance_status" value="hadir"><button class="btn-success btn-sm">Hadir</button></form>
                                <form method="post" action="{{ route('dw.penugasan.hadir', $a) }}">@csrf<input type="hidden" name="attendance_status" value="tidak_hadir"><button class="btn-light btn-sm">Tidak</button></form>
                            </div>
                        @else<span class="b-blue">{{ $a->status }}</span>@endif
                    </td>
                    <td>@if($a->paymentItem)<span class="b-green">dalam pengajuan bayar</span>@else<span class="text-xs text-slate-400">—</span>@endif</td>
                </tr>
            @endforeach
            </tbody></table>
        </div>
    @empty
        <div class="card p-8 text-center text-slate-500">Tidak ada penugasan pada rentang ini.</div>
    @endforelse
</x-layout>
