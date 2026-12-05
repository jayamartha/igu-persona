@php use App\Support\Persona; @endphp
<x-layout :title="$f->code">
    <x-slot:crumb><a href="{{ route('kepatuhan.index') }}" class="hover:underline">Kepatuhan</a> / {{ $f->code }}</x-slot:crumb>
    <x-slot:header>{{ $f->title }}</x-slot:header>
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card lg:col-span-2"><div class="card-b space-y-4">
            <div class="flex flex-wrap gap-2"><span class="{{ ['tinggi' => 'b-red', 'sedang' => 'b-yellow', 'rendah' => 'b-gray'][$f->risk] }}">Risiko {{ $f->risk }}</span><span class="b-gray">{{ $f->rule_code }}</span><span class="b-blue">{{ str_replace('_',' ',$f->status) }}</span><span class="b-gray">asal: {{ $f->origin }}</span></div>
            <div><h3 class="text-xs font-semibold text-slate-500 uppercase mb-1">Fakta</h3><p class="text-sm">{{ $f->facts }}</p></div>
            <div><h3 class="text-xs font-semibold text-slate-500 uppercase mb-1">Dasar</h3><p class="text-sm">{{ $f->basis }}</p></div>
            @if($f->person)<div><h3 class="text-xs font-semibold text-slate-500 uppercase mb-1">Personel</h3><a href="{{ route('personel.show', $f->person) }}" class="text-brand-700 text-sm">{{ $f->person->legal_name }}</a>@if($f->subject instanceof \App\Models\Contract) · <a href="{{ route('kontrak.show', $f->subject) }}" class="text-brand-700 text-sm">kontrak {{ $f->subject->number }}</a>@endif</div>@endif
            @if($f->follow_up)<div><h3 class="text-xs font-semibold text-slate-500 uppercase mb-1">Tindak lanjut / bukti</h3><p class="text-sm whitespace-pre-line">{{ $f->follow_up }}</p></div>@endif
            @if($f->closed_at)<p class="text-xs text-slate-500">Ditutup oleh {{ $f->closer?->name }} pada {{ $f->closed_at->format('d/m/Y H:i') }}</p>@endif
            <div><h3 class="text-xs font-semibold text-slate-500 uppercase mb-1">Riwayat</h3>@foreach($audit as $a)<div class="text-xs py-0.5">{{ $a->created_at->format('d/m H:i') }} · {{ $a->user?->name }} · {{ $a->description }}</div>@endforeach</div>
        </div></div>
        @if(auth()->user()->canDo('kepatuhan.kelola'))
        <form method="post" action="{{ route('kepatuhan.update', $f) }}" class="card card-b space-y-3 h-fit">@csrf
            <div><label class="label">Status</label><select name="status" class="input">@foreach(['terbuka','dalam_proses','menunggu_verifikasi','ditutup'] as $s)<option value="{{ $s }}" @selected($f->status === $s)>{{ str_replace('_',' ',$s) }}</option>@endforeach</select></div>
            <div><label class="label">PIC</label><select name="pic_id" class="input">@foreach($users as $u)<option value="{{ $u->id }}" @selected($f->pic_id === $u->id)>{{ $u->name }} ({{ $u->role_label }})</option>@endforeach</select></div>
            <div><label class="label">Tenggat</label><input type="date" name="due_date" value="{{ $f->due_date?->format('Y-m-d') }}" class="input"></div>
            <div><label class="label">Tindak lanjut / bukti</label><textarea name="follow_up" rows="4" class="input">{{ $f->follow_up }}</textarea></div>
            <button class="btn-primary w-full justify-center">Simpan</button>
            <p class="text-xs text-slate-500">PAT 07: pengecualian administratif tidak menghapus akibat hukum ketentuan wajib.</p>
        </form>
        @endif
    </div>
</x-layout>
