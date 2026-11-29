<?php

use App\Http\Controllers\Admin\WorkerController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PayrollSettingsController;
use App\Http\Controllers\QrCodeController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SuperAdminOrgPositionController;
use App\Http\Controllers\SuperAdminWorkerController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/
Route::prefix('v1')->group(function () {
    Route::get('/test', function () {
        return response()->json(['message' => 'API v1 test endpoint']);
    });
});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', [AuthController::class, 'user'])->name('user');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});

// Admin API routes for Workers
Route::middleware(['web', 'auth', 'role:admin'])->prefix('admin')->name('admin.api.')->group(function () {
    Route::apiResource('workers', WorkerController::class);
    Route::post('workers/{worker}/profile-picture', [WorkerController::class, 'uploadProfilePicture'])
        ->name('workers.profile-picture');
    Route::delete('workers/{worker}/profile-picture', [WorkerController::class, 'removeProfilePicture'])
        ->name('workers.profile-picture.remove');
});

// Attendance API routes
Route::middleware(['web', 'auth'])->prefix('attendance')->name('attendance.')->group(function () {
    Route::get('worker/{employeeId}', [AttendanceController::class, 'getWorker']);
    Route::get('logs/{employeeId}', [AttendanceController::class, 'getEmployeeLogs']);
    Route::post('checkin', [AttendanceController::class, 'checkIn']);
    Route::post('checkout', [AttendanceController::class, 'checkOut']);
    Route::get('status/{employeeId}', [AttendanceController::class, 'getStatus']);
    Route::get('active', [AttendanceController::class, 'getActiveSessions']);
    Route::get('latest', [AttendanceController::class, 'getLatestSessions']);
    Route::get('today', [AttendanceController::class, 'getTodaySessions']);
    Route::get('super-admin/today', [AttendanceController::class, 'getSuperAdminTodaySessions']);
});

// QR Code API routes
Route::middleware(['web', 'auth', 'role:admin'])->prefix('qr')->name('qr.')->group(function () {
    Route::get('generate/{employeeId}', [QrCodeController::class, 'generate']);
    Route::get('all', [QrCodeController::class, 'getAll']);
});

// Payroll Settings API routes
Route::middleware(['web', 'auth', 'role:admin'])->prefix('payroll-settings')->name('payroll-settings.')->group(function () {
    Route::get('/', [PayrollSettingsController::class, 'index']);
    Route::put('/', [PayrollSettingsController::class, 'update']);
});

Route::middleware(['web', 'auth', 'role:admin'])->prefix('payroll')->name('payroll.')->group(function () {
    Route::get('runs', [PayrollController::class, 'index']);
    Route::post('runs', [PayrollController::class, 'store']);
    Route::get('sample-preview', [PayrollController::class, 'samplePreview']);
    Route::get('runs/{payrollRun}', [PayrollController::class, 'show']);
    Route::get('runs/{payrollRun}/approve', [PayrollController::class, 'approvalForm']);
    Route::put('runs/{payrollRun}/items/{payrollItem}', [PayrollController::class, 'updateItem']);
    Route::post('runs/{payrollRun}/approve', [PayrollController::class, 'approve']);
    Route::get('dtr/{worker}', [PayrollController::class, 'dtr']);
});

Route::middleware(['web', 'auth', 'role:user'])->get('/payroll/mine', [PayrollController::class, 'mine']);

Route::middleware(['web', 'auth', 'role:admin'])->prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [ReportController::class, 'index']);
    Route::get('/export', [ReportController::class, 'export']);
});

// Super Admin Worker API routes
Route::middleware(['web', 'auth', 'role:super_admin'])->prefix('super-admin')->name('api.super-admin.')->group(function () {
    Route::apiResource('workers', SuperAdminWorkerController::class);
    Route::post('workers/{worker}/profile-picture', [SuperAdminWorkerController::class, 'updateProfilePicture'])
        ->name('workers.profile-picture');
    Route::delete('workers/{worker}/profile-picture', [SuperAdminWorkerController::class, 'destroyProfilePicture'])
        ->name('workers.profile-picture.destroy');
    Route::put('workers/{worker}/emergency-contact', [SuperAdminWorkerController::class, 'updateEmergencyContact'])
        ->name('workers.emergency-contact');
    Route::apiResource('org-positions', SuperAdminOrgPositionController::class);
});
