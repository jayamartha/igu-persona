@php use App\Support\Persona; $u = auth()->user(); @endphp
<x-layout title="Hak & Administrasi">
    <x-slot:header>Hak & Administrasi</x-slot:header>
    <x-slot:sub>Kompensasi akhir PKWT, THR, BPJS dan kewajiban lain. Estimasi sistem diverifikasi HR, disetujui & dibayar Finance.</x-slot:sub>
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-5">
        @foreach(['estimasi' => 'Estimasi', 'diverifikasi_hr' => 'Diverifikasi HR', 'disetujui_finance' => 'Disetujui Finance', 'dibayar' => 'Dibayar', 'tidak_berlaku' => 'Tidak berlaku'] as $k => $l)
            <a href="{{ route('hak.index', ['status' => $k]) }}" class="stat"><div class="text-xs text-slate-500">{{ $l }} ({{ $sum[$k]->n ?? 0 }})</div><div class="font-semibold mt-1">{{ Persona::rupiah($sum[$k]->total ?? 0) }}</div></a>
        @endforeach
    </div>
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card lg:col-span-2 overflow-x-auto">
            <div class="card-h"><span class="card-t">Daftar kewajiban</span>
                <form class="flex gap-2"><select name="jenis" class="input py-1"><option value="">Semua jenis</option>@foreach(['kompensasi_pkwt','thr','bpjs_tk','bpjs_kes','upah_harian'] as $j)<option value="{{ $j }}" @selected(request('jenis') === $j)>{{ str_replace('_',' ',$j) }}</option>@endforeach</select><button class="btn-light btn-sm">Filter</button></form></div>
            <table class="tbl"><thead><tr><th>Personel</th><th>Jenis</th><th>Jatuh tempo</th><th class="text-right">Estimasi</th><th>Perhitungan</th><th>Status</th><th></th></tr></thead><tbody>
            @foreach($items as $o)
                <tr><td><a href="{{ route('personel.show', $o->person) }}" class="font-medium hover:underline">{{ $o->person->legal_name }}</a><div class="text-xs text-slate-500">{{ $o->period_label }}</div></td>
                    <td>{{ ucfirst(str_replace('_', ' ', $o->kind)) }}</td><td class="text-xs">{{ Persona::tgl($o->due_date) }}</td><td class="text-right">{{ Persona::rupiah($o->estimated_amount) }}</td>
                    <td class="text-xs text-slate-600 max-w-[220px]">{{ $o->calculation }}<div class="text-slate-400">{{ $o->basis }}</div></td>
                    <td><span class="{{ ['dibayar' => 'b-green', 'disetujui_finance' => 'b-blue', 'diverifikasi_hr' => 'b-purple', 'tidak_berlaku' => 'b-gray'][$o->status] ?? 'b-yellow' }}">{{ str_replace('_', ' ', $o->status) }}</span></td>
                    <td>
                        @if($u->role === 'hr' && $o->status === 'estimasi')<form method="post" action="{{ route('hak.update', $o) }}">@csrf<input type="hidden" name="status" value="diverifikasi_hr"><button class="btn-light btn-sm">Verifikasi</button></form>@endif
                        @if($u->role === 'finance' && $o->status === 'diverifikasi_hr')<form method="post" action="{{ route('hak.update', $o) }}">@csrf<input type="hidden" name="status" value="disetujui_finance"><button class="btn-light btn-sm">Setujui</button></form>@endif
                        @if($u->role === 'finance' && $o->status === 'disetujui_finance')<form method="post" action="{{ route('hak.update', $o) }}">@csrf<input type="hidden" name="status" value="dibayar"><button class="btn-success btn-sm">Dibayar</button></form>@endif
                    </td></tr>
            @endforeach
            </tbody></table><div class="p-4">{{ $items->links() }}</div>
        </div>
        <div class="card h-fit"><div class="card-h"><span class="card-t">Kepesertaan BPJS</span></div>
            <div class="card-b text-sm space-y-2">
                <div class="flex justify-between"><span>BPJS Ketenagakerjaan terisi</span><b>{{ $bpjs->whereNotNull('bpjs_tk_no')->count() }} / {{ $bpjs->count() }}</b></div>
                <div class="flex justify-between"><span>BPJS Kesehatan terisi</span><b>{{ $bpjs->whereNotNull('bpjs_kes_no')->count() }} / {{ $bpjs->count() }}</b></div>
                <div class="flex justify-between"><span>Daily worker tanpa BPJS TK</span><b class="text-rose-600">{{ $bpjs->where('category','HARIAN')->whereNull('bpjs_tk_no')->count() }}</b></div>
                <p class="text-xs text-slate-500 pt-2">DW 08: label harian tidak otomatis menghapus hak jaminan sosial dan THR; perhitungan final diverifikasi HR/Finance.</p>
            </div></div>
    </div>
</x-layout>
