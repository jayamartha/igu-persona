<?php

namespace App\Services;

use App\Models\ApprovalRequest;
use App\Models\Contract;
use App\Models\Payment;
use App\Models\PayrollRun;
use App\Models\WorkRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ApprovalService
{
    const FLOWS = [
        'kontrak_baru' => [['Evaluasi kepala departemen', 'hod'], ['Pemeriksaan HR/Legal', 'legal'], ['Persetujuan pejabat berwenang', 'owner']],
        'perpanjangan' => [['Evaluasi kinerja oleh HOD', 'hod'], ['Pemeriksaan riwayat & temuan (Legal)', 'legal'], ['Persetujuan pejabat berwenang', 'owner']],
        'addendum' => [['Pemeriksaan HR/Legal', 'legal'], ['Persetujuan pejabat berwenang', 'owner']],
        'kebutuhan_tenaga' => [['Persetujuan HR (ketersediaan & aturan)', 'hr'], ['Persetujuan anggaran', 'finance']],
        'pembayaran' => [['Pemeriksaan & persetujuan Finance', 'finance']],
        'payroll' => [['Pemeriksaan HR', 'hr'], ['Persetujuan Finance', 'finance'], ['Persetujuan pemilik/OR', 'owner']],
    ];

    public static function open(string $type, Model $subject, string $title, array $snapshot = [], ?User $by = null): ApprovalRequest
    {
        $req = ApprovalRequest::create([
            'code' => 'APV-'.now()->format('ym').'-'.str_pad(ApprovalRequest::withoutGlobalScopes()->count() + 1, 4, '0', STR_PAD_LEFT),
            'type' => $type, 'subject_type' => $subject::class, 'subject_id' => $subject->getKey(), 'title' => $title,
            'snapshot' => $snapshot, 'requested_by' => $by?->id ?? auth()->id(), 'status' => 'menunggu', 'current_step' => 1,
        ]);
        foreach (self::FLOWS[$type] as $i => [$label, $role]) {
            $req->steps()->create(['step_no' => $i + 1, 'label' => $label, 'approver_role' => $role]);
        }

        return $req;
    }

    public static function decide(ApprovalRequest $req, User $u, string $decision, ?string $note): void
    {
        $step = $req->steps()->where('step_no', $req->current_step)->firstOrFail();
        abort_unless($step->approver_role === $u->role, 403, 'Langkah ini bukan wewenang peran Anda.');
        // pembuat pengajuan tidak menjadi satu-satunya pemberi persetujuan (DW 07 / delegasi)
        abort_if($req->requested_by === $u->id && $req->steps()->count() === 1, 403, 'Pembuat pengajuan tidak dapat menyetujui sendiri.');
        $step->update(['decision' => $decision, 'note' => $note, 'approver_id' => $u->id, 'decided_at' => now()]);
        if ($decision === 'ditolak') {
            $req->update(['status' => 'ditolak']);
            self::apply($req, false);
        } elseif ($req->current_step >= $req->steps()->count()) {
            $req->update(['status' => 'disetujui']);
            self::apply($req, true);
        } else {
            $req->increment('current_step');
        }
        Audit::log($decision === 'ditolak' ? 'tolak' : 'setujui', $req, "{$step->label}: {$decision}".($note ? " – $note" : ''));
    }

    protected static function apply(ApprovalRequest $req, bool $approved): void
    {
        $s = $req->subject;
        if ($s instanceof Contract) {
            $s->update(['document_status' => $approved ? 'menunggu_ttd' : 'draf', 'next_action' => $approved ? 'Tanda tangan para pihak & unggah scan' : 'Perbaiki draf sesuai catatan penolakan']);
        } elseif ($s instanceof WorkRequest) {
            $s->update(['status' => $approved ? 'disetujui' : 'ditolak']);
        } elseif ($s instanceof Payment) {
            $s->update(['status' => $approved ? 'disetujui' : 'ditolak', 'approved_by' => $approved ? auth()->id() : null]);
        } elseif ($s instanceof PayrollRun) {
            $s->update(['status' => $approved ? 'disetujui' : 'dihitung', 'approved_by' => $approved ? auth()->id() : null, 'approved_at' => $approved ? now() : null]);
        }
    }
}
