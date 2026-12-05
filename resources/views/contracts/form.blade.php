<x-layout :title="$parent ? 'Perpanjangan kontrak' : 'Kontrak baru'">
    <x-slot:crumb><a href="{{ route('kontrak.index') }}" class="hover:underline">Kontrak Kerja</a></x-slot:crumb>
    <x-slot:header>{{ $parent ? 'Perpanjangan kontrak '.$parent->person->legal_name : 'Kontrak baru' }}</x-slot:header>
    <x-slot:sub>Validasi otomatis: PAT 01 (batas 5 tahun PKWT), PAT 02 (tanpa masa percobaan PKWT), PAT 05 (PKWTT tanpa tanggal akhir).</x-slot:sub>

    @if($parent)
        <div class="rounded-xl border border-brand-100 bg-brand-50 p-4 mb-4 text-sm">Memperpanjang <b>{{ $parent->number }}</b> ({{ \App\Support\Persona::tgl($parent->start_date) }} – {{ \App\Support\Persona::tgl($parent->end_date) }}). Dokumen baru tidak mereset masa kerja; kontrak sebelumnya tetap tersimpan sebagai riwayat.</div>
    @endif
    @if($pkwtYears !== null)
        <div class="rounded-xl border {{ $pkwtYears >= 4 ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-slate-200 bg-white' }} p-4 mb-4 text-sm">Akumulasi PKWT tercatat untuk personel ini: <b>{{ number_format($pkwtYears, 1, ',', '.') }} tahun</b> (batas paling lama 5 tahun termasuk perpanjangan).</div>
    @endif

    <form method="post" action="{{ route('kontrak.store') }}" class="card">@csrf
        <input type="hidden" name="parent_contract_id" value="{{ $parent?->id }}">
        <div class="card-b grid md:grid-cols-3 gap-4">
            <div class="md:col-span-2"><label class="label">Personel *</label>
                <select name="person_id" class="input" required>@foreach($persons as $p)<option value="{{ $p->id }}" @selected(old('person_id', $person?->id) == $p->id)>{{ $p->legal_name }} · {{ $p->employee_no }} ({{ $p->category }})</option>@endforeach</select></div>
            <div><label class="label">Pemberi kerja *</label><select name="employer_id" class="input">@foreach($employers as $e)<option value="{{ $e->id }}" @selected(old('employer_id', $parent?->employer_id) == $e->id)>{{ $e->name }}</option>@endforeach</select></div>
            <div><label class="label">Jenis hubungan kerja *</label><select name="type" id="ctype" class="input">@foreach(['PKWT' => 'PKWT', 'PKWTT' => 'PKWTT (tetap)', 'HARIAN' => 'Perjanjian harian', 'MAGANG' => 'Magang', 'VENDOR' => 'Tenaga vendor'] as $k => $l)<option value="{{ $k }}" @selected(old('type', $parent?->type ?? $person?->category) === $k)>{{ $l }}</option>@endforeach</select></div>
            <div><label class="label">Nomor kontrak (kosong = otomatis)</label><input name="number" value="{{ old('number') }}" class="input" placeholder="mis. 12/KK/HRD-AHB/XII/2026"></div>
            <div><label class="label">Jabatan / pekerjaan *</label><input name="job_title" value="{{ old('job_title', $parent?->job_title ?? $person?->position?->name) }}" class="input" required></div>
            <div><label class="label">Departemen</label><select name="department_id" class="input"><option value="">—</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id', $parent?->department_id ?? $person?->department_id) == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
            <div><label class="label">Tanggal mulai *</label><input type="date" name="start_date" value="{{ old('start_date', $parent?->end_date?->addDay()->format('Y-m-d')) }}" class="input" required></div>
            <div><label class="label">Tanggal akhir (PKWT/harian)</label><input type="date" name="end_date" value="{{ old('end_date', $parent?->end_date?->addYear()->format('Y-m-d')) }}" class="input"></div>
            <div class="md:col-span-2"><label class="label">Dasar selesainya pekerjaan (bila bukan tanggal)</label><input name="completion_basis" value="{{ old('completion_basis') }}" class="input" placeholder="mis. selesainya proyek renovasi ballroom"></div>
            <div><label class="label">Upah harian min/maks (harian)</label><div class="flex gap-2"><input name="wage_min" class="input" placeholder="125000" value="{{ old('wage_min', $parent?->wage_min) }}"><input name="wage_max" class="input" placeholder="145000" value="{{ old('wage_max', $parent?->wage_max) }}"></div></div>
            <div class="md:col-span-2"><label class="label">Alasan / catatan perubahan</label><input name="reason" class="input" value="{{ old('reason', $parent ? 'Perpanjangan setelah evaluasi HOD' : '') }}"></div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="has_probation_clause" value="1"> Memuat klausul masa percobaan</label>
        </div>
        <div class="px-5 py-4 border-t flex justify-end gap-2"><a href="{{ url()->previous() }}" class="btn-light">Batal</a><button class="btn-primary">Simpan draf</button></div>
    </form>
</x-layout>
