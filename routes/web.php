<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\PlatformController as AdminPlatformController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\TeamController as AdminTeamController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\GuestReportController;
use App\Http\Controllers\GuestTrackController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\IssueController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\TimeEntryController;
use Illuminate\Support\Facades\Route;

Route::get('/', [GuestReportController::class, 'start'])->name('home');

/* ---------- Public: report without an account ---------- */

// Step 1: email → signed link. Step 2: the link opens the form. Step 3: the submission.
Route::post('/report/start', [GuestReportController::class, 'sendStartLink'])->middleware('throttle:guest-submit')->name('report.start');
Route::get('/report/new', [GuestReportController::class, 'form'])->middleware('signed')->name('report.form');
Route::post('/report/new', [GuestReportController::class, 'store'])->middleware(['signed', 'throttle:guest-submit'])->name('report.store');

Route::get('/track/resend', [GuestReportController::class, 'resendForm'])->name('guest.resend');
Route::post('/track/resend', [GuestReportController::class, 'resend'])->middleware('throttle:guest-resend')->name('guest.resend.store');
Route::get('/track/{reference}/{token}', [GuestTrackController::class, 'show'])->name('track.show');
Route::post('/track/{reference}/{token}/comments', [GuestTrackController::class, 'comment'])->name('track.comment');
Route::post('/track/{reference}/{token}/close', [GuestTrackController::class, 'close'])->name('track.close');
Route::get('/track/{reference}/{token}/attachments/{attachment}', [GuestTrackController::class, 'attachment'])->name('track.attachment');

/* ---------- Invitations and accounts ---------- */

Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
Route::post('/invitations/{token}', [InvitationController::class, 'store'])->name('invitations.store');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/forgot-password', [PasswordController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'update'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/* ---------- Signed-in users ---------- */

Route::middleware('auth')->group(function () {
    Route::get('/report', [GuestReportController::class, 'create'])->name('report.create');
    Route::post('/report', [GuestReportController::class, 'submit'])->name('report.submit');

    Route::get('/issues', [IssueController::class, 'index'])->name('issues.index');
    Route::get('/issues/{issue}', [IssueController::class, 'show'])->name('issues.show');
    Route::post('/issues/{issue}/status', [IssueController::class, 'changeStatus'])->name('issues.status');
    Route::post('/issues/{issue}/assign', [IssueController::class, 'assign'])->name('issues.assign');
    Route::post('/issues/{issue}/self-assign', [IssueController::class, 'selfAssign'])->name('issues.self-assign');
    Route::post('/issues/{issue}/close', [IssueController::class, 'close'])->name('issues.close');
    Route::post('/issues/{issue}/reopen', [IssueController::class, 'reopen'])->name('issues.reopen');
    Route::post('/issues/{issue}/settings', [IssueController::class, 'updateSettings'])->name('issues.settings');
    Route::post('/issues/{issue}/comments', [CommentController::class, 'store'])->name('issues.comments');
    Route::get('/issues/{issue}/attachments/{attachment}', [AttachmentController::class, 'show'])->name('issues.attachment');
    Route::post('/issues/{issue}/time', [TimeEntryController::class, 'store'])->name('issues.time');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
});

/* ---------- Administration ---------- */

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/users/invite', [AdminUserController::class, 'invite'])->name('users.invite');
    Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');

    Route::get('/teams', [AdminTeamController::class, 'index'])->name('teams.index');
    Route::post('/teams', [AdminTeamController::class, 'store'])->name('teams.store');

    Route::get('/platforms', [AdminPlatformController::class, 'index'])->name('platforms.index');
    Route::post('/platforms', [AdminPlatformController::class, 'store'])->name('platforms.store');
    Route::post('/platforms/{platform}/toggle', [AdminPlatformController::class, 'toggle'])->name('platforms.toggle');

    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::post('/categories/{category}/toggle', [AdminCategoryController::class, 'toggle'])->name('categories.toggle');

    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [AdminReportController::class, 'export'])->name('reports.export');
});
