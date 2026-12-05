@php use App\Support\Persona; @endphp
<x-layout title="Personel">
    <x-slot:header>Direktori Personel</x-slot:header>
    <x-slot:sub>Profil tetap per orang; satu personel dapat memiliki beberapa periode hubungan kerja.</x-slot:sub>
    <x-slot:actions>
        @if(auth()->user()->canDo('laporan.ekspor'))<a href="{{ route('laporan.show', ['personel', 'export' => 'csv']) }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/> Ekspor</a>@endif
        @if(auth()->user()->canDo('personel.kelola'))<a href="{{ route('personel.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/> Tambah Personel</a>@endif
    </x-slot:actions>

    <div class="flex gap-1 border-b border-slate-200 mb-4 overflow-x-auto">
        <a href="{{ route('personel.index', request()->except('kategori', 'page')) }}" class="tab {{ !request('kategori') ? 'tab-active' : '' }}">Semua <span class="b-gray ml-1">{{ $counts->sum() }}</span></a>
        @foreach(config('persona.categories') as $k => $l)
            @if($counts[$k] ?? 0)<a href="{{ route('personel.index', array_merge(request()->except('page'), ['kategori' => $k])) }}" class="tab {{ request('kategori') === $k ? 'tab-active' : '' }}">{{ $k === 'HARIAN' ? 'Daily Worker' : ($k === 'BELUM' ? 'Belum ditetapkan' : $l) }} <span class="b-gray ml-1">{{ $counts[$k] }}</span></a>@endif
        @endforeach
    </div>

    <form class="card p-4 mb-4 grid grid-cols-2 md:grid-cols-5 gap-3">
        <input type="hidden" name="kategori" value="{{ request('kategori') }}">
        <div class="col-span-2"><input name="q" value="{{ request('q') }}" class="input" placeholder="Cari nama, nomor personel, jabatan…"></div>
        <select name="departemen" class="input"><option value="">Semua departemen</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('departemen') == $d->id)>{{ $d->name }}</option>@endforeach</select>
        <select name="status" class="input"><option value="">Aktif & perlu verifikasi</option>@foreach(['aktif' => 'Aktif', 'perlu_verifikasi' => 'Perlu verifikasi', 'nonaktif' => 'Nonaktif'] as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
        <button class="btn-primary justify-center">Terapkan</button>
    </form>

    <div class="card overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Personel</th><th>Jabatan / Departemen</th><th>Hubungan kerja</th><th>Tgl masuk</th><th>Akhir kontrak</th><th>Kelengkapan</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($persons as $p)
                @php $c = $p->currentContract; $cp = $p->completeness(); @endphp
                <tr>
                    <td>
                        <a href="{{ route('personel.show', $p) }}" class="flex items-center gap-3 group">
                            <x-avatar :p="$p"/>
                            <span><span class="block font-medium text-slate-900 group-hover:text-brand-700">{{ $p->legal_name }}</span><span class="block text-xs text-slate-500">{{ $p->employee_no }}{{ $p->source === 'contoh' ? ' · data contoh' : '' }}</span></span>
                        </a>
                    </td>
                    <td>{{ $p->position?->name ?? '—' }}<div class="text-xs text-slate-500">{{ $p->department?->name ?? 'Pool daily worker' }}</div></td>
                    <td><span class="{{ ['PKWT' => 'b-blue', 'PKWTT' => 'b-green', 'HARIAN' => 'b-purple', 'VENDOR' => 'b-gray', 'MAGANG' => 'b-yellow', 'BELUM' => 'b-red'][$p->category] }}">{{ $p->category === 'HARIAN' ? 'Daily Worker' : ($p->category === 'BELUM' ? 'Belum ditetapkan' : $p->category) }}</span><div class="text-xs text-slate-500 mt-0.5">{{ $p->employer?->code }}</div></td>
                    <td class="whitespace-nowrap">{{ Persona::tgl($p->first_join_date) }}</td>
                    <td class="whitespace-nowrap">@if($c?->end_date){{ Persona::tgl($c->end_date) }}<div>@include('partials.days', ['d' => $c->daysLeft()])</div>@else<span class="text-slate-400">—</span>@endif</td>
                    <td><div class="w-24 h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full {{ $cp['percent'] >= 80 ? 'bg-emerald-500' : ($cp['percent'] >= 50 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ $cp['percent'] }}%"></div></div><span class="text-xs text-slate-500">{{ $cp['percent'] }}%</span></td>
                    <td><span class="{{ $p->status === 'aktif' ? 'b-green' : ($p->status === 'perlu_verifikasi' ? 'b-yellow' : 'b-gray') }}">{{ str_replace('_', ' ', $p->status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center py-8 text-slate-500">Tidak ada personel sesuai filter.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $persons->links() }}</div>
    </div>
</x-layout>
