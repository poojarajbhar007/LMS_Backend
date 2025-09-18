<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Controllers\Auth\RoleSelectionController;
use App\Http\Controllers\Api\UserReportController;
use App\Http\Controllers\ApplyLeaveController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\FinancialController;
use App\Http\Controllers\LeaveManagementController;
use App\Http\Controllers\SuperAdminController;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\CompanyHolidayController;
use App\Http\Controllers\PeopleOnLeaveController;
use App\Http\Controllers\LeaveConfigController;
use App\Http\Controllers\BulkEmployeeController;
// use Illuminate\Support\Facades\Storage;
// use Illuminate\Support\Str;

Route::prefix('auth')->group(function () {
    Route::get('/redirect/google', [GoogleLoginController::class, 'redirect']);
    Route::get('/callback/google', [GoogleLoginController::class, 'callback']);
    Route::post('/select-role', [RoleSelectionController::class, 'loginWithRole']);
    Route::post('/cancel-role-selection', [RoleSelectionController::class, 'cancelRoleSelection']);
});
Route::middleware(['auth:sanctum'])->group(function () {
    // Assign admin role to an employee
    Route::post('/super-admin/assign-admin-roles', [SuperAdminController::class, 'assignAdminRole']);

    // Remove admin role from an employee
    Route::post('/super-admin/remove-admin-role/{userId}', [SuperAdminController::class, 'removeAdminRole']);
    Route::get('/super-admin/employees', [SuperAdminController::class, 'getEmployeesByRole']);
});

Route::get('/user-reports', [UserReportController::class, 'index']);  // For admin
Route::post('/user-reports', [UserReportController::class, 'store']); // For user submission

Route::post('/employees', [UserController::class, 'createEmployee']);
Route::get('/employees', [UserController::class, 'getEmployees']);
Route::get('/employees/getEmployeeByEmployeeId/{id}', [UserController::class, 'getEmployeeByEmployeeId']);
Route::put('/employees/{id}', [UserController::class, 'updateEmployee']);
Route::put('/employees/updateEmployeeStatus/{id}/status/{status}', [UserController::class, 'updateEmployeeStatus']);
Route::delete('/employees/{id}', [UserController::class, 'deleteEmployee']);
/*Route::middleware('auth:sanctum')->group(function () {
    Route::post('/employees', [UserController::class, 'createEmployee']);
    Route::get('/employees', [UserController::class, 'getEmployees']);
    Route::put('/employees/{id}', [UserController::class, 'updateEmployee']);
    Route::delete('/employees/{id}', [UserController::class, 'deleteEmployee']);
});*/

Route::get('/financials', [FinancialController::class, 'show']);
Route::post('/financials', [FinancialController::class, 'store']);
Route::put('/financials', [FinancialController::class, 'update']);
Route::delete('/financials', [FinancialController::class, 'destroy']);

/*Route::middleware('auth:sanctum')->group(function () {
    Route::get('/financials', [FinancialController::class, 'show']);
    Route::post('/financials', [FinancialController::class, 'store']);
    Route::put('/financials', [FinancialController::class, 'update']);
    Route::delete('/financials', [FinancialController::class, 'destroy']);
});*/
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

Route::post('/clear-cache', function () {
    Artisan::call('cache:clear');
    Artisan::call('config:clear');
    Artisan::call('route:clear');
    Artisan::call('view:clear');

    return response()->json([
        'success' => true,
        'message' => 'Application cache cleared successfully.',
    ]);
});


// Leave Policies
Route::post('/leave-policies', [LeaveManagementController::class, 'createPolicy']);
Route::get('/leave-policies', [LeaveManagementController::class, 'getPolicies']);
Route::put('/leave-policie/{id}', [LeaveManagementController::class, 'updatePolicy']);
Route::delete('/leave-policie/{id}', [LeaveManagementController::class, 'deletePolicy']);

// Leave Types
Route::post('/leave-types', [LeaveManagementController::class, 'createLeaveType']);
Route::get('/leave-types', [LeaveManagementController::class, 'getLeaveTypes']);
Route::put('/leave-type/{id}', [LeaveManagementController::class, 'updateLeaveType']);
Route::delete('/leave-type/{id}', [LeaveManagementController::class, 'deleteLeaveType']);


Route::middleware('auth:sanctum')->group(function () {
// Request leave (any logged-in user)
Route::post('/leave/request', [ApplyLeaveController::class, 'applyLeave']);

// Get Requested leaves for the authenticated user
Route::get('/leave/requests', [ApplyLeaveController::class, 'getMyLeaveRequests']);
Route::get('/leave/balance', [ApplyLeaveController::class, 'getLeaveBalance']);

// cancel leave request
Route::post('/leave/cancel/{leave_id}', [ApplyLeaveController::class, 'cancelLeaveRequest']);
});

