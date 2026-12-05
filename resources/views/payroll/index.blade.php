@php use App\Support\Persona; @endphp
<x-layout title="Payroll">
    <x-slot:header>Payroll</x-slot:header>
    <x-slot:sub>Gaji bulanan & THR: komponen, lembur dari absensi, BPJS, PPh 21 TER, persetujuan berjenjang, slip digital & file transfer bank.</x-slot:sub>
    <x-slot:actions><a href="{{ route('payroll.komponen') }}" class="btn-light">Komponen gaji karyawan</a><a href="{{ route('peraturan.aturan') }}" class="btn-light">Parameter BPJS & TER</a></x-slot:actions>
    <div class="rounded-xl border border-violet-200 bg-violet-50 p-4 mb-5 text-sm text-violet-900">Nilai gaji pada demo ini adalah <b>data contoh</b>, bukan upah sebenarnya. Tarif BPJS, batas upah, PTKP dan tabel TER disimpan sebagai parameter berversi (status "uji") dan wajib diverifikasi HR/Finance sebelum produksi.</div>
    @if(auth()->user()->canDo('bayar.kelola'))
    <form method="post" action="{{ route('payroll.store') }}" class="card p-4 mb-5 grid md:grid-cols-6 gap-3 items-end">@csrf
        <div><label class="label">Periode</label><input type="month" name="period" value="{{ Persona::today()->format('Y-m') }}" class="input" required></div>
        <div><label class="label">Jenis</label><select name="kind" class="input"><option value="reguler">Gaji reguler</option><option value="thr">THR keagamaan</option></select></div>
        <div class="md:col-span-2"><label class="label">Entitas</label><select name="employer_id" class="input">@foreach($employers as $e)<option value="{{ $e->id }}">{{ $e->name }}</option>@endforeach</select></div>
        <div><label class="label">Tanggal bayar</label><input type="date" name="pay_date" value="{{ Persona::today()->endOfMonth()->format('Y-m-d') }}" class="input"></div>
        <button class="btn-primary justify-center">Buat periode payroll</button>
    </form>
    @endif
    <div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>Kode</th><th>Periode</th><th>Jenis</th><th>Cut-off</th><th class="text-center">Karyawan</th><th class="text-right">Total bruto</th><th class="text-right">PPh 21</th><th class="text-right">Total neto</th><th class="text-right">Biaya perusahaan</th><th>Status</th></tr></thead><tbody>
    @forelse($runs as $r)
        <tr><td><a href="{{ route('payroll.show', $r) }}" class="font-medium text-brand-700 hover:underline">{{ $r->code }}</a></td><td>{{ \Carbon\Carbon::parse($r->period.'-01')->locale('id')->translatedFormat('F Y') }}</td><td><span class="{{ $r->kind === 'thr' ? 'b-purple' : 'b-blue' }}">{{ strtoupper($r->kind) }}</span></td>
            <td class="text-xs">{{ Persona::tgl($r->cutoff_start, 'd M') }} – {{ Persona::tgl($r->cutoff_end) }}</td><td class="text-center">{{ $r->employee_count }}</td>
            <td class="text-right">{{ Persona::rupiah($r->total_gross) }}</td><td class="text-right">{{ Persona::rupiah($r->total_tax) }}</td><td class="text-right font-medium">{{ Persona::rupiah($r->total_net) }}</td><td class="text-right">{{ Persona::rupiah($r->total_employer_cost) }}</td>
            <td><span class="{{ ['dibayar' => 'b-green', 'disetujui' => 'b-blue', 'diajukan' => 'b-yellow', 'dihitung' => 'b-gray'][$r->status] ?? 'b-gray' }}">{{ $r->status }}</span></td></tr>
    @empty<tr><td colspan="10" class="text-center py-8 text-slate-500">Belum ada periode payroll.</td></tr>@endforelse
    </tbody></table></div>
</x-layout>
