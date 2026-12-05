<form method="post" action="{{ $emp ? route('pt.update', $emp) : route('pt.store') }}" class="mt-3 space-y-3">@csrf @if($emp) @method('PUT') @endif
    <div class="grid grid-cols-3 gap-2">
        <div><label class="label">Kode</label><input name="code" class="input uppercase" required maxlength="20" value="{{ $emp?->code }}" placeholder="AHB"></div>
        <div class="col-span-2"><label class="label">Nama PT / unit</label><input name="name" class="input" required value="{{ $emp?->name }}"></div>
    </div>
    <div class="grid grid-cols-3 gap-2">
        <div><label class="label">Nama singkat</label><input name="short_name" class="input" value="{{ $emp?->short_name }}"></div>
        <div><label class="label">Bentuk</label><input name="legal_form" class="input" value="{{ $emp?->legal_form }}" placeholder="PT / Hotel"></div>
        <div><label class="label">Kota</label><input name="city" class="input" value="{{ $emp?->city }}"></div>
    </div>
    <div><label class="label">Alamat</label><input name="address" class="input" value="{{ $emp?->address }}"></div>
    <div><label class="label">Penanda tangan kontrak</label><input name="signatory" class="input" value="{{ $emp?->signatory }}" placeholder="Nama dan jabatan"></div>
    <div class="grid grid-cols-2 gap-2">
        <div><label class="label">Awalan nomor personel</label><input name="employee_prefix" class="input uppercase" value="{{ $emp?->employee_prefix }}" placeholder="sama dengan kode"></div>
        <div><label class="label">Kode di nomor kontrak</label><input name="contract_code" class="input" value="{{ $emp?->contract_code }}" placeholder="GM-KODE"></div>
    </div>
    <div class="grid grid-cols-2 gap-2">
        <div><label class="label">Tarif JKK (%)</label><input name="jkk_rate" type="number" step="0.01" min="0.1" max="5" class="input" value="{{ $emp?->jkk_rate }}" placeholder="umum"></div>
        <div><label class="label">UMK (Rp)</label><input name="umk" type="number" min="0" class="input" value="{{ $emp?->umk }}"></div>
    </div>
    <div class="grid grid-cols-3 gap-2">
        <div><label class="label">NPWP</label><input name="npwp" class="input" value="{{ $emp?->npwp }}"></div>
        <div><label class="label">No. BPJS TK</label><input name="bpjs_tk_no" class="input" value="{{ $emp?->bpjs_tk_no }}"></div>
        <div><label class="label">No. BPJS Kes</label><input name="bpjs_kes_no" class="input" value="{{ $emp?->bpjs_kes_no }}"></div>
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_vendor" value="0"><input type="checkbox" name="is_vendor" value="1" @checked($emp?->is_vendor)> PT penyedia tenaga (outsourcing / daily worker)</label>
    <div><label class="label">Menyuplai tenaga untuk PT</label><select name="host_employer_id" class="input"><option value="">—</option>
        @foreach($allEmployers->where('is_vendor', false) as $h)@continue($emp && $h->id === $emp->id)<option value="{{ $h->id }}" @selected($emp?->host_employer_id == $h->id)>{{ $h->name }}</option>@endforeach
    </select><p class="text-[11px] text-slate-500 mt-1">Tenaganya ikut terlihat oleh HR PT yang dilayani dan boleh absen di lokasi PT itu.</p></div>
    @if($emp)<label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($emp->is_active)> Aktif</label>@endif
    <p class="text-[11px] text-slate-500">Tarif JKK mengikuti kelompok risiko usaha PT dan dipakai saat menghitung payroll PT ini. Kosongkan untuk memakai parameter umum.</p>
    <button class="btn-primary">Simpan</button>
</form>
