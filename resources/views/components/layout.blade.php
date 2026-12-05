@php
    $u = auth()->user();
    $nav = [
        ['Beranda', 'home', 'beranda', null],
        ['Panduan', 'book', 'panduan', null],
        ['Peran & Tugas', 'users', 'peran', null],
        ['Karyawan', null],
        ['Personel', 'users', 'personel.index', 'personel.lihat'],
        ['Organisasi', 'building', 'organisasi', 'personel.lihat'],
        ['Dokumen Personel', 'folder', 'dokumen.index', 'berkas.baca'],
        ['Kontrak Kerja', 'doc', 'kontrak.index', 'kontrak.lihat'],
        ['Daily Worker', 'briefcase', 'dw.index', 'dw.lihat'],
        ['Kehadiran', null],
        ['Kehadiran Hari Ini', 'clock', 'kehadiran.live', 'dw.lihat'],
        ['Jadwal Shift', 'calendar', 'kehadiran.jadwal', 'dw.lihat'],
        ['Rekap Kehadiran', 'list', 'kehadiran.rekap', 'dw.lihat'],
        ['Cuti & Lembur', 'calendar', 'kehadiran.cuti', 'dw.lihat'],
        ['Payroll', null],
        ['Payroll', 'money', 'payroll.index', 'hak.lihat'],
        ['Hak & Administrasi', 'receipt', 'hak.index', 'hak.lihat'],
        ['Administrasi HR', null],
        ['Pengumuman', 'megaphone', 'pengumuman.index', 'personel.lihat'],
        ['Pelatihan', 'academic', 'pelatihan.index', 'pelatihan.lihat'],
        ['Aset Karyawan', 'box', 'aset.index', 'personel.kelola'],
        ['Surat HR', 'doc', 'surat.index', 'personel.kelola'],
        ['On/Offboarding', 'check', 'checklist.index', 'personel.lihat'],
        ['Reimbursement', 'receipt', 'reimburse.index', 'hak.lihat'],
        ['Tata Kelola', null],
        ['Persetujuan', 'check', 'persetujuan.index', 'persetujuan.lihat'],
        ['Kepatuhan', 'shield', 'kepatuhan.index', 'kepatuhan.lihat'],
        ['Pustaka Peraturan', 'book', 'peraturan.index', 'peraturan.lihat'],
        ['Laporan', 'chart', 'laporan.index', 'laporan.lihat'],
        ['Impor Data', 'upload', 'impor.index', 'impor.kelola'],
        ['Pengaturan', 'cog', 'pengaturan.index', 'pengaturan.kelola'],
    ];
    $pending = \App\Support\Nav::pendingFor($u);
    $notif = \App\Support\Nav::notifCount($u);
    $help = \App\Support\Help::for(request()->route()?->getName());
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Beranda' }} · PERSONA</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|cormorant-garamond:600,700&display=swap" rel="stylesheet">
    <meta name="theme-color" content="#006632">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-800 antialiased">
