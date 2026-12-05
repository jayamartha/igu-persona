<x-layout :title="$meta[0]">
    <x-slot:crumb><a href="{{ route('laporan.index') }}" class="hover:underline">Laporan</a></x-slot:crumb>
    <x-slot:header>{{ $meta[0] }}</x-slot:header>
    <x-slot:sub>{{ $meta[1] }} · {{ count($rows) }} baris · per {{ \App\Support\Persona::tgl(\App\Support\Persona::today()) }}</x-slot:sub>
    <x-slot:actions>@if(auth()->user()->canDo('laporan.ekspor'))<a href="{{ route('laporan.show', [$key, 'export' => 'csv']) }}" class="btn-primary"><x-icon name="download" class="w-4 h-4"/> Ekspor CSV</a>@endif<button onclick="window.print()" class="btn-light">Cetak</button></x-slot:actions>
    <div class="card overflow-x-auto"><table class="tbl"><thead><tr>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead><tbody>
    @forelse($rows as $r)<tr>@foreach(array_values((array) $r) as $v)<td class="text-sm">{{ $v }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($headers) }}" class="text-center py-8 text-slate-500">Tidak ada data.</td></tr>@endforelse
    </tbody></table></div>
</x-layout>
