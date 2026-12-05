@php use App\Support\Persona; @endphp
<x-layout title="Upah daily worker">
    <x-slot:header>Upah & pembayaran daily worker</x-slot:header>
    <x-slot:sub>DW 06/07 · Tarif per periode tidak menimpa penugasan lama. Satu penugasan hanya dapat masuk satu pembayaran; pembuat tidak menjadi satu-satunya penyetuju.</x-slot:sub>
    @include('dw._tabs')
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card"><div class="card-h"><span class="card-t">Siap diajukan (hadir, belum dibayar)</span></div>
            <ul class="divide-y">
            @forelse($unpaid as $pid => $items)
                <li class="px-5 py-3 flex justify-between items-center gap-2">
                    <div><div class="font-medium text-sm">{{ $items->first()->person->legal_name }}</div><div class="text-xs text-slate-500">{{ $items->count() }} hari · {{ Persona::rupiah($items->sum('rate')) }}</div></div>
                    @if(auth()->user()->canDo('bayar.kelola'))<form method="post" action="{{ route('dw.pembayaran.store') }}">@csrf<input type="hidden" name="person_id" value="{{ $pid }}"><button class="btn-primary btn-sm">Ajukan</button></form>@endif
                </li>
            @empty<li class="px-5 py-6 text-sm text-slate-500">Semua kehadiran terverifikasi sudah diajukan.</li>@endforelse
            </ul>
        </div>
        <div class="card lg:col-span-2 overflow-x-auto"><div class="card-h"><span class="card-t">Pengajuan pembayaran</span></div>
            <table class="tbl"><thead><tr><th>Kode</th><th>Personel</th><th>Periode</th><th class="text-right">Bruto</th><th class="text-right">Dibayar</th><th>Status</th><th></th></tr></thead><tbody>
            @foreach($payments as $p)
                <tr><td class="font-mono text-xs">{{ $p->code }}</td><td>{{ $p->person->legal_name }}<div class="text-xs text-slate-500">dibuat {{ $p->preparer?->name }}{{ $p->approver ? ' · disetujui '.$p->approver->name : '' }}</div></td><td class="text-xs">{{ $p->period_label }}<div>{{ $p->items->count() }} hari</div></td>
                    <td class="text-right">{{ Persona::rupiah($p->gross_amount) }}</td><td class="text-right">{{ Persona::rupiah($p->paid_amount) }}</td>
                    <td><span class="{{ ['dibayar' => 'b-green', 'disetujui' => 'b-blue', 'ditolak' => 'b-red'][$p->status] ?? 'b-yellow' }}">{{ str_replace('_', ' ', $p->status) }}</span></td>
                    <td>@if(in_array($p->status, ['disetujui', 'dibayar_sebagian']) && auth()->user()->canDo('bayar.kelola'))
                        <form method="post" action="{{ route('dw.pembayaran.proses', $p) }}" class="flex gap-1">@csrf<input name="amount" value="{{ $p->gross_amount - $p->paid_amount }}" class="input py-1 w-28"><select name="method" class="input py-1 w-24"><option>transfer</option><option>tunai</option></select><button class="btn-success btn-sm">Bayar</button></form>@endif</td></tr>
            @endforeach
            </tbody></table><div class="p-4">{{ $payments->links() }}</div>
        </div>
    </div>
</x-layout>
