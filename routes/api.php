<?php

use App\Http\Controllers\Api\AdjustmentController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CareersController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\EquipmentController;
use App\Http\Controllers\Api\LeaveCalendarController;
use App\Http\Controllers\Api\PayrollController;
use App\Http\Controllers\Api\PolicyController;
use App\Http\Controllers\Api\PunchImportController;
use App\Http\Controllers\Api\RecruitmentController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SalaryCertificateController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\StaffRequestController;
use App\Http\Controllers\Api\StructureController;
use App\Support\Month;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// The careers page, for people who do not work here yet.
Route::get('/careers', [CareersController::class, 'index'])->middleware('throttle:60,1,careers');
Route::post('/careers/{vacancy}', [CareersController::class, 'apply'])->middleware('throttle:5,1,apply'); // the last word gives it a counter of its own

// Everything below needs a valid token of an active user.
Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/dashboard', DashboardController::class);

    // For everybody. Lists only return the people a user may see (Employee::visibleTo);
    // routes for one person check the same rule through the "see" gate.
    Route::get('/employees', [EmployeeController::class, 'index']);
    Route::get('/employees/next-code', [EmployeeController::class, 'nextCode'])->middleware('can:hr');
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->middleware('can:see,employee');
    Route::get('/employees/{employee}/attendance', [AttendanceController::class, 'show'])->middleware('can:see,employee');
    Route::get('/attendance', [AttendanceController::class, 'index']);
    Route::get('/holidays', [ScheduleController::class, 'holidays']);
    Route::get('/policies', [PolicyController::class, 'index']);
    Route::get('/reports/leave', [ReportController::class, 'leave']);
    Route::get('/reports/leave-calendar', LeaveCalendarController::class);
    Route::get('/reports/punctuality', [ReportController::class, 'punctuality']);
    Route::get('/documents/{document}/file', [DocumentController::class, 'file']);

    Route::controller(StaffRequestController::class)->prefix('requests')->group(function () {
        Route::get('/', 'index');
        Route::get('/count', 'count');
        Route::post('/', 'store');
        Route::post('/{staffRequest}/approve', 'approve')->middleware('can:decide,staffRequest');
        Route::post('/{staffRequest}/reject', 'reject')->middleware('can:decide,staffRequest');
        Route::post('/{staffRequest}/cancel', 'cancel')->middleware('can:cancel,staffRequest');
    });

    Route::controller(PayrollController::class)->prefix('payslips')->group(function () {
        Route::get('/', 'mine');
        Route::get('/{payslip}', 'payslip');
        Route::get('/{payslip}/pdf', 'pdf');
    });

    Route::middleware('can:hr')->group(function () {
        Route::controller(EmployeeController::class)->group(function () {
            Route::post('/employees', 'store');
            Route::put('/employees/{employee}', 'update');
            Route::delete('/employees/{employee}', 'destroy');
            Route::put('/employees/{employee}/account', 'saveAccount');
            Route::put('/employees/{employee}/salary', 'saveSalary');
            Route::delete('/salaries/{salary}', 'destroySalary');
        });
        Route::get('/employees/{employee}/salary-certificate', SalaryCertificateController::class);

        Route::controller(DocumentController::class)->group(function () {
            Route::post('/employees/{employee}/documents', 'store');
            Route::post('/documents/{document}', 'update'); // POST, because PHP does not read a file from a PUT
            Route::delete('/documents/{document}', 'destroy');
            Route::get('/documents/checklist', 'checklist');
            Route::get('/document-types', 'types');
            Route::post('/document-types', 'storeType');
            Route::put('/document-types/{type}', 'updateType');
            Route::delete('/document-types/{type}', 'destroyType');
        });

        Route::controller(PolicyController::class)->prefix('policies')->group(function () {
            Route::post('/', 'store');
            Route::put('/{policy}', 'update');
            Route::delete('/{policy}', 'destroy');
        });

        Route::controller(EquipmentController::class)->prefix('equipment')->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::put('/{equipment}', 'update');
            Route::delete('/{equipment}', 'destroy');
            Route::post('/{equipment}/hand-over', 'handOver');
            Route::post('/{equipment}/take-back', 'takeBack');
        });

        Route::get('/reports/advances', [ReportController::class, 'advances']);
        Route::get('/reports/payroll-cost', [ReportController::class, 'payrollCost']);
        Route::get('/reports/headcount', [ReportController::class, 'headcount']);

        Route::controller(StructureController::class)->group(function () {
            Route::get('/structure', 'show');
            Route::post('/departments', 'storeDepartment');
            Route::put('/departments/{department}', 'updateDepartment');
            Route::delete('/departments/{department}', 'destroyDepartment');
            Route::post('/positions', 'storePosition');
            Route::put('/positions/{position}', 'updatePosition');
            Route::delete('/positions/{position}', 'destroyPosition');
        });

        Route::controller(ScheduleController::class)->group(function () {
            Route::get('/shifts', 'shifts');
            Route::post('/shifts', 'storeShift');
            Route::put('/shifts/{shift}', 'updateShift');
            Route::delete('/shifts/{shift}', 'destroyShift');
            Route::get('/shift-assignments', 'assignments');
            Route::post('/shift-assignments', 'assign');
            Route::delete('/shift-assignments/{assignment}', 'unassign');
            Route::post('/holidays', 'storeHoliday');
            Route::delete('/holidays/{holiday}', 'destroyHoliday');
        });

        Route::post('/punches', [AttendanceController::class, 'store']);
        Route::delete('/punches/{punch}', [AttendanceController::class, 'destroy']);

        Route::controller(PunchImportController::class)->prefix('punch-imports')->group(function () {
            Route::get('/', 'index');
            Route::post('/preview', 'preview');
            Route::post('/', 'store');
            Route::delete('/{import}', 'destroy');
        });

        Route::controller(AdjustmentController::class)->prefix('adjustments')->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::put('/{adjustment}', 'update');
            Route::delete('/{adjustment}', 'destroy');
        });

        Route::controller(PayrollController::class)->prefix('payrolls')->where(['month' => trim(Month::PATTERN, '/^$')])->group(function () {
            Route::get('/', 'index');
            Route::get('/{month}', 'show');
            Route::post('/{month}/close', 'close');
            Route::post('/{month}/reopen', 'reopen');
            Route::put('/{month}/paid', 'paid');
            Route::get('/{month}/export', 'export');
        });

        Route::controller(RecruitmentController::class)->group(function () {
            Route::get('/vacancies', 'index');
            Route::post('/vacancies', 'store');
            Route::get('/vacancies/{vacancy}', 'show');
            Route::put('/vacancies/{vacancy}', 'update');
            Route::delete('/vacancies/{vacancy}', 'destroy');
            Route::post('/vacancies/{vacancy}/candidates', 'storeCandidate');
            Route::put('/candidates/{candidate}', 'updateCandidate');
            Route::patch('/candidates/{candidate}/stage', 'moveCandidate');
            Route::get('/candidates/{candidate}/cv', 'cv');
            Route::post('/candidates/{candidate}/hire', 'hire');
            Route::delete('/candidates/{candidate}', 'destroyCandidate');
        });

        Route::get('/settings', [SettingsController::class, 'show']);
        Route::put('/settings', [SettingsController::class, 'update']);
    });
});
