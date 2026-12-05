@php use App\Support\Persona; @endphp
<x-layout title="Komponen gaji">
    <x-slot:crumb><a href="{{ route('payroll.index') }}" class="hover:underline">Payroll</a></x-slot:crumb>
    <x-slot:header>Komponen gaji karyawan</x-slot:header>
    <x-slot:sub>Riwayat bertanggal efektif; perubahan nilai tidak menimpa periode yang sudah dihitung. <span class="b-purple">data contoh</span></x-slot:sub>
    <div class="card mb-5"><div class="card-h"><span class="card-t">Master komponen</span></div>
        <div class="card-b flex flex-wrap gap-2">@foreach($comps as $c)<span class="{{ $c->type === 'pendapatan' ? 'b-green' : 'b-red' }}">{{ $c->name }} · {{ $c->is_fixed ? 'tetap' : 'tidak tetap' }}{{ $c->taxable ? ' · kena pajak' : '' }}{{ $c->bpjs_base ? ' · dasar BPJS' : '' }}</span>@endforeach</div></div>
    <div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>Karyawan</th><th>PTKP</th>@foreach($comps as $c)<th class="text-right">{{ $c->code }}</th>@endforeach</tr></thead><tbody>
    @foreach($people as $p)
        <tr><td><a href="{{ route('personel.show', $p) }}" class="font-medium hover:underline">{{ $p->legal_name }}</a><div class="text-xs text-slate-500">{{ $p->department?->name }}</div></td><td>{{ $p->ptkp_status }}</td>
            @foreach($comps as $c)<td class="text-right text-xs">{{ ($v = $p->components->firstWhere('payroll_component_id', $c->id)?->amount) ? number_format($v, 0, ',', '.') : '' }}</td>@endforeach</tr>
    @endforeach
    </tbody></table></div>
</x-layout>
