@php use App\Support\Persona; @endphp
<x-layout title="Aturan aplikasi">
    <x-slot:crumb><a href="{{ route('peraturan.index') }}" class="hover:underline">Pustaka Peraturan</a></x-slot:crumb>
    <x-slot:header>Aturan aplikasi & parameter</x-slot:header>
    <x-slot:sub>Kode kontrol, sumber pasal, kategori tenaga, tanggal efektif, versi parameter, contoh perhitungan dan persetujuan. Transaksi menyimpan versi aturan yang dipakai.</x-slot:sub>
    <div class="space-y-3">
    @foreach($rules as $a)
        <div class="card {{ $a->status === 'nonaktif' ? 'opacity-60' : '' }}">
            <div class="card-h"><div><span class="font-mono font-semibold">{{ $a->code }}</span> · <span class="font-medium">{{ $a->name }}</span> <span class="text-xs text-slate-500">v{{ $a->version }}</span></div>
                <div class="flex gap-1"><span class="{{ ['aktif' => 'b-green', 'uji' => 'b-yellow', 'nonaktif' => 'b-gray', 'draf' => 'b-gray'][$a->status] }}">{{ $a->status }}</span></div></div>
            <div class="card-b grid md:grid-cols-3 gap-4 text-sm">
                <dl class="space-y-1"><div><span class="text-slate-500">Sumber:</span> {{ $a->source_article }}</div>@if($a->regulation)<div><a href="{{ route('peraturan.show', $a->regulation) }}" class="text-brand-600">{{ $a->regulation->label }}</a></div>@endif<div><span class="text-slate-500">Kategori:</span> {{ $a->worker_category }}</div>
                    <div><span class="text-slate-500">Efektif:</span> {{ Persona::tgl($a->effective_from) }} – {{ $a->effective_to ? Persona::tgl($a->effective_to) : 'sekarang' }}</div><div><span class="text-slate-500">Disetujui:</span> {{ $a->approved_by ?? 'belum' }} {{ $a->approved_date ? '· '.Persona::tgl($a->approved_date) : '' }}</div></dl>
                <div class="md:col-span-2"><div class="text-xs text-slate-500 mb-1">Parameter</div><pre class="text-xs bg-slate-50 rounded p-2 overflow-x-auto max-h-48">{{ json_encode($a->parameters, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>@if($a->example)<div class="text-xs mt-2"><span class="text-slate-500">Contoh:</span> {{ $a->example }}</div>@endif</div>
            </div>
        </div>
    @endforeach
    </div>
</x-layout>