<div class="min-h-screen flex">
    <aside id="sidebar" class="hidden lg:flex w-64 shrink-0 flex-col bg-brand-900 text-white fixed inset-y-0 z-30">
        <a href="{{ route('beranda') }}" class="flex items-center gap-3 px-5 h-16 border-b border-white/10">
            <span class="grid place-items-center w-9 h-9 rounded-lg bg-accent-500 font-bold text-brand-900">P</span>
            <span><span class="block font-serif text-xl font-bold tracking-wide leading-none">PERSONA</span><span class="block text-[11px] text-slate-300 -mt-0.5">{{ \App\Support\Tenant::label() }}</span></span>
        </a>
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-0.5">
            @if($u->person_id)
                <a href="{{ route('saya') }}" class="nav-a {{ request()->routeIs('saya*') ? 'nav-active' : '' }}"><x-icon name="user"/> Layanan Mandiri</a>
            @endif
            @foreach($nav as $item)
                @if(!isset($item[1]) || $item[1] === null)
                    @php $next = collect($nav)->slice($loop->index + 1)->takeUntil(fn($i) => ($i[1] ?? null) === null); @endphp
                    @if($next->contains(fn($i) => !$i[3] || $u->canDo($i[3])))
                        <div class="px-3 pt-4 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $item[0] }}</div>
                    @endif
                @elseif(!$item[3] || $u->canDo($item[3]))
                    @php $base = \Illuminate\Support\Str::beforeLast($item[2], '.'); @endphp
                    <a href="{{ route($item[2]) }}" class="nav-a {{ request()->routeIs($item[2]) || (str_contains($item[2], '.') && request()->routeIs($base.'.*') && !in_array($base, ['kehadiran'])) ? 'nav-active' : '' }}">
                        <x-icon :name="$item[1]"/> <span class="flex-1">{{ $item[0] }}</span>
                        @if($item[2] === 'persetujuan.index' && $pending)<span class="badge bg-rose-500 text-white">{{ $pending }}</span>@endif
                    </a>
                @endif
            @endforeach
        </nav>
        <div class="px-5 py-3 text-[11px] text-slate-400 border-t border-white/10">Versi 1.0 · Pilot</div>
    </aside>

    <div class="flex-1 lg:ml-64 flex flex-col min-w-0">
        <div class="sticky top-0 z-20"><header class="h-16 bg-slate-50 flex items-center gap-4 px-4 lg:px-8">
            <button class="lg:hidden btn-light btn-sm" data-toggle="sidebar">☰</button>
            @if($u->canDo('personel.lihat'))
            <form action="{{ route('personel.index') }}" class="hidden md:flex items-center flex-1 max-w-md relative">
                <x-icon name="search" class="w-4 h-4 absolute left-3 text-slate-400"/>
                <input name="q" value="{{ request('q') }}" class="input pl-9 bg-slate-50" placeholder="Cari personel, nomor personel, jabatan…">
            </form>
            @endif
            <div class="flex-1"></div>
            @php $ptChoices = $u->role !== 'personel' ? \App\Support\Tenant::choices($u) : collect(); $ptSel = \App\Support\Tenant::selectedId($u); @endphp
            @if(! $u->employer_id && $ptChoices->count() > 1)
            <form method="post" action="{{ route('pt.pilih') }}" class="flex items-center" title="Pilih PT / unit usaha yang ditampilkan">@csrf
                <select name="pt" class="input py-1.5 text-sm max-w-[13rem]" onchange="this.form.submit()">
                    <option value="0">Semua PT ({{ \App\Support\Tenant::groupName() }})</option>
                    @foreach($ptChoices as $pc)<option value="{{ $pc->id }}" @selected($ptSel === $pc->id)>{{ $pc->short_name ?: $pc->name }}</option>@endforeach
                </select>
            </form>
            @elseif($u->employer_id && $ptChoices->count())
            <span class="hidden md:inline b-gray" title="Akun ini terikat ke satu PT">{{ $ptChoices->first()->short_name ?: $ptChoices->first()->name }}</span>
            @endif
            <button type="button" data-help-open class="flex items-center gap-1.5 rounded-lg px-2.5 py-2 text-sm text-slate-600 hover:bg-slate-100" title="Bantuan untuk layar ini">
                <x-icon name="help"/><span class="hidden md:inline">Bantuan</span>
            </button>
            <a href="{{ route('notifikasi') }}" class="relative p-2 rounded-lg hover:bg-slate-100" title="Notifikasi">
                <x-icon name="bell"/>
                @if($notif)<span class="absolute -top-0.5 -right-0.5 badge bg-rose-500 text-white px-1.5">{{ $notif > 99 ? '99+' : $notif }}</span>@endif
            </a>
            <div class="relative">
                <button data-toggle="usermenu" class="flex items-center gap-2 rounded-lg px-2 py-1 hover:bg-slate-100">
                    <span class="grid place-items-center w-8 h-8 rounded-full bg-brand-100 text-brand-700 text-xs font-bold">{{ strtoupper(substr($u->name, 0, 2)) }}</span>
                    <span class="hidden sm:block text-left leading-tight"><span class="block text-sm font-medium">{{ $u->name }}</span><span class="block text-xs text-slate-500">{{ $u->role_label }}</span></span>
                </button>
                <div id="usermenu" class="hidden absolute right-0 mt-2 w-56 card py-1 z-40">
                    @if($u->person_id)<a href="{{ route('saya') }}" class="block px-4 py-2 text-sm hover:bg-slate-50">Profil saya</a>@endif
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="w-full text-left px-4 py-2 text-sm hover:bg-slate-50 text-rose-600">Keluar</button></form>
                </div>
            </div>
        </header><div class="pita"></div></div>

        <main class="flex-1 px-4 lg:px-8 py-6">
            @if(session('ok'))<div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm">{{ session('ok') }}</div>@endif
            @if(session('err'))<div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">{{ session('err') }}</div>@endif
            @if($errors->any())<div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm"><ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
            @isset($header)
                <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
                    <div>
                        @isset($crumb)<div class="text-xs text-slate-500 mb-1">{{ $crumb }}</div>@endisset
                        <h1 class="text-3xl leading-tight">{{ $header }}</h1>
                        @isset($sub)<p class="text-sm text-slate-500 mt-0.5">{{ $sub }}</p>@endisset
                    </div>
                    <div class="flex flex-wrap gap-2">{{ $actions ?? '' }}</div>
                </div>
            @endisset
            {{ $slot }}
        </main>

        <div class="pita-warna"></div>
        <footer class="px-4 lg:px-8 py-4 text-xs text-slate-500 bg-slate-50 flex flex-wrap justify-between gap-2">
            <span>© {{ date('Y') }} PERSONA · {{ \App\Support\Tenant::groupName() }} · Sistem Personel dan Kontrak Kerja</span>
            <span>Powered by <a href="https://rucisoft.id" target="_blank" rel="noopener" class="font-semibold text-brand-700 hover:underline">rucisoft.id</a></span>
        </footer>
    </div>
