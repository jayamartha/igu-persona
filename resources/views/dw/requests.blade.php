@php use App\Support\Persona; @endphp
<x-layout title="Kebutuhan tenaga">
    <x-slot:header>Kebutuhan tenaga event</x-slot:header>
    <x-slot:sub>HOD mengajukan kebutuhan & anggaran → HR memilih personel → Finance menyetujui anggaran.</x-slot:sub>
    @include('dw._tabs')
    @if(auth()->user()->canDo('dw.kelola'))
    <form method="post" action="{{ route('dw.kebutuhan.store') }}" class="card p-4 mb-5 grid md:grid-cols-8 gap-2">@csrf
        <select name="department_id" class="input">@foreach($departments as $d)<option value="{{ $d->id }}" @selected(auth()->user()->department_id == $d->id)>{{ $d->name }}</option>@endforeach</select>
        <input name="event_name" class="input md:col-span-2" placeholder="Nama event (mis. Wedding Ballroom)" required>
        <input type="date" name="work_date" class="input" required>
        <select name="shift" class="input"><option value="pagi">Pagi</option><option value="siang">Siang</option><option value="malam">Malam</option></select>
        <input name="role" class="input" placeholder="Peran" required>
        <input name="headcount" type="number" class="input" placeholder="Jumlah" required>
        <button class="btn-primary justify-center">Ajukan</button>
    </form>
    @endif
    <div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>Kode</th><th>Event</th><th>Tanggal</th><th>Departemen</th><th>Kebutuhan</th><th>Terisi</th><th>Anggaran</th><th>Status</th></tr></thead><tbody>
    @foreach($requests as $w)
        <tr><td class="font-mono text-xs">{{ $w->code }}</td><td class="font-medium">{{ $w->event_name }}<div class="text-xs text-slate-500">{{ $w->requester?->name }}</div></td><td>{{ Persona::tgl($w->work_date) }} · {{ $w->shift }}</td><td>{{ $w->department->name }}</td>
            <td>{{ $w->headcount }} {{ $w->role }}</td><td>{{ $w->assignments->count() }}/{{ $w->headcount }}<div class="text-xs text-slate-500">{{ $w->assignments->pluck('person.legal_name')->take(3)->implode(', ') }}</div></td><td>{{ Persona::rupiah($w->budget) }}</td>
            <td><span class="{{ ['disetujui' => 'b-green', 'ditolak' => 'b-red', 'terpenuhi' => 'b-blue', 'selesai' => 'b-gray'][$w->status] ?? 'b-yellow' }}">{{ $w->status }}</span></td></tr>
    @endforeach
    </tbody></table><div class="p-4">{{ $requests->links() }}</div></div>
</x-layout>
