<x-layout title="Pengaturan">
    <x-slot:header>Pengaturan</x-slot:header>
    <x-slot:sub>Peran & cakupan akses, notifikasi, impor, retensi dan audit.</x-slot:sub>
    <x-slot:actions><a href="{{ route('audit') }}" class="btn-light">Jejak audit</a></x-slot:actions>
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 space-y-5">
            <div class="card"><div class="card-h"><span class="card-t">Pengguna</span><button class="btn-light btn-sm" data-toggle="newuser">+ Pengguna</button></div>
                <form id="newuser" method="post" action="{{ route('pengaturan.pengguna') }}" class="hidden p-4 border-b grid md:grid-cols-4 gap-2">@csrf
                    <input name="name" class="input" placeholder="Nama" required><input name="email" type="email" class="input" placeholder="Email" required>
                    <select name="role" class="input">@foreach(config('persona.roles') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                    <input name="password" type="password" class="input" placeholder="Kata sandi (min 8)" required>
                    @if(! auth()->user()->employer_id)<select name="employer_id" class="input"><option value="">Tingkat grup (semua PT)</option>@foreach($ptChoices as $pc)<option value="{{ $pc->id }}">{{ $pc->name }}</option>@endforeach</select>@endif
                    <select name="department_id" class="input"><option value="">Departemen (untuk HOD)</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select>
                    <select name="person_id" class="input md:col-span-2"><option value="">Tautkan ke personel (layanan mandiri)</option>@foreach($persons as $p)<option value="{{ $p->id }}">{{ $p->legal_name }}</option>@endforeach</select>
                    <button class="btn-primary justify-center">Simpan</button>
                </form>
                <table class="tbl"><thead><tr><th>Nama</th><th>Peran</th><th>Cakupan</th><th>Login terakhir</th><th>Status</th><th></th></tr></thead><tbody>
                @foreach($users as $u)<tr><td>{{ $u->name }}<div class="text-xs text-slate-500">{{ $u->email }}</div></td><td><span class="b-blue">{{ $u->role_label }}</span></td>
                    <td class="text-xs"><span class="font-medium">{{ $u->employer?->short_name ?: ($u->employer?->name ?? 'Semua PT') }}</span> · {{ $u->department?->name ?? ($u->role === 'personel' ? 'Data milik sendiri' : 'Semua') }}{{ $u->person ? ' · '.$u->person->legal_name : '' }}</td><td class="text-xs">{{ $u->last_login_at?->format('d/m/Y H:i') ?? '—' }}</td>
                    <td><span class="{{ $u->is_active ? 'b-green' : 'b-gray' }}">{{ $u->is_active ? 'aktif' : 'nonaktif' }}</span></td>
                    <td>@if($u->id !== auth()->id())<form method="post" action="{{ route('pengaturan.pengguna.status', $u) }}">@csrf<button class="btn-light btn-sm">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endif</td></tr>@endforeach
                </tbody></table></div>
            <div class="card overflow-x-auto"><div class="card-h"><span class="card-t">Matriks izin (dicek di server)</span></div>
                <table class="tbl text-xs"><thead><tr><th>Izin</th>@foreach(config('persona.roles') as $k => $l)<th class="text-center">{{ $k }}</th>@endforeach</tr></thead><tbody>
                @foreach(config('persona.permissions') as $perm => $roles)<tr><td class="font-mono">{{ $perm }}</td>@foreach(config('persona.roles') as $k => $l)<td class="text-center">{!! in_array($k, $roles) ? '<span class="text-emerald-600">●</span>' : '<span class="text-slate-300">·</span>' !!}</td>@endforeach</tr>@endforeach
                </tbody></table></div>
        </div>
        <div class="space-y-5">
            <div class="card"><div class="card-h"><span class="card-t">Notifikasi pengingat kontrak</span></div>
                <form method="post" action="{{ route('pengaturan.pengingat') }}" class="card-b space-y-2">@csrf
                    <label class="label">Hari sebelum tanggal akhir (pisahkan koma)</label>
                    <input name="days" value="{{ implode(', ', \App\Models\Setting::get('reminder_days', [90,60,30,14,7])) }}" class="input">
                    <p class="text-xs text-slate-500">Interval administrasi yang dapat disesuaikan, bukan tenggat hukum universal. Duplikat dicegah.</p>
                    <button class="btn-primary btn-sm">Simpan</button>
                </form></div>
            <div class="card"><div class="card-h"><span class="card-t">Batch impor</span></div>
                <ul class="divide-y">@foreach($batches as $b)<li class="px-4 py-3 text-sm"><a href="{{ route('impor.show', $b) }}" class="font-medium text-brand-700 hover:underline">{{ $b->source_name }}</a>
                    <div class="text-xs text-slate-500">{{ $b->rows_total }} baris · {{ $b->rows_flagged }} perlu koreksi · {{ $b->status }} {{ $b->promoted_at?->format('d/m/Y H:i') }}</div><div class="text-[11px] font-mono text-slate-400">sha256 {{ substr($b->source_sha256, 0, 16) }}…</div></li>@endforeach</ul></div>
            <div class="card"><div class="card-h"><span class="card-t">Parameter lain</span></div>
                <ul class="divide-y text-sm">@foreach($settings as $s)<li class="px-4 py-2"><div>{{ $s->description }}</div><div class="text-xs font-mono text-slate-500">{{ json_encode($s->value) }}</div></li>@endforeach</ul></div>
            <div class="card"><div class="card-h"><span class="card-t">Integrasi</span></div>
                <ul class="divide-y text-sm">
                    @foreach(['Mesin absensi (fingerprint/face)' => 'Impor CSV tersedia; API menyusul', 'Tanda tangan elektronik' => 'Tahap D', 'Email notifikasi' => 'Setelah konfigurasi SMTP', 'Bank (transfer massal)' => 'File CSV transfer', 'e-Bupot / Coretax' => 'Tahap D'] as $k => $v)<li class="px-4 py-2 flex justify-between"><span>{{ $k }}</span><span class="text-xs text-slate-500">{{ $v }}</span></li>@endforeach
                </ul></div>
        </div>
    </div>
</x-layout>
