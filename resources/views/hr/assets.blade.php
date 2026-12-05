@php use App\Support\Persona; @endphp
<x-layout title="Aset karyawan">
    <x-slot:header>Aset karyawan</x-slot:header>
    <x-slot:sub>Seragam, kunci, ID card, perangkat — serah terima dan riwayat pemakaian tercatat; dicek saat offboarding.</x-slot:sub>
    <x-slot:actions><button class="btn-primary" data-toggle="newasset">+ Aset</button></x-slot:actions>
    <form id="newasset" method="post" action="{{ route('aset.store') }}" class="hidden card p-4 mb-4 grid md:grid-cols-5 gap-2">@csrf
        <input name="code" class="input" placeholder="Kode (AST-…)" required><input name="name" class="input" placeholder="Nama aset" required>
        <select name="category" class="input">@foreach(['seragam','kunci','id_card','elektronik','perlengkapan'] as $c)<option>{{ $c }}</option>@endforeach</select>
        <input name="serial_no" class="input" placeholder="No. seri"><button class="btn-primary justify-center">Simpan</button>
    </form>
    <div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>Kode</th><th>Aset</th><th>Kategori</th><th>Kondisi</th><th>Pemegang</th><th>Riwayat</th><th>Serah terima</th></tr></thead><tbody>
    @foreach($assets as $a)
        <tr><td class="font-mono text-xs">{{ $a->code }}</td><td class="font-medium">{{ $a->name }}<div class="text-xs text-slate-500">{{ $a->serial_no }}</div></td><td><span class="b-gray">{{ $a->category }}</span></td><td>{{ $a->condition }}</td>
            <td>@if($a->person)<a href="{{ route('personel.show', $a->person) }}" class="hover:underline">{{ $a->person->legal_name }}</a><div class="text-xs text-slate-500">sejak {{ Persona::tgl($a->assigned_date) }}</div>@else<span class="b-green">tersedia</span>@endif</td>
            <td class="text-xs">@foreach($a->histories->take(3) as $h)<div>{{ $h->date->format('d/m/y') }} {{ $h->action }} · {{ $h->person?->legal_name }}</div>@endforeach</td>
            <td><form method="post" action="{{ route('aset.serah', $a) }}" class="flex gap-1">@csrf<select name="person_id" class="input py-1 w-44"><option value="">— kembalikan —</option>@foreach($persons as $p)<option value="{{ $p->id }}" @selected($a->person_id === $p->id)>{{ $p->legal_name }}</option>@endforeach</select><button class="btn-light btn-sm">OK</button></form></td></tr>
    @endforeach
    </tbody></table></div>
</x-layout>
