<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\HrRecordController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Middleware\ActiveEmployee;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'create'])->middleware('guest');
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:login')->name('login.store');
});
Route::middleware(['auth', ActiveEmployee::class, 'auth.session'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/password', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::put('/password', [AuthController::class, 'updatePassword'])->name('password.update');
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance/clock-in', [AttendanceController::class, 'clockIn'])->name('attendance.clock-in');
    Route::post('/attendance/clock-out', [AttendanceController::class, 'clockOut'])->name('attendance.clock-out');
    Route::get('/leave', [LeaveRequestController::class, 'index'])->name('leave.index');
    Route::post('/leave', [LeaveRequestController::class, 'store'])->name('leave.store');
    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('/operations', [HrRecordController::class, 'index'])->name('records.index');
    Route::middleware('can:manage-hr')->group(function (): void {
        Route::resource('employees', EmployeeController::class)->except(['show', 'destroy']);
        Route::post('/employees/{employee}/archive', [EmployeeController::class, 'archive'])->name('employees.archive');
        Route::post('/employees/{employee}/restore', [EmployeeController::class, 'restore'])->name('employees.restore');
        Route::resource('departments', DepartmentController::class)->only(['index', 'store', 'update']);
        Route::post('/leave/{leaveRequest}/review', [LeaveRequestController::class, 'review'])->name('leave.review');
        Route::get('/attendance-export', [AttendanceController::class, 'export'])->name('attendance.export');
        Route::resource('records', HrRecordController::class)->except(['index', 'show']);
        Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
    });
});
