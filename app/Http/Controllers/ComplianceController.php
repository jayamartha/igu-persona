<?php

namespace App\Http\Controllers;

use App\Models\Finding;
use App\Models\User;
use App\Services\Audit;
use App\Services\ComplianceEngine;
use App\Services\ReminderService;
use Illuminate\Http\Request;

class ComplianceController extends Controller
{
    public function index(Request $r)
    {
        $q = Finding::with('person', 'pic');
        if ($r->status) { $q->where('status', $r->status); } else { $q->where('status', '!=', 'ditutup'); }
        if ($r->risiko) { $q->where('risk', $r->risiko); }
        if ($r->aturan) { $q->where('rule_code', $r->aturan); }

        return view('compliance.index', [
            'findings' => $q->orderByRaw("field(risk, 'tinggi', 'sedang', 'rendah')")->orderBy('due_date')->paginate(30)->withQueryString(),
            'byRule' => Finding::where('status', '!=', 'ditutup')->selectRaw('rule_code, count(*) n')->groupBy('rule_code')->pluck('n', 'rule_code'),
            'stats' => Finding::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function show(Finding $finding)
    {
        return view('compliance.show', ['f' => $finding->load('person', 'pic', 'closer', 'subject'), 'users' => User::whereIn('role', ['hr', 'legal', 'owner'])->get(),
            'audit' => \App\Models\AuditEvent::with('user')->where('subject_type', Finding::class)->where('subject_id', $finding->id)->latest('created_at')->get()]);
    }

    public function update(Request $r, Finding $finding)
    {
        $d = $r->validate(['status' => 'required|in:terbuka,dalam_proses,menunggu_verifikasi,ditutup', 'follow_up' => 'nullable|string|max:2000', 'pic_id' => 'nullable|exists:users,id', 'due_date' => 'nullable|date']);
        if ($d['status'] === 'ditutup') {
            abort_if(empty($d['follow_up']) && empty($finding->follow_up), 422, 'Penutupan memerlukan bukti tindak lanjut.');
            abort_if($finding->pic_id === $r->user()->id && $r->user()->role !== 'legal', 403, 'Penutupan diverifikasi oleh pemeriksa selain PIC.');
            $d += ['closed_by' => $r->user()->id, 'closed_at' => now()];
        }
        $finding->update(array_filter($d, fn ($v) => $v !== null));
        Audit::log('ubah', $finding, 'Status temuan → '.$d['status'].(! empty($d['follow_up']) ? ': '.$d['follow_up'] : ''));

        return back()->with('ok', 'Temuan diperbarui.');
    }

    public function run()
    {
        $n = ComplianceEngine::run();
        $rem = ReminderService::generate();
        $sent = ReminderService::dispatch();
        Audit::log('jalankan', null, "Pemeriksaan kepatuhan: {$n} temuan baru, {$rem} pengingat baru, {$sent['sent']} notifikasi terkirim");

        return back()->with('ok', "Pemeriksaan selesai: {$n} temuan baru, {$rem} pengingat baru, {$sent['sent']} notifikasi terkirim, {$sent['skipped']} duplikat dicegah.");
    }
}
