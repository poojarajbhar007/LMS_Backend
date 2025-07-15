<?php
namespace App\Services\Policies;

use App\Models\LeavePolicy;
use Carbon\Carbon;

class SandwichPolicyService
{
    public function check($leaveTypeCode, $startDate, $requestDate)
    {
        $policy = LeavePolicy::where('policy_name', 'sandwich_policy')->where('enabled', true)->first();

        if (!$policy || !in_array($leaveTypeCode, $policy->settings['applicable_leave_types'] ?? [])) {
            return false;
        }

        $minAdvance = $policy->settings['minimum_days_required'] ?? 14;
        $daysBefore = Carbon::parse($startDate)->diffInDays(Carbon::parse($requestDate));

        return $daysBefore < $minAdvance;
    }
}
