<?php
namespace App\Services\Policies;

use App\Models\LeavePolicy;

class HalfDayPolicyService
{
    public function validate($leaveTypeCode, $slot)
    {
        $policy = LeavePolicy::where('policy_name', 'half_day_policy')->where('enabled', true)->first();

        if (!$policy || !in_array($leaveTypeCode, $policy->settings['applicable_leave_types'] ?? [])) {
            return false;
        }

        return in_array($slot, ['first_half', 'second_half']);
    }
}
