<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AttendanceDetailRedirectController;
use App\Http\Controllers\AttendanceRecordController;
use App\Http\Controllers\CorrectionRequestController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\StampController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\EmailVerificationNotificationController;
use Laravel\Fortify\Http\Controllers\EmailVerificationPromptController;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;
use Laravel\Fortify\Http\Controllers\VerifyEmailController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', [HomeController::class, 'redirect'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');
    Route::get('/admin/login', [AuthenticatedSessionController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth:web')
    ->name('logout');

Route::post('/admin/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth:admin')
    ->name('admin.logout');

Route::middleware('auth:web')->group(function () {
    Route::get('/email/verify', EmailVerificationPromptController::class)->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', VerifyEmailController::class)
        ->whereNumber('id')
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware(['auth:web', 'verified'])->group(function () {
    Route::get('/attendance', [StampController::class, 'show'])->name('stamp.show');
    Route::post('/attendance', [StampController::class, 'store'])->block()->name('stamp.store');
    Route::get('/attendance/list', [AttendanceRecordController::class, 'listMonthly'])->name('attendance-records.list-monthly');
    Route::get('/attendance/detail/{attendanceRecord}', [AttendanceRecordController::class, 'show'])
        ->whereNumber('attendanceRecord')
        ->name('attendance-records.show');
    Route::post('/attendance/detail/{attendanceRecord}', [CorrectionRequestController::class, 'store'])
        ->whereNumber('attendanceRecord')
        ->middleware('can:requestCorrection,attendanceRecord')
        ->block()
        ->name('correction-requests.store');
    Route::get('/application/{correctionRequest}', [AttendanceDetailRedirectController::class, 'redirectFromCorrectionRequest'])
        ->whereNumber('correctionRequest')
        ->name('correction-requests.redirect');
});

Route::match(['get', 'post'], '/attendance/{attendanceRecord}', [AttendanceDetailRedirectController::class, 'redirectToDetail'])
    ->whereNumber('attendanceRecord')
    ->middleware(['auth:admin,web', 'verified'])
    ->name('attendance-records.redirect');

Route::get('/stamp_correction_request/list', [CorrectionRequestController::class, 'list'])
    ->middleware(['auth:admin,web', 'verified'])
    ->name('correction-requests.list');

Route::middleware('auth:admin')->group(function () {
    Route::get('/admin/attendance/list', [Admin\AttendanceRecordController::class, 'listDaily'])->name('admin.attendance-records.list-daily');
    Route::get('/admin/attendance/{attendanceRecord}', [Admin\AttendanceRecordController::class, 'show'])
        ->whereNumber('attendanceRecord')
        ->name('admin.attendance-records.show');
    Route::post('/admin/attendance/{attendanceRecord}', [Admin\AttendanceRecordController::class, 'update'])
        ->whereNumber('attendanceRecord')
        ->name('admin.attendance-records.update');
    Route::get('/admin/staff/list', [Admin\StaffController::class, 'list'])->name('admin.staff.list');
    Route::get('/admin/attendance/staff/{user}', [Admin\StaffAttendanceController::class, 'listMonthly'])
        ->whereNumber('user')
        ->name('admin.staff-attendance.list-monthly');
    Route::get('/stamp_correction_request/approve/{correctionRequest}', [Admin\CorrectionApprovalController::class, 'show'])
        ->whereNumber('correctionRequest')
        ->name('admin.correction-requests.show');
    Route::post('/stamp_correction_request/approve/{correctionRequest}', [Admin\CorrectionApprovalController::class, 'approve'])
        ->whereNumber('correctionRequest')
        ->block()
        ->name('admin.correction-requests.approve');
});
