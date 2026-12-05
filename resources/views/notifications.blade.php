@php use App\Support\Persona; @endphp
<x-layout title="Notifikasi">
    <x-slot:header>Notifikasi</x-slot:header>
    <x-slot:sub>Notifikasi dalam aplikasi menjadi dasar; log pengiriman & duplikat dicatat.</x-slot:sub>
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card lg:col-span-2">
            <div class="card-h"><span class="card-t">Kotak notifikasi saya</span></div>
            <ul class="divide-y divide-slate-100">
                @forelse($logs as $l)
                    <li class="px-5 py-3 text-sm flex gap-3">
                        <x-icon name="bell" class="w-5 h-5 text-amber-500 shrink-0"/>
                        <div class="flex-1">
                            <div>{{ $l->reminder?->message }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">{{ $l->created_at->locale('id')->diffForHumans() }} · {{ $l->reminder?->kind }}
                                @if($l->reminder?->contract) · <a href="{{ route('kontrak.show', $l->reminder->contract_id) }}" class="text-brand-600">Buka kontrak</a>@endif
                            </div>
                        </div>
                        @if(!$l->read_at)<span class="b-blue h-fit">Baru</span>@endif
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-500">Belum ada notifikasi untuk akun ini.</li>
                @endforelse
            </ul>
            <div class="p-4">{{ $logs->links() }}</div>
        </div>
        <div class="card">
            <div class="card-h"><span class="card-t">Log pengiriman (semua)</span></div>
            <table class="tbl"><thead><tr><th>Waktu</th><th>Penerima</th><th>Status</th></tr></thead><tbody>
            @foreach($all as $l)<tr><td class="text-xs">{{ $l->created_at->format('d/m H:i') }}</td><td class="text-xs">{{ $l->user?->name }}</td><td><span class="{{ $l->status === 'terkirim' ? 'b-green' : 'b-gray' }}">{{ str_replace('_', ' ', $l->status) }}</span></td></tr>@endforeach
            </tbody></table>
        </div>
    </div>
</x-layout>
