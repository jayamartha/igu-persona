@php use App\Support\Persona; @endphp
<x-layout title="Surat HR">
    <x-slot:header>Surat HR</x-slot:header>
    <x-slot:sub>Template disetujui dengan penomoran otomatis per jenis dan tahun.</x-slot:sub>
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card lg:col-span-2 overflow-x-auto"><table class="tbl"><thead><tr><th>Nomor</th><th>Jenis</th><th>Personel</th><th>Tanggal</th><th>Dibuat</th></tr></thead><tbody>
        @forelse($letters as $l)<tr><td><a href="{{ route('surat.show', $l) }}" class="font-mono text-xs text-brand-700 hover:underline">{{ $l->number }}</a></td><td>{{ $l->template->name }}</td><td>{{ $l->person->legal_name }}</td><td>{{ Persona::tgl($l->issued_date) }}</td><td class="text-xs">{{ $l->creator?->name }}</td></tr>
        @empty<tr><td colspan="5" class="text-center py-6 text-slate-500">Belum ada surat.</td></tr>@endforelse
        </tbody></table></div>
        <form method="post" action="{{ route('surat.store') }}" class="card card-b space-y-3 h-fit">@csrf
            <h3 class="font-semibold">Terbitkan surat</h3>
            <select name="letter_template_id" class="input">@foreach($templates as $t)<option value="{{ $t->id }}">{{ $t->name }} (v{{ $t->version }})</option>@endforeach</select>
            <select name="person_id" class="input">@foreach($persons as $p)<option value="{{ $p->id }}" @selected($selected == $p->id)>{{ $p->legal_name }}</option>@endforeach</select>
            <input name="purpose" class="input" placeholder="Keperluan (mis. pengajuan KPR)">
            <button class="btn-primary w-full justify-center">Terbitkan</button>
        </form>
    </div>
</x-layout>
