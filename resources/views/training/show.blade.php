@php use App\Models\Training; use App\Support\Persona; $u = auth()->user(); $can = $u->canDo('pelatihan.kelola');
    $fmtSize = fn ($b) => $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.').' MB' : max(1, round($b / 1024)).' KB';
    $done = $t->participants->whereIn('status', ['hadir', 'lulus'])->count(); @endphp
<x-layout :title="$t->title">
    <x-slot:crumb><a href="{{ route('pelatihan.index') }}" class="hover:underline">Pelatihan</a> / {{ $t->code }}</x-slot:crumb>
    <x-slot:header>{{ $t->title }}</x-slot:header>
    <x-slot:sub>{{ $t->period }} @if($t->location)· {{ $t->location }}@endif @if($t->provider)· {{ $t->provider }}@endif</x-slot:sub>
    <x-slot:actions>@if($can)<button class="btn-light" data-toggle="edittraining">Ubah kegiatan</button>@endif</x-slot:actions>

    @if($can)
    <form id="edittraining" method="post" action="{{ route('pelatihan.update', $t) }}" class="hidden card mb-5">@csrf @method('PUT')
        <div class="card-h"><span class="card-t">Ubah kegiatan</span></div>
        @include('training.form')
        <div class="px-5 pb-5 flex justify-end"><button class="btn-primary">Simpan perubahan</button></div>
    </form>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-5">
        <div class="stat"><div class="text-xs text-slate-500">Status</div><div class="mt-2"><span class="{{ $t->status_badge }}">{{ Training::STATUSES[$t->status] }}</span></div><div class="text-xs text-slate-500 mt-1">{{ Training::CATEGORIES[$t->category] ?? $t->category }}</div></div>
        <div class="stat"><div class="text-xs text-slate-500">Peserta</div><div class="text-3xl font-semibold mt-1">{{ $t->participants->count() }}</div><div class="text-xs text-slate-500">{{ $done }} hadir/lulus</div></div>
        <div class="stat"><div class="text-xs text-slate-500">Durasi</div><div class="text-3xl font-semibold mt-1">{{ $t->hours ? rtrim(rtrim(number_format($t->hours, 1, ',', '.'), '0'), ',') : '—' }}</div><div class="text-xs text-slate-500">jam</div></div>
        <div class="stat"><div class="text-xs text-slate-500">Narasumber</div><div class="font-semibold mt-1">{{ $t->trainer ?? '—' }}</div><div class="text-xs text-slate-500">{{ $t->department?->name ?? 'Lintas departemen' }}</div></div>
        <div class="stat"><div class="text-xs text-slate-500">Biaya</div><div class="font-semibold mt-1">{{ $t->cost ? Persona::rupiah($t->cost) : '—' }}</div><div class="text-xs text-slate-500">{{ $t->materials->count() }} berkas materi</div></div>
    </div>

    @if($t->description)<div class="card p-5 mb-5 text-sm text-slate-700 whitespace-pre-line">{{ $t->description }}</div>@endif

    <div class="grid xl:grid-cols-3 gap-5">
        <div class="xl:col-span-2 space-y-5">
            <div class="card">
                <div class="card-h"><span class="card-t">Peserta, kehadiran & hasil</span>
                    @if($can)<button class="btn-light btn-sm" data-toggle="addpeople"><x-icon name="plus" class="w-3.5 h-3.5"/> Tambah peserta</button>@endif</div>
                @if($can)
                <form id="addpeople" method="post" action="{{ route('pelatihan.peserta', $t) }}" class="hidden card-b border-b border-slate-200 grid md:grid-cols-3 gap-3">@csrf
                    <div class="md:col-span-2"><label class="label">Pilih karyawan (tahan Ctrl/⌘ untuk memilih banyak)</label>
                        <select name="person_ids[]" multiple size="8" class="input">@foreach($candidates as $c)<option value="{{ $c->id }}">{{ $c->legal_name }} — {{ $c->department?->name ?? 'Pool daily worker' }}</option>@endforeach</select></div>
                    <div class="space-y-3"><div><label class="label">Atau seluruh karyawan aktif di departemen</label>
                        <select name="department_id" class="input"><option value="">—</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
                        <button class="btn-primary w-full justify-center">Tambahkan</button></div>
                </form>
                @endif
                <form method="post" action="{{ route('pelatihan.peserta.simpan', $t) }}">@csrf @method('PUT')
                <div class="overflow-x-auto"><table class="tbl">
                    <thead><tr><th>Peserta</th><th>Kehadiran / hasil</th><th class="text-right">Nilai</th><th>No. sertifikat</th><th>Berlaku s.d.</th>@if($can)<th></th>@endif</tr></thead>
                    <tbody>
                    @forelse($t->participants->sortBy('person.legal_name') as $pp)
                        <tr>
                            <td class="min-w-[230px]"><div class="flex items-center gap-2.5"><x-avatar :p="$pp->person" class="w-8 h-8 text-[10px]"/><div><a href="{{ route('personel.show', $pp->person) }}#pelatihan" class="font-medium hover:text-brand-600">{{ $pp->person->legal_name }}</a><div class="text-xs text-slate-500">{{ $pp->person->position?->name }} · {{ $pp->person->department?->name ?? 'Daily worker' }}</div></div></div></td>
                            @if($can)
                                <td><select name="p[{{ $pp->id }}][status]" class="input py-1 w-36">@foreach(Training::PARTICIPANT_STATUSES as $k => $l)<option value="{{ $k }}" @selected($pp->status === $k)>{{ $l }}</option>@endforeach</select></td>
                                <td class="text-right"><input name="p[{{ $pp->id }}][score]" value="{{ $pp->score }}" class="input py-1 w-20 text-right" inputmode="decimal"></td>
                                <td><input name="p[{{ $pp->id }}][certificate_no]" value="{{ $pp->certificate_no }}" class="input py-1 w-40"></td>
                                <td><input type="date" name="p[{{ $pp->id }}][certificate_expires_on]" value="{{ $pp->certificate_expires_on?->format('Y-m-d') }}" class="input py-1 w-40"></td>
                                <td><button form="rm{{ $pp->id }}" class="text-xs text-rose-700 hover:underline" title="Hapus peserta">Hapus</button></td>
                            @else
                                <td><span class="{{ $pp->status_badge }}">{{ Training::PARTICIPANT_STATUSES[$pp->status] }}</span></td>
                                <td class="text-right">{{ $pp->score ?? '—' }}</td><td>{{ $pp->certificate_no ?? '—' }}</td><td>{{ Persona::tgl($pp->certificate_expires_on) ?: '—' }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-slate-500 py-8">Belum ada peserta.@if($can) Klik "Tambah peserta".@endif</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
                @if($can && $t->participants->count())<div class="card-b flex justify-end border-t border-slate-200"><button class="btn-primary">Simpan kehadiran & hasil</button></div>@endif
                </form>
                @if($can)@foreach($t->participants as $pp)<form id="rm{{ $pp->id }}" method="post" action="{{ route('pelatihan.peserta.hapus', [$t, $pp]) }}" class="hidden">@csrf @method('DELETE')</form>@endforeach @endif
            </div>
        </div>

        <div class="space-y-5">
            <div class="card">
                <div class="card-h"><span class="card-t">Materi pelatihan</span></div>
                @if($can)
                <form method="post" action="{{ route('pelatihan.materi.unggah', $t) }}" enctype="multipart/form-data" class="card-b border-b border-slate-200 space-y-3">@csrf
                    <div><label class="label">Berkas (boleh lebih dari satu)</label><input type="file" name="files[]" multiple required class="input" accept=".{{ implode(',.', \App\Http\Controllers\TrainingController::MIMES) }}"></div>
                    <div><label class="label">Judul (untuk satu berkas, opsional)</label><input name="title" class="input" placeholder="mis. Modul Service Excellence"></div>
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="hidden" name="shared" value="0"><input type="checkbox" name="shared" value="1" checked> Bagikan ke peserta (tampil di ponsel)</label>
                    <button class="btn-primary w-full justify-center"><x-icon name="upload" class="w-4 h-4"/> Unggah materi</button>
                    <p class="text-xs text-slate-500">PDF, PowerPoint, Word, Excel, gambar, video MP4, atau ZIP.</p>
                </form>
                @endif
                <ul class="divide-y divide-slate-200/70">
                    @forelse($t->materials as $m)
                        <li class="px-5 py-3 flex items-start gap-3">
                            <span class="grid place-items-center w-9 h-9 rounded-lg bg-brand-50 text-brand-600 text-[10px] font-bold uppercase shrink-0">{{ pathinfo($m->original_name, PATHINFO_EXTENSION) }}</span>
                            <div class="flex-1 min-w-0">
                                <a href="{{ route('pelatihan.materi', $m) }}" target="_blank" class="font-medium text-sm text-slate-900 hover:text-brand-600 break-words">{{ $m->title }}</a>
                                <div class="text-xs text-slate-500">{{ $fmtSize($m->size) }} · {{ Persona::tgl($m->created_at) }}@if(! $m->shared_with_participants) · <span class="text-amber-700">khusus HR</span>@endif</div>
                            </div>
                            <a href="{{ route('pelatihan.materi', [$m, 'unduh' => 1]) }}" class="p-1.5 rounded hover:bg-slate-100" title="Unduh"><x-icon name="download" class="w-4 h-4"/></a>
                            @if($can)<form method="post" action="{{ route('pelatihan.materi.hapus', $m) }}" onsubmit="return confirm('Hapus berkas materi ini?')">@csrf @method('DELETE')<button class="p-1.5 rounded hover:bg-rose-50 text-rose-700 text-xs" title="Hapus">✕</button></form>@endif
                        </li>
                    @empty
                        <li class="px-5 py-6 text-sm text-slate-500 text-center">Belum ada berkas materi.</li>
                    @endforelse
                </ul>
            </div>
            <div class="card p-5 text-xs text-slate-500 space-y-1">
                <div>Dibuat oleh {{ $t->creator?->name ?? 'sistem' }} · {{ Persona::tgl($t->created_at) }}</div>
                <div>Peserta berstatus "Hadir" atau "Lulus" dihitung dalam jam pelatihan karyawan.</div>
            </div>
        </div>
    </div>
</x-layout>
