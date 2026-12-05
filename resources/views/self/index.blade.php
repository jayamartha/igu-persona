@php use App\Support\Persona; $u = auth()->user(); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="PERSONA">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>PERSONA · {{ $p->legal_name }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|cormorant-garamond:600,700&display=swap" rel="stylesheet">
    <meta name="theme-color" content="#006632">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-800 antialiased">
<div class="max-w-md mx-auto min-h-screen bg-slate-50 relative pb-24 shadow-xl">
    <header class="bg-brand-900 text-white px-5 pt-6 pb-16 rounded-b-3xl">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2"><span class="grid place-items-center w-8 h-8 rounded-lg bg-accent-500 font-bold text-brand-900 text-sm">P</span><span class="font-semibold tracking-wide">PERSONA</span></div>
            <div class="flex items-center gap-2">
                @if($u->role !== 'personel')<a href="{{ route('beranda') }}" class="text-xs bg-white/15 rounded-full px-3 py-1">Ke dasbor</a>@endif
                <a href="{{ route('peran') }}" class="text-xs bg-white/15 rounded-full px-3 py-1">Tugas saya</a>
                <button type="button" data-help-open class="grid place-items-center w-7 h-7 rounded-full bg-white/15 text-sm font-bold" title="Bantuan">?</button>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="text-xs bg-white/15 rounded-full px-3 py-1">Keluar</button></form>
            </div>
        </div>
        <div class="mt-5 flex items-center gap-3">
            <x-avatar :p="$p" class="w-12 h-12 ring-2 ring-white/40" tone="bg-white/20 text-white"/>
            <div><div class="font-semibold">Halo, {{ $p->display_name ?? \Illuminate\Support\Str::of($p->legal_name)->explode(' ')->first() }}</div><div class="text-xs text-slate-300">{{ $p->position?->name ?? 'Daily worker' }} · {{ $p->employee_no }}</div></div>
        </div>
    </header>

    <main class="-mt-12 px-4 space-y-4">
        @if(session('ok'))<div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm">{{ session('ok') }}</div>@endif
        @if(session('err'))<div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">{{ session('err') }}</div>@endif
        @if($errors->any())<div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">{{ $errors->first() }}</div>@endif

        {{-- ============ BERANDA ============ --}}
        <section data-panel-group="m" data-panel="home" class="space-y-4">
            <div class="card p-5 text-center">
                <div class="text-xs text-slate-500">{{ Persona::tgl($today, 'l, d F Y') }}</div>
                <div id="clock" class="text-4xl font-bold tracking-tight mt-1">{{ now()->format('H:i') }}</div>
                <div class="text-sm text-slate-600 mt-1">
                    @if($todaySched && !$todaySched->shift->is_off) Shift {{ $todaySched->shift->name }} · {{ substr($todaySched->shift->start_time,0,5) }}–{{ substr($todaySched->shift->end_time,0,5) }}
                    @elseif($todaySched) Hari ini libur @else Tidak ada jadwal shift hari ini @endif
                </div>
                <div class="grid grid-cols-2 gap-3 mt-4">
                    <form method="post" action="{{ route('saya.absen') }}" class="geo">@csrf<input type="hidden" name="type" value="in"><input type="hidden" name="lat"><input type="hidden" name="lng">
                        <button class="w-full rounded-xl py-3 font-semibold {{ $todayAtt?->clock_in ? 'bg-slate-100 text-slate-400' : 'bg-brand-600 text-white' }}" @disabled($todayAtt?->clock_in)>Masuk<div class="text-xs font-normal">{{ $todayAtt?->clock_in?->format('H:i') ?? '--:--' }}</div></button></form>
                    <form method="post" action="{{ route('saya.absen') }}" class="geo">@csrf<input type="hidden" name="type" value="out"><input type="hidden" name="lat"><input type="hidden" name="lng">
                        <button class="w-full rounded-xl py-3 font-semibold {{ !$todayAtt?->clock_in || $todayAtt?->clock_out ? 'bg-slate-100 text-slate-400' : 'bg-accent-500 text-brand-900' }}" @disabled(!$todayAtt?->clock_in || $todayAtt?->clock_out)>Pulang<div class="text-xs font-normal">{{ $todayAtt?->clock_out?->format('H:i') ?? '--:--' }}</div></button></form>
                </div>
                <p id="geo-status" class="text-[11px] text-slate-500 mt-3">📍 Lokasi GPS dikirim saat absen untuk pemeriksaan geofence ({{ $todaySched?->location?->name ?? $p->location?->name ?? \App\Services\AttendanceService::locationsFor($p)->pluck('name')->join(', ', ' atau ') ?: 'lokasi kerja unit Anda' }}).</p>
                @if($todayAtt?->in_distance_m !== null)<p class="text-xs mt-1 {{ $todayAtt->in_geofence ? 'text-emerald-600' : 'text-rose-600' }}">Jarak saat absen masuk: {{ $todayAtt->in_distance_m }} m {{ $todayAtt->in_geofence ? '(dalam area)' : '(luar area)' }}</p>@endif
            </div>

            <div class="grid grid-cols-4 gap-2 text-center text-[11px]">
                @foreach([['ajukan', 'calendar', 'Cuti'], ['ajukan', 'clock', 'Lembur'], ['ajukan', 'receipt', 'Reimburse'], ['dokumen', 'folder', 'Dokumen']] as [$t, $i, $l])
                    <button type="button" onclick="go('{{ $t }}')" class="card py-3 flex flex-col items-center gap-1"><x-icon :name="$i" class="w-6 h-6 text-brand-600"/>{{ $l }}</button>
                @endforeach
            </div>

            @if($dwMonth)
            <div class="card p-4"><div class="flex justify-between text-sm"><span class="font-medium">Hari kerja bulan ini</span><span class="font-semibold">{{ $dwMonth['actual'] }} <span class="text-slate-400 font-normal">+ {{ $dwMonth['scheduled'] }} jadwal</span></span></div>
                <div class="h-2 rounded-full bg-slate-100 mt-2 overflow-hidden flex"><div class="bg-violet-500" style="width: {{ min(100, 100*$dwMonth['actual']/21) }}%"></div><div class="bg-violet-200" style="width: {{ min(100, 100*$dwMonth['scheduled']/21) }}%"></div></div></div>
            @endif

            @if($assignments->count())
            <div class="card"><div class="card-h"><span class="card-t text-sm">Penugasan saya</span></div>
                <ul class="divide-y">@foreach($assignments as $a)<li class="px-4 py-2.5 text-sm flex justify-between items-center gap-2"><div><div class="font-medium">{{ Persona::tgl($a->work_date, 'D, d M') }} · {{ ucfirst($a->shift) }}</div><div class="text-xs text-slate-500">{{ $a->role }} · {{ $a->department->name }} {{ $a->event_name ? '· '.$a->event_name : '' }}</div></div>
                    @if($a->status === 'terjadwal' && $a->work_date->gte($today))<form method="post" action="{{ route('saya.terima', $a) }}">@csrf<button class="btn-primary btn-sm">Terima</button></form>@else<span class="{{ $a->attendance_status === 'hadir' ? 'b-green' : 'b-blue' }}">{{ $a->attendance_status ?? $a->status }}</span>@endif</li>@endforeach</ul></div>
            @endif

            @foreach($announcements as $a)
                <div class="rounded-xl border {{ $a->pinned ? 'border-amber-200 bg-amber-50' : 'border-slate-200 bg-white' }} p-4"><div class="text-sm font-semibold">📢 {{ $a->title }}</div><p class="text-sm text-slate-600 mt-1">{{ $a->body }}</p><div class="text-[11px] text-slate-400 mt-1">{{ Persona::tgl($a->publish_date) }}</div></div>
            @endforeach
        </section>

        {{-- ============ JADWAL & KEHADIRAN ============ --}}
        <section data-panel-group="m" data-panel="jadwal" class="hidden space-y-4">
            <div class="card"><div class="card-h"><span class="card-t text-sm">Jadwal 2 minggu</span></div>
                <div class="grid grid-cols-7 gap-1 p-3 text-center">
                    @foreach($week as $s)<div class="rounded-lg py-2 text-[11px] {{ $s->work_date->isSameDay($today) ? 'ring-2 ring-brand-500' : '' }}" style="background: {{ $s->shift->color }}22"><div class="text-slate-500">{{ $s->work_date->locale('id')->translatedFormat('D') }}</div><div class="font-semibold">{{ $s->work_date->format('d') }}</div><div class="font-bold" style="color: {{ $s->shift->color }}">{{ $s->shift->code }}</div></div>@endforeach
                </div>
                @if(!$week->count())<p class="px-4 pb-4 text-sm text-slate-500">Belum ada jadwal.</p>@endif</div>
            <div class="card"><div class="card-h"><span class="card-t text-sm">Riwayat kehadiran</span></div>
                <ul class="divide-y">@forelse($history as $h)<li class="px-4 py-2.5 flex justify-between text-sm"><div><div class="font-medium">{{ Persona::tgl($h->work_date, 'D, d M') }}</div><div class="text-xs text-slate-500">{{ $h->clock_in?->format('H:i') ?? '--' }} – {{ $h->clock_out?->format('H:i') ?? '--' }} {{ $h->shift ? '· '.$h->shift->name : '' }}</div></div><span class="{{ ['hadir' => 'b-green', 'terlambat' => 'b-yellow', 'alpa' => 'b-red'][$h->status] ?? 'b-blue' }} h-fit">{{ $h->status }}{{ $h->late_minutes ? ' '.$h->late_minutes.'m' : '' }}</span></li>@empty<li class="px-4 py-4 text-sm text-slate-500">Belum ada data.</li>@endforelse</ul></div>
            <details class="card"><summary class="px-4 py-3 text-sm font-medium cursor-pointer">Ajukan koreksi kehadiran</summary>
                <form method="post" action="{{ route('saya.koreksi') }}" class="p-4 pt-0 space-y-2">@csrf<input type="date" name="work_date" max="{{ $today->format('Y-m-d') }}" class="input" required><div class="grid grid-cols-2 gap-2"><input type="time" name="requested_in" class="input"><input type="time" name="requested_out" class="input"></div><input name="reason" class="input" placeholder="Alasan (mis. lupa absen, HP mati)" required><button class="btn-primary w-full justify-center">Kirim</button></form></details>
        </section>

        {{-- ============ SLIP GAJI ============ --}}
        <section data-panel-group="m" data-panel="slip" class="hidden space-y-3">
            <h2 class="font-semibold px-1 pt-2">Slip gaji</h2>
            @forelse($payslips as $s)
                <a href="{{ route('slip', $s) }}" class="card p-4 flex justify-between items-center"><div><div class="font-medium">{{ \Carbon\Carbon::parse($s->run->period.'-01')->locale('id')->translatedFormat('F Y') }} {{ $s->run->kind === 'thr' ? '· THR' : '' }}</div><div class="text-xs text-slate-500">Bruto {{ Persona::rupiah($s->gross) }} · PPh {{ Persona::rupiah($s->tax) }}</div></div><div class="text-right"><div class="font-bold text-brand-700">{{ Persona::rupiah($s->net) }}</div><div class="text-[11px] text-slate-400">lihat ›</div></div></a>
            @empty
                <div class="card p-6 text-center text-sm text-slate-500">{{ $p->category === 'HARIAN' ? 'Upah harian dibayarkan per penugasan terverifikasi.' : 'Belum ada slip gaji yang dirilis.' }}</div>
            @endforelse
        </section>

        {{-- ============ PENGAJUAN ============ --}}
        <section data-panel-group="m" data-panel="ajukan" class="hidden space-y-4">
            @if($balances->count())<div class="grid grid-cols-2 gap-2">@foreach($balances->filter(fn($b) => $b->quota) as $b)<div class="card p-3"><div class="text-[11px] text-slate-500">{{ $b->leaveType->name }}</div><div class="text-xl font-bold">{{ $b->quota - $b->used }}<span class="text-xs font-normal text-slate-500"> / {{ $b->quota }} hari</span></div></div>@endforeach</div>@endif
            <details class="card" open><summary class="px-4 py-3 text-sm font-medium cursor-pointer">🗓️ Ajukan cuti</summary>
                <form method="post" action="{{ route('saya.cuti') }}" class="p-4 pt-0 space-y-2">@csrf<select name="leave_type_id" class="input">@foreach($leaveTypes as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select><div class="grid grid-cols-2 gap-2"><input type="date" name="start_date" class="input" required><input type="date" name="end_date" class="input" required></div><input name="reason" class="input" placeholder="Keterangan" required><button class="btn-primary w-full justify-center">Kirim pengajuan</button></form></details>
            <details class="card"><summary class="px-4 py-3 text-sm font-medium cursor-pointer">⏱️ Ajukan lembur</summary>
                <form method="post" action="{{ route('saya.lembur') }}" class="p-4 pt-0 space-y-2">@csrf<input type="date" name="work_date" class="input" required><div class="grid grid-cols-2 gap-2"><input type="time" name="start_time" class="input" required><input type="time" name="end_time" class="input" required></div><input name="reason" class="input" placeholder="Pekerjaan yang dilakukan" required><button class="btn-primary w-full justify-center">Kirim pengajuan</button></form></details>
            <details class="card" id="tugas-luar"><summary class="px-4 py-3 text-sm font-medium cursor-pointer">🚗 Izin tugas luar (masuk & keluar di luar kantor)</summary>
                <form method="post" action="{{ route('saya.tugasluar') }}" class="p-4 pt-0 space-y-2">@csrf
                    <div class="grid grid-cols-2 gap-2"><div><label class="label">Tanggal</label><input type="date" name="work_date" value="{{ $today->format('Y-m-d') }}" class="input" required></div><div><label class="label">Sampai (opsional)</label><input type="date" name="end_date" class="input"></div></div>
                    <div class="grid grid-cols-2 gap-2"><div><label class="label">Jam masuk</label><input type="time" name="requested_in" value="{{ substr($todaySched?->shift?->start_time ?? '08:00', 0, 5) }}" class="input" required></div><div><label class="label">Jam keluar</label><input type="time" name="requested_out" value="{{ substr($todaySched?->shift?->end_time ?? '17:00', 0, 5) }}" class="input" required></div></div>
                    <input name="destination" class="input" placeholder="Tujuan (mis. Kantor Disnaker Kota Bandung)" required>
                    <input name="reason" class="input" placeholder="Keperluan (mis. pelaporan wajib lapor ketenagakerjaan)" required>
                    <button class="btn-primary w-full justify-center">Kirim ke HRD</button>
                    <p class="text-[11px] text-slate-500">Setelah disetujui HRD, kehadiran tercatat "hadir – tugas luar" tanpa perlu absen di lokasi kantor.</p>
                </form></details>
            <details class="card"><summary class="px-4 py-3 text-sm font-medium cursor-pointer">🧾 Ajukan reimbursement</summary>
                <form method="post" action="{{ route('saya.reimburse') }}" class="p-4 pt-0 space-y-2">@csrf<select name="category" class="input"><option value="kesehatan">Kesehatan</option><option value="transport">Transport</option><option value="perjalanan_dinas">Perjalanan dinas</option><option value="lainnya">Lainnya</option></select><input type="date" name="expense_date" class="input" required><input type="number" name="amount" class="input" placeholder="Jumlah (Rp)" required><input name="description" class="input" placeholder="Uraian" required><button class="btn-primary w-full justify-center">Kirim pengajuan</button></form></details>
            <div class="card"><div class="card-h"><span class="card-t text-sm">Status pengajuan</span></div>
                <ul class="divide-y">@forelse($requests as [$t, $d, $s])<li class="px-4 py-2.5 flex justify-between text-sm"><div><div class="font-medium">{{ $t }}</div><div class="text-xs text-slate-500">{{ $d }}</div></div><span class="{{ ['disetujui' => 'b-green', 'ditolak' => 'b-red', 'dibayar' => 'b-green'][$s] ?? 'b-yellow' }} h-fit">{{ $s }}</span></li>@empty<li class="px-4 py-4 text-sm text-slate-500">Belum ada pengajuan.</li>@endforelse</ul></div>
        </section>

        {{-- ============ DOKUMEN ============ --}}
        <section data-panel-group="m" data-panel="dokumen" class="hidden space-y-3">
            <h2 class="font-semibold px-1 pt-2">Kontrak & dokumen saya</h2>
            @foreach($contracts as $c)
                <div class="card p-4"><div class="flex justify-between"><div class="font-medium text-sm">{{ $c->number ?? 'Kontrak' }}</div><span class="b-blue">{{ $c->type }}</span></div>
                    <div class="text-xs text-slate-500 mt-1">{{ Persona::tgl($c->start_date) }} – {{ $c->end_date ? Persona::tgl($c->end_date) : 'tidak ditentukan' }} · {{ $c->time_status_label }}</div>
                    @foreach($c->documents as $d)@if($d->latestVersion)<a href="{{ route('berkas.lihat', $d->latestVersion) }}" target="_blank" class="mt-2 inline-flex items-center gap-1 text-xs text-brand-700"><x-icon name="eye" class="w-4 h-4"/> {{ $d->title }}</a>@endif @endforeach
                </div>
            @endforeach
            @foreach($documents->where('documentable_type', \App\Models\Person::class) as $d)
                <a href="{{ $d->latestVersion ? route('berkas.lihat', $d->latestVersion) : '#' }}" target="_blank" class="card p-4 flex justify-between items-center"><div><div class="text-sm font-medium">{{ $d->title }}</div><div class="text-xs text-slate-500">{{ $d->category_label }}</div></div><x-icon name="eye" class="w-5 h-5 text-slate-400"/></a>
            @endforeach
            @if($assets->count())<div class="card p-4"><div class="text-sm font-medium mb-2">Aset yang saya pegang</div>@foreach($assets as $a)<div class="text-sm flex justify-between py-1"><span>{{ $a->name }}</span><span class="text-xs text-slate-500">{{ $a->code }}</span></div>@endforeach</div>@endif
            <p class="text-[11px] text-slate-400 px-1">Hanya dokumen yang telah dirilis HR yang tampil di sini. Setiap pembukaan berkas tercatat.</p>
        </section>

        {{-- ============ PROFIL ============ --}}
        <section data-panel-group="m" data-panel="profil" class="hidden space-y-3">
            <div class="card p-5 text-center">
                <x-avatar :p="$p" class="mx-auto w-24 h-24 text-2xl"/>
                <div class="mt-2 font-semibold">{{ $p->legal_name }}</div>
                @include('partials.photo-upload', ['person' => $p])
            </div>
            <div class="card p-5"><dl class="space-y-2 text-sm">
                @foreach(['Nama legal' => $p->legal_name, 'Nomor personel' => $p->employee_no, 'NIK' => $p->nik_masked, 'Jabatan' => $p->position?->name, 'Departemen' => $p->department?->name, 'Atasan' => $p->supervisor?->legal_name, 'Pemberi kerja' => $p->employer?->name, 'Tanggal masuk' => Persona::tgl($p->first_join_date), 'Telepon' => $p->phone, 'Email' => $p->email, 'Alamat KTP' => $p->address, 'Alamat domisili' => $p->domicile_address ?: ($p->address ? 'Sama dengan KTP' : null), 'Kontak darurat' => $p->emergency_name ? $p->emergency_name.' · '.$p->emergency_phone : null, 'BPJS TK' => $p->bpjs_tk_no, 'Rekening' => $p->bank_name ? $p->bank_name.' ••••'.substr((string)$p->bank_account, -4) : null] as $k => $v)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ $k }}</dt><dd class="text-right">{{ $v ?: '—' }}</dd></div>
                @endforeach
            </dl></div>
            <div class="card p-4">
                <div class="flex items-center justify-between mb-2"><div class="font-semibold">Pelatihan saya</div><span class="b-gray">{{ $trainings->count() }}</span></div>
                @forelse($trainings as $x)
                    <div class="py-2.5 border-t border-slate-200/70 first:border-0">
                        <div class="flex justify-between gap-3"><div class="text-sm font-medium">{{ $x->training->title }}</div><span class="{{ $x->status_badge }}">{{ \App\Models\Training::PARTICIPANT_STATUSES[$x->status] }}</span></div>
                        <div class="text-xs text-slate-500">{{ $x->training->period }}@if($x->training->location) · {{ $x->training->location }}@endif @if($x->training->hours)· {{ rtrim(rtrim(number_format($x->training->hours, 1, ',', '.'), '0'), ',') }} jam @endif</div>
                        @if($x->certificate_no)<div class="text-xs text-slate-500">Sertifikat: {{ $x->certificate_no }}</div>@endif
                        @foreach($x->training->materials as $m)
                            <a href="{{ route('pelatihan.materi', $m) }}" target="_blank" class="mt-1.5 flex items-center gap-2 text-xs text-brand-700"><x-icon name="download" class="w-3.5 h-3.5"/> {{ $m->title }}</a>
                        @endforeach
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada pelatihan yang tercatat.</p>
                @endforelse
            </div>
            <p class="text-xs text-slate-500 px-1">Ada data yang keliru? Ajukan koreksi ke HR. Data Anda diproses sesuai UU 27/2022 tentang Pelindungan Data Pribadi.</p>
            <div id="install" class="hidden card p-4 text-sm"><button id="installBtn" class="btn-primary w-full justify-center">Pasang PERSONA di layar utama</button></div>
            <div class="card p-4 text-xs text-slate-500">Pasang di layar utama: <b>Android/Chrome</b> → menu ⋮ → "Tambahkan ke layar utama". <b>iPhone/Safari</b> → tombol Bagikan → "Tambah ke Layar Utama".</div>
        </section>
        <p class="text-center text-[11px] text-slate-400 py-4">Powered by <a href="https://rucisoft.id" class="font-semibold">rucisoft.id</a></p>
    </main>

    <nav class="fixed bottom-0 inset-x-0 max-w-md mx-auto bg-white border-t border-slate-200 grid grid-cols-5 text-[11px] pb-[env(safe-area-inset-bottom)]" data-tabs="m">
        @foreach(['home' => ['home', 'Beranda'], 'jadwal' => ['calendar', 'Jadwal'], 'slip' => ['money', 'Slip'], 'ajukan' => ['check', 'Pengajuan'], 'profil' => ['user', 'Profil']] as $k => [$i, $l])
            <button type="button" data-tab="{{ $k }}" class="tab flex flex-col items-center gap-0.5 py-2 border-b-0 border-t-2 {{ $k === 'home' ? 'tab-active' : '' }}"><x-icon :name="$i" class="w-5 h-5"/>{{ $l }}</button>
        @endforeach
        <button type="button" data-tab="dokumen" class="hidden"></button>
    </nav>
