<x-layout title="Impor data">
    <x-slot:header>Impor data kontrak</x-slot:header>
    <x-slot:sub>Unggah Excel jadwal kontrak (dan ZIP berisi PDF kontrak). Setiap baris disimpan di area staging bersama nilai aslinya, lalu dicocokkan ke personel dan kontrak.</x-slot:sub>

    <div class="grid lg:grid-cols-5 gap-5">
        <form method="post" action="{{ route('impor.store') }}" enctype="multipart/form-data" class="card lg:col-span-2">@csrf
            <div class="card-h"><span class="card-t">Unggah berkas</span></div>
            <div class="card-b space-y-4">
                <div><label class="label">Jenis data</label>
                    <select name="kind" class="input">
                        <option value="pkwt">Kontrak karyawan (PKWT/PKWTT) – format "Kontrak Karyawan 2026"</option>
                        <option value="dw">Daily worker – format "Data Kontrak Daily Worker"</option>
                    </select></div>
                <div><label class="label">PT tujuan</label>
                    <select name="employer_id" class="input"><option value="">Otomatis (PT pertama yang terdaftar)</option>
                        @foreach($employers as $e)<option value="{{ $e->id }}">{{ $e->name }}{{ $e->is_vendor ? ' (penyedia tenaga)' : '' }}</option>@endforeach
                    </select><p class="text-[11px] text-slate-500 mt-1">Personel dan kontrak hasil impor dicatat atas PT ini. Departemen dibuat di PT tersebut (untuk penyedia tenaga: di PT yang dilayani).</p></div>
                <div><label class="label">Berkas Excel (.xlsx) <span class="text-rose-600">*</span></label>
                    <input type="file" name="excel" accept=".xlsx,.xls" class="input" required></div>
                <div><label class="label">ZIP berisi PDF kontrak (opsional)</label>
                    <input type="file" name="pdf_zip" accept=".zip" class="input">
                    <p class="text-xs text-slate-500 mt-1">Nama berkas PDF dicocokkan dengan nama personel di Excel. Maksimal 200 MB.</p></div>
                <button class="btn-primary w-full justify-center"><x-icon name="upload" class="w-4 h-4"/> Impor ke staging</button>
                <p class="text-xs text-slate-500">Berkas yang sama persis (hash SHA-256 identik) tidak akan diimpor dua kali.</p>
            </div>
        </form>

        <div class="card lg:col-span-3">
            <div class="card-h"><span class="card-t">Format kolom yang dikenali</span></div>
            <div class="card-b text-sm space-y-3">
                <div><b>Kontrak karyawan</b> (sheet "2026"): A = No, B = Nama, C = Jabatan, D = Tanggal masuk, E–U = penanda "x" bulan akhir kontrak (Agu 2026 – Des 2027), V = Periode kontrak. Baris judul bagian (mis. "FOOD &amp; BEVERAGE") menentukan departemen; kepala bagian di bagian A&amp;G ditempatkan ke departemen fungsionalnya.</div>
                <div><b>Daily worker</b>: A = No, B = Nama, C = Nomor perjanjian, D = Posisi, E = Tanggal mulai, F = Tanggal selesai, M = Catatan, N = Nama berkas PDF di ZIP.</div>
                <div>Tanggal boleh ditulis "1 Okt 26 – 31 Mar 27", "01/10/2026", atau tanggal Excel. Tanggal yang tidak lengkap <b>tidak ditebak</b>: baris ditandai <span class="b-yellow">perlu koreksi</span> dan masuk antrean koreksi.</div>
                <div>Personel tanpa PDF kontrak masuk kategori <span class="b-gray">Belum ditetapkan</span> sampai HR memverifikasi naskahnya.</div>
            </div>
        </div>
    </div>

    <div class="card mt-5 overflow-x-auto">
        <div class="card-h"><span class="card-t">Riwayat impor</span></div>
        <table class="tbl"><thead><tr><th>Berkas sumber</th><th>Jenis</th><th class="text-right">Baris</th><th class="text-right">Perlu koreksi</th><th>Status</th><th>Waktu</th><th>Oleh</th></tr></thead><tbody>
        @forelse($batches as $b)
            <tr><td><a href="{{ route('impor.show', $b) }}" class="font-medium text-brand-700 hover:underline">{{ $b->source_name }}</a><div class="text-[11px] font-mono text-slate-400">sha256 {{ substr($b->source_sha256, 0, 16) }}…</div></td>
                <td>{{ strtoupper($b->kind) }}</td><td class="text-right">{{ $b->rows_total }}</td>
                <td class="text-right">@if($b->rows_flagged)<span class="b-yellow">{{ $b->rows_flagged }}</span>@else 0 @endif</td>
                <td>{{ str_replace('_', ' ', $b->status) }}</td><td>{{ $b->created_at->format('d/m/Y H:i') }}</td><td>{{ $b->creator?->name ?? 'Sistem' }}</td></tr>
        @empty<tr><td colspan="7" class="text-center text-slate-500 py-6">Belum ada impor.</td></tr>@endforelse
        </tbody></table>
    </div>
</x-layout>
