@php
    use Illuminate\Support\Facades\Route as R;
    $u = auth()->user();
    $tabs = ['penggunaan' => ['Panduan penggunaan', 'book'], 'data-awal' => ['Persiapan data awal', 'check'], 'payroll' => ['Persiapan payroll', 'money']];
    $img = fn ($n) => $n ? route('panduan.gambar', $n) : null;
    $imgOf = [
        'beranda' => 'beranda', 'personel.index' => 'personel', 'personel.show' => 'profil', 'organisasi' => 'organisasi', 'dokumen.index' => 'dokumen',
        'kontrak.index' => 'kontrak', 'kontrak.show' => 'kontrak-berkas', 'kontrak.create' => 'kontrak-baru', 'dw.penugasan' => 'dw-penugasan', 'dw.hari' => 'dw-hari',
        'kehadiran.live' => 'kehadiran', 'kehadiran.jadwal' => 'jadwal', 'kehadiran.cuti' => 'cuti', 'payroll.index' => 'payroll', 'payroll.show' => 'payroll-detail',
        'payroll.komponen' => 'komponen', 'surat.index' => 'surat', 'aset.index' => 'aset', 'checklist.index' => 'onboarding', 'kepatuhan.index' => 'kepatuhan',
        'persetujuan.index' => 'persetujuan', 'laporan.index' => 'laporan', 'impor.index' => 'impor', 'impor.show' => 'impor-hasil', 'pengaturan.index' => 'pengaturan', 'pelatihan.index' => 'pelatihan', 'pelatihan.show' => 'pelatihan-detail',
    ];
    $permOf = [
        'personel.index' => 'personel.lihat', 'personel.create' => 'personel.kelola', 'organisasi' => 'personel.lihat', 'dokumen.index' => 'berkas.baca',
        'kontrak.index' => 'kontrak.lihat', 'kontrak.create' => 'kontrak.kelola', 'dw.index' => 'dw.lihat', 'dw.kebutuhan' => 'dw.lihat', 'dw.penugasan' => 'dw.lihat',
        'dw.hari' => 'dw.lihat', 'dw.pembayaran' => 'dw.lihat', 'kehadiran.live' => 'dw.lihat', 'kehadiran.jadwal' => 'dw.lihat', 'kehadiran.rekap' => 'dw.lihat',
        'kehadiran.cuti' => 'dw.lihat', 'payroll.index' => 'hak.lihat', 'payroll.komponen' => 'hak.lihat', 'hak.index' => 'hak.lihat', 'pengumuman.index' => 'personel.lihat',
        'aset.index' => 'personel.kelola', 'pelatihan.index' => 'pelatihan.lihat', 'surat.index' => 'personel.kelola', 'checklist.index' => 'personel.lihat', 'reimburse.index' => 'hak.lihat',
        'persetujuan.index' => 'persetujuan.lihat', 'kepatuhan.index' => 'kepatuhan.lihat', 'peraturan.index' => 'peraturan.lihat', 'peraturan.aturan' => 'peraturan.lihat',
        'laporan.index' => 'laporan.lihat', 'impor.index' => 'impor.kelola', 'pengaturan.index' => 'pengaturan.kelola', 'audit' => 'audit.lihat',
    ];
    $canOpen = function ($name) use ($u, $permOf) {
        $r = R::getRoutes()->getByName($name);
        if (! $r || count($r->parameterNames())) return false;
        $p = $permOf[$name] ?? null;
        if ($p && ! array_key_exists($p, config('persona.permissions'))) return in_array($u->role, ['admin', 'owner']);
        return ! $p || $u->canDo($p);
    };
    $groups = [
        'Mulai' => ['beranda', 'notifikasi'],
        'Karyawan' => ['personel.index', 'personel.show', 'personel.create', 'organisasi', 'dokumen.index', 'kontrak.index', 'kontrak.create', 'kontrak.show', 'dw.index', 'dw.kebutuhan', 'dw.penugasan', 'dw.hari', 'dw.pembayaran'],
        'Kehadiran' => ['kehadiran.live', 'kehadiran.jadwal', 'kehadiran.rekap', 'kehadiran.cuti'],
        'Payroll' => ['payroll.index', 'payroll.show', 'payroll.komponen', 'hak.index', 'reimburse.index'],
        'Administrasi HR' => ['pengumuman.index', 'pelatihan.index', 'pelatihan.show', 'aset.index', 'surat.index', 'checklist.index'],
        'Tata kelola' => ['persetujuan.index', 'kepatuhan.index', 'peraturan.index', 'peraturan.aturan', 'laporan.index', 'impor.index', 'impor.show', 'pengaturan.index', 'audit'],
    ];
    $badge = ['ok' => ['b-green', 'Sudah beres'], 'todo' => ['b-yellow', 'Perlu dilengkapi'], 'info' => ['b-blue', 'Periksa'], 'hidden' => ['b-gray', 'Informasi']];
