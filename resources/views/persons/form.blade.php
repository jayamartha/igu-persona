<x-layout :title="$p->exists ? 'Ubah personel' : 'Tambah personel'">
    <x-slot:crumb><a href="{{ route('personel.index') }}" class="hover:underline">Personel</a></x-slot:crumb>
    <x-slot:header>{{ $p->exists ? 'Ubah data '.$p->legal_name : 'Tambah personel' }}</x-slot:header>
    <x-slot:sub>Hanya data yang diperlukan. NIK, rekening dan NPWP disimpan terenkripsi; kosongkan untuk tidak mengubah.</x-slot:sub>
    <form method="post" action="{{ $p->exists ? route('personel.update', $p) : route('personel.store') }}" class="space-y-5">
        @csrf @if($p->exists) @method('put') @endif
        @php $f = fn($n, $l, $t = 'text', $extra = '') => '<div><label class="label">'.$l.'</label><input type="'.$t.'" name="'.$n.'" value="'.e(old($n, $t === 'date' ? optional($p->$n)->format('Y-m-d') : (in_array($n, ['nik','bank_account','npwp']) ? '' : $p->$n))).'" class="input" '.$extra.'></div>'; @endphp
        <div class="card"><div class="card-h"><span class="card-t">Identitas & kontak</span></div>
            <div class="card-b grid md:grid-cols-3 gap-4">
                {!! $f('legal_name', 'Nama legal *', 'text', 'required') !!}
                {!! $f('display_name', 'Nama panggilan / di jadwal') !!}
                {!! $f('nik', 'NIK (16 digit)'.($p->nik_last4 ? ' – tersimpan ••••'.$p->nik_last4 : ''), 'text', 'inputmode=numeric maxlength=16') !!}
                <div><label class="label">Jenis kelamin</label><select name="gender" class="input"><option value="">—</option><option value="L" @selected($p->gender === 'L')>Laki-laki</option><option value="P" @selected($p->gender === 'P')>Perempuan</option></select></div>
                {!! $f('birth_place', 'Tempat lahir') !!}
                {!! $f('birth_date', 'Tanggal lahir', 'date') !!}
                {!! $f('religion', 'Agama') !!}
                {!! $f('phone', 'Telepon') !!}
                {!! $f('email', 'Email', 'email') !!}
                <div class="md:col-span-3 grid md:grid-cols-2 gap-4">
                    <div><label class="label">Alamat sesuai KTP</label><textarea name="address" class="input" rows="2">{{ old('address', $p->address) }}</textarea></div>
                    <div><label class="label">Alamat domisili (tempat tinggal saat ini)</label><textarea name="domicile_address" class="input" rows="2" placeholder="Kosongkan bila sama dengan alamat KTP">{{ old('domicile_address', $p->domicile_address) }}</textarea></div>
                </div>
                {!! $f('emergency_name', 'Kontak darurat') !!}
                {!! $f('emergency_relation', 'Hubungan') !!}
                {!! $f('emergency_phone', 'Telepon darurat') !!}
            </div>
        </div>
        <div class="card"><div class="card-h"><span class="card-t">Hubungan kerja & penempatan</span></div>
            <div class="card-b grid md:grid-cols-3 gap-4">
                <div><label class="label">Kategori *</label><select name="category" class="input">@foreach(config('persona.categories') as $k => $l)<option value="{{ $k }}" @selected(old('category', $p->category) === $k)>{{ $l }}</option>@endforeach</select></div>
                <div><label class="label">Status *</label><select name="status" class="input">@foreach(['aktif' => 'Aktif', 'perlu_verifikasi' => 'Perlu verifikasi', 'nonaktif' => 'Nonaktif'] as $k => $l)<option value="{{ $k }}" @selected(old('status', $p->status) === $k)>{{ $l }}</option>@endforeach</select></div>
                <div><label class="label">Pemberi kerja *</label><select name="employer_id" class="input">@foreach($employers as $e)<option value="{{ $e->id }}" @selected(old('employer_id', $p->employer_id) == $e->id)>{{ $e->name }}</option>@endforeach</select></div>
                {!! $f('first_join_date', 'Tanggal masuk pertama', 'date') !!}
                <div><label class="label">Departemen</label><select name="department_id" class="input"><option value="">—</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id', $p->department_id) == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
                <div><label class="label">Jabatan</label><select name="position_id" class="input"><option value="">—</option>@foreach($positions as $po)<option value="{{ $po->id }}" @selected(old('position_id', $p->position_id) == $po->id)>{{ $po->name }} ({{ $po->department?->code }})</option>@endforeach</select></div>
                <div><label class="label">Atasan</label><select name="supervisor_id" class="input"><option value="">—</option>@foreach($supervisors as $s)<option value="{{ $s->id }}" @selected(old('supervisor_id', $p->supervisor_id) == $s->id)>{{ $s->legal_name }}</option>@endforeach</select></div>
                <div><label class="label">Lokasi kerja</label><select name="location_id" class="input"><option value="">—</option>@foreach($locations as $l)<option value="{{ $l->id }}" @selected(old('location_id', $p->location_id) == $l->id)>{{ $l->name }}</option>@endforeach</select></div>
                {!! $f('skills', 'Keterampilan (daily worker)') !!}
                <div><label class="label">Ketersediaan (daily worker)</label><select name="availability" class="input"><option value="">—</option>@foreach(['tersedia','terbatas','tidak_tersedia'] as $a)<option value="{{ $a }}" @selected($p->availability === $a)>{{ str_replace('_',' ',$a) }}</option>@endforeach</select></div>
            </div>
        </div>
        <div class="card"><div class="card-h"><span class="card-t">Administrasi terbatas</span><span class="b-red">terenkripsi</span></div>
            <div class="card-b grid md:grid-cols-3 gap-4">
                {!! $f('bank_name', 'Bank') !!}
                {!! $f('bank_account', 'Nomor rekening') !!}
                {!! $f('npwp', 'NPWP') !!}
                {!! $f('bpjs_tk_no', 'No. BPJS Ketenagakerjaan') !!}
                {!! $f('bpjs_kes_no', 'No. BPJS Kesehatan') !!}
                <div><label class="label">Status PTKP</label><select name="ptkp_status" class="input"><option value="">—</option>@foreach(['TK/0','TK/1','TK/2','TK/3','K/0','K/1','K/2','K/3'] as $s)<option @selected($p->ptkp_status === $s)>{{ $s }}</option>@endforeach</select></div>
            </div>
        </div>
        <div class="flex gap-2 justify-end"><a href="{{ url()->previous() }}" class="btn-light">Batal</a><button class="btn-primary">Simpan</button></div>
    </form>
</x-layout>