</div>

<div id="help-panel" class="hidden fixed inset-0 z-50" aria-hidden="true">
    <div class="absolute inset-0 bg-slate-900/40" data-help-close></div>
    <aside class="absolute right-0 top-0 h-full w-full max-w-md bg-white shadow-2xl flex flex-col" role="dialog" aria-label="Bantuan">
        <div class="flex items-center justify-between px-5 h-16 border-b border-slate-200 shrink-0">
            <div class="flex items-center gap-2"><span class="grid place-items-center w-8 h-8 rounded-full bg-brand-100 text-brand-700"><x-icon name="help" class="w-5 h-5"/></span>
                <div class="leading-tight"><div class="text-[11px] uppercase tracking-wide text-slate-400">Bantuan layar</div><div class="font-semibold text-slate-800">{{ $help['t'] ?? ($title ?? 'PERSONA') }}</div></div></div>
            <button type="button" data-help-close class="p-2 rounded-lg hover:bg-slate-100 text-xl leading-none" title="Tutup (Esc)">&times;</button>
        </div>
        <div class="flex-1 overflow-y-auto px-5 py-5 space-y-5 text-sm text-slate-700">
            @if($help)
                <p class="text-slate-800">{{ $help['d'] }}</p>
                @if(!empty($help['isi']))
                    <section><h3 class="font-semibold text-slate-900 mb-2">Isi layar</h3>
                        <ul class="space-y-1.5 list-disc pl-5 marker:text-brand-500">@foreach($help['isi'] as $i)<li>{{ $i }}</li>@endforeach</ul></section>
                @endif
                @if(!empty($help['langkah']))
                    <section><h3 class="font-semibold text-slate-900 mb-2">Cara memasukkan data</h3>
                        <ol class="space-y-2">@foreach($help['langkah'] as $i)<li class="flex gap-3"><span class="grid place-items-center shrink-0 w-6 h-6 rounded-full bg-brand-600 text-white text-xs font-semibold">{{ $loop->iteration }}</span><span class="pt-0.5">{{ $i }}</span></li>@endforeach</ol></section>
                @endif
                @if(!empty($help['tips']))
                    <section class="rounded-lg bg-amber-50 border border-amber-200 p-3"><h3 class="font-semibold text-amber-900 mb-1">Tips</h3>
                        <ul class="space-y-1 list-disc pl-5 text-amber-900">@foreach($help['tips'] as $i)<li>{{ $i }}</li>@endforeach</ul></section>
                @endif
            @else
                <p>Gunakan menu di kiri untuk berpindah layar. Setiap layar utama memiliki penjelasan sendiri di panel ini.</p>
            @endif
            <section class="border-t border-slate-200 pt-4 text-xs text-slate-500 space-y-1">
                <p>Menu dan data yang tampil menyesuaikan peran Anda ({{ $u->role_label }}).</p>
                <p>Butuh bantuan lebih lanjut? Hubungi HR atau tim rucisoft.id.</p>
            </section>
        </div>
    </aside>
</div>
</body>
</html>
