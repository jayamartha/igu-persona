<x-layout title="Laporan">
    <x-slot:header>Laporan</x-slot:header>
    <x-slot:sub>Laporan wajib sesuai rancangan. Ekspor CSV memerlukan izin khusus dan tercatat di log.</x-slot:sub>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($reports as $k => [$t, $d])
            <a href="{{ route('laporan.show', $k) }}" class="card p-5 hover:border-brand-400 group"><x-icon name="chart" class="w-6 h-6 text-brand-600"/><div class="font-semibold mt-2 group-hover:text-brand-700">{{ $t }}</div><p class="text-sm text-slate-500 mt-1">{{ $d }}</p></a>
        @endforeach
        <a href="{{ route('kehadiran.rekap') }}" class="card p-5 hover:border-brand-400"><x-icon name="clock" class="w-6 h-6 text-brand-600"/><div class="font-semibold mt-2">Rekap kehadiran bulanan</div><p class="text-sm text-slate-500 mt-1">Hadir, terlambat, cuti, alpa dan lembur per karyawan.</p></a>
        <a href="{{ route('payroll.index') }}" class="card p-5 hover:border-brand-400"><x-icon name="money" class="w-6 h-6 text-brand-600"/><div class="font-semibold mt-2">Rekap payroll, BPJS & PPh 21</div><p class="text-sm text-slate-500 mt-1">Per periode payroll, termasuk file transfer bank.</p></a>
        @if(auth()->user()->canDo('audit.lihat'))<a href="{{ route('audit') }}" class="card p-5 hover:border-brand-400"><x-icon name="shield" class="w-6 h-6 text-brand-600"/><div class="font-semibold mt-2">Jejak audit lengkap</div><p class="text-sm text-slate-500 mt-1">Semua aktivitas: lihat, unduh, ubah, setujui, impor.</p></a>@endif
    </div>
</x-layout>
