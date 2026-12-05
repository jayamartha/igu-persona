@php use App\Support\Persona; $st = ['berlaku' => 'b-green', 'diubah_sebagian' => 'b-yellow', 'ditelaah' => 'b-blue', 'belum_ditelaah' => 'b-red', 'dicabut' => 'b-gray']; @endphp
<x-layout title="Pustaka Peraturan">
    <x-slot:header>Pustaka Peraturan</x-slot:header>
    <x-slot:sub>Sumber hukum, relasi antar peraturan, versi, kajian dampak dan aturan aplikasi. Berkas asli dipisahkan dari ringkasan & parameter sistem.</x-slot:sub>
    <x-slot:actions><a href="{{ route('peraturan.aturan') }}" class="btn-primary">Aturan aplikasi & parameter</a></x-slot:actions>
    <div class="flex gap-1 border-b mb-4 overflow-x-auto"><a href="{{ route('peraturan.index') }}" class="tab {{ !request('kategori') ? 'tab-active' : '' }}">Semua</a>@foreach($categories as $c)<a href="{{ route('peraturan.index', ['kategori' => $c]) }}" class="tab {{ request('kategori') === $c ? 'tab-active' : '' }}">{{ $c }}</a>@endforeach</div>
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card lg:col-span-2 overflow-x-auto"><table class="tbl"><thead><tr><th>Peraturan</th><th>Penerbit / wilayah</th><th>Berlaku</th><th>Status telaah</th><th>Aturan</th></tr></thead><tbody>
        @foreach($regs as $r)
            <tr><td><a href="{{ route('peraturan.show', $r) }}" class="font-medium text-brand-700 hover:underline">{{ $r->label }}</a><div class="text-xs text-slate-600">{{ $r->title }}</div></td><td class="text-xs">{{ $r->issuer }}<div class="text-slate-500">{{ $r->region }}</div></td>
                <td class="text-xs">{{ Persona::tgl($r->effective_date) }}</td><td><span class="{{ $st[$r->status] ?? 'b-gray' }}">{{ str_replace('_',' ',$r->status) }}</span></td><td class="text-center">{{ $r->rules_count ?: '' }}</td></tr>
        @endforeach
        </tbody></table></div>
        <div class="card h-fit"><div class="card-h"><span class="card-t">Kajian dampak</span></div>
            <ul class="divide-y">@foreach($reviews as $v)<li class="px-4 py-3 text-sm"><div class="flex justify-between gap-2"><span class="font-medium">{{ $v->title }}</span><span class="b-yellow">{{ $v->status }}</span></div><div class="text-xs text-slate-500">{{ $v->regulation->label }} · PIC {{ $v->pic }} · tenggat {{ Persona::tgl($v->due_date) }}</div><div class="text-xs text-slate-600 mt-1">Terdampak: {{ $v->affected_items }}</div></li>@endforeach</ul></div>
    </div>
</x-layout>
