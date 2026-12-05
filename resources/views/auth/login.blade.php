<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · PERSONA</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|cormorant-garamond:600,700&display=swap" rel="stylesheet">
    <meta name="theme-color" content="#006632">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 antialiased">
<div class="min-h-screen grid lg:grid-cols-2">
    <div class="hidden lg:flex flex-col justify-between bg-brand-900 text-white p-12">
        <div class="flex items-center gap-3">
            <span class="grid place-items-center w-11 h-11 rounded-xl bg-accent-500 font-bold text-brand-900 text-lg">P</span>
            <div><div class="font-bold text-lg tracking-wide">PERSONA</div><div class="text-sm text-slate-300">Sistem Personel dan Kontrak Kerja</div></div>
        </div>
        <div>
            <h2 class="text-3xl font-semibold leading-snug">Satu sumber data personel,<br>kontrak, kehadiran dan payroll<br>{{ \App\Support\Tenant::groupName() }}.</h2>
            <ul class="mt-6 space-y-2 text-slate-300 text-sm">
                <li>✓ Arsip kontrak PKWT & daily worker beserta versi berkas dan hash</li>
                <li>✓ Pengingat akhir kontrak H-90 s.d. H-7 dan temuan kepatuhan otomatis</li>
                <li>✓ Absen GPS, jadwal shift, lembur, cuti, payroll BPJS & PPh 21 TER</li>
            </ul>
        </div>
        <div class="text-xs text-slate-400">Powered by <a href="https://rucisoft.id" class="text-white font-semibold">rucisoft.id</a></div>
    </div>
    <div class="flex items-center justify-center p-6">
        <div class="w-full max-w-md">
            <div class="card p-8">
                <h1 class="text-xl font-semibold">Masuk</h1>
                <p class="text-sm text-slate-500 mb-6">Gunakan akun yang diberikan administrator.</p>
                @if(session('err'))<div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">{{ session('err') }}</div>@endif
                <form method="post" class="space-y-4">@csrf
                    <div><label class="label">Email</label><input name="email" type="email" value="{{ old('email') }}" class="input" required autofocus></div>
                    <div><label class="label">Kata sandi</label><input name="password" type="password" class="input" required></div>
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember"> Ingat saya</label>
                    <button class="btn-primary w-full justify-center py-2.5">Masuk</button>
                </form>
            </div>
            @if($demo->count())
            <div class="card p-5 mt-4">
                <div class="text-xs font-semibold text-slate-500 uppercase mb-1">Masuk sekali klik dengan akun demo</div>
                <p class="text-xs text-slate-500 mb-3">Kata sandi semua akun demo: <code>password</code></p>
                @foreach($demo->groupBy(fn ($u) => $u->employer?->short_name ?? 'Tingkat grup (semua PT)') as $grp => $accs)
                <div class="text-[11px] font-semibold text-slate-500 mt-3 mb-1.5">{{ $grp }}</div>
                <div class="grid grid-cols-2 gap-2 text-sm">
                    @foreach($accs as $d)
                        <form method="post" action="{{ route('login') }}">@csrf
                            <input type="hidden" name="email" value="{{ $d->email }}"><input type="hidden" name="password" value="password">
                            <button class="w-full text-left rounded-lg border border-slate-200 px-3 py-2 hover:border-brand-500 hover:bg-brand-50">
                                <span class="block font-medium text-slate-800">{{ config('persona.roles.'.$d->role) }}</span>
                                <span class="block text-xs text-slate-500 truncate">{{ $d->email }}</span>
                            </button>
                        </form>
                    @endforeach
                </div>
                @endforeach
            </div>
            @endif
            <p class="text-center text-xs text-slate-500 mt-4"><a href="{{ route('beranda') }}" class="hover:text-brand-600">← Kembali ke halaman depan</a></p>
            <p class="text-center text-xs text-slate-500 mt-6 lg:hidden">Powered by <a href="https://rucisoft.id" class="font-semibold">rucisoft.id</a></p>
        </div>
    </div>
</div>
</body>
</html>
