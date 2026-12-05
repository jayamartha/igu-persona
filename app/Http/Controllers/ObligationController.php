<?php

namespace App\Http\Controllers;

use App\Models\Obligation;
use App\Models\Person;
use App\Services\Audit;
use App\Support\Persona;
use Illuminate\Http\Request;

class ObligationController extends Controller
{
    public function index(Request $r)
    {
        $q = Obligation::with('person.department', 'contract');
        if ($r->jenis) { $q->where('kind', $r->jenis); }
        if ($r->status) { $q->where('status', $r->status); }

        return view('obligations.index', [
            'items' => $q->orderBy('due_date')->paginate(30)->withQueryString(),
            'sum' => Obligation::selectRaw('status, sum(coalesce(approved_amount, estimated_amount)) total, count(*) n')->groupBy('status')->get()->keyBy('status'),
            'bpjs' => Person::whereIn('status', ['aktif', 'perlu_verifikasi'])->where('category', '!=', 'VENDOR')->get(['id', 'legal_name', 'category', 'bpjs_tk_no', 'bpjs_kes_no']),
        ]);
    }

    public function update(Request $r, Obligation $obligation)
    {
        $d = $r->validate(['status' => 'required|in:estimasi,diverifikasi_hr,disetujui_finance,dibayar_sebagian,dibayar,tidak_berlaku', 'approved_amount' => 'nullable|integer']);
        $u = $r->user();
        // pemisahan tugas: HR memverifikasi, Finance menyetujui/membayar
        abort_if($d['status'] === 'diverifikasi_hr' && $u->role !== 'hr', 403, 'Verifikasi dilakukan HR.');
        abort_if(in_array($d['status'], ['disetujui_finance', 'dibayar', 'dibayar_sebagian']) && $u->role !== 'finance', 403, 'Persetujuan & pembayaran oleh Finance.');
        $obligation->update($d + ($d['status'] === 'dibayar' ? ['paid_amount' => $d['approved_amount'] ?? $obligation->approved_amount ?? $obligation->estimated_amount] : []));
        Audit::log('ubah', $obligation, 'Status kewajiban → '.$d['status']);

        return back()->with('ok', 'Status kewajiban diperbarui.');
    }
}