Route::get('/debug-auth', [ApplyLeaveController::class, 'debugAuth']);

Route::middleware(['auth:sanctum'])->group(function () {
Route::prefix('company-holidays')->group(function () {
    Route::get('/', [CompanyHolidayController::class, 'index']);
    Route::post('/', [CompanyHolidayController::class, 'store']);
    Route::get('{id}', [CompanyHolidayController::class, 'show']);
    Route::put('{id}', [CompanyHolidayController::class, 'update']);
    Route::delete('{id}', [CompanyHolidayController::class, 'destroy']);
});
});

Route::get('/people-on-leave', [PeopleOnLeaveController::class, 'getPeopleOnLeave']);
Route::middleware('auth:sanctum')->get('/manager/leaves', [LeaveManagementController::class, 'getLeavesForManager']);

Route::middleware('auth:sanctum')
    ->post('/manager/leave-status/{id}', [LeaveManagementController::class, 'updateLeaveStatus']);
//approve or reject leave request by manager

//Leave Configurations
// Route::middleware('auth:sanctum')->group(function () {
Route::post('/leave-config/fiscal-year',[LeaveConfigController::class, 'setFiscalYearStart']);
Route::put('/leave-config/fiscal-year', [LeaveConfigController::class, 'setFiscalYearStart']);

Route::post('/leave-config/year-cycle', [LeaveConfigController::class, 'setLeaveYearCycle']);
Route::put('/leave-config/year-cycle', [LeaveConfigController::class, 'setLeaveYearCycle']);

Route::post('/leave-config/working-days', [LeaveConfigController::class, 'setWorkingDays']);
Route::put('/leave-config/working-days', [LeaveConfigController::class, 'setWorkingDays']);

Route::post('/leave-config/working-hours', [LeaveConfigController::class, 'setWorkingHours']);
Route::put('/leave-config/working-hours', [LeaveConfigController::class, 'setWorkingHours']);

Route::post('/leave-config/shifts', [LeaveConfigController::class, 'setShifts']);
Route::put('/leave-config/shifts', [LeaveConfigController::class, 'setShifts']);

Route::get('/leave-config', [LeaveConfigController::class, 'getConfigs']);
// });
// Assigning Managers
Route::get('/assigning-managers', [UserController::class, 'getAssigningManagers']);

// Bulk upload of employees creation:

// Route::middleware(['auth:sanctum'])->group(function () {
//     // Bulk create employees
//     Route::post('/employees/bulk-create', [BulkEmployeeController::class, 'bulkCreateEmployees']);
//  });
// Route::get('/employees/template', [BulkEmployeeController::class, 'downloadTemplate']);
//testing
Route::post('/employees/bulk-create', [BulkEmployeeController::class, 'bulkCreateEmployees']);
Route::middleware('auth:sanctum')->post(
    '/admin/employees/profile-picture/{id}',
    [UserController::class, 'uploadProfilePicture']
);

// Route::get('/manual-s3-test', function() {
//     try {
//         $s3 = new \Aws\S3\S3Client([
//             'version' => 'latest',
//             'region' => env('AWS_DEFAULT_REGION'),
//             'credentials' => [
//                 'key' => env('AWS_ACCESS_KEY_ID'),
//                 'secret' => env('AWS_SECRET_ACCESS_KEY'),
//             ],
//         ]);

//         $bucket = env('AWS_BUCKET');
//         $key = 'test/manual-test-' . time() . '.txt';
//         $content = 'Manual test content';

//         $result = $s3->putObject([
//             'Bucket' => $bucket,
//             'Key'    => $key,
//             'Body'   => $content,
//             'ContentType' => 'text/plain',
//             // ❌ removed 'ACL' => 'public-read'
//         ]);

//         return response()->json([
//             'success' => true,
//             'object_url' => $result['ObjectURL'] ?? null,
//             'etag' => $result['ETag'],
//             'version_id' => $result['VersionId'] ?? null,
//         ]);

//     } catch (\Aws\Exception\AwsException $e) {
//         return response()->json([
//             'error' => 'AWS Error: ' . $e->getMessage(),
//             'error_code' => $e->getAwsErrorCode(),
//             'error_type' => $e->getAwsErrorType(),
//             'status_code' => $e->getStatusCode(),
//         ]);
//     } catch (\Exception $e) {
//         return response()->json([
//             'error' => 'General Error: ' . $e->getMessage(),
//             'error_type' => get_class($e),
//         ]);
//     }
// });
