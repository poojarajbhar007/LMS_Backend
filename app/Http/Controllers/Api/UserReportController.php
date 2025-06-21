<?php
// app/Http/Controllers/Api/UserReportController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserReport;
use Illuminate\Http\Request;

class UserReportController extends Controller
{
    // POST /api/user-reports
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'description' => 'required|string',
        ]);

        $report = UserReport::create($validated);

        return response()->json([
            'message' => 'Report submitted successfully.',
            'report' => $report,
        ], 201);
    }

    // GET /api/user-reports
    public function index()
    {
        $reports = UserReport::latest()->get();

        return response()->json([
            'reports' => $reports,
        ]);
    }
}
