@props(['p', 'class' => 'w-9 h-9 text-xs', 'tone' => 'bg-brand-100 text-brand-700'])
@if($p->photo_url)
    <img src="{{ $p->photo_url }}" alt="Foto {{ $p->legal_name }}" loading="lazy" {{ $attributes->merge(['class' => "$class rounded-full object-cover object-top shrink-0 bg-slate-100"]) }}>
@else
    <span {{ $attributes->merge(['class' => "$class grid place-items-center rounded-full font-bold shrink-0 $tone"]) }}>{{ $p->initials }}</span>
@endif
