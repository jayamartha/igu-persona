@php
    // Semua angka grafik di halaman ini diambil dari DATA DEMO FIKTIF (Grup Arunika, per 25 Nov 2026),
    // ditulis tetap di sini agar halaman publik tidak pernah menampilkan data perusahaan sungguhan.
    $pts = [
        ['Arunika Mode', 'Department store & fashion', 'bg-brand-600', ['PKWT' => 37, 'PKWTT' => 14, 'Harian' => 12, 'Magang' => 2], 5, 3984, 97.0, 337],
        ['Arunika Aktif', 'Ritel olahraga', 'bg-accent-500', ['PKWT' => 27, 'PKWTT' => 10, 'Harian' => 9, 'Magang' => 1], 4, 2838, 97.2, 243],
        ['Arunika Kafe', 'Kafe & restoran', 'bg-sky-600', ['PKWT' => 26, 'PKWTT' => 14, 'Harian' => 9, 'Magang' => 2], 5, 3224, 97.1, 270],
    ];
    $catColor = ['PKWT' => 'bg-brand-600', 'PKWTT' => 'bg-slate-400', 'Harian' => 'bg-accent-500', 'Magang' => 'bg-sky-500'];
    $months = ['Nov', 'Des', 'Jan', 'Feb', 'Mar', 'Apr'];
    $ending = [[3, 5, 3, 13, 4, 4], [3, 4, 0, 10, 6, 1], [3, 5, 0, 9, 5, 2]];
    $findings = [['PAT 03', 'Unsur, tanda tangan & pencatatan kontrak belum lengkap', 17], ['PAT 06', 'Kontrak sudah berakhir, belum diperiksa', 6],
        ['PAT 01', 'Rangkaian PKWT melewati 5 tahun', 3], ['PAT 02', 'Klausul masa percobaan pada PKWT', 2], ['DW 05', 'Pekerja harian ≥ 21 hari, 3 bulan berturut-turut', 1]];

    $problems = [
        ['building', 'Banyak PT, banyak cara kerja', 'Tiap perusahaan dalam grup punya Excel, format nomor, dan aturan sendiri. Direksi sulit melihat kondisi SDM grup secara utuh.'],
        ['map', 'Karyawan tersebar di banyak lokasi', 'Gerai, gudang, dapur pusat, dan kantor di beberapa kota. Absensi dari mesin dan kertas yang berbeda di tiap lokasi.'],
        ['clock', 'Ratusan kontrak harus dipantau', 'Sebagian besar staf lapangan berstatus kontrak. Perpanjangan sering baru disadari setelah tanggalnya lewat.'],
        ['warn', 'Risiko hukum tidak terlihat', 'PKWT lebih dari 5 tahun, klausul masa percobaan, dan pekerja harian ≥ 21 hari tidak terpantau sampai menjadi masalah.'],
        ['money', 'Payroll per PT dihitung ulang manual', 'Upah minimum, tarif JKK, BPJS, PPh 21, dan insentif berbeda per PT, direkap ulang setiap bulan dengan spreadsheet.'],
        ['shield', 'Bukti sulit saat audit', 'Persetujuan lewat chat, berkas tanpa versi, data pribadi tersimpan terbuka, dan tidak ada catatan siapa membuka apa.'],
    ];
    $causes = [
        ['Data hidup di banyak tempat', 'Excel per PT dan per departemen, folder PDF, buku absen, mesin fingerprint per lokasi, dan file payroll terpisah. Tidak ada satu sumber kebenaran.'],
        ['Struktur grup tidak tercermin di sistem', 'Aplikasi yang ada hanya mengenal satu perusahaan, sehingga HR grup harus menggabungkan laporan setiap PT secara manual.'],
        ['Pengingat bergantung pada ingatan', 'Tidak ada alarm otomatis untuk kontrak yang akan berakhir, batas 5 tahun PKWT, atau batas 21 hari kerja harian.'],
        ['Lokasi absen tidak diverifikasi', 'Absen dari ponsel atau titip absen tidak bisa dicocokkan dengan lokasi kerja sebenarnya di setiap gerai atau gudang.'],
        ['Aturan berubah, proses tertinggal', 'PP 35/2021, Putusan MK 168/2023, tarif BPJS, dan PPh 21 TER terus diperbarui. Pengecekan manual mudah tertinggal.'],
        ['Persetujuan dan akses tidak tercatat', 'Persetujuan kontrak, cuti, dan payroll tidak terdokumentasi, dan siapa pun yang memegang file bisa melihat NIK serta rekening (UU 27/2022 PDP).'],
    ];
    $answers = [
        ['Banyak PT, banyak cara kerja', 'Satu aplikasi untuk seluruh grup. Tiap PT punya departemen, lokasi, awalan nomor, kode kontrak, UMK, dan tarif JKK sendiri. HR grup melihat semua PT, HR unit hanya PT-nya.'],
        ['Karyawan di banyak lokasi', 'Absen GPS dari ponsel terhadap jadwal shift. Setiap lokasi punya titik dan radius geofence sendiri; absen di luar radius langsung ditandai.'],
        ['Ratusan kontrak', 'Rangkaian kontrak, addendum, dan pengingat otomatis H-90, 60, 30, 14, 7 ke HR dan atasan, dengan nomor kontrak otomatis per PT.'],
        ['Risiko hukum', 'Pemeriksaan aturan harian: batas 5 tahun PKWT, larangan masa percobaan, kelengkapan pencatatan, dan 21 hari kerja harian.'],
        ['Payroll per PT', 'Payroll per PT dihitung dari kehadiran dan lembur: BPJS dengan tarif JKK PT, PPh 21 TER, insentif, slip digital, dan persetujuan berjenjang.'],
        ['Bukti & data pribadi', 'Berkas berversi dengan sidik jari SHA-256, persetujuan dengan snapshot isi, NIK/rekening terenkripsi, dan jejak audit setiap akses.'],
    ];
    $shots = [
        ['landing-beranda.jpg', 'Beranda HR grup', 'Ringkasan seluruh PT: kontrak yang akan berakhir, persetujuan, temuan, dan kehadiran hari ini. Pemilih PT di bagian atas.'],
        ['landing-organisasi.jpg', 'Organisasi multi-PT', 'Daftar PT dalam grup, lokasi kerja dengan radius geofence masing-masing, dan departemen per PT.'],
        ['landing-personel.jpg', 'Direktori personel', 'Kategori, lokasi, akhir kontrak, dan kelengkapan dokumen setiap karyawan.'],
        ['landing-kontrak.jpg', 'Kontrak & persetujuan', 'Rangkaian kontrak dengan status bukti, pencatatan, dan alur persetujuan HOD → Legal → Direksi.'],
        ['landing-rekap.jpg', 'Rekap kehadiran', 'Rekap bulanan untuk cut-off payroll: hadir, terlambat, sakit, cuti, dan absen di luar geofence.'],
        ['landing-payroll.jpg', 'Payroll per PT', 'Gaji, BPJS, PPh 21, dan insentif dihitung otomatis per PT, lalu diajukan untuk persetujuan.'],
    ];
    $steps = [
        ['Minggu 1', 'Persiapan', 'Kick-off & struktur grup', 'Menentukan tim proyek, mendaftarkan setiap PT beserta lokasi kerja dan geofence, peran pengguna, dan alur persetujuan.', 'Struktur grup & akun pengguna', 1, 1],
        ['Minggu 1–2', 'Migrasi data', 'Impor data per PT', 'Excel karyawan dan arsip PDF kontrak diimpor ke PT masing-masing. Data tidak lengkap masuk antrean koreksi, tidak ditebak sistem.', 'Laporan kualitas data per baris', 1, 2],
        ['Minggu 2–3', 'Konfigurasi', 'Verifikasi parameter', 'HR melengkapi data; Finance memverifikasi UMK, tarif JKK, BPJS, dan PPh 21 per PT; shift dan template surat diatur.', 'Parameter disetujui & terdokumentasi', 2, 2],
        ['Minggu 3', 'Pelatihan', 'Pelatihan per peran', 'Sesi untuk HR grup, HR unit, kepala gerai/departemen, Finance, Legal, dan karyawan (absen dari ponsel).', 'Pengguna siap mengoperasikan', 3, 1],
        ['Minggu 4–5', 'Uji paralel', 'Uji coba berdampingan', 'Absen dan payroll satu periode dijalankan paralel dengan cara lama di PT percontohan, lalu hasilnya dibandingkan.', 'Selisih nol & berita acara uji', 4, 2],
        ['Minggu 6+', 'Go-live', 'Operasional bertahap', 'PERSONA menjadi sistem utama, PT demi PT. Evaluasi berkala, pembaruan aturan, dan dukungan teknis berkelanjutan.', 'Seluruh PT berjalan di PERSONA', 6, 1],
    ];
    $roleInfo = [
        'hr' => ['HR', 'Kelola personel, kontrak, jadwal, dokumen, dan kepatuhan.'],
        'owner' => ['Direksi', 'Pantau ringkasan grup, laporan, dan setujui kontrak serta payroll.'],
        'finance' => ['Finance', 'Hitung payroll, BPJS, PPh 21, reimbursement, dan pembayaran.'],
        'hod' => ['Kepala departemen', 'Setujui cuti, lembur, dan pantau kehadiran timnya.'],
        'legal' => ['Legal / Compliance', 'Tinjau kontrak, temuan kepatuhan, dan pustaka peraturan.'],
        'admin' => ['Administrator', 'Atur pengguna, peran, impor data, dan pengaturan sistem.'],
        'personel' => ['Karyawan (ponsel)', 'Absen GPS, ajukan cuti/lembur, dan lihat slip gaji.'],
    ];
    $accountInfo = [
        'hod.gudang' => ['Kepala gudang', 'Pantau tim gudang & distribusi, setujui cuti/lembur, dan verifikasi hari kerja pekerja harian.'],
        'harian' => ['Pekerja harian (ponsel)', 'Absen harian, lihat riwayat hari kerja, dan upah yang sudah dibayar.'],
    ];
    $infoFor = function ($u) use ($roleInfo, $accountInfo) {
        foreach ($accountInfo as $prefix => $info) {
            if (str_starts_with($u->email, $prefix.'.')) {
                return $info;
            }
        }

        return $roleInfo[$u->role] ?? [$u->role, ''];
    };
    $totalPeople = collect($pts)->sum(fn ($p) => array_sum($p[3]));
    $nonPermanent = collect($pts)->sum(fn ($p) => $p[3]['PKWT'] + $p[3]['Harian'] + $p[3]['Magang']);
    $maxEnd = max(array_map(fn ($i) => $ending[0][$i] + $ending[1][$i] + $ending[2][$i], range(0, 5)));
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PERSONA · Sistem HR untuk Grup Usaha Multi-Perusahaan</title>
    <meta name="description" content="PERSONA menyatukan data karyawan, kontrak, absensi GPS, dan payroll seluruh perusahaan dalam satu grup usaha: patuh aturan dan siap diaudit.">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|cormorant-garamond:600,700&display=swap" rel="stylesheet">
    <meta name="theme-color" content="#006632">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-800 antialiased">