</div>
<script>
    function go(t) { document.querySelector(`[data-tab="${t}"]`).click(); window.scrollTo(0, 0); }
    setInterval(() => { const d = new Date(); document.getElementById('clock').textContent = d.toLocaleTimeString('id-ID', {hour: '2-digit', minute: '2-digit'}); }, 10000);
    document.querySelectorAll('form.geo').forEach(f => f.addEventListener('submit', e => {
        if (f.dataset.done) return;
        e.preventDefault();
        const st = document.getElementById('geo-status'); st.textContent = '📍 Mengambil lokasi GPS…';
        const send = () => { f.dataset.done = 1; f.submit(); };
        if (!navigator.geolocation) return send();
        navigator.geolocation.getCurrentPosition(p => { f.lat.value = p.coords.latitude; f.lng.value = p.coords.longitude; send(); }, () => { st.textContent = 'Lokasi tidak tersedia; absen tetap dicatat tanpa GPS.'; send(); }, {enableHighAccuracy: true, timeout: 8000});
    }));
    if ('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js');
    let deferred; window.addEventListener('beforeinstallprompt', e => { e.preventDefault(); deferred = e; document.getElementById('install').classList.remove('hidden'); });
    document.getElementById('installBtn')?.addEventListener('click', () => deferred?.prompt());
