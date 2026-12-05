<x-layout title="Organisasi">
    <x-slot:header>Organisasi</x-slot:header>
    <x-slot:sub>PT dan unit usaha dalam grup, lokasi kerja dan geofence per unit, departemen, jabatan, atasan dan bagan organisasi.</x-slot:sub>
    <div class="grid lg:grid-cols-3 gap-5 mb-5">
        @php $canPt = auth()->user()->canDo('pengaturan.kelola') || auth()->user()->canDo('personel.kelola'); $isGroup = ! auth()->user()->employer_id; @endphp
        <div class="card"><div class="card-h"><span class="card-t">PT / unit usaha</span><span class="text-xs text-slate-500">{{ \App\Support\Tenant::groupName() }}</span></div>
            <ul class="divide-y">@foreach($employers as $e)<li class="px-5 py-3"><div class="flex justify-between gap-2"><span class="font-medium">{{ $e->name }}</span><span class="b-gray">{{ $e->persons_count }} org</span></div>
                <div class="text-xs text-slate-500">{{ $e->legal_form }} · {{ $e->code }}{{ $e->city ? ' · '.$e->city : '' }} {{ $e->is_vendor ? '· penyedia tenaga'.($e->host_employer_id ? ' untuk '.optional($allEmployers->firstWhere('id', $e->host_employer_id))->code : '') : '' }} {{ $e->is_active ? '' : '· nonaktif' }}</div>
                <div class="text-xs text-slate-500">No. personel {{ ($e->employee_prefix ?: $e->code) }}-P0001 · kontrak …/KK/{{ $e->contract_code ?: 'GM-'.$e->code }}/… @if($e->jkk_rate) · JKK {{ rtrim(rtrim(number_format($e->jkk_rate, 2, ',', ''), '0'), ',') }}% @endif @if($e->umk) · UMK Rp {{ number_format($e->umk, 0, ',', '.') }} @endif</div>
                @if($e->notes)<div class="text-xs text-amber-700 mt-1">{{ $e->notes }}</div>@endif
                @if($canPt)<details class="mt-2"><summary class="text-xs text-brand cursor-pointer font-medium">Ubah data PT</summary>@include('organization.employer-form', ['emp' => $e])</details>@endif
            </li>@endforeach</ul>
            @if($canPt && $isGroup)<details class="px-5 py-3 border-t border-slate-200"><summary class="text-sm text-brand cursor-pointer font-medium">+ Tambah PT / unit usaha</summary>@include('organization.employer-form', ['emp' => null])</details>@endif
        </div>
        <div class="card"><div class="card-h"><span class="card-t">Lokasi & geofence absensi</span></div>
            @php $canLoc = auth()->user()->canDo('personel.kelola'); @endphp
            <ul class="divide-y">@foreach($locations as $l)<li class="px-5 py-3">
                <div class="flex justify-between gap-2"><div class="font-medium">{{ $l->name }}@if($l->employer_id) <span class="text-xs font-normal text-slate-500">· {{ optional($allEmployers->firstWhere('id', $l->employer_id))->short_name ?: optional($allEmployers->firstWhere('id', $l->employer_id))->code }}</span>@else <span class="text-xs font-normal text-slate-500">· semua PT</span>@endif</div>
                    @if($l->latitude)<span class="b-green">radius {{ $l->radius_m }} m</span>@else<span class="b-yellow">belum ada titik</span>@endif</div>
                <div class="text-xs text-slate-500">{{ $l->address }}</div>
                @if($l->latitude)<div class="text-xs text-slate-500 font-mono">{{ $l->latitude }}, {{ $l->longitude }} · <a class="text-brand hover:underline" target="_blank" rel="noopener" href="https://www.google.com/maps?q={{ $l->latitude }},{{ $l->longitude }}">lihat di peta</a></div>@endif
                @if($canLoc)<details class="mt-2"><summary class="text-xs text-brand cursor-pointer font-medium">Ubah lokasi & geofence</summary>
                    @include('organization.location-form', ['loc' => $l])
                </details>@endif
            </li>@endforeach</ul>
            @if($canLoc)<details class="px-5 py-3 border-t border-slate-200"><summary class="text-sm text-brand cursor-pointer font-medium">+ Tambah lokasi kerja</summary>
                @include('organization.location-form', ['loc' => null])
            </details>@endif
        </div>
        <div class="card"><div class="card-h"><span class="card-t">Departemen</span></div>
            <ul class="divide-y">@foreach($departments as $d)<li class="px-5 py-2.5"><div class="flex justify-between"><a href="{{ route('personel.index', ['departemen' => $d->id]) }}" class="font-medium hover:underline">{{ $d->name }}</a>@if($employers->where('is_vendor', false)->count() > 1 && $d->employer)<span class="text-xs text-slate-500"> · {{ $d->employer->short_name ?: $d->employer->code }}</span>@endif<span class="b-gray">{{ $d->persons_count }}</span></div><div class="text-xs text-slate-500">{{ $d->positions->pluck('name')->implode(', ') }}</div></li>@endforeach</ul></div>
    </div>
    <div class="card"><div class="card-h"><span class="card-t">Bagan organisasi (berdasarkan atasan langsung)</span><span class="text-xs text-slate-500">Daily worker tidak ditampilkan</span></div>
        <div class="card-b overflow-x-auto">
            @php
                $render = function ($p, $depth = 0) use (&$render, $persons) {
                    $kids = $persons->where('supervisor_id', $p->id)->sortBy('legal_name');
                    $h = '<li class="mt-2"><a href="'.route('personel.show', $p).'" class="inline-flex items-center gap-2 rounded-lg border bg-white px-3 py-1.5 hover:border-brand-400 '.($depth === 0 ? 'border-brand-300 bg-brand-50' : '').'">'.($p->photo_url ? '<img src="'.e($p->photo_url).'" alt="" class="w-7 h-7 rounded-full object-cover object-top">' : '<span class="grid place-items-center w-7 h-7 rounded-full bg-brand-100 text-brand-700 text-[10px] font-bold">'.e($p->initials).'</span>').'<span><span class="block text-sm font-medium">'.e($p->legal_name).'</span><span class="block text-[11px] text-slate-500">'.e($p->position?->name).' · '.e($p->department?->code).'</span></span></a>';
                    if ($kids->count()) { $h .= '<ul class="ml-6 border-l-2 border-slate-200 pl-4">'; foreach ($kids as $k) { $h .= $render($k, $depth + 1); } $h .= '</ul>'; }
                    return $h.'</li>';
                };
            @endphp
            <ul>@foreach($roots as $r){!! $render($r) !!}@endforeach</ul>
        </div>
    </div>
