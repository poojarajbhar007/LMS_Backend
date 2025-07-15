<?php
// app/Services/LeavePolicyService.php
namespace App\Services;

use App\Services\Policies\SandwichPolicyService;
use App\Services\Policies\HalfDayPolicyService;

class LeavePolicyService
{
    public function __construct(
        protected SandwichPolicyService $sandwichPolicyService,
        protected HalfDayPolicyService $halfDayPolicyService,
    ) {}

    public function applySandwichPolicy($leaveTypeCode, $startDate, $requestDate)
    {
        return $this->sandwichPolicyService->check($leaveTypeCode, $startDate, $requestDate);
    }

    public function applyHalfDayPolicy($leaveTypeCode, $selectedSlot)
    {
        return $this->halfDayPolicyService->validate($leaveTypeCode, $selectedSlot);
    }

    // ... you can add applyCompOffPolicy(), applyAccrualPolicy() etc.
}
