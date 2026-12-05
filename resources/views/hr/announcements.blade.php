@php use App\Support\Persona; @endphp
<x-layout title="Pengumuman">
    <x-slot:header>Pengumuman internal</x-slot:header>
    <x-slot:sub>Tampil di beranda dan aplikasi ponsel karyawan sesuai departemen sasaran.</x-slot:sub>
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 space-y-3">
            @foreach($items as $a)
                <div class="card p-5 {{ $a->pinned ? 'border-amber-300' : '' }}"><div class="flex justify-between gap-2"><h3 class="font-semibold">{{ $a->pinned ? '📌 ' : '' }}{{ $a->title }}</h3><span class="b-gray">{{ $a->department?->name ?? 'Semua' }}</span></div>
                    <p class="text-sm text-slate-700 mt-2 whitespace-pre-line">{{ $a->body }}</p><div class="text-xs text-slate-500 mt-2">{{ Persona::tgl($a->publish_date) }} · {{ $a->creator?->name }} {{ $a->expire_date ? '· sampai '.Persona::tgl($a->expire_date) : '' }}</div></div>
            @endforeach
        </div>
        @if(auth()->user()->canDo('personel.kelola'))
        <form method="post" action="{{ route('pengumuman.store') }}" class="card card-b space-y-3 h-fit">@csrf
            <h3 class="font-semibold">Buat pengumuman</h3>
            <input name="title" class="input" placeholder="Judul" required><textarea name="body" rows="5" class="input" placeholder="Isi pengumuman" required></textarea>
            <select name="department_id" class="input"><option value="">Semua departemen</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select>
            <div><label class="label">Berakhir</label><input type="date" name="expire_date" class="input"></div>
            <label class="text-sm flex gap-2"><input type="checkbox" name="pinned" value="1"> Sematkan</label>
            <button class="btn-primary w-full justify-center">Terbitkan</button>
        </form>
        @endif
    </div>
</x-layout>