<header class="sticky top-0 z-30 bg-slate-50/95 backdrop-blur text-slate-800">
    <div class="max-w-6xl mx-auto px-5 h-16 flex items-center gap-6">
        <a href="#" class="flex items-center gap-3">
            <span class="grid place-items-center w-9 h-9 rounded-lg bg-accent-500 font-bold text-brand-900">P</span>
            <span><span class="block font-serif text-xl font-bold tracking-wide leading-none text-brand-900">PERSONA</span><span class="block text-[11px] text-slate-500 leading-tight">Sistem HR grup usaha</span></span>
        </a>
        <nav class="hidden md:flex items-center gap-5 text-sm font-semibold text-slate-600 flex-1 justify-center">
            <a href="#masalah" class="hover:text-brand-600">Masalah</a>
            <a href="#penyebab" class="hover:text-brand-600">Penyebab</a>
            <a href="#solusi" class="hover:text-brand-600">Solusi</a>
            <a href="#tampilan" class="hover:text-brand-600">Tampilan</a>
            <a href="#implementasi" class="hover:text-brand-600">Implementasi</a>
            @if($demo->count())<a href="#demo" class="hover:text-brand-600">Akun demo</a>@endif
        </nav>
        <a href="{{ route('login') }}" class="ml-auto md:ml-0 inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold bg-brand-600 text-white hover:bg-brand-700" style="box-shadow: inset 0 -2px 0 #b8862b">Masuk</a>
    </div>
    <div class="pita"></div>
