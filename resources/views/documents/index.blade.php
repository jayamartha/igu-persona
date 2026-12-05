<x-layout title="Dokumen Personel">
    <x-slot:header>Dokumen Personel</x-slot:header>
    <x-slot:sub>Identitas, sertifikat, surat dan kontrak per personel. Akses dicek ulang di server untuk setiap berkas.</x-slot:sub>
    <div class="grid lg:grid-cols-4 gap-5">
        <div class="lg:col-span-3 space-y-4">
            <form class="card p-4 flex flex-wrap gap-3">
                <input name="q" value="{{ request('q') }}" class="input flex-1 min-w-[200px]" placeholder="Cari judul atau nama personel…">
                <select name="kategori" class="input w-56"><option value="">Semua kategori</option>@foreach(config('persona.doc_categories') as $k => $l)<option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $l }} ({{ $byCat[$k] ?? 0 }})</option>@endforeach</select>
                <button class="btn-primary">Cari</button>
            </form>
            <div class="card overflow-x-auto">@include('documents._list', ['documents' => $docs])<div class="p-4">{{ $docs->links() }}</div></div>
        </div>
        <div class="card h-fit">
            <div class="card-h"><span class="card-t">Dokumen wajib belum ada</span><span class="b-red">{{ $missing->count() }}</span></div>
            <ul class="divide-y divide-slate-100 max-h-[640px] overflow-y-auto">
                @foreach($missing->take(40) as $m)
                    <li class="px-4 py-2.5 text-sm"><a href="{{ route('personel.show', $m['p']) }}#dokumen" class="font-medium hover:underline">{{ $m['p']->legal_name }}</a>
                        <div class="flex flex-wrap gap-1 mt-1">@foreach($m['missing'] as $c)<span class="b-gray">{{ config('persona.doc_categories.'.$c) }}</span>@endforeach</div></li>
                @endforeach
            </ul>
        </div>
    </div>
</x-layout>
