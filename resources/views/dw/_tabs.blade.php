<div class="flex gap-1 border-b border-slate-200 mb-5 overflow-x-auto">
    @foreach(['dw.index' => 'Daftar tenaga', 'dw.kebutuhan' => 'Kebutuhan tenaga', 'dw.penugasan' => 'Penugasan & kehadiran', 'dw.hari' => 'Hari kerja per bulan', 'dw.pembayaran' => 'Upah & pembayaran'] as $r => $l)
        <a href="{{ route($r) }}" class="tab {{ request()->routeIs($r) ? 'tab-active' : '' }}">{{ $l }}</a>
    @endforeach
</div>
