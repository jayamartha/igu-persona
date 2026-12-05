<x-layout :title="'Batch impor '.$b->id">
    <x-slot:crumb><a href="{{ route('impor.index') }}" class="hover:underline">Impor data</a> / Batch</x-slot:crumb>
    <x-slot:header>{{ $b->source_name }} · sheet {{ $b->sheet }}</x-slot:header>
    <x-slot:sub>{{ $b->rows_total }} baris sumber dapat ditelusuri · {{ $b->rows_flagged }} ditandai · nilai asli tiap sel disimpan bersama hasil normalisasi. SHA-256: <span class="font-mono text-xs">{{ $b->source_sha256 }}</span></x-slot:sub>
    <div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>Baris</th><th>Nilai asli (ringkas)</th><th>Hasil normalisasi</th><th>Catatan / antrean koreksi</th><th>Personel</th></tr></thead><tbody>
    @foreach($b->rows as $r)
        <tr class="{{ $r->status === 'perlu_koreksi' ? 'bg-amber-50/50' : '' }}">
            <td class="font-mono">{{ $r->row_number }}</td>
            <td class="text-xs font-mono max-w-[260px]">{{ collect($r->raw)->filter(fn($v) => $v !== null && $v !== '')->map(fn($v, $k) => "$k: $v")->take(8)->implode(' | ') }}</td>
            <td class="text-xs">{{ collect($r->normalized)->filter()->map(fn($v, $k) => str_replace('_',' ',$k).': '.$v)->implode(' · ') }}</td>
            <td class="text-xs">@if($r->issues)<ul class="list-disc pl-4 text-amber-800">@foreach($r->issues as $i)<li>{{ $i }}</li>@endforeach</ul>@else<span class="b-green">valid</span>@endif</td>
            <td>@if($r->person)<a href="{{ route('personel.show', $r->person) }}" class="text-brand-700 text-sm">{{ $r->person->employee_no }}</a>@endif</td>
        </tr>
    @endforeach
    </tbody></table></div>
</x-layout>
