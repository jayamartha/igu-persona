@php use App\Support\Persona; $lines = collect($s->lines); @endphp
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Slip gaji {{ $s->person->legal_name }} {{ $s->run->period }}</title><link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|cormorant-garamond:600,700&display=swap" rel="stylesheet">
    <meta name="theme-color" content="#006632">
    @vite(['resources/css/app.css'])
<style>@media print {.noprint{display:none}}</style></head>
<body class="bg-slate-100 p-4 text-slate-800">
<div class="max-w-2xl mx-auto bg-white rounded-xl border p-6 sm:p-8">
    <div class="flex justify-between items-start border-b pb-4">
        <div><div class="font-bold text-lg">SLIP GAJI {{ $s->run->kind === 'thr' ? '– THR' : '' }}</div><div class="text-sm text-slate-500">{{ $s->run->employer->name }}</div></div>
        <div class="text-right text-sm"><div class="font-semibold">{{ \Carbon\Carbon::parse($s->run->period.'-01')->locale('id')->translatedFormat('F Y') }}</div><div class="text-slate-500">{{ $s->run->code }}</div></div>
    </div>
    <dl class="grid grid-cols-2 gap-2 text-sm py-4 border-b">
        <div><dt class="text-slate-500 text-xs">Nama</dt><dd class="font-medium">{{ $s->person->legal_name }}</dd></div>
        <div><dt class="text-slate-500 text-xs">No. personel</dt><dd>{{ $s->person->employee_no }}</dd></div>
        <div><dt class="text-slate-500 text-xs">Jabatan</dt><dd>{{ $s->person->position?->name }} · {{ $s->person->department?->name }}</dd></div>
        <div><dt class="text-slate-500 text-xs">PTKP / kategori TER</dt><dd>{{ $s->ptkp_status }} / {{ $s->ter_category }}</dd></div>
        <div><dt class="text-slate-500 text-xs">Kehadiran</dt><dd>{{ $s->present_days }} dari {{ $s->work_days }} hari jadwal</dd></div>
        <div><dt class="text-slate-500 text-xs">Tanggal bayar</dt><dd>{{ Persona::tgl($s->run->pay_date) }}</dd></div>
    </dl>
    <div class="grid sm:grid-cols-2 gap-6 py-4">
        <div><div class="font-semibold text-sm mb-2 text-emerald-700">Pendapatan</div>
            @foreach($lines->where('type', 'pendapatan') as $l)<div class="flex justify-between text-sm py-0.5"><span>{{ $l['name'] }}</span><span>{{ Persona::rupiah($l['amount']) }}</span></div>@endforeach
            <div class="flex justify-between text-sm font-semibold border-t mt-2 pt-2"><span>Total pendapatan</span><span>{{ Persona::rupiah($s->gross) }}</span></div></div>
        <div><div class="font-semibold text-sm mb-2 text-rose-700">Potongan</div>
            @foreach($lines->where('type', 'potongan') as $l)<div class="flex justify-between text-sm py-0.5"><span>{{ $l['name'] }}</span><span>{{ Persona::rupiah($l['amount']) }}</span></div>@endforeach
            <div class="flex justify-between text-sm font-semibold border-t mt-2 pt-2"><span>Total potongan</span><span>{{ Persona::rupiah($s->gross - $s->net) }}</span></div></div>
    </div>
    <div class="rounded-lg bg-brand-50 border border-brand-100 px-4 py-3 flex justify-between items-center"><span class="font-semibold">Gaji bersih diterima</span><span class="text-xl font-bold text-brand-700">{{ Persona::rupiah($s->net) }}</span></div>
    @if($lines->where('type', 'perusahaan')->count())
    <div class="mt-4 text-xs text-slate-500"><div class="font-semibold mb-1">Ditanggung perusahaan (tidak memotong gaji)</div>@foreach($lines->where('type', 'perusahaan') as $l)<span class="mr-3">{{ $l['name'] }}: {{ Persona::rupiah($l['amount']) }}</span>@endforeach</div>
    @endif
    <p class="mt-4 text-[11px] text-slate-400">Dokumen elektronik dari PERSONA ({{ $s->run->employer?->name ?? \App\Support\Tenant::groupName() }}); sah tanpa tanda tangan. Perhitungan PPh 21 menggunakan tarif efektif rata-rata (TER) bulanan. @if($s->person->source !== 'manual') Nilai pada demo adalah data contoh. @endif</p>
    <div class="mt-4 flex justify-between items-center noprint"><button onclick="window.print()" class="btn-primary">Cetak / simpan PDF</button><span class="text-xs text-slate-400">Powered by rucisoft.id</span></div>
</div>
</body></html>