</header>

{{-- HERO --}}
<section class="bg-brand-900 text-white overflow-hidden">
    <div class="max-w-6xl mx-auto px-5 pt-14 pb-0 lg:pt-20 grid lg:grid-cols-2 gap-10 items-center">
        <div class="pb-10 lg:pb-24">
            <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs text-slate-200">Satu grup · banyak perusahaan · banyak lokasi</span>
            <h1 class="mt-5 text-4xl lg:text-6xl leading-[1.05] text-white">Satu sistem HR untuk <span class="text-accent-400 italic">seluruh perusahaan dalam grup Anda.</span></h1>
            <p class="mt-5 text-slate-300 text-lg leading-relaxed">Data karyawan, kontrak, absensi GPS per lokasi, dan payroll setiap PT dalam satu aplikasi. HR grup melihat semuanya; HR unit fokus pada PT-nya sendiri.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ $demo->count() ? '#demo' : route('login') }}" class="inline-flex items-center gap-2 rounded-lg px-5 py-3 font-semibold bg-accent-500 text-brand-900 hover:brightness-105">Coba akun demo</a>
                <a href="#solusi" class="inline-flex items-center gap-2 rounded-lg px-5 py-3 font-semibold border border-white/30 hover:bg-white/10">Lihat solusinya</a>
            </div>
            <div class="mt-8 flex flex-wrap gap-2 text-xs text-slate-300">
                @foreach(['Multi-PT', 'Geofence per lokasi', 'Kontrak & dokumen', 'Pekerja harian', 'Payroll & PPh 21', 'Kepatuhan', 'Aplikasi ponsel'] as $t)
                    <span class="rounded-full border border-white/15 px-3 py-1">{{ $t }}</span>
                @endforeach
            </div>
        </div>
        <div class="relative lg:self-end">
            <div class="rounded-t-xl bg-white/10 p-2 pb-0 shadow-2xl">
                <div class="flex gap-1.5 px-2 py-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-400"></span><span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span><span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span></div>
                <img src="{{ asset('img/landing-beranda.jpg') }}" alt="Beranda HR grup di PERSONA (data demo fiktif)" class="rounded-t-lg w-full">
            </div>
        </div>
    </div>
