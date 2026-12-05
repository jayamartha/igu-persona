@php use App\Support\Persona; $u = auth()->user(); @endphp
<div>
    @if($u->canDo('berkas.unggah') && isset($person))
    <div class="p-4 border-b border-slate-100">
        <button class="btn-light btn-sm" data-toggle="upl-{{ $person->id }}"><x-icon name="upload" class="w-4 h-4"/> Unggah dokumen personel</button>
        <form id="upl-{{ $person->id }}" method="post" action="{{ route('dokumen.store') }}" enctype="multipart/form-data" class="hidden mt-3 grid md:grid-cols-6 gap-2">@csrf
            <input type="hidden" name="documentable_type" value="person"><input type="hidden" name="documentable_id" value="{{ $person->id }}">
            <select name="category" class="input">@foreach(config('persona.doc_categories') as $k => $l) @if(!in_array($k, ['naskah_ttd','lampiran','bukti_pencatatan','bukti_serah_terima','draf','bukti_bayar','naskah_peraturan']))<option value="{{ $k }}">{{ $l }}</option>@endif @endforeach</select>
            <input name="title" class="input md:col-span-2" placeholder="Judul dokumen" required>
            <select name="classification" class="input"><option value="terbatas">Terbatas</option><option value="rahasia">Rahasia</option><option value="internal">Internal</option></select>
            <input type="file" name="file" class="input" required accept=".pdf,.jpg,.jpeg,.png,.docx">
            <button class="btn-primary justify-center">Unggah</button>
        </form>
    </div>
    @endif
    <table class="tbl">
        <thead><tr><th>Dokumen</th><th>Kategori</th><th>Klasifikasi</th><th>Versi</th><th>Retensi</th><th></th></tr></thead>
        <tbody>
        @forelse($documents as $d)
            @php $v = $d->latestVersion; @endphp
            <tr>
                <td class="font-medium">{{ $d->title }}
                    @if(!isset($person) && $d->person)<div class="text-xs text-slate-500"><a href="{{ route('personel.show', $d->person) }}" class="hover:underline">{{ $d->person->legal_name }}</a></div>@endif
                    @if($d->source === 'contoh')<span class="b-purple">contoh</span>@endif
                    @if($d->expires_on)<div class="text-xs {{ $d->expires_on->isPast() ? 'text-rose-600' : 'text-slate-500' }}">berlaku s.d. {{ Persona::tgl($d->expires_on) }}</div>@endif
                </td>
                <td><span class="b-gray">{{ $d->category_label }}</span></td>
                <td><span class="{{ $d->classification === 'rahasia' ? 'b-red' : ($d->classification === 'terbatas' ? 'b-yellow' : 'b-gray') }}">{{ $d->classification }}</span>@if($d->released_to_owner)<div class="text-[11px] text-slate-500">dirilis ke pemilik</div>@endif</td>
                <td class="text-xs">v{{ $v?->version_no }} · {{ $v?->size_label }}<div class="text-slate-400 font-mono" title="SHA-256">{{ substr($v?->sha256, 0, 12) }}…</div></td>
                <td class="text-xs">{{ $d->retention_rule ?? '—' }}@if($d->legal_hold)<div class="b-red mt-1">Legal hold</div>@endif</td>
                <td class="whitespace-nowrap text-right">
                    @if($v && $d->canBeReadBy($u))
                        @if($v->isPreviewable())<a target="_blank" href="{{ route('berkas.lihat', $v) }}" class="btn-light btn-sm"><x-icon name="eye" class="w-3.5 h-3.5"/> Lihat</a>@endif
                        @if($u->canDo('berkas.unduh'))<a href="{{ route('berkas.unduh', $v) }}" class="btn-light btn-sm"><x-icon name="download" class="w-3.5 h-3.5"/></a>@endif
                    @else <span class="text-xs text-slate-400">tanpa izin baca</span>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center py-6 text-slate-500">Belum ada dokumen.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
