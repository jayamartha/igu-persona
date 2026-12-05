@php use App\Support\Persona; $u = auth()->user(); $cp = $p->completeness(); $reveal = session('reveal'); @endphp
<x-layout :title="$p->legal_name">
    <x-slot:crumb><a href="{{ route('personel.index') }}" class="hover:underline">Personel</a> / {{ $p->employee_no }}</x-slot:crumb>
    <x-slot:header>{{ $p->legal_name }}</x-slot:header>
    <x-slot:actions>
        @if($u->canDo('personel.kelola'))
            <a href="{{ route('surat.index', ['person' => $p->id]) }}" class="btn-light">Buat surat</a>
            <a href="{{ route('personel.edit', $p) }}" class="btn-primary">Ubah data</a>
        @endif
    </x-slot:actions>

    <div class="grid lg:grid-cols-4 gap-5">
        <div class="space-y-5">
            <div class="card p-5 text-center">
                <x-avatar :p="$p" class="mx-auto w-24 h-24 text-2xl"/>
                @if($u->canDo('personel.kelola') || $u->person_id === $p->id)
                    @include('partials.photo-upload', ['person' => $p])
                @endif
                <div class="mt-3 font-semibold">{{ $p->legal_name }}</div>
                @if($p->display_name)<div class="text-xs text-slate-500">Nama di jadwal: {{ $p->display_name }}</div>@endif
                <div class="text-sm text-slate-600 mt-1">{{ $p->position?->name ?? '—' }}</div>
                <div class="text-xs text-slate-500">{{ $p->department?->name ?? 'Pool daily worker' }}</div>
                <div class="mt-3 flex flex-wrap justify-center gap-1.5">
                    <span class="b-blue">{{ $p->category_label }}</span>
                    <span class="{{ $p->status === 'aktif' ? 'b-green' : 'b-yellow' }}">{{ str_replace('_', ' ', $p->status) }}</span>
                    @if($p->source === 'impor')<span class="b-gray">Impor Excel</span>@elseif($p->source === 'contoh')<span class="b-purple">Data contoh</span>@endif
                </div>
            </div>
            <div class="card p-5">
                <div class="flex justify-between text-sm mb-1"><span class="font-medium">Kelengkapan data</span><span class="font-semibold">{{ $cp['percent'] }}%</span></div>
                <div class="h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full {{ $cp['percent'] >= 80 ? 'bg-emerald-500' : ($cp['percent'] >= 50 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ $cp['percent'] }}%"></div></div>
                @if($cp['missing'])<ul class="mt-3 text-xs text-slate-600 space-y-1">@foreach($cp['missing'] as $m)<li>• {{ $m }}</li>@endforeach</ul>@endif
            </div>
            @if($p->verification_notes)
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900"><b>Catatan verifikasi:</b> {{ $p->verification_notes }}</div>
            @endif
        </div>

        <div class="lg:col-span-3">
            <div class="card">
                <div class="flex border-b border-slate-200 overflow-x-auto" data-tabs="p">
                    @foreach(['umum' => 'Info pribadi', 'kerja' => 'Hubungan kerja', 'kontrak' => 'Kontrak ('.$p->contracts->count().')', 'dokumen' => 'Dokumen ('.$p->documents->count().')',
                        'hadir' => $p->category === 'HARIAN' ? 'Penugasan & hari kerja' : 'Kehadiran & cuti', 'payroll' => 'Payroll & hak', 'pelatihan' => 'Pelatihan ('.$p->trainingParticipations->count().')', 'lain' => 'Aset & surat', 'riwayat' => 'Riwayat'] as $k => $l)
                        @if($k !== 'payroll' || $u->canDo('personel.sensitif') || $u->role === 'owner')
                        <button type="button" data-tab="{{ $k }}" class="tab {{ $loop->first ? 'tab-active' : '' }}">{{ $l }}</button>
                        @endif
                    @endforeach
                </div>

                {{-- INFO PRIBADI --}}
                <div data-panel-group="p" data-panel="umum" class="card-b grid md:grid-cols-2 gap-6">
                    <div>
                        <h3 class="font-semibold text-sm mb-3">Identitas</h3>
                        <dl class="dl">
                            <dt>Nomor personel</dt><dd>{{ $p->employee_no }}</dd>
                            <dt>NIK</dt><dd>{{ $reveal['nik'] ?? $p->nik_masked }}
                                @if($u->canDo('personel.sensitif') && $p->nik_last4 && !$reveal)<form method="post" action="{{ route('personel.nik', $p) }}" class="inline">@csrf<button class="text-xs text-brand-600 ml-1">tampilkan (tercatat)</button></form>@endif</dd>
                            <dt>Jenis kelamin</dt><dd>{{ ['L' => 'Laki-laki', 'P' => 'Perempuan'][$p->gender] ?? '—' }}</dd>
                            <dt>Tempat, tgl lahir</dt><dd>{{ $p->birth_place ?? '—' }}{{ $p->birth_date ? ', '.Persona::tgl($p->birth_date) : '' }}</dd>
                            <dt>Agama</dt><dd>{{ $p->religion ?? '—' }}</dd>
                            <dt>Nama lain</dt><dd class="text-xs">{{ $p->alias_names ?? '—' }}</dd>
                        </dl>
                    </div>
                    <div>
                        <h3 class="font-semibold text-sm mb-3">Kontak</h3>
                        <dl class="dl">
                            <dt>Telepon</dt><dd>{{ $p->phone ?? '—' }}</dd>
                            <dt>Email</dt><dd>{{ $p->email ?? '—' }}</dd>
                            <dt>Alamat KTP</dt><dd>{{ $p->address ?? '—' }}</dd>
                            <dt>Alamat domisili</dt><dd>{{ $p->domicile_address ?? ($p->address ? 'Sama dengan KTP' : '—') }}</dd>
                            <dt>Kontak darurat</dt><dd>{{ $p->emergency_name ? $p->emergency_name.' ('.$p->emergency_relation.') '.$p->emergency_phone : '—' }}</dd>
                        </dl>
                        @if($p->category === 'HARIAN')
                            <h3 class="font-semibold text-sm mt-5 mb-3">Profil daily worker</h3>
                            <dl class="dl"><dt>Keterampilan</dt><dd>{{ $p->skills ?? '—' }}</dd><dt>Ketersediaan</dt><dd>{{ str_replace('_', ' ', $p->availability ?? '—') }}</dd><dt>Pengalaman</dt><dd>{{ $p->experience ?? '—' }}</dd></dl>
                        @endif
                    </div>
                    @if($u->canDo('personel.sensitif'))
                    <div class="md:col-span-2 rounded-lg border border-slate-200 p-4 bg-slate-50">
                        <h3 class="font-semibold text-sm mb-3">Administrasi terbatas <span class="b-red ml-1">akses HR & Finance</span></h3>
                        <dl class="grid md:grid-cols-4 gap-3 text-sm">
                            <div><dt class="text-slate-500 text-xs">Rekening</dt><dd>{{ $p->bank_name }} {{ $reveal['bank'] ?? ($p->bank_account ? '••••'.substr($p->bank_account, -4) : '—') }}</dd></div>
                            <div><dt class="text-slate-500 text-xs">NPWP</dt><dd>{{ $reveal['npwp'] ?? ($p->npwp ? '••••'.substr($p->npwp, -4) : '—') }}</dd></div>
                            <div><dt class="text-slate-500 text-xs">BPJS TK / Kes</dt><dd>{{ $p->bpjs_tk_no ?? '—' }} / {{ $p->bpjs_kes_no ?? '—' }}</dd></div>
                            <div><dt class="text-slate-500 text-xs">Status PTKP</dt><dd>{{ $p->ptkp_status ?? '—' }}</dd></div>
                        </dl>
                    </div>
                    @endif
                </div>

                {{-- HUBUNGAN KERJA --}}
                <div data-panel-group="p" data-panel="kerja" class="card-b hidden space-y-6">
                    <dl class="grid md:grid-cols-4 gap-4 text-sm">
                        <div><dt class="text-xs text-slate-500">Pemberi kerja</dt><dd class="font-medium">{{ $p->employer?->name }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Tanggal masuk pertama</dt><dd class="font-medium">{{ Persona::tgl($p->first_join_date) }}</dd>@if($p->first_join_raw && $p->source === 'impor')<dd class="text-xs text-slate-400">sumber: "{{ $p->first_join_raw }}"</dd>@endif</div>
                        <div><dt class="text-xs text-slate-500">Masa kerja</dt><dd class="font-medium">{{ $p->first_join_date ? $p->first_join_date->diff(Persona::today())->format('%y th %m bln') : '—' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Atasan</dt><dd class="font-medium">@if($p->supervisor)<a href="{{ route('personel.show', $p->supervisor) }}" class="text-brand-700">{{ $p->supervisor->legal_name }}</a>@else — @endif</dd></div>
                    </dl>
                    <div>
                        <h3 class="font-semibold text-sm mb-2">Periode hubungan kerja</h3>
                        <table class="tbl border rounded"><thead><tr><th>Jenis</th><th>Pemberi kerja</th><th>Mulai</th><th>Akhir</th><th>Dasar dokumen</th><th>Status</th></tr></thead><tbody>
                        @foreach($p->employments as $e)<tr><td><span class="b-blue">{{ $e->type }}</span></td><td>{{ $e->employer->code }}</td><td>{{ Persona::tgl($e->start_date) }}</td><td>{{ Persona::tgl($e->end_date) }}</td><td class="text-xs">{{ $e->basis }}</td><td>{{ str_replace('_', ' ', $e->status) }}</td></tr>@endforeach
                        </tbody></table>
                    </div>
                    <div>
                        <div class="flex justify-between items-center mb-2"><h3 class="font-semibold text-sm">Riwayat penempatan / jabatan</h3>
                            @if($u->canDo('personel.kelola'))<button class="btn-light btn-sm" data-toggle="mutasi">+ Mutasi / promosi</button>@endif</div>
                        @if($u->canDo('personel.kelola'))
                        <form id="mutasi" method="post" action="{{ route('personel.mutasi', $p) }}" class="hidden grid md:grid-cols-6 gap-2 mb-3 p-3 rounded-lg bg-slate-50 border">@csrf
                            <select name="movement" class="input"><option value="mutasi">Mutasi</option><option value="promosi">Promosi</option><option value="demosi">Demosi</option><option value="koreksi">Koreksi</option></select>
                            <select name="department_id" class="input">@foreach($departments as $d)<option value="{{ $d->id }}" @selected($d->id == $p->department_id)>{{ $d->name }}</option>@endforeach</select>
                            <select name="position_id" class="input">@foreach($positions as $po)<option value="{{ $po->id }}" @selected($po->id == $p->position_id)>{{ $po->name }}</option>@endforeach</select>
                            <input type="date" name="effective_date" class="input" required>
                            <input name="notes" class="input" placeholder="Catatan / dasar SK">
                            <button class="btn-primary justify-center">Simpan</button>
                        </form>
                        @endif
                        <ol class="relative border-l-2 border-slate-200 ml-2 space-y-4">
                            @foreach($p->placements as $pl)
                                <li class="ml-4"><span class="absolute -left-[7px] w-3 h-3 rounded-full bg-brand-500"></span>
                                    <div class="text-sm font-medium">{{ $pl->position?->name ?? '—' }} · {{ $pl->department?->name ?? '—' }}</div>
                                    <div class="text-xs text-slate-500">{{ ucfirst(str_replace('_', ' ', $pl->movement)) }} · efektif {{ Persona::tgl($pl->effective_date) }} {{ $pl->notes ? '· '.$pl->notes : '' }}</div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                    @if($p->subordinates->count())
                        <div><h3 class="font-semibold text-sm mb-2">Bawahan langsung ({{ $p->subordinates->count() }})</h3>
                        <div class="flex flex-wrap gap-2">@foreach($p->subordinates as $s)<a href="{{ route('personel.show', $s) }}" class="b-gray hover:bg-slate-200">{{ $s->legal_name }}</a>@endforeach</div></div>
                    @endif
                </div>

                {{-- KONTRAK --}}
                <div data-panel-group="p" data-panel="kontrak" class="hidden">
                    @if($u->canDo('kontrak.lihat'))
                    <div class="p-4 flex justify-end gap-2">
                        @if($u->canDo('kontrak.kelola'))<a href="{{ route('kontrak.create', ['person' => $p->id]) }}" class="btn-primary btn-sm">+ Kontrak baru</a>@endif
                    </div>
                    <table class="tbl"><thead><tr><th>Nomor</th><th>Jenis</th><th>Periode</th><th>Status dokumen</th><th>Bukti</th><th>Berkas</th></tr></thead><tbody>
                    @forelse($p->contracts as $c)
                        <tr>
                            <td><a href="{{ route('kontrak.show', $c) }}" class="font-medium text-brand-700 hover:underline">{{ $c->number ?? '(tanpa nomor)' }}</a>@if($c->parent_contract_id)<div class="text-xs text-slate-500">Perpanjangan ke-{{ $c->sequence - 1 }}</div>@endif @if($c->amendments->count())<div class="text-xs text-violet-600">{{ $c->amendments->count() }} addendum</div>@endif</td>
                            <td><span class="b-blue">{{ $c->type }}</span></td>
                            <td class="whitespace-nowrap">{{ Persona::tgl($c->start_date) }} – {{ $c->end_date ? Persona::tgl($c->end_date) : ($c->type === 'PKWTT' ? 'tidak ditentukan' : '?') }}<div class="text-xs text-slate-500">{{ $c->time_status_label }}</div></td>
                            <td><span class="b-gray">{{ Persona::label('document_status', $c->document_status) }}</span></td>
                            <td><span class="{{ $c->evidence_status === 'lengkap' ? 'b-green' : ($c->evidence_status === 'tanpa_scan' ? 'b-red' : 'b-yellow') }}">{{ Persona::label('evidence_status', $c->evidence_status) }}</span></td>
                            <td>@if($doc = $c->signedDocument())<a target="_blank" href="{{ route('berkas.lihat', $doc->latestVersion) }}" class="text-brand-600 text-xs inline-flex items-center gap-1"><x-icon name="eye" class="w-4 h-4"/> Pratinjau</a>@else<span class="text-xs text-slate-400">—</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-6 text-slate-500">Belum ada kontrak.</td></tr>
                    @endforelse
                    </tbody></table>
                    @else
                        <p class="p-6 text-sm text-slate-500">Anda tidak memiliki akses ke kontrak (matriks akses: HOD tanpa akses umum ke kontrak).</p>
                    @endif
                </div>

                {{-- DOKUMEN --}}
                <div data-panel-group="p" data-panel="dokumen" class="hidden">
                    @include('documents._list', ['documents' => $p->documents, 'person' => $p])
                </div>

                {{-- KEHADIRAN / DW --}}
                <div data-panel-group="p" data-panel="hadir" class="hidden card-b">
                    @if($p->category === 'HARIAN' && $dw)
                        <div class="rounded-lg border p-4 mb-4 {{ $dw['max_consecutive_21'] >= 3 ? 'border-rose-200 bg-rose-50' : 'border-slate-200 bg-slate-50' }}">
                            <div class="text-sm"><b>Hari kerja aktual unik per bulan</b> (lintas departemen & event, pemberi kerja {{ $p->employer?->code }}). Rangkaian bulan ≥21 hari berturut-turut: <b>{{ $dw['max_consecutive_21'] }}</b>
                            @if($dw['max_consecutive_21'] >= 3)<span class="b-red ml-1">Indikator PKWTT demi hukum – PP 35/2021 Ps. 10</span>@endif</div>
                            <div class="flex gap-3 mt-3 overflow-x-auto">
                                @foreach($dw['months'] as $ym => $v)
                                    <div class="text-center min-w-[70px] rounded-lg bg-white border px-2 py-2">
                                        <div class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($ym.'-01')->locale('id')->translatedFormat('M Y') }}</div>
                                        <div class="text-xl font-semibold {{ $v['actual'] >= 21 ? 'text-rose-600' : ($v['actual'] + $v['scheduled'] >= 18 ? 'text-amber-600' : '') }}">{{ $v['actual'] }}</div>
                                        @if($v['scheduled'])<div class="text-[11px] text-slate-500">+{{ $v['scheduled'] }} jadwal</div>@endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <table class="tbl"><thead><tr><th>Tanggal</th><th>Shift</th><th>Peran</th><th>Departemen / event</th><th>Tarif</th><th>Status</th></tr></thead><tbody>
                        @foreach($assignments as $a)<tr><td>{{ Persona::tgl($a->work_date, 'D, d M Y') }}</td><td>{{ ucfirst($a->shift) }}</td><td>{{ $a->role }}</td><td>{{ $a->department->name }}<div class="text-xs text-slate-500">{{ $a->event_name }}</div></td><td>{{ Persona::rupiah($a->rate) }}</td>
                            <td><span class="{{ $a->attendance_status === 'hadir' ? 'b-green' : ($a->status === 'dibatalkan' || $a->attendance_status === 'tidak_hadir' ? 'b-red' : 'b-blue') }}">{{ $a->attendance_status ?? $a->status }}</span></td></tr>@endforeach
                        </tbody></table>
                    @else
                        <div class="grid md:grid-cols-3 gap-3 mb-4">
                            @foreach($p->leaveBalances->where('year', Persona::today()->year) as $b)
                                <div class="rounded-lg border p-3"><div class="text-xs text-slate-500">{{ $b->leaveType->name }} {{ $b->year }}</div><div class="text-lg font-semibold">{{ $b->quota - $b->used }} <span class="text-sm font-normal text-slate-500">/ {{ $b->quota }} hari tersisa</span></div></div>
                            @endforeach
                        </div>
                        <table class="tbl"><thead><tr><th>Tanggal</th><th>Shift</th><th>Masuk</th><th>Pulang</th><th>Lokasi</th><th>Status</th></tr></thead><tbody>
                        @forelse($attendances as $a)<tr><td>{{ Persona::tgl($a->work_date, 'D, d M') }}</td><td>{{ $a->shift?->name ?? '—' }}</td><td>{{ $a->clock_in?->format('H:i') ?? '—' }}</td><td>{{ $a->clock_out?->format('H:i') ?? '—' }}</td>
                            <td class="text-xs">@if($a->in_distance_m !== null)<span class="{{ $a->in_geofence ? 'text-emerald-600' : 'text-rose-600' }}">{{ $a->in_distance_m }} m {{ $a->in_geofence ? '(dalam area)' : '(luar area)' }}</span>@else {{ $a->method }} @endif</td>
                            <td><span class="{{ ['hadir' => 'b-green', 'terlambat' => 'b-yellow', 'alpa' => 'b-red'][$a->status] ?? 'b-blue' }}">{{ $a->status }}{{ $a->late_minutes ? ' '.$a->late_minutes.'m' : '' }}</span></td></tr>
                        @empty<tr><td colspan="6" class="text-center py-6 text-slate-500">Belum ada data kehadiran.</td></tr>@endforelse
                        </tbody></table>
                        @if($p->leaveRequests->count())
                            <h3 class="font-semibold text-sm mt-5 mb-2">Pengajuan cuti</h3>
                            <table class="tbl"><tbody>@foreach($p->leaveRequests as $l)<tr><td>{{ $l->leaveType->name }}</td><td>{{ Persona::tgl($l->start_date) }} – {{ Persona::tgl($l->end_date) }} ({{ $l->days }} hari)</td><td>{{ $l->reason }}</td><td><span class="b-gray">{{ $l->status }}</span></td></tr>@endforeach</tbody></table>
                        @endif
                    @endif
                </div>

                {{-- PAYROLL --}}
                @if($u->canDo('personel.sensitif') || $u->role === 'owner')
                <div data-panel-group="p" data-panel="payroll" class="hidden card-b space-y-5">
                    @if($p->components->count())
                    <div><h3 class="font-semibold text-sm mb-2">Komponen gaji aktif <span class="b-purple ml-1">data contoh – bukan upah sebenarnya</span></h3>
                        <table class="tbl"><tbody>@foreach($p->components as $ec)<tr><td>{{ $ec->component->name }}</td><td>{{ $ec->component->type }}</td><td class="text-right">{{ Persona::rupiah($ec->amount) }}</td><td class="text-xs text-slate-500">sejak {{ Persona::tgl($ec->effective_from) }}</td></tr>@endforeach</tbody></table></div>
                    @endif
                    @if($payslips->count())
                    <div><h3 class="font-semibold text-sm mb-2">Slip gaji</h3>
                        <table class="tbl"><thead><tr><th>Periode</th><th>Jenis</th><th class="text-right">Bruto</th><th class="text-right">PPh 21</th><th class="text-right">Neto</th><th></th></tr></thead><tbody>
                        @foreach($payslips as $s)<tr><td>{{ $s->run->period }}</td><td>{{ strtoupper($s->run->kind) }}</td><td class="text-right">{{ Persona::rupiah($s->gross) }}</td><td class="text-right">{{ Persona::rupiah($s->tax) }}</td><td class="text-right font-medium">{{ Persona::rupiah($s->net) }}</td><td><a href="{{ route('slip', $s) }}" target="_blank" class="text-brand-600 text-xs">Lihat slip</a></td></tr>@endforeach
                        </tbody></table></div>
                    @endif
                    @if($payments->count())
                    <div><h3 class="font-semibold text-sm mb-2">Pembayaran upah harian</h3>
                        <table class="tbl"><tbody>@foreach($payments as $pay)<tr><td>{{ $pay->code }}</td><td>{{ $pay->period_label }}</td><td class="text-right">{{ Persona::rupiah($pay->gross_amount) }}</td><td><span class="b-gray">{{ $pay->status }}</span></td></tr>@endforeach</tbody></table></div>
                    @endif
                    <div><h3 class="font-semibold text-sm mb-2">Kewajiban & hak</h3>
                        <table class="tbl"><tbody>@forelse($p->obligations as $o)<tr><td>{{ str_replace('_', ' ', $o->kind) }}</td><td>{{ $o->period_label }}</td><td class="text-right">{{ Persona::rupiah($o->estimated_amount) }}</td><td><span class="b-yellow">{{ str_replace('_', ' ', $o->status) }}</span></td></tr>@empty<tr><td class="text-slate-500">Belum ada.</td></tr>@endforelse</tbody></table></div>
                </div>
                @endif

                {{-- ASET & SURAT --}}
                {{-- PELATIHAN --}}
                <div data-panel-group="p" data-panel="pelatihan" class="hidden">
                    @php($tp = $p->trainingParticipations)
                    <div class="card-b grid grid-cols-3 gap-4 border-b border-slate-200/70">
                        <div><div class="text-xs text-slate-500">Pelatihan diikuti</div><div class="text-2xl font-semibold">{{ $tp->count() }}</div></div>
                        <div><div class="text-xs text-slate-500">Selesai (hadir/lulus)</div><div class="text-2xl font-semibold">{{ $tp->whereIn('status', ['hadir', 'lulus'])->count() }}</div></div>
                        <div><div class="text-xs text-slate-500">Total jam</div><div class="text-2xl font-semibold">{{ rtrim(rtrim(number_format($tp->whereIn('status', ['hadir', 'lulus'])->sum(fn ($x) => $x->training->hours), 1, ',', '.'), '0'), ',') ?: 0 }}</div></div>
                    </div>
                    <div class="overflow-x-auto"><table class="tbl">
                        <thead><tr><th>Pelatihan</th><th>Tanggal</th><th>Penyelenggara</th><th class="text-right">Jam</th><th>Hasil</th><th>Sertifikat</th></tr></thead>
                        <tbody>
                        @forelse($tp as $x)
                            <tr><td>@if($u->canDo('pelatihan.lihat'))<a href="{{ route('pelatihan.show', $x->training) }}" class="font-medium hover:text-brand-600">{{ $x->training->title }}</a>@else<span class="font-medium">{{ $x->training->title }}</span>@endif
                                    <div class="text-xs text-slate-500">{{ \App\Models\Training::CATEGORIES[$x->training->category] ?? '' }}</div></td>
                                <td class="whitespace-nowrap">{{ $x->training->period }}</td>
                                <td class="text-sm">{{ $x->training->provider ?? '—' }}</td>
                                <td class="text-right">{{ $x->training->hours ? rtrim(rtrim(number_format($x->training->hours, 1, ',', '.'), '0'), ',') : '—' }}</td>
                                <td><span class="{{ $x->status_badge }}">{{ \App\Models\Training::PARTICIPANT_STATUSES[$x->status] }}</span>@if($x->score)<span class="text-xs text-slate-500 ml-1">nilai {{ rtrim(rtrim(number_format($x->score, 1, ',', '.'), '0'), ',') }}</span>@endif</td>
                                <td class="text-xs">{{ $x->certificate_no ?? '—' }}@if($x->certificate_expires_on)<div class="{{ $x->certificate_expires_on->isPast() ? 'text-rose-700' : 'text-slate-500' }}">s.d. {{ \App\Support\Persona::tgl($x->certificate_expires_on) }}</div>@endif</td></tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-slate-500 py-8">Belum ada riwayat pelatihan.</td></tr>
                        @endforelse
                        </tbody>
                    </table></div>
                </div>

                <div data-panel-group="p" data-panel="lain" class="hidden card-b grid md:grid-cols-2 gap-6">
                    <div><h3 class="font-semibold text-sm mb-2">Aset yang dipegang</h3>
                        <ul class="space-y-2 text-sm">@forelse($p->assets as $a)<li class="flex justify-between border rounded-lg px-3 py-2"><span>{{ $a->name }} <span class="text-xs text-slate-500">{{ $a->code }}</span></span><span class="text-xs text-slate-500">sejak {{ Persona::tgl($a->assigned_date) }}</span></li>@empty<li class="text-slate-500">Tidak ada aset.</li>@endforelse</ul>
                        <h3 class="font-semibold text-sm mt-5 mb-2">Checklist on/offboarding</h3>
                        @forelse($p->checklists as $cl)
                            <div class="border rounded-lg p-3 mb-2"><div class="text-sm font-medium">{{ ucfirst($cl->kind) }} · target {{ Persona::tgl($cl->target_date) }}</div>
                            <div class="text-xs text-slate-500">{{ $cl->items->where('done', true)->count() }}/{{ $cl->items->count() }} selesai</div></div>
                        @empty<p class="text-sm text-slate-500">Tidak ada.</p>@endforelse
                    </div>
                    <div><h3 class="font-semibold text-sm mb-2">Surat yang diterbitkan</h3>
                        <ul class="space-y-2 text-sm">@forelse($p->letters as $l)<li class="border rounded-lg px-3 py-2"><a href="{{ route('surat.show', $l) }}" class="text-brand-700 font-medium">{{ $l->template->name }}</a><div class="text-xs text-slate-500">{{ $l->number }} · {{ Persona::tgl($l->issued_date) }}</div></li>@empty<li class="text-slate-500">Belum ada surat.</li>@endforelse</ul>
                        <h3 class="font-semibold text-sm mt-5 mb-2">Reimbursement</h3>
                        <ul class="space-y-2 text-sm">@forelse($p->reimbursements as $rb)<li class="flex justify-between border rounded-lg px-3 py-2"><span>{{ $rb->description }}</span><span>{{ Persona::rupiah($rb->amount) }} <span class="b-gray">{{ $rb->status }}</span></span></li>@empty<li class="text-slate-500">Tidak ada.</li>@endforelse</ul>
                    </div>
                </div>

                {{-- RIWAYAT --}}
                <div data-panel-group="p" data-panel="riwayat" class="hidden">
                    @if($p->findings->count())
                        <div class="p-4 border-b"><h3 class="font-semibold text-sm mb-2">Temuan kepatuhan</h3>
                        @foreach($p->findings as $f)<a href="{{ route('kepatuhan.show', $f) }}" class="flex justify-between text-sm py-1 hover:underline"><span>{{ $f->title }}</span><span class="{{ $f->risk === 'tinggi' ? 'b-red' : 'b-yellow' }}">{{ $f->risk }} · {{ $f->status }}</span></a>@endforeach</div>
                    @endif
                    <table class="tbl"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Keterangan</th></tr></thead><tbody>
                    @forelse($audit as $a)<tr><td class="text-xs whitespace-nowrap">{{ $a->created_at->format('d/m/Y H:i') }}</td><td>{{ $a->user?->name ?? 'Sistem' }}</td><td><span class="b-gray">{{ $a->action }}</span></td><td class="text-xs">{{ $a->description }}</td></tr>
                    @empty<tr><td colspan="4" class="text-center py-6 text-slate-500">Belum ada riwayat.</td></tr>@endforelse
                    </tbody></table>
                </div>
            </div>
        </div>
    </div>
</x-layout>