</section>

{{-- MASALAH --}}
<section id="masalah" class="py-20 bg-slate-50 scroll-mt-16">
    <div class="max-w-6xl mx-auto px-5">
        <div class="max-w-2xl">
            <div class="text-xs font-semibold uppercase tracking-[.12em] text-accent-500">01 · Masalah yang dihadapi grup usaha</div>
            <h2 class="mt-2 text-4xl leading-tight">Makin banyak perusahaan dan lokasi, makin besar risiko yang tidak terlihat.</h2>
        </div>
        <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($problems as [$icon, $t, $d])
                <div class="card p-6">
                    <span class="grid place-items-center w-11 h-11 rounded-lg bg-rose-50 text-rose-600"><x-icon :name="$icon" class="w-5 h-5"/></span>
                    <h3 class="mt-4 text-xl">{{ $t }}</h3>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">{{ $d }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-10 grid lg:grid-cols-2 gap-6">
            {{-- Grafik 1: komposisi status --}}
            <div class="card p-6">
                <h3 class="text-xl">Komposisi status karyawan per PT</h3>
                <p class="text-sm text-slate-500">{{ round($nonPermanent / $totalPeople * 100) }}% dari {{ $totalPeople }} orang berstatus kontrak, harian, atau magang: semuanya punya tanggal akhir yang harus dipantau.</p>
                <div class="mt-5 space-y-4">
                    @foreach($pts as [$name, $kind, $c, $cats])
                        @php($tot = array_sum($cats))
                        <div>
                            <div class="flex justify-between text-sm"><span class="font-medium text-slate-800">{{ $name }} <span class="text-slate-400 font-normal">· {{ $kind }}</span></span><span class="text-slate-500">{{ $tot }} orang</span></div>
                            <div class="mt-1.5 flex h-7 rounded-md overflow-hidden text-[11px] font-semibold text-white">
                                @foreach($cats as $k => $v)
                                    <div class="{{ $catColor[$k] }} grid place-items-center" style="width: {{ $v / $tot * 100 }}%" title="{{ $k }}: {{ $v }}">{{ $v / $tot >= .08 ? $v : '' }}</div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4 flex flex-wrap gap-4 text-xs text-slate-600">
                    @foreach($catColor as $k => $c)<span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm {{ $c }}"></span>{{ $k }}</span>@endforeach
                </div>
            </div>
            {{-- Grafik 2: kontrak berakhir --}}
            <div class="card p-6">
                <h3 class="text-xl">Kontrak yang berakhir, 6 bulan ke depan</h3>
                <p class="text-sm text-slate-500">Tanpa pengingat otomatis, puncak seperti Februari mudah terlewat oleh HR yang menangani beberapa PT sekaligus.</p>
                <div class="mt-5 h-52 flex items-end gap-3 border-b border-slate-200 pb-0">
                    @foreach($months as $i => $m)
                        @php($sum = $ending[0][$i] + $ending[1][$i] + $ending[2][$i])
                        <div class="flex-1 flex flex-col items-center justify-end h-full">
                            <span class="text-xs font-semibold text-slate-700 mb-1">{{ $sum }}</span>
                            <div class="w-full max-w-[44px] flex flex-col-reverse rounded-t-md overflow-hidden" style="height: {{ $sum / $maxEnd * 85 }}%">
                                @foreach($pts as $k => $pt)<div class="{{ $pt[2] }}" style="height: {{ $sum ? $ending[$k][$i] / $sum * 100 : 0 }}%" title="{{ $pt[0] }}: {{ $ending[$k][$i] }}"></div>@endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="flex gap-3 mt-1.5">@foreach($months as $m)<span class="flex-1 text-center text-xs text-slate-500">{{ $m }}</span>@endforeach</div>
                <div class="mt-4 flex flex-wrap gap-4 text-xs text-slate-600">
                    @foreach($pts as $pt)<span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm {{ $pt[2] }}"></span>{{ $pt[0] }}</span>@endforeach
                </div>
            </div>
        </div>
        <p class="mt-3 text-xs text-slate-400">Grafik memakai data demo fiktif "Grup Arunika" (3 PT ritel, per 25 November 2026). Angka di perusahaan Anda akan berbeda.</p>
    </div>
</section>