</script>

<div id="help-panel" class="hidden fixed inset-0 z-50">
    <div class="absolute inset-0 bg-slate-900/40" data-help-close></div>
    <div class="absolute bottom-0 inset-x-0 max-w-md mx-auto bg-white rounded-t-2xl max-h-[80vh] overflow-y-auto p-5 pb-8">
        <div class="flex justify-between items-center mb-3"><span class="text-[11px] uppercase tracking-wide text-slate-400">Bantuan</span><button type="button" data-help-close class="text-2xl leading-none px-2">&times;</button></div>
        @foreach(config('persona_help.saya') as $k => $h)
            <div data-help-tab="{{ $k }}" class="{{ $k === 'home' ? '' : 'hidden' }} text-sm text-slate-700 space-y-3">
                <h3 class="text-base font-semibold text-slate-900">{{ $h['t'] }}</h3>
                <p>{{ $h['d'] }}</p>
                @if(!empty($h['langkah']))<ol class="space-y-2">@foreach($h['langkah'] as $i)<li class="flex gap-2"><span class="grid place-items-center shrink-0 w-5 h-5 rounded-full bg-brand-600 text-white text-[11px] font-semibold">{{ $loop->iteration }}</span><span>{{ $i }}</span></li>@endforeach</ol>@endif
                @if(!empty($h['tips']))<div class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-amber-900"><ul class="list-disc pl-4 space-y-1">@foreach($h['tips'] as $i)<li>{{ $i }}</li>@endforeach</ul></div>@endif
            </div>
        @endforeach
    </div>
</div>
<script>
    document.addEventListener('click', e => {
        if (!e.target.closest('[data-help-open]')) return;
        const t = document.querySelector('[data-tabs="m"] .tab-active')?.dataset.tab || 'home';
        document.querySelectorAll('[data-help-tab]').forEach(el => el.classList.toggle('hidden', el.dataset.helpTab !== t));
    }, true);
</script>
</body>
</html>
