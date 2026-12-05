<x-layout :title="$l->number">
    <x-slot:crumb><a href="{{ route('surat.index') }}" class="hover:underline">Surat HR</a></x-slot:crumb>
    <x-slot:header>{{ $l->template->name }}</x-slot:header>
    <x-slot:actions><button onclick="window.print()" class="btn-primary">Cetak</button></x-slot:actions>
    <div class="card max-w-3xl mx-auto p-10 bg-white">
        <div class="text-center border-b pb-4 mb-6">@php($emp = $l->person?->employer)<div class="font-bold text-lg tracking-wide uppercase">{{ $emp?->name ?? \App\Support\Tenant::groupName() }}</div><div class="text-xs text-slate-500">{{ $emp?->address }}</div></div>
        <div class="text-center mb-6"><div class="font-semibold underline uppercase">{{ $l->template->name }}</div><div class="text-sm">No: {{ $l->number }}</div></div>
        <div class="text-sm leading-relaxed whitespace-pre-line">{{ $l->rendered_body }}</div>
    </div>
</x-layout>