{{-- PENYEBAB --}}
<section id="penyebab" class="py-20 scroll-mt-16">
    <div class="max-w-6xl mx-auto px-5 grid lg:grid-cols-3 gap-10">
        <div>
            <div class="text-xs font-semibold uppercase tracking-[.12em] text-accent-500">02 · Mengapa masalah ini terjadi</div>
            <h2 class="mt-2 text-4xl leading-tight">Akar masalahnya bukan pada orangnya, tetapi pada cara data dikelola.</h2>
            <p class="mt-4 text-slate-600 leading-relaxed">Tim HR umumnya bekerja keras dengan alat seadanya. Ketika setiap PT dan setiap lokasi menyimpan data dengan caranya sendiri, kesalahan kecil menumpuk menjadi risiko besar bagi grup.</p>
            <div class="mt-6 rounded-xl bg-brand-900 text-white p-6">
                <div class="text-sm font-semibold text-accent-500">Dampaknya bagi grup</div>
                <ul class="mt-3 space-y-2 text-sm text-slate-200">
                    <li>• <b class="text-white">Risiko hukum:</b> PKWT atau pekerja harian berpotensi menjadi PKWTT demi hukum.</li>
                    <li>• <b class="text-white">Biaya tak terduga:</b> kompensasi, selisih upah, dan denda keterlambatan.</li>
                    <li>• <b class="text-white">Laporan grup lambat:</b> menunggu rekap dari setiap PT.</li>
                    <li>• <b class="text-white">Sulit diaudit:</b> bukti kontrak, persetujuan, dan pembayaran tidak lengkap.</li>
                </ul>
            </div>
        </div>
        <div class="lg:col-span-2 grid sm:grid-cols-2 gap-5">
            @foreach($causes as $i => [$t, $d])
                <div class="rounded-xl border border-slate-200 p-6">
                    <span class="grid place-items-center w-9 h-9 rounded-full bg-brand-600 text-white font-bold text-sm">{{ $i + 1 }}</span>
                    <h3 class="mt-3 text-xl">{{ $t }}</h3>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">{{ $d }}</p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Diagram: sebelum vs sesudah --}}
    <div class="max-w-6xl mx-auto px-5 mt-14 grid lg:grid-cols-2 gap-6">
        <div class="rounded-xl border border-rose-200 bg-rose-50/50 p-6">
            <div class="text-sm font-semibold text-rose-700">Sebelum: data terpecah per PT dan per lokasi</div>
            <div class="mt-5 grid grid-cols-3 gap-3 text-xs">
                @foreach(['PT A', 'PT B', 'PT C'] as $pt)
                    <div class="rounded-lg bg-white border border-rose-100 p-3 space-y-1.5">
                        <div class="font-semibold text-slate-800">{{ $pt }}</div>
                        @foreach(['Excel karyawan', 'Folder PDF kontrak', 'Mesin absen per lokasi', 'Spreadsheet payroll', 'Persetujuan via chat'] as $src)
                            <div class="rounded bg-rose-100/70 text-rose-800 px-2 py-1">{{ $src }}</div>
                        @endforeach
                    </div>
                @endforeach
            </div>
            <p class="mt-4 text-sm text-slate-600">15 sumber data terpisah untuk 3 PT. HR grup menggabungkannya secara manual setiap bulan.</p>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-6">
            <div class="text-sm font-semibold text-emerald-700">Sesudah: satu sumber data untuk seluruh grup</div>
            <div class="mt-5 flex flex-col items-center gap-3 text-xs">
                <div class="flex gap-3">@foreach(['PT A', 'PT B', 'PT C'] as $pt)<div class="rounded-lg bg-white border border-emerald-100 px-4 py-2 font-semibold text-slate-800">{{ $pt }}</div>@endforeach</div>
                <div class="text-emerald-600 text-lg leading-none">↓ ↓ ↓</div>
                <div class="rounded-xl bg-brand-900 text-white px-6 py-4 text-center w-full max-w-sm">
                    <div class="font-serif text-2xl font-bold text-accent-400">PERSONA</div>
                    <div class="mt-1 text-slate-300">Personel · Kontrak · Absen GPS · Payroll · Kepatuhan · Audit</div>
                </div>
                <div class="text-emerald-600 text-lg leading-none">↓</div>
                <div class="flex flex-wrap justify-center gap-2">@foreach(['HR grup: semua PT', 'HR unit: PT sendiri', 'Direksi: ringkasan grup', 'Karyawan: ponsel'] as $v)<span class="rounded-full bg-white border border-emerald-100 px-3 py-1 text-slate-700">{{ $v }}</span>@endforeach</div>
            </div>
            <p class="mt-4 text-sm text-slate-600">Data dimasukkan sekali di PT asalnya, langsung terlihat di tingkat grup sesuai hak akses.</p>
        </div>
    </div>
</section>

