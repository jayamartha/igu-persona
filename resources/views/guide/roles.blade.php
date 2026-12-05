@php
    use Illuminate\Support\Facades\Route as R;
    $u = auth()->user();
    $role = $roles[$active];
    // Tautan menu hanya aktif bila pengguna berhak membukanya (dibaca dari middleware perm:... pada rute).
    $canOpen = function (?string $name) use ($u) {
        $route = $name ? R::getRoutes()->getByName($name) : null;
        if (! $route || count($route->parameterNames())) {
            return false;
        }
        foreach ($route->gatherMiddleware() as $m) {
            if (is_string($m) && str_starts_with($m, 'perm:')) {
                return collect(explode(',', substr($m, 5)))->contains(fn ($p) => $u->canDo($p));
            }
        }

        return true;
    };
    $label = function (string $name) {
        foreach (config('persona_help') as $k => $h) {
            if ($k === $name && isset($h['t'])) {
                return $h['t'];
            }
        }

        return ['beranda' => 'Beranda', 'saya' => 'Aplikasi ponsel (Saya)', 'audit' => 'Jejak Audit', 'panduan' => 'Panduan'][$name] ?? $name;
    };
@endphp
<x-layout title="Peran & Tugas">
    <x-slot:header>Peran & Tugas</x-slot:header>
    <x-slot:sub>Tugas pokok, fungsi, dan panduan penggunaan PERSONA untuk setiap kelompok pengguna. Pilih peran untuk melihat rinciannya.</x-slot:sub>

    <div class="grid lg:grid-cols-4 gap-5">
        <nav class="space-y-1.5">
            @foreach($roles as $key => $r)
                <a href="{{ route('peran', ['peran' => $key]) }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm border {{ $key === $active ? 'bg-brand-50 border-brand-200 text-brand-800 font-semibold' : 'bg-white border-slate-200 text-slate-600 hover:border-brand-200' }}">
                    <x-icon :name="$r['ikon']" class="w-4 h-4 shrink-0"/>
                    <span class="flex-1">{{ $r['nama'] }}</span>
                    @if($key === $mine)<span class="b-green">Peran Anda</span>@endif
                </a>
            @endforeach
            <p class="pt-2 text-xs text-slate-500">Cara memakai setiap layar dijelaskan di menu <a href="{{ route('panduan') }}" class="text-brand-700 font-medium">Panduan</a> dan tombol <b>?</b> di kanan atas layar.</p>
        </nav>

        <div class="lg:col-span-3 space-y-5">
            <section class="card">
                <div class="card-b">
                    <div class="flex items-start gap-4">
                        <div class="w-11 h-11 rounded-xl bg-brand-50 text-brand-700 grid place-items-center shrink-0"><x-icon :name="$role['ikon']" class="w-6 h-6"/></div>
                        <div>
                            <h2 class="font-serif text-2xl font-bold text-brand-900">{{ $role['nama'] }}</h2>
                            <p class="mt-1 text-slate-700">{{ $role['ringkas'] }}</p>
                            <p class="mt-2 text-sm"><span class="b-blue">Cakupan data</span> <span class="text-slate-600">{{ $role['cakupan'] }}</span></p>
                        </div>
                    </div>
                </div>
            </section>

            <div class="grid md:grid-cols-2 gap-5">
                <section class="card">
                    <div class="card-h"><span class="card-t">Tugas pokok</span></div>
                    <div class="card-b"><ol class="list-decimal pl-5 space-y-1.5 text-sm text-slate-700">
                        @foreach($role['tugas'] as $t)<li>{{ $t }}</li>@endforeach
                    </ol></div>
                </section>
                <section class="card">
                    <div class="card-h"><span class="card-t">Fungsi di PERSONA</span></div>
                    <div class="card-b"><ul class="list-disc pl-5 space-y-1.5 text-sm text-slate-700">
                        @foreach($role['fungsi'] as $f)<li>{{ $f }}</li>@endforeach
                    </ul></div>
                </section>
            </div>

            <section class="card">
                <div class="card-h"><span class="card-t">Menu yang paling sering dipakai</span></div>
                <div class="card-b flex flex-wrap gap-2">
                    @foreach($role['menu'] as $m)
                        @if($canOpen($m))
                            <a href="{{ route($m) }}" class="inline-flex items-center rounded-full border border-brand-200 bg-brand-50 px-3 py-1 text-sm text-brand-800 hover:bg-brand-100">{{ $label($m) }} →</a>
                        @else
                            <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-sm text-slate-500" title="Tidak tersedia untuk peran Anda">{{ $label($m) }}</span>
                        @endif
                    @endforeach
                </div>
            </section>

            <section class="card">
                <div class="card-h"><span class="card-t">Panduan penggunaan</span></div>
                <div class="card-b grid md:grid-cols-2 gap-5">
                    @foreach($role['rutin'] as $when => $steps)
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wider text-accent-600 mb-2">{{ $when }}</div>
                            <ol class="space-y-2">
                                @foreach($steps as $i => [$text, $route])
                                    <li class="flex gap-3 text-sm text-slate-700">
                                        <span class="w-6 h-6 rounded-full bg-brand-700 text-white text-xs font-bold grid place-items-center shrink-0">{{ $i + 1 }}</span>
                                        <span class="pt-0.5">{{ $text }}
                                            @if($canOpen($route))<a href="{{ route($route) }}" class="ml-1 text-brand-700 font-medium whitespace-nowrap">Buka →</a>@endif
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @endforeach
                </div>
            </section>

            @if(($demo[$active] ?? collect())->count())
                <section class="card">
                    <div class="card-h"><span class="card-t">Akun demo untuk peran ini</span></div>
                    <div class="card-b">
                        <table class="w-full text-sm"><tbody class="divide-y divide-slate-100">
                            @foreach($demo[$active] as $d)
                                <tr><td class="py-1.5 pr-3"><code class="text-xs">{{ $d->email }}</code></td><td class="py-1.5 pr-3 text-slate-600">{{ $d->employer?->short_name ?? 'Semua PT (grup)' }}</td><td class="py-1.5 text-slate-500 text-xs">sandi <code>password</code></td></tr>
                            @endforeach
                        </tbody></table>
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-layout>
