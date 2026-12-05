{{-- Unggah pas foto: dikompres di browser menjadi JPG < 200 KB sebelum dikirim. --}}
<form method="post" action="{{ route('personel.foto.simpan', $person) }}" enctype="multipart/form-data" class="mt-3 text-xs" data-photo-form>@csrf
    <label class="inline-flex items-center gap-1.5 cursor-pointer rounded-lg border border-slate-300 bg-white px-2.5 py-1 font-medium text-slate-700 hover:bg-slate-50">
        <x-icon name="upload" class="w-3.5 h-3.5"/> {{ $person->photo_version_id ? 'Ganti pas foto' : 'Unggah pas foto' }}
        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="hidden" data-compress-photo>
    </label>
    <p class="mt-1 text-slate-500" data-photo-status>JPG/PNG, otomatis dikompres &lt; 200 KB.</p>
</form>
