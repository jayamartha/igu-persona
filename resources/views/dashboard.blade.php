@php use App\Support\Persona; @endphp
<x-layout title="Beranda">
    <x-slot:header>Selamat datang, {{ auth()->user()->name }}</x-slot:header>
    <x-slot:sub>{{ Persona::tgl($today, 'l, d F Y') }} · {{ auth()->user()->role_label }}</x-slot:sub>

    @if($announcements->count())
    <div class="mb-5 space-y-2">
        @foreach($announcements as $a)
            <div class="rounded-xl border {{ $a->pinned ? 'border-amber-200 bg-amber-50' : 'border-brand-100 bg-brand-50' }} px-4 py-3 flex gap-3">
                <x-icon name="megaphone" class="w-5 h-5 mt-0.5 text-amber-600 shrink-0"/>
                <div class="text-sm"><span class="font-semibold">{{ $a->title }}</span> — {{ \Illuminate\Support\Str::limit($a->body, 180) }}</div>
            </div>
        @endforeach
    </div>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4 mb-5">
        <div class="stat lg:col-span-2">
            <div class="text-xs text-slate-500">Total personel tercatat</div>
            <div class="text-3xl font-semibold mt-1">{{ $totalPersons }}</div>
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach(config('persona.categories') as $k => $lbl)
                    @if($byCategory[$k] ?? 0)<a href="{{ route('personel.index', ['kategori' => $k]) }}" class="b-gray hover:bg-slate-200">{{ $k === 'HARIAN' ? 'Daily Worker' : ($k === 'BELUM' ? 'Belum ditetapkan' : $k) }}: {{ $byCategory[$k] }}</a>@endif
                @endforeach
            </div>
        </div>
        <a href="{{ route('kontrak.index', ['akhir' => 90]) }}" class="stat hover:border-amber-300">
            <div class="text-xs text-slate-500">Kontrak berakhir ≤ 90 hari</div>
            <div class="text-3xl font-semibold mt-1 text-amber-600">{{ $ending->count() }}</div>
            <div class="text-xs text-slate-500 mt-2">{{ $ending->filter(fn($c) => $c->daysLeft() <= 30)->count() }} di antaranya ≤ 30 hari</div>
        </a>
        <a href="{{ route('kontrak.index', ['waktu' => 'terlewati']) }}" class="stat hover:border-rose-300">
            <div class="text-xs text-slate-500">Tanggal akhir terlewati</div>
            <div class="text-3xl font-semibold mt-1 text-rose-600">{{ $expired->count() }}</div>
            <div class="text-xs text-slate-500 mt-2">Perlu tugas pemeriksaan</div>
        </a>
        <a href="{{ route('persetujuan.index') }}" class="stat hover:border-brand-300">
            <div class="text-xs text-slate-500">Menunggu persetujuan Anda</div>
            <div class="text-3xl font-semibold mt-1 text-brand-600">{{ $pending }}</div>
            <div class="text-xs text-slate-500 mt-2">Kontrak, cuti, lembur, koreksi</div>
        </a>
        <a href="{{ route('kepatuhan.index') }}" class="stat hover:border-rose-300">
            <div class="text-xs text-slate-500">Temuan kepatuhan terbuka</div>
            <div class="text-3xl font-semibold mt-1">{{ $findings->count() }}</div>
            <div class="text-xs mt-2"><span class="text-rose-600 font-medium">{{ $findings->where('risk', 'tinggi')->count() }} tinggi</span> · {{ $findings->where('risk', 'sedang')->count() }} sedang</div>
        </a>
    </div>

    <div class="grid lg:grid-cols-3 gap-5 mb-5">
        <div class="card lg:col-span-2">
            <div class="card-h"><span class="card-t">Kontrak berakhir per bulan (12 bulan ke depan)</span><a href="{{ route('laporan.show', 'kontrak-akhir') }}" class="text-xs text-brand-600">Laporan →</a></div>
            <div class="card-b">
                @php $max = max(1, $endCounts->max() ?? 1); @endphp
                <div class="flex items-end gap-2 h-44">
                    @foreach($months as $m)
                        @php $n = $endCounts[$m->format('Y-m')] ?? 0; @endphp
                        <div class="flex-1 flex flex-col items-center justify-end h-full gap-1">
                            <span class="text-xs font-medium text-slate-600">{{ $n ?: '' }}</span>
                            <div class="w-full rounded-t-md {{ $loop->index < 1 ? 'bg-rose-400' : ($loop->index < 3 ? 'bg-amber-400' : 'bg-brand-500') }}" style="height: {{ $n ? max(6, 100 * $n / $max) : 2 }}%"></div>
                            <span class="text-[11px] text-slate-500">{{ $m->locale('id')->translatedFormat('M y') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-h"><span class="card-t">Kehadiran hari ini</span><a href="{{ route('kehadiran.live') }}" class="text-xs text-brand-600">Live →</a></div>
            <div class="card-b">
                @php $hadir = $att->whereIn('status', ['hadir','terlambat'])->count(); @endphp
                <div class="flex items-center gap-5">
                    <div class="relative w-28 h-28 rounded-full grid place-items-center" style="background: conic-gradient(#10b981 0 {{ $scheduled ? 360 * $att->where('status','hadir')->count() / $scheduled : 0 }}deg, #f59e0b 0 {{ $scheduled ? 360 * $hadir / $scheduled : 0 }}deg, #e2e8f0 0)">
                        <div class="w-20 h-20 rounded-full bg-white grid place-items-center text-center"><div><div class="text-xl font-semibold">{{ $hadir }}</div><div class="text-[10px] text-slate-500">dari {{ $scheduled }}</div></div></div>
                    </div>
                    <ul class="text-sm space-y-1.5">
                        <li><span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-500 mr-1"></span>Tepat waktu: {{ $att->where('status','hadir')->count() }}</li>
                        <li><span class="inline-block w-2.5 h-2.5 rounded-full bg-amber-500 mr-1"></span>Terlambat: {{ $att->where('status','terlambat')->count() }}</li>
                        <li><span class="inline-block w-2.5 h-2.5 rounded-full bg-sky-500 mr-1"></span>Cuti/izin: {{ $att->whereIn('status',['cuti','izin','sakit'])->count() }}</li>
                        <li><span class="inline-block w-2.5 h-2.5 rounded-full bg-slate-300 mr-1"></span>Belum absen: {{ max(0, $scheduled - $att->count()) }}</li>
                    </ul>
                </div>
                <div class="mt-4 text-xs text-slate-500">Daily worker bertugas hari ini: <span class="font-semibold text-slate-700">{{ $dwToday->count() }}</span> orang</div>
            </div>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card lg:col-span-2">
            <div class="card-h"><span class="card-t">Kontrak perlu tindakan</span><a href="{{ route('kontrak.index') }}" class="text-xs text-brand-600">Arsip kontrak →</a></div>
            <table class="tbl">
                <thead><tr><th>Personel</th><th>Jenis</th><th>Berakhir</th><th>Sisa</th><th>Tindakan berikutnya</th></tr></thead>
                <tbody>
                @forelse($expired->concat($ending)->take(10) as $c)
                    <tr>
                        <td><a href="{{ route('kontrak.show', $c) }}" class="font-medium text-brand-700 hover:underline">{{ $c->person->legal_name }}</a><div class="text-xs text-slate-500">{{ $c->job_title }} · {{ $c->person->department?->name }}</div></td>
                        <td><span class="b-gray">{{ $c->type }}</span></td>
                        <td>{{ Persona::tgl($c->end_date) }}</td>
                        <td>@include('partials.days', ['d' => $c->daysLeft()])</td>
                        <td class="text-xs text-slate-600">{{ $c->next_action ?? ($c->daysLeft() < 0 ? 'Periksa status kerja & putuskan tindak lanjut' : 'Minta evaluasi HOD') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-slate-500 py-6">Tidak ada kontrak yang perlu tindakan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="space-y-5">
            <div class="card">
                <div class="card-h"><span class="card-t">Daily worker mendekati 21 hari</span><a href="{{ route('dw.hari') }}" class="text-xs text-brand-600">Rekap →</a></div>
                <div class="card-b space-y-3">
                    @forelse($dwRisk as $r)
                        @php $t = $r['actual'] + $r['scheduled']; @endphp
                        <div>
                            <div class="flex justify-between text-sm"><a href="{{ route('personel.show', $r['person']) }}" class="font-medium hover:underline">{{ $r['person']->legal_name }}</a><span class="{{ $r['actual'] >= 21 ? 'text-rose-600' : 'text-amber-600' }} font-semibold">{{ $r['actual'] }}<span class="text-slate-400 font-normal"> + {{ $r['scheduled'] }} jadwal</span></span></div>
                            <div class="h-2 rounded-full bg-slate-100 mt-1 overflow-hidden flex"><div class="bg-{{ $r['actual'] >= 21 ? 'rose' : 'amber' }}-500" style="width: {{ min(100, 100 * $r['actual'] / 23) }}%"></div><div class="bg-slate-300" style="width: {{ min(100, 100 * $r['scheduled'] / 23) }}%"></div></div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada daily worker yang mendekati batas bulan ini.</p>
                    @endforelse
                </div>
            </div>
            <div class="card">
                <div class="card-h"><span class="card-t">Pengingat terbaru</span><a href="{{ route('notifikasi') }}" class="text-xs text-brand-600">Semua →</a></div>
                <ul class="divide-y divide-slate-100">
                    @forelse($reminders as $r)
                        <li class="px-5 py-2.5 text-sm"><span class="b-yellow mr-1">{{ $r->kind }}</span> {{ $r->message }}</li>
                    @empty
                        <li class="px-5 py-4 text-sm text-slate-500">Tidak ada pengingat.</li>
                    @endforelse
                </ul>
            </div>
            @if($noScan)
            <a href="{{ route('kontrak.index', ['bukti' => 'tanpa_scan']) }}" class="block rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"><b>{{ $noScan }} kontrak</b> belum memiliki scan bertanda tangan →</a>
            @endif
        </div>
    </div>
</x-layout>
