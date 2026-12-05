@php use App\Support\Persona; @endphp
<x-layout title="Kontrak Kerja">
    <x-slot:header>Arsip Kontrak Kerja</x-slot:header>
    <x-slot:sub>Status dokumen dan status hubungan kerja ditampilkan terpisah: arsip belum lengkap ≠ hubungan kerja tidak ada.</x-slot:sub>
    <x-slot:actions>
        @if(auth()->user()->canDo('laporan.ekspor'))<a href="{{ route('laporan.show', ['kontrak-akhir', 'export' => 'csv']) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/> Ekspor</a>@endif
        @if(auth()->user()->canDo('kontrak.kelola'))<a href="{{ route('kontrak.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/> Kontrak baru</a>@endif
    </x-slot:actions>

    <div class="grid grid-cols-2 md:grid-cols-6 gap-3 mb-4">
        @foreach([['Kontrak aktif', $stats['aktif'], [], 'text-slate-800'], ['Berakhir ≤ 30 hari', $stats['30'], ['akhir' => 30], 'text-rose-600'], ['Berakhir ≤ 90 hari', $stats['90'], ['akhir' => 90], 'text-amber-600'],
            ['Tanggal akhir terlewati', $stats['lewat'], ['waktu' => 'terlewati'], 'text-rose-600'], ['Tanpa scan', $stats['scan'], ['bukti' => 'tanpa_scan'], 'text-rose-600'], ['Menunggu tanda tangan', $stats['ttd'], ['dokumen' => 'menunggu_ttd'], 'text-brand-600']] as [$l, $n, $qs, $cls])
            <a href="{{ route('kontrak.index', $qs) }}" class="stat hover:border-brand-300 {{ $qs && array_intersect_assoc($qs, request()->query()) ? 'ring-2 ring-brand-500' : '' }}"><div class="text-xs text-slate-500">{{ $l }}</div><div class="text-2xl font-semibold {{ $cls }}">{{ $n }}</div></a>
        @endforeach
    </div>

    <form class="card p-4 mb-4 grid grid-cols-2 md:grid-cols-7 gap-3">
        <input name="q" value="{{ request('q') }}" class="input md:col-span-2" placeholder="Nomor kontrak / nama…">
        <select name="jenis" class="input"><option value="">Semua jenis</option>@foreach(['PKWT','PKWTT','HARIAN','MAGANG','VENDOR'] as $j)<option @selected(request('jenis') === $j)>{{ $j }}</option>@endforeach</select>
        <select name="departemen" class="input"><option value="">Semua departemen</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('departemen') == $d->id)>{{ $d->name }}</option>@endforeach</select>
        <select name="akhir" class="input"><option value="">Periode akhir</option>@foreach([30, 60, 90, 180] as $n)<option value="{{ $n }}" @selected(request('akhir') == $n)>≤ {{ $n }} hari</option>@endforeach</select>
        <select name="bukti" class="input"><option value="">Status bukti</option>@foreach(config('persona.evidence_status') as $k => $l)<option value="{{ $k }}" @selected(request('bukti') === $k)>{{ $l }}</option>@endforeach</select>
        <div class="flex gap-2"><button class="btn-primary flex-1 justify-center">Filter</button><a href="{{ route('kontrak.index') }}" class="btn-light">Reset</a></div>
        <label class="md:col-span-7 flex gap-4 text-xs text-slate-600">
            <span><input type="checkbox" name="pencatatan" value="belum" @checked(request('pencatatan'))> Belum ada bukti pencatatan</span>
            <span><input type="checkbox" name="dokumen" value="menunggu_ttd" @checked(request('dokumen') === 'menunggu_ttd')> Menunggu tanda tangan</span>
            <span><input type="checkbox" name="semua" value="1" @checked(request('semua'))> Termasuk digantikan/dibatalkan</span>
        </label>
    </form>

    <div class="card overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Nomor</th><th>Personel</th><th>Pemberi kerja</th><th>Jenis</th><th>Mulai</th><th>Akhir</th><th>Sisa</th><th>Status dokumen</th><th>Status waktu</th><th>Pemeriksa</th><th>Tindakan berikutnya</th></tr></thead>
            <tbody>
            @forelse($contracts as $c)
                <tr>
                    <td class="whitespace-nowrap"><a href="{{ route('kontrak.show', $c) }}" class="font-medium text-brand-700 hover:underline">{{ $c->number ?? '(tanpa nomor)' }}</a>
                        <div class="flex gap-1 mt-0.5">@if($c->source === 'impor')<span class="b-gray">impor</span>@elseif($c->source === 'contoh')<span class="b-purple">contoh</span>@endif @if($c->documents->where('category','naskah_ttd')->count())<span class="b-green">scan</span>@endif</div></td>
                    <td><a href="{{ route('personel.show', $c->person_id) }}" class="hover:underline">{{ $c->person->legal_name }}</a><div class="text-xs text-slate-500">{{ $c->job_title }} · {{ $c->person->department?->code }}</div></td>
                    <td class="text-xs">{{ $c->employer->code }}</td>
                    <td><span class="b-blue">{{ $c->type }}</span>@if($c->sequence > 1)<div class="text-[11px] text-slate-500">ke-{{ $c->sequence }}</div>@endif</td>
                    <td class="whitespace-nowrap">{{ Persona::tgl($c->start_date) }}</td>
                    <td class="whitespace-nowrap">{{ $c->end_date ? Persona::tgl($c->end_date) : ($c->type === 'PKWTT' ? 'Tidak ditentukan' : '—') }}</td>
                    <td>@include('partials.days', ['d' => $c->closure_status ? null : $c->daysLeft()])</td>
                    <td><span class="b-gray">{{ Persona::label('document_status', $c->document_status) }}</span><div class="mt-0.5"><span class="{{ $c->evidence_status === 'lengkap' ? 'b-green' : ($c->evidence_status === 'tanpa_scan' ? 'b-red' : 'b-yellow') }}">{{ Persona::label('evidence_status', $c->evidence_status) }}</span></div></td>
                    <td class="text-xs">{{ $c->time_status_label }}</td>
                    <td class="text-xs">{{ $c->reviewer?->name ?? '—' }}</td>
                    <td class="text-xs text-slate-600 max-w-[200px]">{{ $c->next_action ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="11" class="text-center py-8 text-slate-500">Tidak ada kontrak sesuai filter.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $contracts->links() }}</div>
    </div>
</x-layout>
