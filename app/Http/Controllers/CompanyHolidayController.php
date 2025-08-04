<?php
namespace App\Http\Controllers;

use App\Models\CompanyHoliday;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class CompanyHolidayController extends Controller
{
    public function index()
    {
        return response()->json(CompanyHoliday::all());
    }

    public function store(Request $request)
    {   
        $authUser = Auth::user();

        if (!$authUser->hasRole('super-admin') && !$authUser->hasRole('admin')) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'date' => 'required|date',
            'holiday_type' => 'required|in:public,national_days,festival,restricted,company_holiday,state_holiday',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $holiday = CompanyHoliday::create($request->all());

        return response()->json(['message' => 'Holiday created', 'holiday' => $holiday], 201);
    }

    public function show($id)
    {
        $holiday = CompanyHoliday::find($id);

        if (!$holiday) {
            return response()->json(['error' => 'Holiday not found'], 404);
        }

        return response()->json($holiday);
    }

    public function update(Request $request, $id)
    {   
        $authUser = Auth::user();

        if (!$authUser->hasRole('super-admin') && !$authUser->hasRole('admin')) {
            return response()->json(['error' => 'Unauthorized'], 403);}
        $holiday = CompanyHoliday::find($id);

        if (!$holiday) {
            return response()->json(['error' => 'Holiday not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'date' => 'sometimes|date',
            'holiday_type' => 'sometimes|in:public,national_days,festival,restricted,company_holiday,state_holiday',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $holiday->update($request->all());

        return response()->json(['message' => 'Holiday updated', 'holiday' => $holiday]);
    }

    public function destroy($id)
    {   
        $authUser = Auth::user();

        if (!$authUser->hasRole('super-admin') && !$authUser->hasRole('admin')) {
            return response()->json(['error' => 'Unauthorized'], 403);}

        $holiday = CompanyHoliday::find($id);

        if (!$holiday) {
            return response()->json(['error' => 'Holiday not found'], 404);
        }

        $holiday->delete();

        return response()->json(['message' => 'Holiday deleted']);
    }
}
