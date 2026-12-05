<form method="post" action="{{ $loc ? route('lokasi.update', $loc) : route('lokasi.store') }}" class="mt-3 space-y-3" data-locform>@csrf @if($loc) @method('PUT') @endif
    <div><label class="label">Nama lokasi</label><input name="name" class="input" required value="{{ $loc?->name }}" placeholder="mis. Kantor pusat / Hotel utama"></div>
    @if(($ptChoices ?? collect())->count())
    <div><label class="label">Milik PT / unit usaha</label><select name="employer_id" class="input">
        @foreach($ptChoices as $pc)<option value="{{ $pc->id }}" @selected(($loc?->employer_id ?? \App\Support\Tenant::current()?->id ?? $ptChoices->first()->id) == $pc->id)>{{ $pc->name }}</option>@endforeach
    </select><p class="text-[11px] text-slate-500 mt-1">Karyawan hanya sah absen di lokasi milik unit usahanya.</p></div>
    @endif
    <div><label class="label">Alamat</label><input name="address" class="input" value="{{ $loc?->address }}"></div>
    <div><label class="label">Tempel koordinat dari Google Maps</label><input data-paste class="input font-mono" placeholder="-6.9147, 107.6098"></div>
    <div class="grid grid-cols-2 gap-2">
        <div><label class="label">Latitude</label><input name="latitude" class="input font-mono" inputmode="decimal" value="{{ $loc?->latitude }}"></div>
        <div><label class="label">Longitude</label><input name="longitude" class="input font-mono" inputmode="decimal" value="{{ $loc?->longitude }}"></div>
    </div>
    <div><label class="label">Radius absen (meter)</label><input name="radius_m" type="number" min="20" max="5000" step="10" class="input" required value="{{ $loc?->radius_m ?? 150 }}"></div>
    <div class="flex flex-wrap gap-2"><button type="button" data-gps class="btn btn-light">📍 Pakai lokasi saya sekarang</button><button class="btn-primary">Simpan</button></div>
    <p data-gpsnote class="text-xs text-slate-500">Di Google Maps: klik kanan titik hotel, lalu klik angka koordinat untuk menyalinnya. Absen di luar radius tetap tercatat dan ditandai untuk ditinjau.</p>
</form>