<script>
document.querySelectorAll('[data-locform]').forEach(f => {
    const lat = f.querySelector('[name=latitude]'), lng = f.querySelector('[name=longitude]'), note = f.querySelector('[data-gpsnote]');
    f.querySelector('[data-paste]').addEventListener('input', e => {
        const m = e.target.value.match(/(-?\d+(?:\.\d+)?)\s*[,; ]\s*(-?\d+(?:\.\d+)?)/);
        if (m) { lat.value = (+m[1]).toFixed(7); lng.value = (+m[2]).toFixed(7); note.textContent = 'Koordinat terisi dari teks yang ditempel.'; }
    });
    f.querySelector('[data-gps]').addEventListener('click', () => {
        if (!navigator.geolocation) { note.textContent = 'Peramban ini tidak mendukung GPS.'; return; }
        note.textContent = 'Mengambil lokasi…';
        navigator.geolocation.getCurrentPosition(p => {
            lat.value = p.coords.latitude.toFixed(7); lng.value = p.coords.longitude.toFixed(7);
            note.textContent = 'Lokasi Anda terisi (akurasi ±' + Math.round(p.coords.accuracy) + ' m). Periksa lalu simpan.';
        }, err => { note.textContent = 'Gagal mengambil lokasi: ' + err.message + '. Izinkan akses lokasi; situs harus memakai https.'; }, { enableHighAccuracy: true, timeout: 15000 });
    });
});
</script>
</x-layout>
