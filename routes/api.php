<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Controllers\Auth\RoleSelectionController;
use App\Http\Controllers\Api\UserReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\FinancialController;

Route::prefix('auth')->group(function () {
    Route::get('/redirect/google', [GoogleLoginController::class, 'redirect']);
    Route::get('/callback/google', [GoogleLoginController::class, 'callback']);
    Route::post('/select-role', [RoleSelectionController::class, 'loginWithRole']);
    Route::post('/cancel-role-selection', [RoleSelectionController::class, 'cancelRoleSelection']);
});


Route::get('/user-reports', [UserReportController::class, 'index']);  // For admin
Route::post('/user-reports', [UserReportController::class, 'store']); // For user submission
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/employees', [UserController::class, 'createEmployee']);
    Route::get('/employees', [UserController::class, 'getEmployees']);
    Route::put('/employees/{id}', [UserController::class, 'updateEmployee']);
    Route::delete('/employees/{id}', [UserController::class, 'deleteEmployee']);
    Route::get('/employees/getEmployeeByEmployeeId/{employeeId}', [UserController::class, 'getEmployeeByEmployeeId']);
});


Route::middleware('auth:sanctum')->group(function () {
    Route::get('/financials', [FinancialController::class, 'show']);
    Route::post('/financials', [FinancialController::class, 'store']);
    Route::put('/financials', [FinancialController::class, 'update']);
    Route::delete('/financials', [FinancialController::class, 'destroy']);
});
Route::get('/view-logs', function() {
    $logFile = storage_path('logs/laravel.log');
    
    if (!file_exists($logFile)) {
        return response()->json(['error' => 'Log file not found']);
    }
    
    // Get last 100 lines
    $lines = [];
    $file = new SplFileObject($logFile);
    $file->seek(PHP_INT_MAX);
    $totalLines = $file->key();
    
    $startLine = max(0, $totalLines - 100);
    $file->seek($startLine);
    
    while (!$file->eof()) {
        $lines[] = $file->fgets();
    }
    
    // Filter for recent employee/role related logs
    $relevantLogs = array_filter($lines, function($line) {
        return stripos($line, 'employee') !== false || 
               stripos($line, 'role') !== false ||
               stripos($line, 'error') !== false ||
               stripos($line, 'exception') !== false;
    });
    
    return response()->json([
        'recent_logs' => array_values($relevantLogs),
        'total_lines_in_file' => $totalLines
    ]);
});

use App\Http\Controllers\LeaveManagementController;

// Leave Policies
Route::post('/leave-policie', [LeaveManagementController::class, 'createPolicy']);
Route::get('/leave-policies', [LeaveManagementController::class, 'getPolicies']);
Route::put('/leave-policie/{id}', [LeaveManagementController::class, 'updatePolicy']);
Route::delete('/leave-policie/{id}', [LeaveManagementController::class, 'deletePolicy']);

// Leave Types
Route::post('/leave-type', [LeaveManagementController::class, 'createLeaveType']);
Route::get('/leave-types', [LeaveManagementController::class, 'getLeaveTypes']);
Route::put('/leave-type/{id}', [LeaveManagementController::class, 'updateLeaveType']);
Route::delete('/leave-type/{id}', [LeaveManagementController::class, 'deleteLeaveType']);



Route::middleware('auth:sanctum')->group(function () {
    // Request leave (any logged-in user)
    Route::post('/leave/request', [LeaveManagementController::class, 'requestLeave']);

    // Manager gets leave requests of assigned team
    Route::get('/leave/requests', [LeaveManagementController::class, 'getLeaveRequests']);

    // Manager approves a leave request
    Route::post('/leave/approve/{leave_id}', [LeaveManagementController::class, 'approveLeave'])->middleware('role:manager');
});
