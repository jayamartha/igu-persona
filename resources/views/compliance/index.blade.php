@php use App\Support\Persona; @endphp
<x-layout title="Kepatuhan">
    <x-slot:header>Temuan kepatuhan</x-slot:header>
    <x-slot:sub>Fakta, dasar aturan, tingkat risiko, PIC, tenggat dan bukti. Sistem menampilkan indikator dan akibat yang perlu ditindaklanjuti – tidak menetapkan akibat hukum secara otomatis.</x-slot:sub>
    <x-slot:actions>@if(auth()->user()->canDo('kepatuhan.kelola'))<form method="post" action="{{ route('kepatuhan.run') }}">@csrf<button class="btn-primary">Jalankan pemeriksaan sekarang</button></form>@endif</x-slot:actions>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
        @foreach(['terbuka' => 'Terbuka', 'dalam_proses' => 'Dalam proses', 'menunggu_verifikasi' => 'Menunggu verifikasi', 'ditutup' => 'Ditutup'] as $k => $l)
            <a href="{{ route('kepatuhan.index', ['status' => $k]) }}" class="stat {{ request('status') === $k ? 'ring-2 ring-brand-500' : '' }}"><div class="text-xs text-slate-500">{{ $l }}</div><div class="text-2xl font-semibold">{{ $stats[$k] ?? 0 }}</div></a>
        @endforeach
    </div>
    <div class="flex flex-wrap gap-2 mb-4">@foreach($byRule as $code => $n)<a href="{{ route('kepatuhan.index', ['aturan' => $code]) }}" class="{{ request('aturan') === $code ? 'b-blue' : 'b-gray' }} hover:bg-slate-200">{{ $code }} · {{ $n }}</a>@endforeach @if(request()->query())<a href="{{ route('kepatuhan.index') }}" class="text-xs text-brand-600">reset filter</a>@endif</div>
    <div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>Kode</th><th>Temuan</th><th>Aturan</th><th>Risiko</th><th>PIC</th><th>Tenggat</th><th>Status</th></tr></thead><tbody>
    @forelse($findings as $f)
        <tr><td class="font-mono text-xs">{{ $f->code }}</td><td><a href="{{ route('kepatuhan.show', $f) }}" class="font-medium text-brand-700 hover:underline">{{ $f->title }}</a><div class="text-xs text-slate-500 line-clamp-1">{{ \Illuminate\Support\Str::limit($f->facts, 120) }}</div></td>
            <td><span class="b-gray">{{ $f->rule_code }}</span></td><td><span class="{{ ['tinggi' => 'b-red', 'sedang' => 'b-yellow', 'rendah' => 'b-gray'][$f->risk] }}">{{ $f->risk }}</span></td>
            <td class="text-xs">{{ $f->pic?->name ?? '—' }}</td><td class="text-xs {{ $f->due_date?->isPast() && $f->status !== 'ditutup' ? 'text-rose-600 font-medium' : '' }}">{{ Persona::tgl($f->due_date) }}</td>
            <td><span class="{{ $f->status === 'ditutup' ? 'b-green' : 'b-yellow' }}">{{ str_replace('_', ' ', $f->status) }}</span></td></tr>
    @empty<tr><td colspan="7" class="text-center py-8 text-slate-500">Tidak ada temuan.</td></tr>@endforelse
    </tbody></table><div class="p-4">{{ $findings->links() }}</div></div>
</x-layout>