{{-- SOLUSI --}}
<section id="solusi" class="py-20 bg-slate-50 scroll-mt-16">
    <div class="max-w-6xl mx-auto px-5">
        <div class="max-w-2xl">
            <div class="text-xs font-semibold uppercase tracking-[.12em] text-accent-500">03 · Solusi PERSONA</div>
            <h2 class="mt-2 text-4xl leading-tight">Satu sumber data, aturan yang berjalan otomatis, dan bukti yang selalu siap.</h2>
        </div>
        <div class="mt-10 card overflow-hidden">
            <table class="w-full text-sm">
                <thead><tr class="bg-brand-900 text-white text-left"><th class="px-5 py-3 w-1/3 font-semibold">Masalah</th><th class="px-5 py-3 font-semibold">Jawaban PERSONA</th></tr></thead>
                <tbody>
                    @foreach($answers as [$m, $a])
                        <tr class="border-t border-slate-100"><td class="px-5 py-3.5 font-medium text-slate-900 align-top">{{ $m }}</td><td class="px-5 py-3.5 text-slate-600">{{ $a }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-10 grid lg:grid-cols-2 gap-6">
            {{-- Grafik 3: geofence --}}
            <div class="card p-6">
                <h3 class="text-xl">Absen GPS terverifikasi per lokasi</h3>
                <p class="text-sm text-slate-500">Setiap PT memakai titik dan radius lokasinya sendiri. Absen di luar radius langsung ditandai untuk diperiksa.</p>
                <div class="mt-5 space-y-5">
                    @foreach($pts as [$name, $kind, $c, $cats, $locs, $att, $geo, $late])
                        <div>
                            <div class="flex justify-between text-sm"><span class="font-medium text-slate-800">{{ $name }}</span><span class="text-slate-500">{{ $locs }} lokasi · {{ number_format($att, 0, ',', '.') }} absen</span></div>
                            <div class="mt-1.5 h-6 rounded-md bg-rose-200 overflow-hidden flex">
                                <div class="{{ $c }} h-full flex items-center justify-end pr-2 text-[11px] font-semibold text-white" style="width: {{ $geo }}%">{{ number_format($geo, 1, ',', '.') }}% dalam radius</div>
                            </div>
                            <div class="mt-1 text-xs text-slate-500">{{ number_format($late, 0, ',', '.') }} kali terlambat tercatat otomatis terhadap jadwal shift</div>
                        </div>
                    @endforeach
                </div>
            </div>
            {{-- Grafik 4: temuan kepatuhan --}}
            <div class="card p-6">
                <h3 class="text-xl">Temuan kepatuhan yang ditemukan otomatis</h3>
                <p class="text-sm text-slate-500">Mesin aturan memeriksa seluruh kontrak setiap hari dan membuat temuan lengkap dengan dasar hukum, risiko, dan penanggung jawab.</p>
                @php($maxF = max(array_column($findings, 2)))
                <div class="mt-5 space-y-3.5">
                    @foreach($findings as [$code, $label, $n])
                        <div class="grid grid-cols-[64px_1fr_28px] items-center gap-3 text-sm">
                            <span class="font-mono text-xs text-slate-500">{{ $code }}</span>
                            <div>
                                <div class="text-slate-700 text-xs mb-1">{{ $label }}</div>
                                <div class="h-3 rounded-full bg-slate-100"><div class="h-3 rounded-full {{ in_array($code, ['PAT 01', 'DW 05']) ? 'bg-rose-500' : 'bg-accent-500' }}" style="width: {{ max(4, $n / $maxF * 100) }}%"></div></div>
                            </div>
                            <span class="font-semibold text-slate-800 text-right">{{ $n }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4 text-xs text-slate-500"><span class="inline-block w-3 h-3 rounded-full bg-rose-500 align-middle"></span> risiko tinggi: berpotensi menjadi PKWTT demi hukum</div>
            </div>
        </div>
        <p class="mt-3 text-xs text-slate-400">Grafik memakai data demo fiktif "Grup Arunika". Persentase absen di dalam radius adalah hasil simulasi data demo.</p>
    </div>
</section>

{{-- TAMPILAN --}}
<section id="tampilan" class="py-20 scroll-mt-16">
    <div class="max-w-6xl mx-auto px-5">
        <div class="max-w-2xl">
            <div class="text-xs font-semibold uppercase tracking-[.12em] text-accent-500">Tangkapan layar</div>
            <h2 class="mt-2 text-4xl leading-tight">Seperti inilah PERSONA dipakai sehari-hari.</h2>
            <p class="mt-4 text-slate-600 leading-relaxed">Semua tangkapan layar memakai data demo fiktif. Nama perusahaan, gerai, dan karyawan bukan data sungguhan.</p>
        </div>
        <div class="mt-10 grid md:grid-cols-2 gap-6">
            @foreach($shots as [$img, $t, $d])
                <figure class="card overflow-hidden">
                    <img src="{{ asset('img/'.$img) }}" alt="{{ $t }} (data demo fiktif)" loading="lazy" class="w-full border-b border-slate-100">
                    <figcaption class="px-5 py-3"><div class="font-semibold text-slate-900">{{ $t }}</div><div class="text-sm text-slate-600">{{ $d }}</div></figcaption>
                </figure>
            @endforeach
        </div>
        <div class="mt-6 card p-6 grid md:grid-cols-[260px_1fr] gap-8 items-center">
            <img src="{{ asset('img/landing-ponsel.jpg') }}" alt="Aplikasi ponsel karyawan (data demo fiktif)" loading="lazy" class="rounded-2xl border-8 border-slate-900 w-full max-w-[260px] mx-auto">
            <div>
                <div class="text-xs font-semibold uppercase tracking-[.12em] text-accent-500">Aplikasi ponsel karyawan</div>
                <h3 class="mt-2 text-3xl">Absen dari gerai, langsung terverifikasi.</h3>
                <p class="mt-3 text-slate-600 leading-relaxed">Karyawan absen masuk dan pulang dengan GPS terhadap jadwal shiftnya. PERSONA memeriksa jarak ke lokasi kerja milik PT-nya. Dari ponsel yang sama karyawan mengajukan cuti, lembur, koreksi absen, dan melihat slip gaji.</p>
                <ul class="mt-4 grid sm:grid-cols-2 gap-2 text-sm text-slate-700">
                    @foreach(['Absen GPS & geofence', 'Jadwal shift pribadi', 'Pengajuan cuti & lembur', 'Slip gaji digital', 'Izin tugas luar', 'Dapat dipasang di layar utama'] as $f)
                        <li class="flex items-center gap-2"><x-icon name="check" class="w-4 h-4 text-brand-600"/> {{ $f }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>

{{-- IMPLEMENTASI --}}
<section id="implementasi" class="py-20 bg-slate-50 scroll-mt-16">
    <div class="max-w-6xl mx-auto px-5">
        <div class="max-w-2xl">
            <div class="text-xs font-semibold uppercase tracking-[.12em] text-accent-500">04 · Langkah implementasi</div>
            <h2 class="mt-2 text-4xl leading-tight">Berjalan dalam ±6 minggu, PT demi PT, dan terdampingi.</h2>
            <p class="mt-4 text-slate-600 leading-relaxed">Implementasi dimulai dari satu PT percontohan, lalu diperluas ke PT lain dalam grup. Durasi menyesuaikan jumlah PT, karyawan, dan kesiapan data.</p>
        </div>

        {{-- Grafik 5: linimasa --}}
        <div class="mt-10 card p-6 overflow-x-auto">
            <div class="min-w-[640px]">
                <div class="grid grid-cols-[180px_repeat(6,1fr)] text-xs text-slate-500 border-b border-slate-200 pb-2">
                    <span></span>@foreach(range(1, 6) as $w)<span class="text-center">Minggu {{ $w }}{{ $w === 6 ? '+' : '' }}</span>@endforeach
                </div>
                @foreach($steps as $i => [$when, $phase, $t, $d, $out, $start, $len])
                    <div class="grid grid-cols-[180px_repeat(6,1fr)] items-center py-2 border-b border-slate-100 last:border-0">
                        <span class="text-sm font-medium text-slate-800">{{ $i + 1 }}. {{ $phase }}</span>
                        <div class="h-7 rounded-md {{ $i === 5 ? 'bg-accent-500 text-brand-900' : 'bg-brand-600 text-white' }} text-[11px] font-semibold flex items-center px-2 truncate" style="grid-column: {{ $start + 1 }} / span {{ $len }}">{{ $t }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <ol class="mt-8 grid lg:grid-cols-3 gap-5">
            @foreach($steps as $i => [$when, $phase, $t, $d, $out])
                <li class="rounded-xl border border-slate-200 bg-white p-6 flex flex-col">
                    <div class="flex items-center gap-3">
                        <span class="grid place-items-center w-10 h-10 rounded-full bg-brand-900 text-accent-500 font-bold">{{ $i + 1 }}</span>
                        <div><div class="text-xs text-slate-500">{{ $when }}</div><div class="text-sm font-semibold text-brand-600">{{ $phase }}</div></div>
                    </div>
                    <h3 class="mt-4 text-xl">{{ $t }}</h3>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed flex-1">{{ $d }}</p>
                    <div class="mt-4 rounded-lg bg-emerald-50 text-emerald-800 text-xs px-3 py-2"><b>Hasil:</b> {{ $out }}</div>
                </li>
            @endforeach
        </ol>
        <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-5 gap-4 text-sm">
            @foreach([['HR grup', 'Menetapkan standar dan memantau semua PT.'], ['HR unit', 'Pemilik data personel, kontrak, dan jadwal PT-nya.'], ['Finance', 'Verifikasi UMK, JKK, BPJS, PPh 21, dan payroll.'], ['Kepala gerai/departemen', 'Persetujuan cuti, lembur, dan kehadiran tim.'], ['Tim rucisoft.id', 'Instalasi, migrasi, pelatihan, dan dukungan.']] as [$r, $d])
                <div class="rounded-lg bg-white border border-slate-200 px-4 py-3"><div class="font-semibold text-slate-900">{{ $r }}</div><div class="text-slate-600">{{ $d }}</div></div>
            @endforeach
        </div>
    </div>
</section>

{{-- DEMO --}}
<section id="demo" class="py-20 bg-brand-900 text-white scroll-mt-16">
    <div class="max-w-6xl mx-auto px-5">
        <div class="grid lg:grid-cols-3 gap-10 items-start">
            <div>
                <div class="text-sm font-semibold text-accent-500">Coba sekarang</div>
                <h2 class="mt-2 text-4xl leading-tight text-white">Masuk dengan akun demo, tanpa mendaftar.</h2>
                <p class="mt-4 text-slate-300 leading-relaxed">Demo berisi grup usaha fiktif dengan tiga PT dan satu vendor. Coba akun tingkat grup untuk melihat semua PT, lalu akun HR unit untuk melihat bahwa datanya terbatas pada PT sendiri.</p>
                <a href="{{ route('login') }}" class="mt-6 inline-flex items-center gap-2 rounded-lg px-5 py-3 font-semibold border border-white/30 hover:bg-white/10">Masuk dengan akun sendiri</a>
            </div>
            <div class="lg:col-span-2">
                @if($demo->count())
                    @foreach($demo->groupBy(fn ($u) => $u->employer?->name ?? 'Tingkat grup · melihat semua PT') as $grp => $accs)
                        <div class="text-xs font-semibold uppercase tracking-wider text-accent-400 {{ $loop->first ? '' : 'mt-6' }} mb-2">{{ $grp }}</div>
                        <div class="grid sm:grid-cols-2 gap-3">
                            @foreach($accs as $d) @php([$label, $desc] = $infoFor($d))
                                <form method="post" action="{{ route('login') }}" class="rounded-xl bg-white text-slate-800 p-4 flex flex-col">@csrf
                                    <input type="hidden" name="email" value="{{ $d->email }}"><input type="hidden" name="password" value="password">
                                    <div class="font-serif text-lg font-bold text-brand-900">{{ $label }}</div>
                                    <p class="mt-0.5 text-xs text-slate-600 flex-1">{{ $desc }}</p>
                                    <div class="mt-2 flex items-end justify-between gap-2">
                                        <dl class="text-[11px] leading-snug text-slate-500 min-w-0">
                                            <div class="truncate"><dt class="inline">Login:</dt> <dd class="inline"><code class="text-slate-700">{{ $d->email }}</code></dd></div>
                                            <div><dt class="inline">Sandi:</dt> <dd class="inline"><code class="text-slate-700">password</code></dd></div>
                                        </dl>
                                        <button class="btn-primary btn-sm shrink-0">Masuk →</button>
                                    </div>
                                </form>
                            @endforeach
                        </div>
                    @endforeach
                    <p class="mt-4 text-xs text-slate-400">Kata sandi semua akun demo: <code class="text-slate-200">password</code>. Akun karyawan paling nyaman dibuka dari ponsel.</p>
                @else
                    <div class="rounded-xl bg-white/10 p-6 text-slate-200">Akun demo tidak diaktifkan di server ini. Hubungi administrator untuk mendapatkan akun.</div>
                @endif
            </div>
        </div>
        @if($demo->count())
            <div id="daftar-akun" class="mt-14 scroll-mt-16">
                <h3 class="font-serif text-2xl font-bold text-white">Daftar login per kelompok pengguna</h3>
                <p class="mt-1 text-sm text-slate-300">Setiap akun hanya melihat data sesuai perannya. Akun tingkat grup melihat semua PT, akun PT hanya melihat PT-nya sendiri.</p>
                <div class="mt-5 overflow-x-auto rounded-xl bg-white">
                    <table class="w-full text-sm text-left text-slate-700">
                        <thead class="bg-slate-100 text-xs uppercase tracking-wider text-slate-500">
                            <tr><th class="px-4 py-3">Kelompok pengguna</th><th class="px-4 py-3">Cakupan data</th><th class="px-4 py-3">Login</th><th class="px-4 py-3">Sandi</th><th class="px-4 py-3">Yang bisa dicoba</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($demo as $d) @php([$label, $desc] = $infoFor($d))
                                <tr class="align-top">
                                    <td class="px-4 py-2.5 font-semibold text-brand-900 whitespace-nowrap">{{ $label }}</td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">{{ $d->employer?->short_name ?? $d->employer?->name ?? 'Semua PT (grup)' }}</td>
                                    <td class="px-4 py-2.5"><code class="text-xs">{{ $d->email }}</code></td>
                                    <td class="px-4 py-2.5"><code class="text-xs">password</code></td>
                                    <td class="px-4 py-2.5 text-xs text-slate-600 min-w-[16rem]">{{ $desc }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 text-xs text-slate-400">Semua nama orang dan perusahaan adalah data contoh fiktif. Tanggal "hari ini" pada demo: 25 November 2026.</p>
            </div>
        @endif
    </div>
</section>

<div class="pita-warna"></div>
<footer class="bg-slate-50">
    <div class="max-w-6xl mx-auto px-5 py-6 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
        <span>© {{ date('Y') }} PERSONA · Sistem HR untuk grup usaha multi-perusahaan</span>
        <span>Powered by <a href="https://rucisoft.id" class="font-semibold text-brand-700">rucisoft.id</a></span>
    </div>
</footer>
</body>
</html>
