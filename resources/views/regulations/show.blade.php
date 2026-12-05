@php use App\Support\Persona; @endphp
<x-layout :title="$r->label">
    <x-slot:crumb><a href="{{ route('peraturan.index') }}" class="hover:underline">Pustaka Peraturan</a></x-slot:crumb>
    <x-slot:header>{{ $r->label }} – {{ $r->title }}</x-slot:header>
    <x-slot:sub>{{ $r->issuer }} · {{ $r->region }} · status {{ str_replace('_',' ',$r->status) }}</x-slot:sub>
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 space-y-5">
            <div class="card card-b"><dl class="dl">
                <dt>Kategori</dt><dd>{{ $r->category }}</dd><dt>Nomor / tahun</dt><dd>{{ $r->number }} / {{ $r->year }}</dd>
                <dt>Ditetapkan</dt><dd>{{ Persona::tgl($r->enacted_date) }}</dd><dt>Mulai berlaku</dt><dd>{{ Persona::tgl($r->effective_date) }}</dd>
                <dt>Dicatat di aplikasi</dt><dd>{{ Persona::tgl($r->recorded_date) }} <span class="text-xs text-slate-500">(waktu pengetahuan, terpisah dari waktu berlaku)</span></dd>
                <dt>URL resmi</dt><dd>@if($r->official_url)<a href="{{ $r->official_url }}" target="_blank" rel="noopener" class="text-brand-600 break-all text-xs">{{ $r->official_url }}</a>@else — @endif</dd>
                <dt>Checksum berkas</dt><dd class="font-mono text-xs">{{ $r->checksum ?? 'Berkas asli belum diunggah' }}</dd>
                <dt>Diperiksa oleh</dt><dd>{{ $r->reviewed_by ?? '—' }}</dd><dt>Ringkasan</dt><dd>{{ $r->summary }}</dd>
            </dl></div>
            <div class="card"><div class="card-h"><span class="card-t">Relasi</span></div><table class="tbl"><tbody>
                @foreach($r->outgoing as $x)<tr><td>Peraturan ini <b>{{ $x->relation }}</b></td><td><a href="{{ route('peraturan.show', $x->to) }}" class="text-brand-700">{{ $x->to->label }}</a></td><td class="text-xs">{{ $x->article }}</td></tr>@endforeach
                @foreach($r->incoming as $x)<tr><td><a href="{{ route('peraturan.show', $x->from) }}" class="text-brand-700">{{ $x->from->label }}</a></td><td><b>{{ $x->relation }}</b> peraturan ini</td><td class="text-xs">{{ $x->article }}</td></tr>@endforeach
                @if(!$r->outgoing->count() && !$r->incoming->count())<tr><td class="text-slate-500">Belum ada relasi.</td></tr>@endif
            </tbody></table></div>
            @foreach($r->impactReviews as $v)
                <div class="card card-b"><div class="flex justify-between"><h3 class="font-semibold">Kajian dampak: {{ $v->title }}</h3><span class="b-yellow">{{ $v->status }}</span></div>
                    <div class="grid md:grid-cols-2 gap-3 mt-3 text-sm"><div class="rounded bg-slate-50 p-3"><div class="text-xs text-slate-500 mb-1">Sebelum</div>{{ $v->before_text ?? '—' }}</div><div class="rounded bg-brand-50 p-3"><div class="text-xs text-slate-500 mb-1">Sesudah</div>{{ $v->after_text ?? '—' }}</div></div>
                    <dl class="dl mt-3"><dt>Pasal</dt><dd>{{ $v->article }}</dd><dt>Kelompok terdampak</dt><dd>{{ $v->affected_groups }}</dd><dt>Kontrak/template/rumus</dt><dd>{{ $v->affected_items }}</dd><dt>PIC / tenggat</dt><dd>{{ $v->pic }} · {{ Persona::tgl($v->due_date) }}</dd></dl></div>
            @endforeach
        </div>
        <div class="space-y-5">
            <div class="card"><div class="card-h"><span class="card-t">Versi & edisi</span></div><ul class="divide-y">@forelse($r->versions as $v)<li class="px-4 py-2.5 text-sm">{{ $v->edition }}<div class="text-xs text-slate-500">diperoleh {{ Persona::tgl($v->obtained_date) }} · {{ $v->checked_by }} {{ $v->change_note ? '· '.$v->change_note : '' }}</div></li>@empty<li class="px-4 py-3 text-sm text-slate-500">Belum ada.</li>@endforelse</ul></div>
            <div class="card"><div class="card-h"><span class="card-t">Aturan aplikasi terkait</span></div><ul class="divide-y">@forelse($r->rules as $a)<li class="px-4 py-2.5 text-sm"><b>{{ $a->code }}</b> {{ $a->name }}<div class="text-xs text-slate-500">v{{ $a->version }} · {{ $a->status }}</div></li>@empty<li class="px-4 py-3 text-sm text-slate-500">Belum ada.</li>@endforelse</ul></div>
        </div>
    </div>
</x-layout>
