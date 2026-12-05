@php use App\Support\Persona; @endphp
<x-layout title="Reimbursement">
    <x-slot:header>Reimbursement</x-slot:header>
    <x-slot:sub>Diajukan karyawan dari ponsel, disetujui Finance, dibayarkan bersama payroll berikutnya (tidak kena pajak).</x-slot:sub>
    <div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>Kode</th><th>Personel</th><th>Kategori</th><th>Tanggal</th><th>Uraian</th><th class="text-right">Jumlah</th><th>Status</th></tr></thead><tbody>
    @foreach($items as $r)<tr><td class="font-mono text-xs">{{ $r->code }}</td><td>{{ $r->person->legal_name }}</td><td>{{ str_replace('_',' ',$r->category) }}</td><td>{{ Persona::tgl($r->expense_date) }}</td><td class="text-sm">{{ $r->description }}</td><td class="text-right">{{ Persona::rupiah($r->amount) }}</td>
        <td><span class="{{ ['disetujui' => 'b-blue', 'dibayar' => 'b-green', 'ditolak' => 'b-red'][$r->status] ?? 'b-yellow' }}">{{ $r->status }}</span>{{ $r->payroll_run_id ? ' (payroll)' : '' }}</td></tr>@endforeach
    </tbody></table></div>
</x-layout>
