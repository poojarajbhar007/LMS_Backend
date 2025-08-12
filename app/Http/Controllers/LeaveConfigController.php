<?php


namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class LeaveConfigController extends Controller
{
    // 1. Set Fiscal Year Start
    public function setFiscalYearStart(Request $request)
    {
        $validated = $request->validate([
            'fiscal_year_start_month' => ['required', Rule::in([
                'January','February','March','April','May','June','July','August','September','October','November','December'
            ])],
        ]);

        $this->saveConfig('fiscal_year_start_month', $validated['fiscal_year_start_month']);

        return response()->json(['message' => 'Fiscal year start month saved successfully']);
    }

    // 2. Define Leave Year Cycle
    public function setLeaveYearCycle(Request $request)
    {
        $validated = $request->validate([
            'leave_year_cycle' => ['required', Rule::in(['calendar', 'fiscal'])],
        ]);

        $this->saveConfig('leave_year_cycle', $validated['leave_year_cycle']);

        return response()->json(['message' => 'Leave year cycle saved successfully']);
    }

    // 3. Define Working Days
    public function setWorkingDays(Request $request)
    {
        $validated = $request->validate([
            'working_days' => 'required|array|min:1',
            'working_days.*' => [Rule::in(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'])],
        ]);

        $this->saveConfig('working_days', $validated['working_days']);

        return response()->json(['message' => 'Working days saved successfully']);
    }

    // 4. Set Working Hours
    public function setWorkingHours(Request $request)
    {
        $validated = $request->validate([
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ]);

        $this->saveConfig('working_hours', [
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
        ]);

        return response()->json(['message' => 'Working hours saved successfully']);
    }

    // 5. Configure Shifts
    public function setShifts(Request $request)
    {
        $validated = $request->validate([
            'shifts' => 'required|array|min:1',
            'shifts.*.name' => 'required|string|distinct',
            'shifts.*.start_time' => 'required|date_format:H:i',
            'shifts.*.end_time' => 'required|date_format:H:i|after:shifts.*.start_time',
        ]);

        // Check for duplicate shift names
        $names = array_column($validated['shifts'], 'name');
        if (count($names) !== count(array_unique($names))) {
            return response()->json(['error' => 'Duplicate shift names are not allowed.'], 422);
        }

        $this->saveConfig('shifts', $validated['shifts']);

        return response()->json(['message' => 'Shifts saved successfully']);
    }

    // Retrieve all configs
    public function getConfigs()
    {
        $configs = DB::table('leave_configs')->pluck('value', 'key')->toArray();

        // Decode JSON values
        foreach ($configs as $key => $value) {
            $decoded = json_decode($value, true);
            $configs[$key] = $decoded !== null ? $decoded : $value;
        }

        return response()->json(['data' => $configs]);
    }

    // Helper to save config
    private function saveConfig($key, $value)
    {
        DB::table('leave_configs')->updateOrInsert(
            ['key' => $key],
            ['value' => is_array($value) ? json_encode($value) : $value]
        );
    }
}