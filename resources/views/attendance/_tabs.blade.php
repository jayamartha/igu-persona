<div class="flex gap-1 border-b border-slate-200 mb-5 overflow-x-auto">
    @foreach(['kehadiran.live' => 'Live attendance', 'kehadiran.jadwal' => 'Jadwal shift', 'kehadiran.rekap' => 'Rekap bulanan', 'kehadiran.cuti' => 'Cuti, lembur & koreksi'] as $r => $l)
        <a href="{{ route($r) }}" class="tab {{ request()->routeIs($r) ? 'tab-active' : '' }}">{{ $l }}</a>
    @endforeach
</div>