@endphp
<x-layout title="Panduan">
    <x-slot:header>Panduan PERSONA</x-slot:header>
    <x-slot:sub>Cara memakai setiap layar, urutan persiapan data awal, dan daftar periksa sebelum setiap payroll, lengkap dengan tangkapan layar.</x-slot:sub>

    <div class="flex flex-wrap gap-2 mb-5 border-b border-slate-200">
        @foreach($tabs as $k => [$label, $icon])
            <a href="{{ route('panduan', ['tab' => $k]) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 -mb-px border-b-2 text-sm font-medium {{ $tab === $k ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                <x-icon :name="$icon" class="w-4 h-4"/> {{ $label }}
            </a>
        @endforeach
    </div>

    @if($tab === 'penggunaan')
        <div class="grid lg:grid-cols-4 gap-5">
            <nav class="hidden lg:block">
                <div class="card sticky top-4"><div class="card-b text-sm space-y-3">
                    <div><a href="#konsep" class="font-semibold text-slate-800 hover:text-brand-600">Konsep dasar</a></div>
                    <div><a href="#peran" class="font-semibold text-slate-800 hover:text-brand-600">Peran pengguna</a></div>
                    <div><a href="#ponsel" class="font-semibold text-slate-800 hover:text-brand-600">Aplikasi ponsel karyawan</a></div>
                    @foreach($groups as $g => $keys)
                        <div><div class="font-semibold text-slate-800">{{ $g }}</div>
                            <ul class="mt-1 space-y-0.5">
                                @foreach($keys as $k) @if(isset($help[$k]))
                                    <li><a href="#{{ str_replace('.', '-', $k) }}" class="text-slate-500 hover:text-brand-600">{{ $help[$k]['t'] }}</a></li>
                                @endif @endforeach
                            </ul></div>
                    @endforeach
                </div></div>
            </nav>

            <div class="lg:col-span-3 space-y-5">
                <section id="konsep" class="card scroll-mt-4">
                    <div class="card-h"><span class="card-t">Konsep dasar</span></div>
                    <div class="card-b grid md:grid-cols-2 gap-5 text-sm text-slate-700">
                        <div class="space-y-2">
                            <p><b>Personel</b> adalah setiap orang yang bekerja di perusahaan dalam grup: staf PKWT/PKWTT, daily worker, magang, dan tenaga vendor. Satu personel dapat memiliki beberapa <b>kontrak</b> (periode hubungan kerja) secara berurutan.</p>
                            <p><b>Kategori</b> ditetapkan dari naskah kontrak yang sudah diverifikasi, bukan dari jadwal. Bila naskahnya belum ada, kategorinya <span class="b-gray">Belum ditetapkan</span>.</p>
                            <p><b>Kehadiran</b> dicatat dari ponsel (GPS dan foto) terhadap <b>jadwal shift</b>. Rekap kehadiran, cuti, dan lembur dalam periode <b>cut-off</b> (tanggal 21 s.d. 20) menjadi dasar <b>payroll</b>.</p>
                            <p>Setiap perubahan penting melewati <b>persetujuan</b> berjenjang dan tercatat di <b>jejak audit</b>. Data pribadi sensitif (NIK, NPWP, rekening) disimpan terenkripsi.</p>
                        </div>
                        <figure><img src="{{ $img('beranda') }}" alt="Beranda" loading="lazy" class="rounded-lg border border-slate-200 shadow-sm w-full"><figcaption class="text-xs text-slate-500 mt-1">Beranda: ringkasan kondisi hari ini sesuai peran.</figcaption></figure>
                    </div>
                </section>

                <section id="peran" class="card scroll-mt-4">
                    <div class="card-h"><span class="card-t">Peran pengguna dan cara masuk</span></div>
                    <div class="card-b grid md:grid-cols-2 gap-5 text-sm text-slate-700">
                        <div>
                            <table class="w-full text-sm"><tbody class="divide-y divide-slate-100">
                                <tr><td class="py-1.5 pr-3 font-medium">Admin</td><td>Pengguna, peran, pengaturan, impor data.</td></tr>
                                <tr><td class="py-1.5 pr-3 font-medium">HR</td><td>Personel, kontrak, kehadiran, dokumen, surat, kepatuhan.</td></tr>
                                <tr><td class="py-1.5 pr-3 font-medium">Finance</td><td>Payroll, komponen gaji, reimbursement, parameter BPJS/PPh 21.</td></tr>
                                <tr><td class="py-1.5 pr-3 font-medium">Kepala departemen</td><td>Data dan persetujuan untuk departemennya sendiri.</td></tr>
                                <tr><td class="py-1.5 pr-3 font-medium">Pemilik/Direksi</td><td>Melihat semua ringkasan dan laporan, menyetujui payroll.</td></tr>
                                <tr><td class="py-1.5 pr-3 font-medium">Personel</td><td>Hanya aplikasi ponsel: absen, pengajuan, slip gaji.</td></tr>
                            </tbody></table>
                            <p class="mt-3">Tombol <b>?</b> di kanan atas setiap layar membuka penjelasan khusus layar itu. Panduan ini merangkum semuanya di satu tempat.</p>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <figure><img src="{{ $img('masuk') }}" alt="Halaman masuk" loading="lazy" class="rounded-lg border border-slate-200 shadow-sm w-full"><figcaption class="text-xs text-slate-500 mt-1">Halaman masuk.</figcaption></figure>
                            <figure><img src="{{ $img('bantuan') }}" alt="Panel bantuan" loading="lazy" class="rounded-lg border border-slate-200 shadow-sm w-full"><figcaption class="text-xs text-slate-500 mt-1">Panel bantuan tombol "?".</figcaption></figure>
                        </div>
                    </div>
                </section>

                <section id="ponsel" class="card scroll-mt-4">
                    <div class="card-h"><span class="card-t">Aplikasi ponsel karyawan</span></div>
                    <div class="card-b grid md:grid-cols-3 gap-5 text-sm text-slate-700">
                        <div class="md:col-span-1 space-y-2">
                            <p>Karyawan membuka alamat PERSONA di ponsel lalu masuk dengan akunnya. Aplikasi dapat dipasang di layar utama seperti aplikasi biasa.</p>
                            <ul class="list-disc pl-5 space-y-1">
                                <li><b>Beranda</b>: absen masuk/pulang dengan GPS dan foto, jadwal hari ini, pengumuman.</li>
                                <li><b>Ajukan</b>: cuti, izin, lembur, koreksi absen, reimbursement.</li>
                                <li><b>Slip</b>: slip gaji yang sudah dirilis Finance.</li>
                                <li><b>Jadwal</b> dan <b>Profil</b>: shift ke depan, sisa cuti, data diri.</li>
                            </ul>
                        </div>
                        <figure><img src="{{ $img('hp-beranda') }}" alt="Beranda ponsel" loading="lazy" class="rounded-xl border border-slate-200 shadow-sm w-full max-w-[220px] mx-auto"><figcaption class="text-xs text-slate-500 mt-1 text-center">Beranda dan tombol absen.</figcaption></figure>
                        <figure><img src="{{ $img('hp-pengajuan') }}" alt="Pengajuan ponsel" loading="lazy" class="rounded-xl border border-slate-200 shadow-sm w-full max-w-[220px] mx-auto"><figcaption class="text-xs text-slate-500 mt-1 text-center">Formulir pengajuan.</figcaption></figure>
                    </div>
                </section>

                @foreach($groups as $g => $keys)
                    <h2 class="text-lg font-semibold text-slate-800 pt-2">{{ $g }}</h2>
                    @foreach($keys as $k) @continue(! isset($help[$k])) @php($h = $help[$k]) @php($pic = $imgOf[$k] ?? null)
                        <section id="{{ str_replace('.', '-', $k) }}" class="card scroll-mt-4">
                            <div class="card-h">
                                <span class="card-t">{{ $h['t'] }}</span>
                                @if($canOpen($k))<a href="{{ route($k) }}" class="btn-light btn-sm">Buka layar →</a>@endif
                            </div>
                            <div class="card-b grid {{ $pic ? 'md:grid-cols-2' : '' }} gap-5 text-sm text-slate-700">
                                <div class="space-y-3">
                                    <p>{{ $h['d'] }}</p>
                                    @if(! empty($h['isi']))
                                        <div><div class="font-medium text-slate-800 mb-1">Isi layar</div>
                                            <ul class="list-disc pl-5 space-y-1">@foreach($h['isi'] as $x)<li>{{ $x }}</li>@endforeach</ul></div>
                                    @endif
                                    @if(! empty($h['langkah']))
                                        <div><div class="font-medium text-slate-800 mb-1">Cara memasukkan data</div>
                                            <ol class="list-decimal pl-5 space-y-1">@foreach($h['langkah'] as $x)<li>{{ $x }}</li>@endforeach</ol></div>
                                    @endif
                                    @if(! empty($h['tips']))
                                        <div class="rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-amber-900">
                                            @foreach($h['tips'] as $x)<p>💡 {{ $x }}</p>@endforeach</div>
                                    @endif
                                </div>
                                @if($pic)
                                    <figure><a href="{{ $img($pic) }}" target="_blank"><img src="{{ $img($pic) }}" alt="{{ $h['t'] }}" loading="lazy" class="rounded-lg border border-slate-200 shadow-sm w-full hover:shadow-md"></a>
                                        <figcaption class="text-xs text-slate-500 mt-1">Tampilan layar {{ $h['t'] }} (data contoh). Klik untuk memperbesar.</figcaption></figure>
                                @endif
                            </div>
                        </section>
                    @endforeach
                @endforeach
            </div>
        </div>
    @else
        @php($steps = $tab === 'data-awal' ? $setup : $pay['steps'])
        @if($tab === 'data-awal')
            <div class="card mb-5"><div class="card-b text-sm text-slate-700">
                Kerjakan langkah berikut <b>berurutan</b> sebelum PERSONA dipakai sungguhan. Lencana di kanan setiap langkah dihitung langsung dari data saat halaman dibuka:
                <span class="b-green">Sudah beres</span> <span class="b-yellow">Perlu dilengkapi</span> <span class="b-blue">Periksa</span>.
                Data contoh (sumber "contoh") sebaiknya dihapus atau dinonaktifkan sebelum data asli dimasukkan.
            </div></div>
        @else
            <div class="grid sm:grid-cols-3 gap-4 mb-5">
                <div class="card"><div class="card-b"><div class="text-xs text-slate-500">Periode payroll berikutnya</div><div class="text-xl font-semibold">{{ $pay['period']->locale('id')->translatedFormat('F Y') }}</div></div></div>
                <div class="card"><div class="card-b"><div class="text-xs text-slate-500">Cut-off kehadiran</div><div class="text-xl font-semibold">{{ \App\Support\Persona::tgl($pay['cs']) }} – {{ \App\Support\Persona::tgl($pay['ce']) }}</div></div></div>
                <div class="card"><div class="card-b"><div class="text-xs text-slate-500">Status periode di PERSONA</div><div class="text-xl font-semibold">{{ $pay['run'] ? ucfirst(str_replace('_', ' ', $pay['run']->status)) : 'Belum dibuat' }}</div></div></div>
            </div>
            <div class="card mb-5"><div class="card-b text-sm text-slate-700">Jalankan daftar periksa ini setiap bulan, mulai sekitar tanggal 18, agar semua data kehadiran dan pengajuan sudah final saat cut-off tanggal 20. Payroll dihitung setelah langkah 1–7 berlencana hijau atau sudah diperiksa.</div></div>
        @endif

        <ol class="space-y-5">
            @foreach($steps as $i => [$title, $route, $pic, $desc, $how, $chk])
                <li class="card">
                    <div class="card-h">
                        <span class="card-t flex items-center gap-3"><span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-brand-600 text-white text-sm font-semibold">{{ $i + 1 }}</span> {{ $title }}</span>
                        <span class="{{ $badge[$chk['state']][0] }}">{{ $badge[$chk['state']][1] }}</span>
                    </div>
                    <div class="card-b grid {{ $pic ? 'md:grid-cols-2' : '' }} gap-5 text-sm text-slate-700">
                        <div class="space-y-3">
                            <p>{{ $desc }}</p>
                            <div class="rounded-lg px-3 py-2 {{ ['ok' => 'bg-emerald-50 text-emerald-900', 'todo' => 'bg-amber-50 text-amber-900', 'info' => 'bg-blue-50 text-blue-900', 'hidden' => 'bg-slate-50 text-slate-600'][$chk['state']] }}">
                                <b>Kondisi saat ini:</b> {{ $chk['text'] }}</div>
                            <div><div class="font-medium text-slate-800 mb-1">Langkah</div>
                                <ol class="list-decimal pl-5 space-y-1">@foreach($how as $x)<li>{{ $x }}</li>@endforeach</ol></div>
                            @if($canOpen($route))<a href="{{ route($route) }}" class="btn-primary btn-sm">Buka layar →</a>@endif
                        </div>
                        @if($pic)
                            <figure><a href="{{ $img($pic) }}" target="_blank"><img src="{{ $img($pic) }}" alt="{{ $title }}" loading="lazy" class="rounded-lg border border-slate-200 shadow-sm w-full {{ str_starts_with($pic, 'hp-') ? 'max-w-[240px] mx-auto' : '' }}"></a>
                                <figcaption class="text-xs text-slate-500 mt-1 {{ str_starts_with($pic, 'hp-') ? 'text-center' : '' }}">Contoh tampilan (data contoh). Klik untuk memperbesar.</figcaption></figure>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</x-layout>
