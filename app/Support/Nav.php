<?php

namespace App\Support;

use App\Models\ApprovalRequest;
use App\Models\AttendanceRequest;
use App\Models\LeaveRequest;
use App\Models\NotificationLog;
use App\Models\OvertimeRequest;
use App\Models\Reimbursement;
use App\Models\User;

class Nav
{
    public static function pendingFor(User $u): int
    {
        return self::approvalQuery($u)->count()
            + self::selfServiceQueries($u)->sum(fn ($q) => $q->count());
    }

    public static function approvalQuery(User $u)
    {
        return ApprovalRequest::where('status', 'menunggu')
            ->whereHas('steps', fn ($q) => $q->whereColumn('approval_steps.step_no', 'approval_requests.current_step')->where('approver_role', $u->role));
    }

    /** Pengajuan layanan mandiri yang menunggu keputusan user ini. */
    public static function selfServiceQueries(User $u)
    {
        $scope = function ($q) use ($u) {
            if ($u->role === 'hod') {
                $q->whereHas('person', fn ($p) => $p->where('department_id', $u->department_id));
            }

            return $q;
        };
        $out = collect();
        if (in_array($u->role, ['hod', 'hr'])) {
            $out['cuti'] = $scope(LeaveRequest::with('person', 'leaveType')->where('status', 'menunggu'));
            $out['lembur'] = $scope(OvertimeRequest::with('person')->where('status', 'menunggu'));
            $out['koreksi'] = $scope(AttendanceRequest::with('person')->where('kind', 'koreksi')->where('status', 'menunggu'));
        }
        if ($u->role === 'hr') {
            $out['tugas_luar'] = AttendanceRequest::with('person.department')->where('kind', 'tugas_luar')->where('status', 'menunggu');
        }
        if (in_array($u->role, ['finance'])) {
            $out['reimburse'] = Reimbursement::with('person')->where('status', 'menunggu');
        }

        return $out;
    }

    public static function notifCount(User $u): int
    {
        return NotificationLog::where('user_id', $u->id)->where('status', 'terkirim')->whereNull('read_at')->count();
    }
}
