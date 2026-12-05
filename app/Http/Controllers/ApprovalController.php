<?php

namespace App\Http\Controllers;

use App\Models\ApprovalRequest;
use App\Models\Attendance;
use App\Models\AttendanceRequest;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\Reimbursement;
use App\Services\ApprovalService;
use App\Services\Audit;
use App\Support\Nav;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class ApprovalController extends Controller
{
    public function index(Request $r)
    {
        $u = $r->user();

        return view('approvals.index', [
            'mine' => Nav::approvalQuery($u)->with('steps', 'requester', 'subject')->latest()->get(),
            'self' => Nav::selfServiceQueries($u)->map(fn ($q) => $q->latest()->get()),
            'history' => ApprovalRequest::with('steps.approver', 'requester')->latest()->take(25)->get(),
        ]);
    }

    public function decide(Request $r, ApprovalRequest $approval)
    {
        $d = $r->validate(['decision' => 'required|in:disetujui,ditolak', 'note' => 'nullable|string|max:500']);
        if ($d['decision'] === 'ditolak' && empty($d['note'])) {
            return back()->with('err', 'Alasan penolakan wajib diisi.');
        }
        ApprovalService::decide($approval, $r->user(), $d['decision'], $d['note'] ?? null);

        return back()->with('ok', 'Keputusan dicatat untuk '.$approval->code.'.');
    }

    public function decideSelfService(Request $r, string $type, int $id)
    {
        $d = $r->validate(['decision' => 'required|in:disetujui,ditolak']);
        $u = $r->user();
        $model = match ($type) {
            'cuti' => LeaveRequest::findOrFail($id), 'lembur' => OvertimeRequest::findOrFail($id),
            'koreksi', 'tugas_luar' => AttendanceRequest::findOrFail($id), 'reimburse' => Reimbursement::findOrFail($id), default => abort(404),
        };
        abort_unless(Nav::selfServiceQueries($u)->has($type), 403);
        abort_if($u->person_id && $model->person_id === $u->person_id, 403, 'Tidak dapat menyetujui pengajuan sendiri.');
        $model->update(['status' => $d['decision'], 'reviewed_by' => $u->id, 'reviewed_at' => now()]);
        if ($d['decision'] === 'disetujui') {
            if ($model instanceof LeaveRequest) {
                LeaveBalance::where(['person_id' => $model->person_id, 'leave_type_id' => $model->leave_type_id, 'year' => $model->start_date->year])->increment('used', $model->days);
                for ($day = CarbonImmutable::parse($model->start_date); $day->lte($model->end_date); $day = $day->addDay()) {
                    Attendance::updateOrCreate(['person_id' => $model->person_id, 'work_date' => $day->toDateString()], ['status' => $model->leaveType->code === 'CS' ? 'sakit' : 'cuti', 'method' => 'manual', 'notes' => 'Cuti disetujui']);
                }
            }
            if ($model instanceof AttendanceRequest && $model->kind === 'tugas_luar') {
                for ($day = CarbonImmutable::parse($model->work_date); $day->lte($model->end_date ?? $model->work_date); $day = $day->addDay()) {
                    $date = $day->toDateString();
                    $att = Attendance::firstOrNew(['person_id' => $model->person_id, 'work_date' => $date]);
                    $att->clock_in = $att->clock_in ?? "$date {$model->requested_in}";
                    $att->clock_out = $att->clock_out ?? "$date {$model->requested_out}";
                    $att->status = 'hadir'; $att->late_minutes = 0; $att->method = 'tugas_luar';
                    $att->notes = 'Tugas luar disetujui: '.$model->destination.' – '.$model->reason;
                    $att->save();
                }
            } elseif ($model instanceof AttendanceRequest) {
                $att = Attendance::firstOrNew(['person_id' => $model->person_id, 'work_date' => $model->work_date->toDateString()]);
                $date = $model->work_date->format('Y-m-d');
                if ($model->requested_in) { $att->clock_in = "$date {$model->requested_in}"; }
                if ($model->requested_out) { $att->clock_out = "$date {$model->requested_out}"; }
                $att->status = 'hadir'; $att->late_minutes = 0; $att->method = 'manual'; $att->notes = 'Koreksi disetujui: '.$model->reason;
                $att->save();
                $model->update(['attendance_id' => $att->id]);
            }
        }
        Audit::log($d['decision'] === 'disetujui' ? 'setujui' : 'tolak', $model, ucfirst(str_replace('_', ' ', $type)).' '.$model->person->legal_name.': '.$d['decision']);

        return back()->with('ok', 'Pengajuan '.str_replace('_', ' ', $type).' '.$d['decision'].'.');
    }
}
