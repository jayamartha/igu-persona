@php use App\Models\Training; $v = fn ($k) => old($k, $t->$k instanceof \Carbon\CarbonInterface ? $t->$k->format('Y-m-d') : $t->$k); @endphp
<div class="card-b grid md:grid-cols-4 gap-4">
    <div class="md:col-span-2"><label class="label">Judul pelatihan <span class="text-rose-600">*</span></label><input name="title" value="{{ $v('title') }}" class="input" required placeholder="mis. Service Excellence untuk Front Office"></div>
    <div><label class="label">Kategori</label><select name="category" class="input">@foreach(Training::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected($v('category') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div><label class="label">Status</label><select name="status" class="input">@foreach(Training::STATUSES as $k => $l)<option value="{{ $k }}" @selected($v('status') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div><label class="label">Tanggal mulai <span class="text-rose-600">*</span></label><input type="date" name="start_date" value="{{ $v('start_date') }}" class="input" required></div>
    <div><label class="label">Tanggal selesai</label><input type="date" name="end_date" value="{{ $v('end_date') }}" class="input"></div>
    <div><label class="label">Jumlah jam</label><input type="number" step="0.5" name="hours" value="{{ $v('hours') }}" class="input"></div>
    <div><label class="label">Biaya (Rp)</label><input type="number" name="cost" value="{{ $v('cost') }}" class="input"></div>
    <div><label class="label">Penyelenggara</label><input name="provider" value="{{ $v('provider') }}" class="input" placeholder="Internal HR / nama lembaga"></div>
    <div><label class="label">Narasumber / instruktur</label><input name="trainer" value="{{ $v('trainer') }}" class="input"></div>
    <div><label class="label">Tempat</label><input name="location" value="{{ $v('location') }}" class="input" placeholder="mis. Ruang Arimbi"></div>
    <div><label class="label">Untuk departemen</label><select name="department_id" class="input"><option value="">Semua / lintas departemen</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected($v('department_id') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
    <div class="md:col-span-4"><label class="label">Tujuan & ringkasan materi</label><textarea name="description" rows="2" class="input">{{ $v('description') }}</textarea></div>
</div>
