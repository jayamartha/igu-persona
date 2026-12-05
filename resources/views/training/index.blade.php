@php use App\Models\Training; use App\Support\Persona; $u = auth()->user(); @endphp
<x-layout title="Pelatihan">
    <x-slot:header>Pelatihan karyawan</x-slot:header>
    <x-slot:sub>Kegiatan pelatihan, peserta beserta kehadiran dan hasilnya, serta berkas materi. Riwayat pelatihan otomatis tampil di profil setiap karyawan.</x-slot:sub>
    <x-slot:actions>@if($u->canDo('pelatihan.kelola'))<button class="btn-primary" data-toggle="newtraining"><x-icon name="plus" class="w-4 h-4"/> Kegiatan pelatihan</button>@endif</x-slot:actions>

    @if($u->canDo('pelatihan.kelola'))
    <form id="newtraining" method="post" action="{{ route('pelatihan.store') }}" class="{{ $errors->any() ? '' : 'hidden' }} card mb-5">@csrf
        <div class="card-h"><span class="card-t">Kegiatan pelatihan baru</span></div>
        @include('training.form', ['t' => new Training(['status' => 'rencana', 'category' => 'internal'])])
        <div class="px-5 pb-5 flex justify-end"><button class="btn-primary">Simpan & lanjut tambah peserta</button></div>
    </form>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        @foreach([['Kegiatan '.$year, $stats['kegiatan'], 'tidak termasuk yang batal'], ['Selesai', $stats['selesai'], 'kegiatan'], ['Peserta', $stats['peserta'], 'pendaftaran'], ['Jam pelatihan', rtrim(rtrim(number_format($stats['jam'], 1, ',', '.'), '0'), ','), 'jam-orang (hadir/lulus)']] as [$l, $v, $s])
            <div class="stat"><div class="text-xs text-slate-500">{{ $l }}</div><div class="text-3xl font-semibold mt-1">{{ $v }}</div><div class="text-xs text-slate-500">{{ $s }}</div></div>
        @endforeach
    </div>

    <form class="card p-4 mb-4 grid md:grid-cols-5 gap-3">
        <input name="q" value="{{ request('q') }}" class="input md:col-span-2" placeholder="Cari judul, penyelenggara, narasumber…">
        <select name="kategori" class="input"><option value="">Semua kategori</option>@foreach(Training::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $l }}</option>@endforeach</select>
        <select name="status" class="input"><option value="">Semua status</option>@foreach(Training::STATUSES as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
        <div class="flex gap-2"><input name="tahun" type="number" value="{{ $year }}" class="input w-28"><button class="btn-primary flex-1 justify-center">Terapkan</button></div>
    </form>

    <div class="card overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Kegiatan</th><th>Tanggal</th><th>Kategori</th><th>Penyelenggara / narasumber</th><th class="text-right">Jam</th><th class="text-right">Peserta</th><th class="text-right">Materi</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($items as $t)
                <tr>
                    <td><a href="{{ route('pelatihan.show', $t) }}" class="font-medium text-slate-900 hover:text-brand-600">{{ $t->title }}</a>
                        <div class="text-xs text-slate-500">{{ $t->code }}@if($t->location) · {{ $t->location }}@endif @if($t->department) · {{ $t->department->name }}@endif @if($t->source === 'contoh')· <span class="text-violet-700">data contoh</span>@endif</div></td>
                    <td class="whitespace-nowrap">{{ $t->period }}</td>
                    <td><span class="b-gray">{{ Training::CATEGORIES[$t->category] ?? $t->category }}</span></td>
                    <td class="text-sm">{{ $t->provider ?? '—' }}<div class="text-xs text-slate-500">{{ $t->trainer }}</div></td>
                    <td class="text-right">{{ $t->hours ? rtrim(rtrim(number_format($t->hours, 1, ',', '.'), '0'), ',') : '—' }}</td>
                    <td class="text-right">{{ $t->participants_count }}</td>
                    <td class="text-right">{{ $t->materials_count }}</td>
                    <td><span class="{{ $t->status_badge }}">{{ Training::STATUSES[$t->status] }}</span></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-slate-500 py-10">Belum ada kegiatan pelatihan pada tahun {{ $year }}.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-layout>
