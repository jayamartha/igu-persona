@php use App\Support\Persona; $u = auth()->user(); $can = $u->canDo('kontrak.kelola'); @endphp
<x-layout :title="'Kontrak '.$c->number">
    <x-slot:crumb><a href="{{ route('kontrak.index') }}" class="hover:underline">Kontrak Kerja</a> / {{ $c->person->legal_name }}</x-slot:crumb>
    <x-slot:header>{{ $c->number ?? 'Kontrak tanpa nomor' }}</x-slot:header>
    <x-slot:sub>{{ $c->type }} · {{ $c->job_title }} · <a href="{{ route('personel.show', $c->person) }}" class="text-brand-700 hover:underline">{{ $c->person->legal_name }}</a></x-slot:sub>
    <x-slot:actions>
        @if($can)
            @if(in_array($c->document_status, ['draf']) && !$c->approvals->where('status','menunggu')->count())
                <form method="post" action="{{ route('kontrak.ajukan', $c) }}">@csrf<button class="btn-primary">Ajukan persetujuan</button></form>
            @endif
            @if($c->end_date && !$c->closure_status && in_array($c->type, ['PKWT','HARIAN']))<a href="{{ route('kontrak.create', ['parent' => $c->id]) }}" class="btn-light">Perpanjang</a>@endif
            @if(!$c->closure_status && $c->timeStatus() === 'terlewati' || ($c->daysLeft() !== null && $c->daysLeft() <= 30 && !$c->closure_status))<button class="btn-light" data-toggle="closeform">Catat tindak lanjut akhir</button>@endif
        @endif
    </x-slot:actions>

    @if($c->verification_notes)<div class="rounded-xl border border-amber-200 bg-amber-50 p-4 mb-4 text-sm text-amber-900 whitespace-pre-line"><b>Catatan verifikasi:</b> {{ $c->verification_notes }}</div>@endif
    @if($can)
    <form id="closeform" method="post" action="{{ route('kontrak.tutup', $c) }}" class="hidden card p-4 mb-4 grid md:grid-cols-4 gap-3">@csrf
        <select name="closure_status" class="input"><option value="berakhir">Hubungan kerja berakhir sesuai kontrak</option><option value="selesai_tindak_lanjut">Selesai setelah tindak lanjut lain</option></select>
        <input name="note" class="input md:col-span-2" placeholder="Fakta & tindak lanjut (mis. evaluasi HOD tidak diperpanjang, kompensasi dihitung)" required>
        <button class="btn-primary justify-center">Simpan</button>
        <p class="md:col-span-4 text-xs text-slate-500">PAT 06: sistem tidak menerbitkan PHK, menutup akses kerja atau menetapkan hak final secara otomatis.</p>
    </form>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-5">
        <div class="stat"><div class="text-xs text-slate-500">Periode</div><div class="font-semibold mt-1 text-sm">{{ Persona::tgl($c->start_date) }} – {{ $c->end_date ? Persona::tgl($c->end_date) : ($c->type === 'PKWTT' ? 'tidak ditentukan' : '?') }}</div><div class="text-xs text-slate-500">{{ $c->duration_months ? $c->duration_months.' bulan' : '' }}</div></div>
        <div class="stat"><div class="text-xs text-slate-500">Sisa hari</div><div class="mt-1">@include('partials.days', ['d' => $c->closure_status ? null : $c->daysLeft()])</div><div class="text-xs text-slate-500 mt-1">{{ $c->time_status_label }}</div></div>
        <div class="stat"><div class="text-xs text-slate-500">Status dokumen</div><div class="font-semibold mt-1 text-sm">{{ Persona::label('document_status', $c->document_status) }}</div></div>
        <div class="stat"><div class="text-xs text-slate-500">Status bukti</div><div class="mt-1"><span class="{{ $c->evidence_status === 'lengkap' ? 'b-green' : ($c->evidence_status === 'tanpa_scan' ? 'b-red' : 'b-yellow') }}">{{ Persona::label('evidence_status', $c->evidence_status) }}</span></div></div>
        <div class="stat"><div class="text-xs text-slate-500">Status hubungan kerja</div><div class="font-semibold mt-1 text-sm">{{ $c->closure_status ? ucfirst(str_replace('_', ' ', $c->closure_status)) : ($c->person->status === 'aktif' ? 'Aktif' : 'Perlu verifikasi') }}</div></div>
    </div>

    <div class="card">
        <div class="flex border-b border-slate-200 overflow-x-auto" data-tabs="k">
            @foreach(['ringkasan' => 'Ringkasan', 'berkas' => 'Berkas ('.$c->documents->count().')', 'addendum' => 'Addendum ('.$c->amendments->count().')', 'persetujuan' => 'Persetujuan', 'pengingat' => 'Pengingat ('.$c->reminders->count().')', 'kewajiban' => 'Kewajiban', 'riwayat' => 'Riwayat'] as $k => $l)
                <button type="button" data-tab="{{ $k }}" class="tab {{ $loop->first ? 'tab-active' : '' }}">{{ $l }}</button>
            @endforeach
        </div>

        <div data-panel-group="k" data-panel="ringkasan" class="card-b grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2">
                <dl class="dl">
                    <dt>Nomor kontrak</dt><dd>{{ $c->number ?? '—' }}</dd>
                    <dt>Personel</dt><dd>{{ $c->person->legal_name }} ({{ $c->person->employee_no }})</dd>
                    <dt>Pemberi kerja</dt><dd>{{ $c->employer->name }}</dd>
                    <dt>Jenis</dt><dd>{{ $c->type }} {{ $c->sequence > 1 ? '· kontrak ke-'.$c->sequence : '' }}</dd>
                    <dt>Pekerjaan / jabatan</dt><dd>{{ $c->job_title }}</dd>
                    <dt>Tanggal dibuat</dt><dd>{{ Persona::tgl($c->drafted_date) }}</dd>
                    <dt>Tanggal ditandatangani</dt><dd>{{ Persona::tgl($c->signed_date) }}</dd>
                    <dt>Tanggal efektif</dt><dd>{{ Persona::tgl($c->effective_date) }}</dd>
                    @if($c->period_raw)<dt>Periode di sumber</dt><dd class="text-xs font-mono">"{{ $c->period_raw }}"</dd>@endif
                    @if($c->completion_basis)<dt>Dasar selesai pekerjaan</dt><dd>{{ $c->completion_basis }}</dd>@endif
                    @if($c->type === 'HARIAN')<dt>Batas hari/bulan</dt><dd>{{ $c->max_days_per_month }} hari</dd><dt>Upah per hari</dt><dd>{{ Persona::rupiah($c->wage_min) }} – {{ Persona::rupiah($c->wage_max) }} <span class="text-xs text-slate-500">(kisaran)</span></dd>@endif
                    <dt>Masa percobaan</dt><dd>{{ $c->has_probation_clause ? 'Ada – ditandai untuk penelaahan' : 'Tidak ada' }}</dd>
                    <dt>Pencatatan</dt><dd>{{ ['belum' => 'Belum ada bukti pencatatan', 'tidak_wajib' => 'Tidak wajib', 'tercatat' => 'Tercatat'][$c->registration_status] }} {{ $c->registration_ref ? '· '.$c->registration_ref : '' }} {{ $c->registration_due ? '· tenggat '.Persona::tgl($c->registration_due) : '' }}</dd>
                    <dt>Versi aturan</dt><dd>{{ $c->rule_version ?? '—' }}</dd>
                    <dt>Sumber data</dt><dd>{{ ['impor' => 'Migrasi Excel + arsip PDF', 'contoh' => 'Data contoh (demo)', 'manual' => 'Input aplikasi'][$c->source] }} {{ $c->source_file ? '· '.$c->source_file : '' }}</dd>
                </dl>
                @if($pkwtYears && $c->type === 'PKWT')<div class="mt-4 rounded-lg border {{ $pkwtYears >= 5 || ($c->person->first_join_date && $c->person->first_join_date->diffInYears(Persona::today()) >= 5) ? 'border-rose-200 bg-rose-50' : 'border-slate-200 bg-slate-50' }} p-3 text-sm">Akumulasi PKWT tercatat di aplikasi: <b>{{ number_format($pkwtYears, 1, ',', '.') }} tahun</b>. Tanggal masuk pertama: <b>{{ Persona::tgl($c->person->first_join_date) }}</b>.</div>@endif
            </div>
            <div class="space-y-5">
                <div>
                    <h3 class="font-semibold text-sm mb-2">Rangkaian kontrak personel</h3>
                    <ol class="relative border-l-2 border-slate-200 ml-2 space-y-3">
                        @foreach($chain as $ch)
                            <li class="ml-4"><span class="absolute -left-[7px] w-3 h-3 rounded-full {{ $ch->id === $c->id ? 'bg-brand-600 ring-4 ring-brand-100' : 'bg-slate-300' }}"></span>
                                <a href="{{ route('kontrak.show', $ch) }}" class="text-sm {{ $ch->id === $c->id ? 'font-semibold' : 'hover:underline' }}">{{ $ch->number ?? 'tanpa nomor' }}</a>
                                <div class="text-xs text-slate-500">{{ $ch->type }} · {{ Persona::tgl($ch->start_date) }} – {{ Persona::tgl($ch->end_date) }} {{ $ch->closure_status ? '· '.$ch->closure_status : '' }}</div></li>
                        @endforeach
                    </ol>
                </div>
                <div>
                    <h3 class="font-semibold text-sm mb-2">Lokasi arsip fisik</h3>
                    <form method="post" action="{{ route('kontrak.arsip', $c) }}" class="space-y-2">@csrf
                        @foreach(['archive_building' => 'Gedung', 'archive_room' => 'Ruang', 'archive_cabinet' => 'Lemari', 'archive_folder' => 'Map', 'archive_custodian' => 'Pengampu'] as $f => $l)
                            <div class="grid grid-cols-3 gap-2 items-center text-sm"><span class="text-slate-500">{{ $l }}</span><input name="{{ $f }}" value="{{ $c->$f }}" class="input col-span-2 py-1" @disabled(!$can)></div>
                        @endforeach
                        @if($can)<button class="btn-light btn-sm">Simpan lokasi</button>@endif
                    </form>
                    <div class="mt-3 flex items-center gap-3 text-xs text-slate-500"><div class="w-14 h-14 border-2 border-slate-800 grid grid-cols-4 gap-0.5 p-1">@for($i=0;$i<16;$i++)<span class="{{ (crc32($c->id.'-'.$i) % 2) ? 'bg-slate-800' : '' }}"></span>@endfor</div>Label QR berisi ID arsip <b>KTR-{{ str_pad($c->id, 5, '0', STR_PAD_LEFT) }}</b> tanpa data pribadi.</div>
                </div>
                @if($can)
                <div>
                    <h3 class="font-semibold text-sm mb-2">Ubah status</h3>
                    <form method="post" action="{{ route('kontrak.status', $c) }}" class="space-y-2">@csrf
                        <select name="document_status" class="input">@foreach(config('persona.document_status') as $k => $l)<option value="{{ $k }}" @selected($c->document_status === $k)>{{ $l }}</option>@endforeach</select>
                        <select name="registration_status" class="input"><option value="belum" @selected($c->registration_status === 'belum')>Pencatatan: belum</option><option value="tercatat" @selected($c->registration_status === 'tercatat')>Pencatatan: tercatat</option><option value="tidak_wajib" @selected($c->registration_status === 'tidak_wajib')>Pencatatan: tidak wajib</option></select>
                        <select name="reviewer_id" class="input"><option value="">Pemeriksa —</option>@foreach($reviewers as $r)<option value="{{ $r->id }}" @selected($c->reviewer_id === $r->id)>{{ $r->name }}</option>@endforeach</select>
                        <input name="next_action" value="{{ $c->next_action }}" class="input" placeholder="Tindakan berikutnya">
                        <input name="reason" class="input" placeholder="Alasan (wajib bila dibatalkan)">
                        <button class="btn-light btn-sm">Simpan</button>
                    </form>
                </div>
                @endif
            </div>
        </div>

        <div data-panel-group="k" data-panel="berkas" class="hidden">
            @if($u->canDo('berkas.unggah'))
            <div class="p-4 border-b">
                <form method="post" action="{{ route('dokumen.store') }}" enctype="multipart/form-data" class="grid md:grid-cols-6 gap-2">@csrf
                    <input type="hidden" name="documentable_type" value="contract"><input type="hidden" name="documentable_id" value="{{ $c->id }}">
                    <select name="category" class="input">@foreach(['naskah_ttd','lampiran','bukti_pencatatan','bukti_serah_terima','draf'] as $k)<option value="{{ $k }}">{{ config('persona.doc_categories.'.$k) }}</option>@endforeach</select>
                    <input name="title" class="input md:col-span-2" placeholder="Judul berkas" required>
                    <select name="classification" class="input"><option value="rahasia">Rahasia</option><option value="terbatas">Terbatas</option></select>
                    <input type="file" name="file" class="input" required accept=".pdf,.jpg,.jpeg,.png,.docx">
                    <button class="btn-primary justify-center"><x-icon name="upload" class="w-4 h-4"/> Unggah</button>
                </form>
                <p class="text-xs text-slate-500 mt-2">KON 01–05: PDF/JPG/PNG/DOCX maks. 20 MB. Naskah, lampiran, bukti pencatatan dan bukti penyerahan salinan disimpan terpisah. Berkas tidak pernah ditimpa – koreksi menjadi versi baru.</p>
            </div>
            @endif
            @forelse($c->documents as $d)
                <div class="p-4 border-b">
                    <div class="flex flex-wrap justify-between gap-2">
                        <div><span class="font-medium">{{ $d->title }}</span> <span class="b-gray ml-1">{{ $d->category_label }}</span> <span class="b-red">{{ $d->classification }}</span> @if($d->legal_hold)<span class="b-red">legal hold</span>@endif @if($d->released_to_owner)<span class="b-blue">dirilis ke personel</span>@endif
                            <div class="text-xs text-slate-500">Retensi: {{ $d->retention_rule }} {{ $d->retain_until ? '(s.d. '.Persona::tgl($d->retain_until).')' : '' }}</div></div>
                        @if($u->canDo('berkas.unggah'))
                        <div class="flex gap-1">
                            <button class="btn-light btn-sm" data-toggle="ver-{{ $d->id }}">+ Versi koreksi</button>
                            <form method="post" action="{{ route('dokumen.hold', $d) }}">@csrf<button class="btn-light btn-sm">{{ $d->legal_hold ? 'Cabut' : 'Pasang' }} legal hold</button></form>
                            <form method="post" action="{{ route('dokumen.rilis', $d) }}">@csrf<button class="btn-light btn-sm">{{ $d->released_to_owner ? 'Tarik rilis' : 'Rilis ke personel' }}</button></form>
                        </div>
                        @endif
                    </div>
                    <form id="ver-{{ $d->id }}" method="post" action="{{ route('dokumen.versi', $d) }}" enctype="multipart/form-data" class="hidden mt-3 grid md:grid-cols-4 gap-2">@csrf
                        <input type="file" name="file" class="input" required><input name="reason" class="input md:col-span-2" placeholder="Alasan koreksi (wajib)" required><button class="btn-primary justify-center">Simpan versi baru</button>
                    </form>
                    <table class="tbl mt-3 border rounded"><thead><tr><th>Versi</th><th>Berkas</th><th>Ukuran</th><th>SHA-256</th><th>Diunggah</th><th>Alasan</th><th></th></tr></thead><tbody>
                    @foreach($d->versions as $v)
                        <tr class="{{ $loop->first ? '' : 'opacity-70' }}">
                            <td>v{{ $v->version_no }} @if($loop->first)<span class="b-green">terbaru</span>@else<span class="b-gray">digantikan</span>@endif</td>
                            <td class="text-xs">{{ $v->original_name }}<div class="text-slate-400">{{ $v->signature_kind ? 'tanda tangan: '.$v->signature_kind : '' }}</div></td>
                            <td class="text-xs">{{ $v->size_label }}</td>
                            <td class="text-[11px] font-mono text-slate-500 break-all max-w-[180px]">{{ $v->sha256 }}</td>
                            <td class="text-xs">{{ $v->created_at->format('d/m/Y H:i') }}<div class="text-slate-500">{{ $v->uploader?->name ?? 'Impor sistem' }}</div></td>
                            <td class="text-xs">{{ $v->reason }}</td>
                            <td class="whitespace-nowrap">
                                @if($d->canBeReadBy($u))
                                    @if($v->isPreviewable())<a href="{{ route('berkas.lihat', $v) }}" target="_blank" class="btn-light btn-sm"><x-icon name="eye" class="w-3.5 h-3.5"/></a>@endif
                                    @if($u->canDo('berkas.unduh'))<a href="{{ route('berkas.unduh', $v) }}" class="btn-light btn-sm"><x-icon name="download" class="w-3.5 h-3.5"/></a>@endif
                                    <a href="{{ route('berkas.verifikasi', $v) }}" class="btn-light btn-sm" title="Periksa integritas hash">✓ hash</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody></table>
                    @if($loop->first && $d->latestVersion?->isPreviewable() && $d->canBeReadBy($u))
                        <iframe src="{{ route('berkas.lihat', $d->latestVersion) }}#view=FitH" class="w-full h-[560px] mt-3 rounded-lg border"></iframe>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-slate-500 text-sm">Belum ada berkas. Kontrak ini tercatat dari jadwal tanpa scan bertanda tangan.</div>
            @endforelse
        </div>

        <div data-panel-group="k" data-panel="addendum" class="hidden card-b">
            @if($can)
            <form method="post" action="{{ route('kontrak.addendum', $c) }}" class="grid md:grid-cols-6 gap-2 mb-4 p-3 rounded-lg bg-slate-50 border">@csrf
                <input name="number" class="input" placeholder="Nomor addendum" required>
                <input type="date" name="effective_date" class="input" required title="Tanggal efektif">
                <input name="changed_clauses" class="input md:col-span-2" placeholder="Pasal/komponen berubah (mis. Pasal 4 – upah)" required>
                <input name="description" class="input" placeholder="Uraian">
                <button class="btn-primary justify-center">Tambah addendum</button>
            </form>
            @endif
            <table class="tbl"><thead><tr><th>Nomor</th><th>Efektif</th><th>Pasal/komponen berubah</th><th>Uraian</th><th>Status</th></tr></thead><tbody>
            @forelse($c->amendments as $a)<tr><td class="font-medium">{{ $a->number }}</td><td>{{ Persona::tgl($a->effective_date) }}</td><td>{{ $a->changed_clauses }}</td><td class="text-sm">{{ $a->description }}</td><td><span class="b-green">{{ Persona::label('document_status', $a->document_status) }}</span></td></tr>
            @empty<tr><td colspan="5" class="text-center py-6 text-slate-500">Belum ada addendum.</td></tr>@endforelse
            </tbody></table>
        </div>

        <div data-panel-group="k" data-panel="persetujuan" class="hidden card-b space-y-4">
            @forelse($c->approvals as $a)
                <div class="border rounded-lg p-4">
                    <div class="flex justify-between"><div class="font-medium">{{ $a->code }} · {{ $a->title }}</div><span class="{{ $a->status === 'disetujui' ? 'b-green' : ($a->status === 'ditolak' ? 'b-red' : 'b-yellow') }}">{{ $a->status }}</span></div>
                    <div class="text-xs text-slate-500">Diajukan {{ $a->requester?->name }} · {{ $a->created_at->format('d/m/Y H:i') }}</div>
                    <ol class="mt-3 grid md:grid-cols-3 gap-2">
                        @foreach($a->steps as $s)
                            <li class="rounded-lg border p-3 text-sm {{ $s->decision === 'disetujui' ? 'border-emerald-200 bg-emerald-50' : ($s->decision === 'ditolak' ? 'border-rose-200 bg-rose-50' : ($a->current_step === $s->step_no && $a->status === 'menunggu' ? 'border-amber-200 bg-amber-50' : '')) }}">
                                <div class="text-xs text-slate-500">Langkah {{ $s->step_no }} · {{ config('persona.roles.'.$s->approver_role) }}</div>
                                <div class="font-medium">{{ $s->label }}</div>
                                <div class="text-xs mt-1">{{ $s->decision ? ucfirst($s->decision).' oleh '.$s->approver?->name.' · '.$s->decided_at->format('d/m H:i') : 'Menunggu' }}</div>
                                @if($s->note)<div class="text-xs italic mt-1">"{{ $s->note }}"</div>@endif
                            </li>
                        @endforeach
                    </ol>
                    @if($a->snapshot)<details class="mt-2 text-xs text-slate-500"><summary class="cursor-pointer">Snapshot isi saat diajukan</summary><pre class="mt-1 bg-slate-50 p-2 rounded">{{ json_encode($a->snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details>@endif
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada pengajuan persetujuan. Arsip migrasi dicatat apa adanya tanpa memalsukan riwayat persetujuan.</p>
            @endforelse
        </div>

        <div data-panel-group="k" data-panel="pengingat" class="hidden">
            <table class="tbl"><thead><tr><th>Jenis</th><th>Jatuh tempo</th><th>Penerima</th><th>Pesan</th><th>Status</th></tr></thead><tbody>
            @forelse($c->reminders as $r)<tr><td><span class="b-yellow">{{ $r->kind }}</span></td><td>{{ Persona::tgl($r->due_on) }}</td><td>{{ strtoupper($r->recipient_role) }}</td><td class="text-xs">{{ $r->message }}</td><td><span class="{{ $r->status === 'terkirim' ? 'b-green' : 'b-gray' }}">{{ $r->status }}</span>{{ $r->sent_at ? ' '.$r->sent_at->format('d/m') : '' }}</td></tr>
            @empty<tr><td colspan="5" class="text-center py-6 text-slate-500">Belum ada pengingat.</td></tr>@endforelse
            </tbody></table>
        </div>

        <div data-panel-group="k" data-panel="kewajiban" class="hidden">
            <table class="tbl"><thead><tr><th>Kewajiban</th><th>Periode</th><th class="text-right">Estimasi</th><th>Perhitungan</th><th>Dasar</th><th>Status</th></tr></thead><tbody>
            @forelse($c->obligations as $o)<tr><td>{{ ucfirst(str_replace('_', ' ', $o->kind)) }}</td><td>{{ $o->period_label }}</td><td class="text-right">{{ Persona::rupiah($o->estimated_amount) }}</td><td class="text-xs">{{ $o->calculation }}</td><td class="text-xs">{{ $o->basis }}<div class="text-slate-400">{{ $o->rule_version }}</div></td><td><span class="b-yellow">{{ str_replace('_', ' ', $o->status) }}</span></td></tr>
            @empty<tr><td colspan="6" class="text-center py-6 text-slate-500">Belum ada kewajiban tercatat.</td></tr>@endforelse
            </tbody></table>
            <p class="p-4 text-xs text-slate-500">PAT 04: estimasi hak akhir PKWT berdasarkan parameter yang disahkan; Finance dan HR memverifikasi sebelum pembayaran.</p>
        </div>

        <div data-panel-group="k" data-panel="riwayat" class="hidden">
            @if($c->findings->count())<div class="p-4 border-b space-y-1">@foreach($c->findings as $f)<a href="{{ route('kepatuhan.show', $f) }}" class="flex justify-between text-sm hover:underline"><span>{{ $f->code }} · {{ $f->title }}</span><span class="{{ $f->risk === 'tinggi' ? 'b-red' : 'b-yellow' }}">{{ $f->status }}</span></a>@endforeach</div>@endif
            <table class="tbl"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Keterangan</th></tr></thead><tbody>
            @foreach($audit as $a)<tr><td class="text-xs whitespace-nowrap">{{ $a->created_at->format('d/m/Y H:i') }}</td><td>{{ $a->user?->name ?? 'Sistem' }}</td><td><span class="b-gray">{{ $a->action }}</span></td><td class="text-xs">{{ $a->description }}</td></tr>@endforeach
            </tbody></table>
        </div>
    </div>
</x-layout>
