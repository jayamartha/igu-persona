<x-layout title="Jejak audit">
    <x-slot:header>Jejak audit</x-slot:header>
    <x-slot:sub>Pembacaan, unduhan, perubahan, persetujuan dan impor tercatat dengan identitas, waktu dan IP.</x-slot:sub>
    <form class="card p-4 mb-4 flex flex-wrap gap-2"><input name="q" value="{{ request('q') }}" class="input flex-1" placeholder="Cari keterangan…"><select name="aksi" class="input w-48"><option value="">Semua aksi</option>@foreach($actions as $a)<option @selected(request('aksi') === $a)>{{ $a }}</option>@endforeach</select><button class="btn-primary">Filter</button></form>
    <div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Objek</th><th>Keterangan</th><th>IP</th></tr></thead><tbody>
    @foreach($events as $e)<tr><td class="text-xs whitespace-nowrap">{{ $e->created_at->format('d/m/Y H:i:s') }}</td><td class="text-sm">{{ $e->user?->name ?? 'Sistem' }}</td><td><span class="b-gray">{{ $e->action }}</span></td><td class="text-xs text-slate-500">{{ class_basename($e->subject_type) }} {{ $e->subject_id }}</td><td class="text-sm">{{ $e->description }}</td><td class="text-xs font-mono">{{ $e->ip }}</td></tr>@endforeach
    </tbody></table><div class="p-4">{{ $events->links() }}</div></div>
</x-layout>
